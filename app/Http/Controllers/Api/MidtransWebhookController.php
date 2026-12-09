<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendWaNotificationJob;
use App\Jobs\SendWebPushNotificationJob;
use App\Models\Transaction;
use App\Services\MidtransService;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request, MidtransService $midtrans): JsonResponse
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return response()->json(['message' => 'Payload tidak lengkap.'], 400);
        }

        if (! $midtrans->verifySignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $transactionStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = (string) $request->input('fraud_status', '');
        $payload = $request->all();

        $result = DB::transaction(function () use ($orderId, $transactionStatus, $fraudStatus, $payload, $midtrans) {
            $transaction = Transaction::where('invoice_number', $orderId)
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotency guard: ignore duplicate notifications once paid
            if ($transaction->status === 'paid') {
                return 'already_paid';
            }

            if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus === 'accept')) {
                $adminFee = $midtrans->calculateAdminFee($transaction, $payload);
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

        return response()->json([
            'message' => 'OK',
            'result' => $result,
        ]);
    }
}
