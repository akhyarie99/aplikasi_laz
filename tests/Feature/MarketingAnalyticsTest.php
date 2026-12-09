<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\PushCampaign;
use App\Models\PwaInstall;
use App\Models\User;
use App\Services\WebPushService;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UserSeeder::class);
    }

    public function test_pwa_install_tracking_creates_and_updates_unique_device(): void
    {
        $this->postJson(route('api.pwa.track-install'), [
            'device_uuid' => 'device-uuid-android-01',
            'platform' => 'Android',
            'browser' => 'Chrome',
            'install_source' => 'appinstalled',
        ])->assertOk();

        $this->assertSame(1, PwaInstall::count());

        // Repeat ping from same device must update last_seen_at without creating duplicate
        $this->postJson(route('api.pwa.track-install'), [
            'device_uuid' => 'device-uuid-android-01',
            'platform' => 'Android',
            'browser' => 'Chrome',
            'install_source' => 'standalone',
        ])->assertOk();

        $this->assertSame(1, PwaInstall::count());
    }

    public function test_push_campaign_delivery_click_and_wa_link_telemetry(): void
    {
        config()->set('services.webpush.public_key', 'test-pub');
        config()->set('services.webpush.private_key', 'test-priv');

        $admin = User::where('role', 'super_admin')->firstOrFail();

        $info = Announcement::create([
            'title' => 'Info Uji Analitik',
            'slug' => 'info-uji-analitik',
            'category' => 'Pengumuman',
            'excerpt' => 'Ringkasan uji analitik.',
            'content' => 'Konten lengkap uji analitik.',
            'is_published' => true,
            'published_at' => now('Asia/Jakarta'),
            'created_by' => $admin->id,
        ]);

        $res = app(WebPushService::class)->sendNotification(
            $info->title,
            $info->excerpt,
            '/info/' . $info->slug,
            'all',
            null,
            $info->id,
            $admin->id
        );

        $campaign = PushCampaign::where('uuid', $res['campaign_uuid'])->firstOrFail();
        $campaign->update(['sent_count' => 10]);

        // Service Worker telemetry pings
        $this->postJson(route('api.push.track-delivered', $campaign->uuid))->assertOk();
        $this->postJson(route('api.push.track-delivered', $campaign->uuid))->assertOk();
        $this->postJson(route('api.push.track-clicked', $campaign->uuid))->assertOk();

        $campaign->refresh();
        $this->assertSame(2, $campaign->delivered_count);
        $this->assertSame(1, $campaign->clicked_count);
        $this->assertSame(20.0, $campaign->deliveryRate());
        $this->assertSame(50.0, $campaign->openRate());

        // Public view & WhatsApp ref tracking
        $this->get(route('public.infos.show', $info->slug))->assertOk();
        $this->get(route('public.infos.show', $info->slug) . '?ref=wa')->assertOk();

        $info->refresh();
        $this->assertSame(2, $info->views_count);
        $this->assertSame(1, $info->wa_clicks_count);
    }

    public function test_marketing_analytics_dashboard_renders_for_pimpinan_and_admin(): void
    {
        $pimpinan = User::where('role', 'pimpinan')->firstOrFail();
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $this->actingAs($pimpinan)->get(route('admin.analytics.marketing'))->assertOk();
        $this->actingAs($admin)->get(route('admin.analytics.marketing'))->assertOk();
    }
}
