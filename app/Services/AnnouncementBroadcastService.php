<?php

namespace App\Services;

use App\Jobs\SendWaNotificationJob;
use App\Jobs\SendWebPushNotificationJob;
use App\Models\Announcement;
use App\Models\DonorCategory;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AnnouncementBroadcastService
{
    public function isDueAt(Announcement $announcement, Carbon $nowJakarta): bool
    {
        if (! $announcement->is_published || ! $announcement->is_schedule_active) {
            return false;
        }

        $channels = $announcement->broadcast_channels ?? [];
        if (empty($channels)) {
            return false;
        }

        if ($announcement->schedule_mode === 'once') {
            if (! $announcement->scheduled_at || $announcement->last_scheduled_run_at !== null) {
                return false;
            }

            return $nowJakarta->greaterThanOrEqualTo($announcement->scheduled_at->copy()->timezone('Asia/Jakarta'));
        }

        if ($announcement->schedule_mode === 'recurring') {
            $timeParts = explode(':', $announcement->recurrence_time ?: '06:30');
            $hour = (int) ($timeParts[0] ?? 6);
            $minute = (int) ($timeParts[1] ?? 30);

            $todayTarget = $nowJakarta->copy()->setTime($hour, $minute, 0);

            $dayMatches = match ($announcement->recurrence_type) {
                'daily' => true,
                'weekly' => (int) $nowJakarta->dayOfWeek === (int) ($announcement->recurrence_day ?? 5),
                'monthly' => (int) $nowJakarta->day === min((int) ($announcement->recurrence_day ?? 1), $nowJakarta->daysInMonth),
                default => false,
            };

            if (! $dayMatches || $nowJakarta->lessThan($todayTarget)) {
                return false;
            }

            // Already ran today
            if ($announcement->last_scheduled_run_at &&
                $announcement->last_scheduled_run_at->copy()->timezone('Asia/Jakarta')->toDateString() === $nowJakarta->toDateString()) {
                return false;
            }

            // Do not fire retroactively on the same day if created after today's target time
            if ($announcement->last_scheduled_run_at === null && $announcement->created_at) {
                $createdJakarta = $announcement->created_at->copy()->timezone('Asia/Jakarta');
                if ($createdJakarta->toDateString() === $nowJakarta->toDateString() && $createdJakarta->greaterThan($todayTarget)) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }

    public function dispatchForAnnouncement(Announcement $announcement, ?array $overrideChannels = null, ?string $overrideGroup = null): void
    {
        $channels = $overrideChannels ?? ($announcement->broadcast_channels ?: ['push']);
        $targetGroup = $overrideGroup ?? ($announcement->broadcast_target_group ?: 'all');
        $roleGroup = in_array($targetGroup, ['donor', 'admin'], true) ? $targetGroup : null;

        if (in_array('push', $channels, true)) {
            SendWebPushNotificationJob::dispatch(
                $announcement->title,
                $announcement->excerpt,
                route('public.infos.show', $announcement->slug, false),
                $roleGroup,
                $announcement->image_url,
                $announcement->id,
                $announcement->created_by
            );
            $announcement->last_pushed_at = now('Asia/Jakarta');
        }

        if (in_array('whatsapp', $channels, true)) {
            $this->dispatchWhatsappForAnnouncement($announcement);
        }
    }

    public function dispatchWhatsappForAnnouncement(Announcement $announcement): int
    {
        $url = route('public.infos.show', $announcement->slug) . '?ref=wa';

        if ($announcement->broadcast_donor_category_id) {
            $category = DonorCategory::with('donors:id,name,phone_whatsapp')->find($announcement->broadcast_donor_category_id);
            if ($category && $category->donors->isNotEmpty()) {
                $donors = $category->donors
                    ->filter(fn ($d) => strlen(trim((string) $d->phone_whatsapp)) >= 10)
                    ->unique('phone_whatsapp')
                    ->values();

                $schedules = DonorBroadcastService::computeSafeSchedule(
                    count: $donors->count(),
                    startAt: Carbon::now('Asia/Jakarta')
                );

                $dispatched = 0;
                foreach ($donors as $idx => $donor) {
                    $phone = trim((string) $donor->phone_whatsapp);
                    $greeting = $donor->name ? "Assalamu'alaikum Bapak/Ibu *{$donor->name}*,\n\n" : '';
                    $rawBody = "*[{$announcement->category}] {$announcement->title}*\n\n"
                        . $greeting
                        . "{$announcement->excerpt}\n\n"
                        . "Baca selengkapnya: {$url}";

                    $rendered = DonorBroadcastService::renderMessage($rawBody, $donor->name);

                    SendWaNotificationJob::dispatch(
                        $announcement->image_url ? 'raw_image' : 'raw_text',
                        null,
                        $phone,
                        $rendered,
                        $announcement->image_url
                    )->delay($schedules[$idx]->copy()->utc());

                    $dispatched++;
                }

                return $dispatched;
            }
        }

        $groupJid = Setting::getValue(
            'waresponder_report_group_jid',
            (string) config('services.waresponder.report_group_jid')
        );

        if (! empty($groupJid)) {
            $message = "*[{$announcement->category}] {$announcement->title}*\n\n"
                . "{$announcement->excerpt}\n\n"
                . "Baca selengkapnya: {$url}";

            SendWaNotificationJob::dispatch('raw_text', null, $groupJid, $message);

            return 1;
        }

        return 0;
    }

    public function processDue(?Carbon $now = null): int
    {
        $nowJakarta = ($now ?? Carbon::now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $processed = 0;

        $candidates = Announcement::where('is_published', true)
            ->where('is_schedule_active', true)
            ->whereIn('schedule_mode', ['once', 'recurring'])
            ->pluck('id');

        foreach ($candidates as $id) {
            $didRun = DB::transaction(function () use ($id, $nowJakarta) {
                $announcement = Announcement::whereKey($id)->lockForUpdate()->first();
                if (! $announcement || ! $this->isDueAt($announcement, $nowJakarta)) {
                    return false;
                }

                $this->dispatchForAnnouncement($announcement);

                $announcement->last_scheduled_run_at = $nowJakarta;
                if ($announcement->schedule_mode === 'once') {
                    $announcement->is_schedule_active = false;
                }
                $announcement->save();

                return true;
            });

            if ($didRun) {
                $processed++;
            }
        }

        return $processed;
    }
}
