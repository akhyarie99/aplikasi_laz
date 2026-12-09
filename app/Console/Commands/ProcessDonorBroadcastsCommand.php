<?php

namespace App\Console\Commands;

use App\Services\DonorBroadcastService;
use Illuminate\Console\Command;

class ProcessDonorBroadcastsCommand extends Command
{
    protected $signature = 'app:process-donor-broadcasts';

    protected $description = 'Proses broadcast kategori terjadwal dan antrean aman WhatsApp yang telah jatuh tempo';

    public function handle(DonorBroadcastService $service): int
    {
        $result = $service->processScheduledAndDue();

        $this->info("Broadcast dimulai: {$result['broadcasts_started']}, penerima diantrekan: {$result['recipients_queued']}.");

        return self::SUCCESS;
    }
}
