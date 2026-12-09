<?php

namespace App\Console\Commands;

use App\Services\WebPushService;
use Illuminate\Console\Command;

class SendRetentionReminderCommand extends Command
{
    protected $signature = 'app:send-retention-reminders {type : sedekah_subuh|friday_kahfi|fasting_sunnah}';

    protected $description = 'Kirim pengingat pribadi Sedekah Subuh, Jumat Kahfi, atau Puasa Sunnah via Web Push';

    public function handle(WebPushService $webPushService): int
    {
        $type = (string) $this->argument('type');

        $configs = [
            'sedekah_subuh' => [
                'column' => 'notify_sedekah_subuh',
                'title' => '🌅 Waktunya Sedekah Subuh Penuh Keberkahan',
                'body' => 'Malaikat mendoakan kebaikan bagi yang berinfak di pagi hari. Mari mulai hari dengan sedekah terbaik.',
                'url' => '/program',
            ],
            'friday_kahfi' => [
                'column' => 'notify_friday_kahfi',
                'title' => '🕌 Jumat Berkah: Baca Al-Kahfi & Sedekah Terbaik',
                'body' => 'Hari mulia telah tiba! Sempatkan membaca Surat Al-Kahfi, perbanyak shalawat & sedekah Jumat.',
                'url' => '/ibadah?tab=quran',
            ],
            'fasting_sunnah' => [
                'column' => 'notify_fasting_sunnah',
                'title' => '🌙 Pengingat Sahur & Puasa Sunnah Esok Hari',
                'body' => 'Mari niatkan puasa sunnah (Senin-Kamis / Ayyamul Bidh) untuk meraih keutamaan pahala berlipat.',
                'url' => '/ibadah?tab=sholat',
            ],
        ];

        if (! isset($configs[$type])) {
            $this->error("Tipe pengingat {$type} tidak dikenal.");

            return self::FAILURE;
        }

        $cfg = $configs[$type];
        $result = $webPushService->sendNotification(
            title: $cfg['title'],
            body: $cfg['body'],
            url: $cfg['url'],
            roleGroup: null,
            imageUrl: '/icons/icon-512x512.png',
            announcementId: null,
            createdBy: null,
            recordCampaign: true,
            subscriptionFilter: fn ($q) => $q->where($cfg['column'], true),
            targetGroupLabel: $type
        );

        $this->info("Pengingat {$type} diproses: terkirim {$result['sent']}, gagal {$result['failed']}.");

        return self::SUCCESS;
    }
}
