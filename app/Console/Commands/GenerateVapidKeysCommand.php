<?php

namespace App\Console\Commands;

use App\Services\WebPushService;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeysCommand extends Command
{
    protected $signature = 'app:vapid-keys {--write : Tulis langsung ke file .env}';

    protected $description = 'Generate VAPID public & private keys untuk Web Push Notifications';

    public function handle(): int
    {
        WebPushService::ensureOpenSslConfig();
        $keys = VAPID::createVapidKeys();

        $this->info('VAPID Keys berhasil dibuat:');
        $this->line('VAPID_PUBLIC_KEY=' . $keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY=' . $keys['privateKey']);

        if ($this->option('write')) {
            $envPath = base_path('.env');
            $content = file_get_contents($envPath);

            foreach ([
                'VAPID_PUBLIC_KEY' => $keys['publicKey'],
                'VAPID_PRIVATE_KEY' => $keys['privateKey'],
            ] as $key => $val) {
                if (preg_match("/^{$key}=.*/m", $content)) {
                    $content = preg_replace("/^{$key}=.*/m", "{$key}={$val}", $content);
                } else {
                    $content .= "\n{$key}={$val}";
                }
            }

            file_put_contents($envPath, $content);
            $this->info('Keys berhasil disimpan ke .env');
        }

        return self::SUCCESS;
    }
}
