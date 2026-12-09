<?php

namespace App\Console\Commands;

use App\Services\AnnouncementBroadcastService;
use Illuminate\Console\Command;

class ProcessScheduledBroadcastsCommand extends Command
{
    protected $signature = 'app:process-scheduled-broadcasts';

    protected $description = 'Memproses dan mengirim broadcast Info terjadwal (sekali kirim maupun rutin seperti Jumat Berkah)';

    public function handle(AnnouncementBroadcastService $service): int
    {
        $count = $service->processDue();
        $this->info("Broadcast terjadwal diproses: {$count}");

        return self::SUCCESS;
    }
}
