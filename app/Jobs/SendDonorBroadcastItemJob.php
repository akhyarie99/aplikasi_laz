<?php

namespace App\Jobs;

use App\Models\DonorBroadcast;
use App\Models\DonorBroadcastRecipient;
use App\Services\WaResponderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendDonorBroadcastItemJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 120, 300];

    public function __construct(public int $recipientId)
    {
    }

    public function handle(WaResponderService $waResponder): void
    {
        $recipient = DonorBroadcastRecipient::with('broadcast')->find($this->recipientId);
        if (! $recipient || ! $recipient->broadcast) {
            return;
        }

        $broadcast = $recipient->broadcast;
        if ($broadcast->status === 'cancelled' || in_array($recipient->status, ['sent', 'cancelled'], true)) {
            return;
        }

        try {
            if ($broadcast->image_url) {
                $waResponder->sendImage($recipient->phone_whatsapp, $broadcast->image_url, $recipient->rendered_message);
            } else {
                $waResponder->sendText($recipient->phone_whatsapp, $recipient->rendered_message);
            }

            $recipient->update([
                'status' => 'sent',
                'sent_at' => now(),
                'error_message' => null,
            ]);

            $this->syncBroadcastCompletion($broadcast->id, sentDelta: 1, failedDelta: 0);
        } catch (Throwable $e) {
            if ($this->attempts() >= $this->tries) {
                $recipient->update([
                    'status' => 'failed',
                    'error_message' => mb_substr($e->getMessage(), 0, 480),
                ]);
                $this->syncBroadcastCompletion($broadcast->id, sentDelta: 0, failedDelta: 1);
            }

            throw $e;
        }
    }

    protected function syncBroadcastCompletion(int $broadcastId, int $sentDelta, int $failedDelta): void
    {
        DB::transaction(function () use ($broadcastId, $sentDelta, $failedDelta) {
            $broadcast = DonorBroadcast::whereKey($broadcastId)->lockForUpdate()->first();
            if (! $broadcast) {
                return;
            }

            $sent = $broadcast->wa_sent_count + $sentDelta;
            $failed = $broadcast->wa_failed_count + $failedDelta;

            $updates = [
                'wa_sent_count' => $sent,
                'wa_failed_count' => $failed,
            ];

            if ($broadcast->wa_total > 0 && ($sent + $failed) >= $broadcast->wa_total && $broadcast->status !== 'cancelled') {
                $updates['status'] = 'completed';
            }

            $broadcast->update($updates);
        });
    }
}
