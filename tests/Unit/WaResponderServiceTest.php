<?php

namespace Tests\Unit;

use App\Jobs\SendWaNotificationJob;
use App\Models\Donor;
use App\Services\WaResponderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WaResponderServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalizes_indonesian_phone_numbers_and_preserves_group_jid(): void
    {
        $service = new WaResponderService();

        $this->assertSame('6281234567890', $service->normalizePhone('081234567890'));
        $this->assertSame('6281234567890', $service->normalizePhone('+62 812-3456-7890'));
        $this->assertSame('6281234567890', $service->normalizePhone('81234567890'));
        $this->assertSame('120363123456789@g.us', $service->normalizePhone('120363123456789@g.us'));
    }

    public function test_sync_contact_creates_new_crm_contact_when_not_found(): void
    {
        config()->set('services.waresponder.base_url', 'https://crm.waresponder.com/api/v1');
        config()->set('services.waresponder.api_key', 'test-key');

        Http::fake([
            'crm.waresponder.com/api/v1/contacts?phone=6281122334455' => Http::response([
                'total' => 0,
                'data' => [],
            ], 200),
            'crm.waresponder.com/api/v1/contacts' => Http::response([
                'data' => ['id' => 'crm_9988'],
            ], 201),
        ]);

        $donor = Donor::create([
            'name' => 'Budi Santoso',
            'phone_whatsapp' => '6281122334455',
            'email' => 'budi@example.com',
        ]);

        $service = new WaResponderService();
        $contactId = $service->syncContact($donor);

        $this->assertSame('crm_9988', $contactId);
        $this->assertSame('crm_9988', $donor->fresh()->wa_crm_contact_id);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://crm.waresponder.com/api/v1/contacts'
                && $request->method() === 'POST'
                && $request->header('X-API-Key')[0] === 'test-key'
                && $request['stage'] === 'donatur'
                && $request['source'] === 'web_laz_cilacap';
        });
    }

    public function test_send_wa_notification_job_has_required_retry_and_backoff_policy(): void
    {
        $job = new SendWaNotificationJob('raw_text', null, '628123456789', 'Tes');

        $this->assertSame(3, $job->tries);
        $this->assertSame([30, 120, 300], $job->backoff);
    }
}
