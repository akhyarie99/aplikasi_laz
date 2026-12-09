<?php

namespace App\Services;

use App\Jobs\SendDonorBroadcastItemJob;
use App\Models\Donor;
use App\Models\DonorBroadcast;
use App\Models\DonorBroadcastRecipient;
use App\Models\DonorCategory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DonorBroadcastService
{
    public function __construct(protected WebPushService $webPushService)
    {
    }

    /**
     * Render pesan dengan personalisasi {nama} dan variasi Spintax {opsi1|opsi2|opsi3}.
     */
    public static function renderMessage(string $template, ?string $donorName = null): string
    {
        $resolved = $template;

        // Resolve nested or flat spintax blocks that contain '|'
        for ($pass = 0; $pass < 5; $pass++) {
            $next = preg_replace_callback('/\{([^{}]*\|[^{}]*)\}/', function (array $matches) {
                $options = explode('|', $matches[1]);

                return $options[array_rand($options)];
            }, $resolved);

            if ($next === null || $next === $resolved) {
                break;
            }
            $resolved = $next;
        }

        $safeName = trim((string) $donorName) !== '' ? trim((string) $donorName) : 'Sahabat Dermawan';

        return str_ireplace('{nama}', $safeName, $resolved);
    }

    /**
     * Hitung jadwal kirim per penerima dengan jeda acak, jeda per batch, jam aktif, dan batas harian.
     *
     * @return array<int, Carbon>
     */
    public static function computeSafeSchedule(
        int $count,
        Carbon $startAt,
        int $minDelay = 15,
        int $maxDelay = 35,
        int $batchSize = 25,
        int $batchPauseMinutes = 5,
        int $dailyLimit = 200,
        int $startHour = 7,
        int $endHour = 20
    ): array {
        if ($count <= 0) {
            return [];
        }

        $minDelay = max(1, $minDelay);
        $maxDelay = max($minDelay, $maxDelay);
        $batchSize = max(5, $batchSize);
        $batchPauseMinutes = max(1, $batchPauseMinutes);
        $dailyLimit = max(10, $dailyLimit);
        $startHour = max(0, min(22, $startHour));
        $endHour = max($startHour + 1, min(23, $endHour));

        $cursor = $startAt->copy()->timezone('Asia/Jakarta');
        $cursor = self::clampToActiveWindow($cursor, $startHour, $endHour);

        $dailyCounts = [];
        $schedule = [];

        for ($i = 0; $i < $count; $i++) {
            if ($i > 0) {
                $cursor->addSeconds(mt_rand($minDelay, $maxDelay));

                if ($i % $batchSize === 0) {
                    $cursor->addMinutes($batchPauseMinutes)->addSeconds(mt_rand(5, 25));
                }
            }

            $cursor = self::clampToActiveWindow($cursor, $startHour, $endHour);
            $dayKey = $cursor->toDateString();

            while (($dailyCounts[$dayKey] ?? 0) >= $dailyLimit) {
                $cursor = $cursor->copy()->addDay()->setTime($startHour, mt_rand(0, 5), mt_rand(0, 50));
                $dayKey = $cursor->toDateString();
            }

            $dailyCounts[$dayKey] = ($dailyCounts[$dayKey] ?? 0) + 1;
            $schedule[] = $cursor->copy();
        }

        return $schedule;
    }

    protected static function clampToActiveWindow(Carbon $dt, int $startHour, int $endHour): Carbon
    {
        if ($dt->hour < $startHour) {
            return $dt->copy()->setTime($startHour, 0, 0);
        }

        if ($dt->hour >= $endHour) {
            return $dt->copy()->addDay()->setTime($startHour, 0, 0);
        }

        return $dt;
    }

    public function prepareAndStart(DonorBroadcast $broadcast): void
    {
        $nowJakarta = Carbon::now('Asia/Jakarta');

        if (
            $broadcast->schedule_mode === 'once'
            && $broadcast->scheduled_at
            && $broadcast->scheduled_at->copy()->timezone('Asia/Jakarta')->greaterThan($nowJakarta)
        ) {
            $broadcast->update(['status' => 'scheduled']);

            return;
        }

        $this->dispatchNow($broadcast);
    }

    public function dispatchNow(DonorBroadcast $broadcast): void
    {
        if ($broadcast->status === 'cancelled' || $broadcast->dispatched_at !== null) {
            return;
        }

        $channels = $broadcast->channels ?? ['whatsapp'];
        $pushSent = 0;
        $waTotal = 0;

        if (in_array('push', $channels, true) && $this->webPushService->isConfigured()) {
            $roleGroup = in_array($broadcast->push_target_group, ['donor', 'admin'], true)
                ? $broadcast->push_target_group
                : null;

            $title = $broadcast->title ?: 'Kabar Kebaikan LAZ Al Azhar';
            $body = Str::limit(
                preg_replace('/\s+/', ' ', strip_tags(self::renderMessage($broadcast->message, 'Sahabat Dermawan'))) ?? '',
                160
            );

            $pushResult = $this->webPushService->sendNotification(
                title: $title,
                body: $body,
                url: $broadcast->target_url ?: '/program',
                roleGroup: $roleGroup,
                imageUrl: $broadcast->image_url ?: null,
                announcementId: null,
                createdBy: $broadcast->created_by,
                recordCampaign: true
            );

            $pushSent = (int) ($pushResult['sent'] ?? 0);
        }

        if (in_array('whatsapp', $channels, true)) {
            $waTotal = $this->enqueueWhatsappRecipients($broadcast);
        }

        $broadcast->update([
            'push_sent_count' => $pushSent,
            'wa_total' => $waTotal,
            'dispatched_at' => now(),
            'status' => $waTotal > 0 ? 'processing' : 'completed',
        ]);

        if ($waTotal > 0) {
            $this->dispatchDueRecipients(limit: 25, broadcastId: $broadcast->id);
        }
    }

    protected function enqueueWhatsappRecipients(DonorBroadcast $broadcast): int
    {
        $donorsQuery = $broadcast->donor_category_id
            ? DonorCategory::find($broadcast->donor_category_id)?->donors()
            : Donor::query();

        if (! $donorsQuery) {
            return 0;
        }

        $donors = $donorsQuery
            ->whereNotNull('phone_whatsapp')
            ->where('phone_whatsapp', '!=', '')
            ->get(['donors.id', 'donors.name', 'donors.phone_whatsapp'])
            ->unique('phone_whatsapp')
            ->filter(fn ($d) => strlen(trim((string) $d->phone_whatsapp)) >= 10)
            ->values();

        if ($donors->isEmpty()) {
            return 0;
        }

        $now = Carbon::now('Asia/Jakarta');
        $schedules = $broadcast->safe_mode
            ? self::computeSafeSchedule(
                count: $donors->count(),
                startAt: $now,
                minDelay: $broadcast->min_delay_seconds,
                maxDelay: $broadcast->max_delay_seconds,
                batchSize: $broadcast->batch_size,
                batchPauseMinutes: $broadcast->batch_pause_minutes,
                dailyLimit: $broadcast->daily_limit,
                startHour: $broadcast->active_start_hour,
                endHour: $broadcast->active_end_hour
            )
            : [];

        $nowUtc = now();
        $rows = [];

        foreach ($donors as $index => $donor) {
            $scheduledFor = $broadcast->safe_mode
                ? $schedules[$index]->copy()->utc()
                : $nowUtc->copy()->addSeconds($index * 2);

            $rows[] = [
                'donor_broadcast_id' => $broadcast->id,
                'donor_id' => $donor->id,
                'donor_name' => $donor->name,
                'phone_whatsapp' => trim((string) $donor->phone_whatsapp),
                'rendered_message' => self::renderMessage($broadcast->message, $donor->name),
                'status' => 'pending',
                'scheduled_for' => $scheduledFor,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DonorBroadcastRecipient::insert($chunk);
        }

        return count($rows);
    }

    public function processScheduledAndDue(): array
    {
        $nowJakarta = Carbon::now('Asia/Jakarta');

        $dueBroadcastIds = DonorBroadcast::where('status', 'scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', $nowJakarta)
            ->pluck('id');

        $startedBroadcasts = 0;
        foreach ($dueBroadcastIds as $id) {
            $didStart = DB::transaction(function () use ($id, $nowJakarta) {
                $broadcast = DonorBroadcast::whereKey($id)->lockForUpdate()->first();
                if (! $broadcast || $broadcast->status !== 'scheduled' || ! $broadcast->scheduled_at) {
                    return false;
                }
                if ($broadcast->scheduled_at->copy()->timezone('Asia/Jakarta')->greaterThan($nowJakarta)) {
                    return false;
                }

                $this->dispatchNow($broadcast);

                return true;
            });

            if ($didStart) {
                $startedBroadcasts++;
            }
        }

        $queuedRecipients = $this->dispatchDueRecipients(limit: 50);

        return [
            'broadcasts_started' => $startedBroadcasts,
            'recipients_queued' => $queuedRecipients,
        ];
    }

    public function dispatchDueRecipients(int $limit = 50, ?int $broadcastId = null): int
    {
        $nowCutoff = now()->addSeconds(5);

        $candidateIds = DonorBroadcastRecipient::query()
            ->where('status', 'pending')
            ->where('scheduled_for', '<=', $nowCutoff)
            ->when($broadcastId, fn ($q) => $q->where('donor_broadcast_id', $broadcastId))
            ->whereHas('broadcast', fn ($q) => $q->where('status', 'processing'))
            ->orderBy('scheduled_for')
            ->limit($limit)
            ->pluck('id');

        $dispatched = 0;

        foreach ($candidateIds as $id) {
            $claimed = DB::transaction(function () use ($id) {
                $row = DonorBroadcastRecipient::whereKey($id)->lockForUpdate()->first();
                if (! $row || $row->status !== 'pending') {
                    return false;
                }
                $row->update(['status' => 'queued']);

                return true;
            });

            if ($claimed) {
                SendDonorBroadcastItemJob::dispatch($id);
                $dispatched++;
            }
        }

        return $dispatched;
    }
}
