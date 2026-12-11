<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MootaService
{
    public function isEnabled(): bool
    {
        $enabled = $this->safeSetting('moota_enabled');

        return ($enabled === '1' || $enabled === 'true') && count($this->accounts()) > 0;
    }

    public function webhookSecret(): string
    {
        return trim((string) ($this->safeSetting('moota_secret_token') ?: config('services.moota.secret_token', '')));
    }

    public function apiKey(): string
    {
        return trim((string) ($this->safeSetting('moota_api_key') ?: config('services.moota.api_key', '')));
    }

    /**
     * Configured institution bank accounts for direct bank transfer via Moota.
     *
     * @return array<int, array{bank_code: string, bank_name: string, account_number: string, account_holder: string, moota_bank_id: string}>
     */
    public function accounts(): array
    {
        $raw = $this->safeSetting('moota_accounts');
        if (! $raw) {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        return collect($decoded)
            ->filter(fn ($row) => is_array($row) && trim((string) ($row['account_number'] ?? '')) !== '')
            ->map(fn ($row) => [
                'bank_code' => strtolower(trim((string) ($row['bank_code'] ?? 'bank'))),
                'bank_name' => trim((string) ($row['bank_name'] ?? strtoupper((string) ($row['bank_code'] ?? 'Bank')))),
                'account_number' => trim((string) ($row['account_number'] ?? '')),
                'account_holder' => trim((string) ($row['account_holder'] ?? 'LAZ Al Azhar Cilacap')),
                'moota_bank_id' => trim((string) ($row['moota_bank_id'] ?? '')),
            ])
            ->values()
            ->all();
    }

    public function findAccountByBankCode(string $bankCode): ?array
    {
        $clean = strtolower(preg_replace('/^moota_/', '', trim($bankCode)) ?? '');

        foreach ($this->accounts() as $acc) {
            if ($acc['bank_code'] === $clean) {
                return $acc;
            }
        }

        return $this->accounts()[0] ?? null;
    }

    /**
     * Allocate a collision-free 3-digit unique code (11..999) among currently active pending Moota transfers.
     */
    public function allocateUniqueCode(int $baseAmount): int
    {
        $usedAmounts = Transaction::query()
            ->where('status', 'pending')
            ->whereNotNull('transfer_amount')
            ->where(function ($q) {
                $q->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now('Asia/Jakarta'));
            })
            ->pluck('transfer_amount')
            ->map(fn ($v) => (int) $v)
            ->flip()
            ->all();

        for ($attempt = 0; $attempt < 60; $attempt++) {
            $code = random_int(11, 999);
            if (! isset($usedAmounts[$baseAmount + $code])) {
                return $code;
            }
        }

        for ($code = 11; $code <= 999; $code++) {
            if (! isset($usedAmounts[$baseAmount + $code])) {
                return $code;
            }
        }

        return random_int(11, 999);
    }

    /**
     * Initialize a Moota direct transfer transaction with 24h expiry and bank instructions.
     *
     * @param array{bank_code: string, bank_name: string, account_number: string, account_holder: string, moota_bank_id: string} $account
     */
    public function prepareTransfer(Transaction $transaction, array $account, int $uniqueCode): Transaction
    {
        $transferAmount = (int) $transaction->gross_amount + $uniqueCode;

        $transaction->update([
            'admin_fee' => 0,
            'net_amount' => (int) $transaction->gross_amount,
            'unique_code' => $uniqueCode,
            'transfer_amount' => $transferAmount,
            'expired_at' => now('Asia/Jakarta')->addHours(24),
            'midtrans_payload' => [
                'mode' => 'moota',
                'moota_bank' => $account,
            ],
        ]);

        return $transaction->fresh();
    }

    /**
     * Verify incoming Moota webhook HMAC-SHA256 signature (or plain Webhook-Secret fallback).
     */
    public function verifySignature(string $rawBody, ?string $signatureHeader, ?string $plainSecretHeader = null): bool
    {
        $secret = $this->webhookSecret();
        if ($secret === '') {
            return false;
        }

        if ($signatureHeader !== null && $signatureHeader !== '') {
            $expected = hash_hmac('sha256', $rawBody, $secret);
            if (hash_equals($expected, trim($signatureHeader))) {
                return true;
            }
        }

        if ($plainSecretHeader !== null && $plainSecretHeader !== '') {
            return hash_equals($secret, trim($plainSecretHeader));
        }

        return false;
    }

    /**
     * Normalize Moota v2 webhook or REST API mutation payloads into a list of mutations.
     *
     * @return array<int, array{type: string, amount: int, account_number: string, bank_id: string, mutation_id: ?string, raw: array}>
     */
    public function parseMutations(array $payload): array
    {
        if (array_is_list($payload)) {
            $raw = $payload;
        } else {
            $raw = $payload['mutation'] ?? $payload['data'] ?? [$payload];
            if (! is_array($raw) || ! array_is_list($raw)) {
                $raw = [$raw];
            }
        }

        $parsed = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }

            $typeRaw = strtolower(trim((string) ($item['type'] ?? $item['mutation_type'] ?? '')));
            $type = in_array($typeRaw, ['cr', 'credit'], true) ? 'credit' : 'debit';
            $amount = (int) round((float) ($item['amount'] ?? 0));
            $acct = preg_replace('/\D+/', '', (string) ($item['account_number'] ?? $item['bank']['account_number'] ?? '')) ?? '';
            $bankId = trim((string) ($item['bank_id'] ?? $item['bank']['bank_id'] ?? $item['bank']['id'] ?? ''));
            $mutationId = $item['mutation_id'] ?? $item['id'] ?? null;

            $parsed[] = [
                'type' => $type,
                'amount' => $amount,
                'account_number' => $acct,
                'bank_id' => $bankId,
                'mutation_id' => $mutationId ? (string) $mutationId : null,
                'raw' => $item,
            ];
        }

        return $parsed;
    }

    /**
     * Match incoming credit mutations against active pending Moota transactions and mark paid.
     *
     * @param array<int, array{type: string, amount: int, account_number: string, bank_id: string, mutation_id: ?string, raw: array}> $mutations
     */
    public function processMutations(array $mutations): int
    {
        $matchedCount = 0;

        foreach ($mutations as $mutation) {
            if ($mutation['type'] !== 'credit' || $mutation['amount'] <= 0) {
                continue;
            }

            $matched = DB::transaction(function () use ($mutation) {
                $candidates = Transaction::query()
                    ->where('status', 'pending')
                    ->where('transfer_amount', $mutation['amount'])
                    ->where('payment_channel', 'like', 'moota_%')
                    ->where(function ($q) {
                        $q->whereNull('expired_at')
                            ->orWhere('expired_at', '>', now('Asia/Jakarta'));
                    })
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $tx = $candidates->first(fn (Transaction $candidate) => $this->matchesBankAccount($candidate, $mutation));
                if (! $tx) {
                    return false;
                }

                $payload = array_merge($tx->midtrans_payload ?? [], [
                    'moota_mutation' => $mutation['raw'],
                ]);

                return $tx->markPaidAndDispatchNotifications(
                    adminFee: 0,
                    gatewayTransactionId: $mutation['mutation_id'] ? 'MOOTA-' . $mutation['mutation_id'] : null,
                    gatewayPayload: $payload
                );
            });

            if ($matched) {
                $matchedCount++;
            }
        }

        return $matchedCount;
    }

    /**
     * Optional Moota REST API fallback polling when API Key is configured.
     */
    public function syncPendingTransaction(Transaction $transaction): Transaction
    {
        if (
            $transaction->status !== 'pending'
            || ! str_starts_with((string) $transaction->payment_channel, 'moota_')
            || $this->apiKey() === ''
        ) {
            return $transaction;
        }

        try {
            $response = Http::withToken($this->apiKey())
                ->acceptJson()
                ->timeout(12)
                ->get('https://app.moota.co/api/v2/mutation', [
                    'type' => 'CR',
                    'per_page' => 25,
                ]);

            if (! $response->successful()) {
                return $transaction;
            }

            $mutations = $this->parseMutations($response->json() ?? []);
            if ($this->processMutations($mutations) > 0) {
                return $transaction->fresh(['donor', 'items.program.category']) ?? $transaction;
            }
        } catch (Throwable $e) {
            Log::warning('Moota API mutation sync failed: ' . $e->getMessage(), [
                'invoice_number' => $transaction->invoice_number,
            ]);
        }

        return $transaction;
    }

    /**
     * Fetch linked bank accounts from Moota API v2 (used for Admin connection test & bank import).
     *
     * @return array<int, array{bank_code: string, bank_name: string, account_number: string, account_holder: string, moota_bank_id: string}>
     */
    public function fetchRemoteBanks(): array
    {
        $apiKey = $this->apiKey();
        if ($apiKey === '') {
            throw new \RuntimeException('API Key Moota belum diisi.');
        }

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout(15)
            ->get('https://app.moota.co/api/v2/bank');

        $response->throw();

        $json = $response->json() ?? [];
        $rows = $json['data'] ?? (array_is_list($json) ? $json : []);

        return collect($rows)
            ->filter(fn ($row) => is_array($row))
            ->map(function ($row) {
                $bankType = strtolower(trim((string) ($row['bank_type'] ?? $row['bank'] ?? 'bank')));
                $label = trim((string) ($row['label'] ?? strtoupper($bankType)));

                return [
                    'bank_code' => $bankType,
                    'bank_name' => $label !== '' ? $label : strtoupper($bankType),
                    'account_number' => trim((string) ($row['account_number'] ?? '')),
                    'account_holder' => trim((string) ($row['atas_nama'] ?? $row['account_holder'] ?? 'LAZ Al Azhar Cilacap')),
                    'moota_bank_id' => trim((string) ($row['bank_id'] ?? $row['id'] ?? '')),
                ];
            })
            ->filter(fn ($row) => $row['account_number'] !== '')
            ->values()
            ->all();
    }

    protected function matchesBankAccount(Transaction $tx, array $mutation): bool
    {
        $bankInfo = $tx->midtrans_payload['moota_bank'] ?? [];
        $txBankId = trim((string) ($bankInfo['moota_bank_id'] ?? ''));
        $txAccount = preg_replace('/\D+/', '', (string) ($bankInfo['account_number'] ?? '')) ?? '';

        if ($mutation['bank_id'] !== '' && $txBankId !== '' && $mutation['bank_id'] !== $txBankId) {
            return false;
        }

        if ($mutation['account_number'] !== '' && $txAccount !== '') {
            return $mutation['account_number'] === $txAccount
                || str_ends_with($mutation['account_number'], substr($txAccount, -6))
                || str_ends_with($txAccount, substr($mutation['account_number'], -6));
        }

        return true;
    }

    protected function safeSetting(string $key): ?string
    {
        try {
            return Setting::getValue($key);
        } catch (Throwable) {
            return null;
        }
    }
}
