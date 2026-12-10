<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Services\PrayerVoiceService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GeneratePersonalizedPrayerVoiceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $transactionId)
    {
    }

    public function handle(PrayerVoiceService $voiceService): void
    {
        $transaction = Transaction::with(['donor', 'items.program'])->find($this->transactionId);
        if (! $transaction || $transaction->status !== 'paid') {
            return;
        }

        $voiceService->ensurePersonalizedVoice($transaction);
    }
}
