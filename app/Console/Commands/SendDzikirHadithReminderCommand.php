<?php

namespace App\Console\Commands;

use App\Models\Hadith;
use App\Services\WebPushService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SendDzikirHadithReminderCommand extends Command
{
    protected $signature = 'app:send-dzikir-hadith-reminder {period=pagi : pagi or petang}';

    protected $description = 'Kirim pengingat Dzikir Pagi/Petang beserta kutipan Hadits harian via Web Push';

    public function handle(WebPushService $webPushService): int
    {
        $period = strtolower((string) $this->argument('period')) === 'petang' ? 'petang' : 'pagi';
        $label = $period === 'petang' ? 'Petang' : 'Pagi';
        $emoji = $period === 'petang' ? '🌇' : '🌅';

        $hadiths = Hadith::query()->orderBy('id')->get();
        $hadith = $hadiths->isNotEmpty()
            ? $hadiths->values()->get(now('Asia/Jakarta')->dayOfYear % $hadiths->count())
            : null;

        $title = "{$emoji} Dzikir {$label} & Hadits Hari Ini";
        if ($hadith) {
            $excerpt = Str::limit($hadith->translation, 130);
            $body = "Mari luangkan sejenak untuk Dzikir {$label}. Sabda Nabi ﷺ: \"{$excerpt}\" ({$hadith->narrator})";
        } else {
            $body = "Saatnya membaca Dzikir {$label} & memohon keberkahan hari ini di Pojok Ibadah LAZ Al Azhar.";
        }

        $result = $webPushService->sendNotification(
            title: $title,
            body: $body,
            url: '/ibadah?tab=dzikir',
            roleGroup: null,
            imageUrl: '/icons/icon-512x512.png',
            announcementId: null,
            createdBy: null,
            recordCampaign: true,
            subscriptionFilter: fn ($q) => $q->where('notify_dzikir_daily', true),
            targetGroupLabel: "dzikir_{$period}"
        );

        $this->info("Pengingat Dzikir {$label} diproses: terkirim {$result['sent']}, gagal {$result['failed']}.");

        return self::SUCCESS;
    }
}
