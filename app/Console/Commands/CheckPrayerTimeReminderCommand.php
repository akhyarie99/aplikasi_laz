<?php

namespace App\Console\Commands;

use App\Models\PushSubscription;
use App\Services\IslamicApiService;
use App\Services\WebPushService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class CheckPrayerTimeReminderCommand extends Command
{
    protected $signature = 'app:check-prayer-reminders';

    protected $description = 'Periksa waktu sholat/imsak sesuai kota masing-masing pelanggan dan kirim Web Push pengingat';

    public function handle(IslamicApiService $apiService, WebPushService $webPushService): int
    {
        $cityIds = PushSubscription::query()
            ->where('notify_prayer_times', true)
            ->pluck('city_id')
            ->map(fn ($id) => $id ?: IslamicApiService::DEFAULT_CITY_ID)
            ->unique()
            ->values();

        if ($cityIds->isEmpty()) {
            $cityIds = collect([IslamicApiService::DEFAULT_CITY_ID]);
        }

        $prayers = [
            'imsak' => ['label' => 'Imsakiyah', 'emoji' => '🌙'],
            'subuh' => ['label' => 'Subuh', 'emoji' => '🌄'],
            'dzuhur' => ['label' => 'Dzuhur', 'emoji' => '☀️'],
            'ashar' => ['label' => 'Ashar', 'emoji' => '🌤️'],
            'maghrib' => ['label' => 'Maghrib', 'emoji' => '🌆'],
            'isya' => ['label' => 'Isya', 'emoji' => '🌃'],
        ];

        $triggered = 0;

        foreach ($cityIds as $cityId) {
            $schedule = $apiService->getPrayerSchedule((string) $cityId);
            $tz = $schedule['timezone'] ?? 'Asia/Jakarta';
            $tzLabel = $schedule['timezone_label'] ?? 'WIB';

            $now = now($tz);
            $currentHm = $now->format('H:i');
            $today = $now->format('Y-m-d');

            // Refresh date-aligned schedule if local city date crosses midnight differently
            if (($schedule['date'] ?? null) !== $today) {
                $schedule = $apiService->getPrayerSchedule((string) $cityId, $today);
            }

            $jadwal = $schedule['jadwal'] ?? [];

            foreach ($prayers as $key => $meta) {
                $time = $jadwal[$key] ?? null;
                if (! $time || $time !== $currentHm) {
                    continue;
                }

                $lockKey = "prayer_push_sent_{$cityId}_{$today}_{$key}";
                if (! Cache::add($lockKey, true, now()->addHours(12))) {
                    continue;
                }

                $title = "{$meta['emoji']} Waktu {$meta['label']} Telah Tiba ({$time} {$tzLabel})";
                $body = $key === 'imsak'
                    ? "Waktu Imsak wilayah {$schedule['lokasi']} telah tiba. Selamat menjalankan ibadah puasa sunnah/wajib."
                    : "Telah masuk waktu Sholat {$meta['label']} untuk wilayah {$schedule['lokasi']}. Mari tunaikan sholat tepat waktu.";

                $webPushService->sendNotification(
                    title: $title,
                    body: $body,
                    url: '/ibadah?tab=sholat',
                    roleGroup: null,
                    imageUrl: '/icons/icon-512x512.png',
                    announcementId: null,
                    createdBy: null,
                    recordCampaign: true,
                    subscriptionFilter: function ($q) use ($cityId) {
                        $q->where('notify_prayer_times', true);
                        if ($cityId === IslamicApiService::DEFAULT_CITY_ID) {
                            $q->where(fn ($sub) => $sub->where('city_id', $cityId)->orWhereNull('city_id'));
                        } else {
                            $q->where('city_id', $cityId);
                        }
                    },
                    targetGroupLabel: "prayer_{$key}_{$cityId}"
                );

                $triggered++;
                $this->info("Pengingat {$meta['label']} ({$time} {$tzLabel}) untuk {$schedule['lokasi']} dikirim.");
            }
        }

        if ($triggered === 0) {
            $this->line('Tidak ada jadwal sholat yang cocok pada menit ini.');
        }

        return self::SUCCESS;
    }
}
