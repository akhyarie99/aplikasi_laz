<?php

namespace App\Jobs;

use App\Services\WebPushService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWebPushNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public string $title,
        public string $body,
        public string $url = '/',
        public ?string $roleGroup = null,
        public ?string $imageUrl = null,
        public ?int $announcementId = null,
        public ?int $createdBy = null,
        public ?int $donorId = null,
        public bool $recordCampaign = true
    ) {
    }

    public function handle(WebPushService $webPush): void
    {
        $webPush->sendNotification(
            $this->title,
            $this->body,
            $this->url,
            $this->roleGroup,
            $this->imageUrl,
            $this->announcementId,
            $this->createdBy,
            $this->recordCampaign,
            null,
            null,
            $this->donorId
        );
    }
}
