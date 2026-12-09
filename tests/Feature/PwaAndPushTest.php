<?php

namespace Tests\Feature;

use App\Jobs\SendWaNotificationJob;
use App\Jobs\SendWebPushNotificationJob;
use App\Models\Donor;
use App\Models\FundCategory;
use App\Models\Program;
use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\WebPushService;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PwaAndPushTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UserSeeder::class);
    }

    public function test_pwa_manifest_offline_page_sw_and_icons_exist(): void
    {
        Setting::setValue('brand_name', 'LAZ Al Azhar');
        Setting::setValue('brand_subtitle', 'Cilacap');

        $manifest = $this->get('/manifest.webmanifest');
        $manifest->assertOk();
        $this->assertStringContainsString('application/manifest+json', (string) $manifest->headers->get('content-type'));
        $manifest->assertJsonPath('display', 'standalone');
        $manifest->assertJsonPath('short_name', 'LAZ Al Azhar Cilacap');

        $this->get('/offline')->assertOk();

        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
    }

    public function test_guest_and_admin_can_subscribe_and_unsubscribe_web_push(): void
    {
        // Guest donor subscription
        $this->postJson(route('push.subscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/donor-endpoint-1',
            'keys' => [
                'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7Dk=',
                'auth' => 'tBHItJI5svbpez7KI4CCXg==',
            ],
        ])->assertOk()->assertJson(['status' => 'subscribed']);

        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/donor-endpoint-1',
            'role_group' => 'donor',
            'user_id' => null,
        ]);

        // Admin subscription
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $this->actingAs($admin)->postJson(route('push.subscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/admin-endpoint-1',
            'keys' => [
                'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7Dk=',
                'auth' => 'tBHItJI5svbpez7KI4CCXg==',
            ],
        ])->assertOk();

        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/admin-endpoint-1',
            'role_group' => 'admin',
            'user_id' => $admin->id,
        ]);

        // Unsubscribe
        $this->postJson(route('push.unsubscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/donor-endpoint-1',
        ])->assertOk()->assertJson(['status' => 'unsubscribed']);

        $this->assertSame(1, PushSubscription::count());
    }

    public function test_push_broadcast_route_enforces_rbac_and_handles_empty_subscribers(): void
    {
        $pimpinan = User::where('role', 'pimpinan')->firstOrFail();
        $admin = User::where('role', 'admin_keuangan')->firstOrFail();

        $this->actingAs($pimpinan)->post(route('admin.settings.push.broadcast'), [
            'title' => 'Tes',
            'body' => 'Body',
            'target_group' => 'all',
        ])->assertStatus(403);

        config()->set('services.webpush.public_key', 'test-pub');
        config()->set('services.webpush.private_key', 'test-priv');
        $this->assertTrue(app(WebPushService::class)->isConfigured());

        $this->actingAs($admin)->post(route('admin.settings.push.broadcast'), [
            'title' => 'Tes Broadcast',
            'body' => 'Pesan uji coba push notifikasi',
            'url' => '/program',
            'target_group' => 'all',
        ])->assertRedirect();
    }

    public function test_donor_push_subscription_binds_and_receives_receipt_push_on_payment_and_resend(): void
    {
        config()->set('services.webpush.public_key', 'test-pub');
        config()->set('services.webpush.private_key', 'test-priv');
        config()->set('services.midtrans.server_key', 'midtrans-secret-key');

        $donor = Donor::create([
            'name' => 'Haji Fulan',
            'phone_whatsapp' => '628111222333',
        ]);

        $endpoint = 'https://fcm.googleapis.com/fcm/send/donor-receipt-ep-1';

        // Subscribe first without donor session, then bind donor via session
        $this->postJson(route('push.subscribe'), [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7Dk=',
                'auth' => 'tBHItJI5svbpez7KI4CCXg==',
            ],
        ])->assertOk()->assertJson(['status' => 'subscribed', 'donor_id' => null]);

        $this->withSession(['donor_id' => $donor->id])
            ->postJson(route('push.bind-donor'), ['endpoint' => $endpoint])
            ->assertOk()
            ->assertJson(['status' => 'bound', 'donor_id' => $donor->id]);

        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => $endpoint,
            'donor_id' => $donor->id,
        ]);

        $cat = FundCategory::create(['name' => 'Infaq', 'code' => 'INF']);
        $program = Program::create([
            'category_id' => $cat->id,
            'code' => 'PRG-TEST',
            'title' => 'Air Minum Santri',
            'slug' => 'air-minum-santri',
            'description' => 'Program air minum santri',
            'status' => 'active',
            'target_amount' => 10000000,
        ]);

        $tx = Transaction::create([
            'invoice_number' => 'LAZ-20261209-PUSH',
            'donor_id' => $donor->id,
            'gross_amount' => 150000,
            'admin_fee' => 0,
            'net_amount' => 150000,
            'payment_type' => 'qris',
            'payment_channel' => 'qris',
            'status' => 'pending',
        ]);
        TransactionItem::create([
            'transaction_id' => $tx->id,
            'program_id' => $program->id,
            'amount' => 150000,
        ]);

        Queue::fake();

        $signature = hash('sha512', $tx->invoice_number . '200150000.00midtrans-secret-key');
        $this->postJson(route('api.webhooks.midtrans'), [
            'order_id' => $tx->invoice_number,
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $signature,
        ])->assertOk();

        Queue::assertPushed(SendWaNotificationJob::class);

        // Both Admin alert push AND Donor E-Kwitansi push are dispatched
        Queue::assertPushed(SendWebPushNotificationJob::class, function (SendWebPushNotificationJob $job) use ($tx, $donor) {
            return $job->donorId === $donor->id
                && $job->recordCampaign === false
                && str_contains($job->title, $tx->invoice_number)
                && str_contains($job->url, '/kw/' . $tx->invoice_number . '/');
        });
        Queue::assertPushed(SendWebPushNotificationJob::class, function (SendWebPushNotificationJob $job) {
            return $job->roleGroup === 'admin' && $job->donorId === null;
        });

        // Verify manual resend also dispatches donor E-Kwitansi push alongside WA
        Http::fake([
            'crm.waresponder.com/*' => Http::response(['status' => 'sent'], 200),
        ]);
        $admin = User::where('role', 'super_admin')->firstOrFail();

        Queue::fake();
        $this->actingAs($admin)
            ->post(route('admin.transactions.resend-receipt', $tx))
            ->assertRedirect()
            ->assertSessionHas('success');

        Queue::assertPushed(SendWebPushNotificationJob::class, function (SendWebPushNotificationJob $job) use ($tx, $donor) {
            return $job->donorId === $donor->id
                && str_contains($job->url, '/kw/' . $tx->invoice_number . '/');
        });
    }
}
