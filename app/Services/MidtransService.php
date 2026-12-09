<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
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
        return (string) ($this->safeSetting('midtrans_server_key') ?? config('services.midtrans.server_key', ''));
    }

    public function baseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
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

        $itemDetails = $transaction->items->map(function ($item) {
            return [
                'id' => $item->program->code,
                'price' => (int) $item->amount,
                'quantity' => 1,
                'name' => Str::limit($item->program->title, 50, ''),
            ];
        })->values()->all();

        $payload = [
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

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->post($this->baseUrl() . '/charge', $payload);

        $data = $response->json() ?? [];

        if (! $response->successful() || (isset($data['status_code']) && (int) $data['status_code'] >= 400)) {
            $message = $data['status_message'] ?? 'Gagal membuat transaksi ke Midtrans.';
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
