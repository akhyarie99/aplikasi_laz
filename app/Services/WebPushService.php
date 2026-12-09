<?php

namespace App\Services;

use App\Jobs\SendWebPushNotificationJob;
use App\Models\PushCampaign;
use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class WebPushService
{
    public static function ensureOpenSslConfig(): void
    {
        if (PHP_OS_FAMILY === 'Windows' && ! getenv('OPENSSL_CONF')) {
            $candidates = [
                'C:\\xampp\\php\\extras\\ssl\\openssl.cnf',
                'C:\\xampp\\apache\\conf\\openssl.cnf',
            ];
            foreach ($candidates as $path) {
                if (file_exists($path)) {
                    putenv("OPENSSL_CONF={$path}");
                    break;
                }
            }
        }
    }

    public function publicKey(): string
    {
        return (string) config('services.webpush.public_key', '');
    }

    public function privateKey(): string
    {
        return (string) config('services.webpush.private_key', '');
    }

    public function isConfigured(): bool
    {
        return $this->publicKey() !== '' && $this->privateKey() !== '';
    }

    /**
     * Send a Web Push notification to all matching subscriptions and log campaign metrics.
     *
     * @return array{sent: int, failed: int, expired: int, campaign_uuid: ?string}
     */
    public function sendNotification(
        string $title,
        string $body,
        string $url = '/',
        ?string $roleGroup = null,
        ?string $imageUrl = null,
        ?int $announcementId = null,
        ?int $createdBy = null,
        bool $recordCampaign = true,
        ?callable $subscriptionFilter = null,
        ?string $targetGroupLabel = null,
        ?int $donorId = null
    ): array {
        if (! $this->isConfigured()) {
            return ['sent' => 0, 'failed' => 0, 'expired' => 0, 'campaign_uuid' => null];
        }

        $campaignUuid = null;
        $campaign = null;

        if ($recordCampaign) {
            $campaignUuid = (string) Str::uuid();
            $campaign = PushCampaign::create([
                'uuid' => $campaignUuid,
                'announcement_id' => $announcementId,
                'title' => Str::limit($title, 250, ''),
                'body' => Str::limit($body, 295, ''),
                'target_url' => Str::limit($url, 250, ''),
                'target_group' => $targetGroupLabel ?: ($donorId !== null ? "donor:#{$donorId}" : ($roleGroup ?: 'all')),
                'created_by' => $createdBy,
                'sent_at' => now('Asia/Jakarta'),
            ]);
        }

        $query = PushSubscription::query();
        if ($roleGroup) {
            $query->where('role_group', $roleGroup);
        }
        if ($donorId !== null) {
            $query->where('donor_id', $donorId);
        }
        if ($subscriptionFilter !== null) {
            $subscriptionFilter($query);
        }

        $subscriptions = $query->get();
        if ($subscriptions->isEmpty()) {
            return ['sent' => 0, 'failed' => 0, 'expired' => 0, 'campaign_uuid' => $campaignUuid];
        }

        self::ensureOpenSslConfig();

        $auth = [
            'VAPID' => [
                'subject' => (string) config('services.webpush.subject', 'mailto:info@lazalazharcilacap.org'),
                'publicKey' => $this->publicKey(),
                'privateKey' => $this->privateKey(),
            ],
        ];

        $webPush = new WebPush($auth);
        $webPush->setReuseVAPIDHeaders(true);

        $logoPath = Setting::getValue('institution_logo_path');
        $iconUrl = $logoPath ? asset('storage/' . $logoPath) : asset('icons/icon-192.png');

        $payload = json_encode(array_filter([
            'campaign_uuid' => $campaignUuid,
            'title' => $title,
            'body' => $body,
            'icon' => $iconUrl,
            'badge' => asset('icons/icon-192.png'),
            'image' => $imageUrl ?: null,
            'url' => $url,
        ], fn ($v) => $v !== null));

        foreach ($subscriptions as $sub) {
            try {
                $subscription = Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]);

                $webPush->queueNotification($subscription, $payload);
            } catch (Throwable $e) {
                Log::warning('WebPush queue error: ' . $e->getMessage());
            }
        }

        $sent = 0;
        $failed = 0;
        $expired = 0;

        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getRequest()->getUri()->__toString();

            if ($report->isSuccess()) {
                $sent++;
            } else {
                $statusCode = $report->getResponse()?->getStatusCode();
                if (in_array($statusCode, [404, 410], true)) {
                    PushSubscription::where('endpoint', $endpoint)->delete();
                    $expired++;
                } else {
                    $failed++;
                    Log::warning('WebPush failed: ' . $report->getReason());
                }
            }
        }

        if ($campaign) {
            $campaign->update([
                'sent_count' => $sent,
                'failed_count' => $failed,
                'expired_count' => $expired,
            ]);
        }

        return ['sent' => $sent, 'failed' => $failed, 'expired' => $expired, 'campaign_uuid' => $campaignUuid];
    }

    /**
     * Dispatch a Web Push notification containing the E-Kwitansi link to the donor's bound devices.
     */
    public static function dispatchDonorReceiptPush(Transaction $transaction): int
    {
        if (! app(self::class)->isConfigured()) {
            return 0;
        }

        if (! $transaction->donor_id || $transaction->status !== 'paid') {
            return 0;
        }

        $deviceCount = PushSubscription::where('donor_id', $transaction->donor_id)->count();
        if ($deviceCount < 1) {
            return 0;
        }

        $transaction->loadMissing(['donor', 'items.program']);
        $institutionName = Setting::getValue('institution_name', 'LAZ Al Azhar Perwakilan Cilacap');
        $programTitles = $transaction->items->pluck('program.title')->filter()->implode(', ') ?: 'Program Kebaikan';
        $amountFmt = 'Rp ' . number_format((int) $transaction->gross_amount, 0, ',', '.');
        $donorName = $transaction->donor?->name ?: 'Sahabat Dermawan';

        SendWebPushNotificationJob::dispatch(
            "E-Kwitansi Resmi • {$transaction->invoice_number}",
            "Alhamdulillah Bapak/Ibu {$donorName}, donasi {$amountFmt} untuk {$programTitles} telah diterima. Ketuk untuk unduh E-Kwitansi PDF ({$institutionName}).",
            $transaction->shortReceiptUrl(),
            null,
            null,
            null,
            null,
            $transaction->donor_id,
            false
        )->afterCommit();

        return $deviceCount;
    }
}
