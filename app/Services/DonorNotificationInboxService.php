<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Donor;
use App\Models\DonorBroadcastRecipient;
use App\Models\PushCampaign;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DonorNotificationInboxService
{
    /**
     * Compile chronological notification history for a donor or public visitor.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFeed(?Donor $donor = null, int $limit = 30): array
    {
        $items = collect();

        // 1. Public Push Campaigns (sent to 'all', 'donor', or null — never admin-only alerts)
        $campaigns = PushCampaign::with('announcement')
            ->where(function ($q) use ($donor) {
                $q->whereIn('target_group', ['all', 'donor'])
                    ->orWhereNull('target_group');

                if ($donor) {
                    $q->orWhere('target_group', "donor:#{$donor->id}");
                }
            })
            ->where('sent_count', '>', 0)
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $seenAnnouncementIds = [];

        foreach ($campaigns as $campaign) {
            $ts = $campaign->sent_at ?? $campaign->created_at;
            $sourceType = 'broadcast';
            $badge = 'Broadcast Push';

            if ($campaign->announcement_id) {
                $sourceType = 'info';
                $badge = 'Info Resmi';
                $seenAnnouncementIds[] = $campaign->announcement_id;
            } elseif (str_starts_with((string) $campaign->target_group, 'donor:#')) {
                $sourceType = 'receipt';
                $badge = 'Personal';
            }

            $items->push([
                'id' => 'pc-' . $campaign->id,
                'source_type' => $sourceType,
                'badge' => $badge,
                'title' => $campaign->title,
                'body' => $campaign->body,
                'url' => $campaign->target_url ?: ($campaign->announcement ? route('public.infos.show', $campaign->announcement->slug, false) : '/'),
                'image_url' => $campaign->announcement?->image_url,
                'timestamp_iso' => $ts?->toIso8601String(),
                'timestamp_formatted' => $ts?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
                'timestamp_sort' => $ts?->timestamp ?? 0,
            ]);
        }

        // 2. Published Announcements that weren't already covered via PushCampaign above
        $announcements = Announcement::where('is_published', true)
            ->when(count($seenAnnouncementIds) > 0, fn ($q) => $q->whereNotIn('id', $seenAnnouncementIds))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        foreach ($announcements as $ann) {
            $ts = $ann->published_at ?? $ann->created_at;
            $excerpt = $ann->excerpt ?: Str::limit(preg_replace('/\s+/', ' ', strip_tags((string) $ann->content)) ?? '', 150);

            $items->push([
                'id' => 'ann-' . $ann->id,
                'source_type' => 'info',
                'badge' => 'Info Resmi',
                'title' => $ann->title,
                'body' => $excerpt,
                'url' => route('public.infos.show', $ann->slug, false),
                'image_url' => $ann->image_url,
                'timestamp_iso' => $ts?->toIso8601String(),
                'timestamp_formatted' => $ts?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
                'timestamp_sort' => $ts?->timestamp ?? 0,
            ]);
        }

        // 3. Category / Personal Broadcasts received by authenticated donor (WA & Category Broadcast)
        if ($donor) {
            $recipientRows = DonorBroadcastRecipient::with('broadcast.category')
                ->where('donor_id', $donor->id)
                ->where('status', 'sent')
                ->orderByDesc('sent_at')
                ->orderByDesc('id')
                ->limit(15)
                ->get();

            foreach ($recipientRows as $row) {
                $broadcast = $row->broadcast;
                if (! $broadcast) {
                    continue;
                }

                $ts = $row->sent_at ?? $row->updated_at ?? $row->created_at;
                $catName = $broadcast->category?->name;

                // Skip duplicate if identical title broadcast already appeared from PushCampaign within 15 mins
                $isDuplicatePush = $items->contains(function (array $existing) use ($broadcast, $ts) {
                    return $existing['source_type'] === 'broadcast'
                        && $existing['title'] === ($broadcast->title ?: 'Kabar Kebaikan LAZ Al Azhar')
                        && abs(($existing['timestamp_sort'] ?? 0) - ($ts?->timestamp ?? 0)) <= 900;
                });

                if ($isDuplicatePush) {
                    continue;
                }

                $items->push([
                    'id' => 'br-' . $row->id,
                    'source_type' => 'category',
                    'badge' => $catName ? "Kategori: {$catName}" : 'Broadcast Donatur',
                    'title' => $broadcast->title ?: 'Kabar Kebaikan LAZ Al Azhar',
                    'body' => Str::limit(preg_replace('/\s+/', ' ', (string) $row->rendered_message) ?? '', 180),
                    'url' => $broadcast->target_url ?: '/program',
                    'image_url' => $broadcast->image_url,
                    'timestamp_iso' => $ts?->toIso8601String(),
                    'timestamp_formatted' => $ts?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
                    'timestamp_sort' => $ts?->timestamp ?? 0,
                ]);
            }
        }

        return $items
            ->sortByDesc('timestamp_sort')
            ->take($limit)
            ->map(function (array $item) {
                unset($item['timestamp_sort']);

                return $item;
            })
            ->values()
            ->all();
    }

    /**
     * Lightweight latest notification timestamp for header unread badge detection.
     */
    public function latestNotificationTimestamp(?Donor $donor = null): ?string
    {
        $latestPush = PushCampaign::where(function ($q) use ($donor) {
            $q->whereIn('target_group', ['all', 'donor'])
                ->orWhereNull('target_group');

            if ($donor) {
                $q->orWhere('target_group', "donor:#{$donor->id}");
            }
        })
            ->where('sent_count', '>', 0)
            ->max('sent_at');

        $latestAnn = Announcement::where('is_published', true)->max('published_at');

        $latestRecipient = $donor
            ? DonorBroadcastRecipient::where('donor_id', $donor->id)->where('status', 'sent')->max('sent_at')
            : null;

        $candidates = collect([$latestPush, $latestAnn, $latestRecipient])
            ->filter()
            ->map(fn ($val) => $val instanceof CarbonInterface ? $val->timestamp : strtotime((string) $val));

        if ($candidates->isEmpty()) {
            return null;
        }

        $maxTs = $candidates->max();

        return $maxTs ? date('c', $maxTs) : null;
    }
}
