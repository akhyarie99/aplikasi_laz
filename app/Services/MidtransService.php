<?php

namespace App\Services;

use App\Jobs\SendWaNotificationJob;
use App\Jobs\SendWebPushNotificationJob;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransService
{
    public function isProduction(): bool
    {
        $dbVal = $this->safeSetting('midtrans_is_production');
        if ($dbVal !== null) {
            return $dbVal === '1' || $dbVal === 'true';
        }

        return (bool) config('services.midtrans.is_production');
    }

    public function serverKey(): string
    {
        return (string) ($this->safeSetting('midtrans_server_key') ?: config('services.midtrans.server_key', ''));
    }

    public function clientKey(): string
    {
        return (string) ($this->safeSetting('midtrans_client_key') ?: config('services.midtrans.client_key', ''));
    }

    public function baseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    public function snapBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    protected function safeSetting(string $key): ?string
    {
        try {
            return Setting::getValue($key);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Charge a transaction via Midtrans Core API (POST /v2/charge).
     *
     * @throws RequestException|RuntimeException
     */
    public function charge(Transaction $transaction): Transaction
    {
        $transaction->loadMissing(['donor', 'items.program']);

        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            throw new RuntimeException('Midtrans server key belum dikonfigurasi.');
        }

        $basePayload = $this->buildCoreBasePayload($transaction);
        $payload = $basePayload;

        if ($transaction->payment_type === 'qris') {
            $payload['payment_type'] = 'qris';
            $payload['qris'] = [
                'acquirer' => 'gopay',
            ];
        } elseif ($transaction->payment_type === 'bank_transfer') {
            if ($transaction->payment_channel === 'mandiri') {
                $payload['payment_type'] = 'echannel';
                $payload['echannel'] = [
                    'bill_info1' => 'Donasi LAZ Al Azhar',
                    'bill_info2' => $transaction->invoice_number,
                ];
            } else {
                $payload['payment_type'] = 'bank_transfer';
                $payload['bank_transfer'] = [
                    'bank' => $transaction->payment_channel,
                ];
            }
        } elseif ($transaction->payment_type === 'ewallet') {
            $payload['payment_type'] = $transaction->payment_channel ?: 'gopay';
        }

        $headers = $this->overrideNotificationHeaders();

        $response = Http::withBasicAuth($serverKey, '')
            ->withHeaders($headers)
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->post($this->baseUrl() . '/charge', $payload);

        $data = $response->json() ?? [];

        if (! $response->successful() || (isset($data['status_code']) && (int) $data['status_code'] >= 400)) {
            $message = (string) ($data['status_message'] ?? 'Gagal membuat transaksi ke Midtrans.');

            if ($this->shouldFallbackToSnap($data, $message)) {
                Log::info('Midtrans Core API channel not activated, falling back to Snap.', [
                    'invoice_number' => $transaction->invoice_number,
                    'payment_type' => $transaction->payment_type,
                    'payment_channel' => $transaction->payment_channel,
                    'core_message' => $message,
                ]);

                return $this->chargeViaSnap($transaction, $basePayload, $serverKey);
            }

            throw new RuntimeException($message);
        }

        $qrUrl = null;
        if (! empty($data['actions']) && is_array($data['actions'])) {
            foreach ($data['actions'] as $action) {
                if (($action['name'] ?? null) === 'generate-qr-code' && ! empty($action['url'])) {
                    $qrUrl = $action['url'];
                    break;
                }
            }
        }

        $vaNumber = null;
        if (! empty($data['va_numbers'][0]['va_number'])) {
            $vaNumber = $data['va_numbers'][0]['va_number'];
        } elseif (! empty($data['permata_va_number'])) {
            $vaNumber = $data['permata_va_number'];
        } elseif (! empty($data['bill_key']) && ! empty($data['biller_code'])) {
            $vaNumber = $data['biller_code'] . ' - ' . $data['bill_key'];
        }

        $expiredAt = ! empty($data['expiry_time'])
            ? now('Asia/Jakarta')->parse($data['expiry_time'])
            : ($transaction->payment_type === 'qris'
                ? now('Asia/Jakarta')->addMinutes(15)
                : now('Asia/Jakarta')->addHours(24));

        $transaction->update([
            'midtrans_transaction_id' => $data['transaction_id'] ?? null,
            'qr_url' => $qrUrl,
            'va_number' => $vaNumber,
            'expired_at' => $expiredAt,
            'midtrans_payload' => $data,
        ]);

        return $transaction->fresh();
    }

    /**
     * Build common transaction, item, and customer details shared by Core API and Snap.
     */
    protected function buildCoreBasePayload(Transaction $transaction): array
    {
        $itemDetails = $transaction->items->map(function ($item) {
            return [
                'id' => $item->program->code,
                'price' => (int) $item->amount,
                'quantity' => 1,
                'name' => Str::limit($item->program->title, 50, ''),
            ];
        })->values()->all();

        return [
            'transaction_details' => [
                'order_id' => $transaction->invoice_number,
                'gross_amount' => (int) $transaction->gross_amount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => Str::limit($transaction->donor->name ?: 'Hamba Allah', 50, ''),
                'email' => $transaction->donor->email ?: 'donatur@lazalazharcilacap.org',
                'phone' => $transaction->donor->phone_whatsapp ?: '081200000000',
            ],
        ];
    }

    /**
     * Build X-Override-Notification header when running on a public non-localhost domain.
     */
    protected function overrideNotificationHeaders(): array
    {
        $webhookUrl = route('api.webhooks.midtrans');
        $webhookHost = strtolower((string) parse_url($webhookUrl, PHP_URL_HOST));

        if ($webhookHost !== '' && ! in_array($webhookHost, ['localhost', '127.0.0.1', '::1'], true)) {
            return ['X-Override-Notification' => $webhookUrl];
        }

        return [];
    }

    /**
     * Detect Core API responses indicating the direct payment channel is not activated.
     */
    protected function shouldFallbackToSnap(array $data, string $message): bool
    {
        $lower = strtolower($message);
        $statusCode = (int) ($data['status_code'] ?? 0);

        return $statusCode === 402
            || str_contains($lower, 'not activated')
            || str_contains($lower, 'payment channel')
            || str_contains($lower, 'not enabled');
    }

    /**
     * Fallback to Midtrans Snap when direct Core API channels are disabled on the merchant account.
     */
    protected function chargeViaSnap(Transaction $transaction, array $basePayload, string $serverKey): Transaction
    {
        $snapPayload = array_merge($basePayload, [
            'callbacks' => [
                'finish' => route('donations.status', $transaction->invoice_number),
            ],
        ]);

        $response = Http::withBasicAuth($serverKey, '')
            ->withHeaders($this->overrideNotificationHeaders())
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->post($this->snapBaseUrl() . '/snap/v1/transactions', $snapPayload);

        $data = $response->json() ?? [];

        if (! $response->successful() || empty($data['token'])) {
            $err = $data['error_messages'][0] ?? $data['status_message'] ?? 'Gagal membuat sesi pembayaran Midtrans Snap.';
            throw new RuntimeException($err);
        }

        $transaction->update([
            'expired_at' => $transaction->payment_type === 'qris'
                ? now('Asia/Jakarta')->addMinutes(30)
                : now('Asia/Jakarta')->addHours(24),
            'midtrans_payload' => array_merge($data, [
                'mode' => 'snap',
                'snap_token' => $data['token'],
                'snap_redirect_url' => $data['redirect_url'] ?? null,
            ]),
        ]);

        return $transaction->fresh();
    }

    /**
     * Check transaction status directly via Midtrans Core API (GET /v2/{order_id}/status).
     */
    public function checkStatus(string $orderId): array
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            return [];
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get($this->baseUrl() . '/' . urlencode($orderId) . '/status');

        if (! $response->successful()) {
            return [];
        }

        return $response->json() ?? [];
    }

    /**
     * Apply a Midtrans status/webhook payload idempotently and dispatch paid notifications.
     */
    public function processStatusNotification(string $orderId, array $payload): string
    {
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');

        return DB::transaction(function () use ($orderId, $transactionStatus, $fraudStatus, $payload) {
            $transaction = Transaction::where('invoice_number', $orderId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($transaction->status === 'paid') {
                return 'already_paid';
            }

            if (isset($payload['gross_amount']) && is_numeric($payload['gross_amount'])) {
                $reportedAmount = (int) round((float) $payload['gross_amount']);
                if ($reportedAmount !== (int) $transaction->gross_amount) {
                    Log::warning('Midtrans gross_amount mismatch', [
                        'order_id' => $orderId,
                        'expected' => (int) $transaction->gross_amount,
                        'received' => $reportedAmount,
                    ]);

                    return 'amount_mismatch';
                }
            }

            if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus === 'accept')) {
                $adminFee = $this->calculateAdminFee($transaction, $payload);
                $netAmount = max(0, (int) $transaction->gross_amount - $adminFee);

                $transaction->update([
                    'status' => 'paid',
                    'paid_at' => now('Asia/Jakarta'),
                    'admin_fee' => $adminFee,
                    'net_amount' => $netAmount,
                    'midtrans_transaction_id' => $payload['transaction_id'] ?? $transaction->midtrans_transaction_id,
                    'midtrans_payload' => $payload,
                ]);

                SendWaNotificationJob::dispatch('payment_receipt', $transaction->id)->afterCommit();
                WebPushService::dispatchDonorReceiptPush($transaction);

                $transaction->loadMissing(['donor', 'items.program']);
                $programTitle = $transaction->items->pluck('program.title')->filter()->implode(', ');
                $amountFmt = 'Rp ' . number_format((int) $transaction->gross_amount, 0, ',', '.');
                SendWebPushNotificationJob::dispatch(
                    'Donasi Online Masuk!',
                    "{$transaction->display_donor_name} berdonasi {$amountFmt} untuk {$programTitle}.",
                    '/admin/transactions',
                    'admin'
                )->afterCommit();

                return 'paid';
            }

            if ($transactionStatus === 'expire') {
                $transaction->update([
                    'status' => 'expired',
                    'midtrans_payload' => $payload,
                ]);

                return 'expired';
            }

            if (in_array($transactionStatus, ['cancel', 'deny'], true)) {
                $transaction->update([
                    'status' => 'failed',
                    'midtrans_payload' => $payload,
                ]);

                return 'failed';
            }

            $transaction->update([
                'midtrans_payload' => $payload,
            ]);

            return 'pending';
        });
    }

    /**
     * Sync a pending online transaction directly from Midtrans Status API as a webhook fallback.
     */
    public function syncPendingTransaction(Transaction $transaction): Transaction
    {
        if ($transaction->status !== 'pending' || $transaction->payment_type === 'offline' || $this->serverKey() === '') {
            return $transaction;
        }

        try {
            $payload = $this->checkStatus($transaction->invoice_number);
            if (! empty($payload['transaction_status'])) {
                $result = $this->processStatusNotification($transaction->invoice_number, $payload);
                if ($result !== 'pending') {
                    return $transaction->fresh(['donor', 'items.program.category']) ?? $transaction;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Midtrans fallback status check failed: ' . $e->getMessage(), [
                'invoice_number' => $transaction->invoice_number,
            ]);
        }

        return $transaction;
    }

    /**
     * Verify Midtrans webhook signature_key using SHA-512 hash_equals.
     */
    public function verifySignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = $this->serverKey();
        $computed = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($computed, $signatureKey);
    }

    /**
     * Calculate MDR / payment gateway admin fee in full Rupiah.
     */
    public function calculateAdminFee(Transaction $transaction, array $payload = []): int
    {
        if ($transaction->payment_type === 'offline') {
            return 0;
        }

        if (isset($payload['fee']) && is_numeric($payload['fee'])) {
            return max(0, (int) round((float) $payload['fee']));
        }

        $gross = (int) $transaction->gross_amount;

        $fee = match ($transaction->payment_type) {
            'qris' => (int) round($gross * 0.007),
            'ewallet' => (int) round($gross * 0.02),
            'bank_transfer' => 4000,
            default => 0,
        };

        return min($fee, $gross);
    }
}
