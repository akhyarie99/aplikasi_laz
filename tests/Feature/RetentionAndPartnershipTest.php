<?php

namespace Tests\Feature;

use App\Models\Donor;
use App\Models\Partner;
use App\Models\Program;
use App\Models\PushCampaign;
use App\Models\PushSubscription;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\WebPushService;
use Database\Seeders\FundCategorySeeder;
use Database\Seeders\ProgramSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RetentionAndPartnershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, FundCategorySeeder::class, ProgramSeeder::class]);
    }

    public function test_zakat_calculator_page_loads_with_active_programs(): void
    {
        $this->get(route('public.zakat'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/ZakatCalculator')
                ->has('programs')
            );
    }

    public function test_aamiin_prayer_api_increments_counter(): void
    {
        $program = Program::where('status', 'active')->firstOrFail();
        $donor = Donor::create([
            'name' => 'Hamba Allah',
            'phone_whatsapp' => '6281111222333',
        ]);
        $tx = Transaction::create([
            'invoice_number' => 'INV-AAMIIN-01',
            'donor_id' => $donor->id,
            'gross_amount' => 100000,
            'admin_fee' => 0,
            'net_amount' => 100000,
            'payment_type' => 'qris',
            'payment_channel' => 'qris',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $item = TransactionItem::create([
            'transaction_id' => $tx->id,
            'program_id' => $program->id,
            'amount' => 100000,
            'prayer_message' => 'Semoga Allah berkahi keluarga kami',
        ]);

        $this->postJson(route('api.prayers.aamiin', $item))
            ->assertOk()
            ->assertJson(['aamiin_count' => 1]);

        $this->postJson(route('api.prayers.aamiin', $item))
            ->assertOk()
            ->assertJson(['aamiin_count' => 2]);

        $this->assertEquals(2, $item->fresh()->aamiin_count);
    }

    public function test_authenticated_donor_can_save_monthly_goal_and_personal_reminders(): void
    {
        $donor = Donor::create([
            'name' => 'Donatur Istiqomah',
            'phone_whatsapp' => '6281555666777',
        ]);

        $sub = PushSubscription::create([
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/goal-test-1',
            'public_key' => 'test-public-key',
            'auth_token' => 'test-auth',
            'role_group' => 'public',
        ]);

        $this->withSession(['donor_id' => $donor->id])
            ->post(route('donor.goal-reminders.update'), [
                'monthly_donation_target' => 500000,
                'reminder_sedekah_subuh' => true,
                'reminder_sedekah_friday' => true,
                'endpoint' => $sub->endpoint,
            ])
            ->assertRedirect();

        $donor->refresh();
        $sub->refresh();

        $this->assertEquals(500000, $donor->monthly_donation_target);
        $this->assertTrue($donor->reminder_sedekah_subuh);
        $this->assertTrue($donor->reminder_sedekah_friday);
        $this->assertTrue($sub->notify_sedekah_subuh);
        $this->assertTrue($sub->notify_friday_kahfi);
    }

    public function test_public_kemitraan_shows_active_partners_accepts_submission_and_tracks_wa_clicks(): void
    {
        Storage::fake('public');

        $activeFeatured = Partner::create([
            'business_name' => 'Katering Berkah Cilacap',
            'slug' => 'katering-berkah-123',
            'owner_name' => 'Ustadz Hasan',
            'phone_whatsapp' => '6281222333444',
            'category' => 'kuliner',
            'city' => 'Cilacap',
            'promo_badge' => 'Diskon 15% Donatur',
            'description' => 'Catering harian dan aqiqah.',
            'status' => 'active',
            'is_featured' => true,
        ]);

        $pendingPartner = Partner::create([
            'business_name' => 'Bengkel Menunggu Approval',
            'slug' => 'bengkel-pending-999',
            'owner_name' => 'Budi',
            'phone_whatsapp' => '6281999888777',
            'category' => 'jasa',
            'promo_badge' => 'Gratis Cek Oli',
            'description' => 'Belum di-approve admin.',
            'status' => 'pending',
        ]);

        $this->get(route('public.partners'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Kemitraan')
                ->has('partners', 1)
                ->where('partners.0.business_name', 'Katering Berkah Cilacap')
            );

        $this->get(route('public.partners.show', $activeFeatured->slug))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/KemitraanDetail')
                ->where('partner.business_name', 'Katering Berkah Cilacap')
            );

        $this->get(route('public.partners.show', $pendingPartner->slug))
            ->assertNotFound();

        $this->postJson(route('api.partners.click-wa', $activeFeatured))
            ->assertOk()
            ->assertJson(['wa_clicks_count' => 1]);

        $this->assertEquals(1, $activeFeatured->fresh()->wa_clicks_count);

        $this->post(route('public.partners.apply'), [
            'business_name' => 'Toko Herbal Syifa',
            'owner_name' => 'Ibu Aminah',
            'phone_whatsapp' => '081345678901',
            'category' => 'kesehatan',
            'city' => 'Cilacap',
            'promo_badge' => 'Potongan 10% Produk Madu',
            'description' => 'Menjual madu murni dan habbatussauda.',
            'image' => UploadedFile::fake()->image('herbal.jpg', 400, 400),
        ])->assertRedirect();

        $created = Partner::where('business_name', 'Toko Herbal Syifa')->firstOrFail();
        $this->assertEquals('pending', $created->status);
        $this->assertEquals('6281345678901', $created->phone_whatsapp);
        Storage::disk('public')->assertExists($created->image_path);
    }

    public function test_admin_can_curate_approve_reject_and_push_partner_promo(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $pending = Partner::create([
            'business_name' => 'Laundry Amanah',
            'slug' => 'laundry-amanah-1',
            'owner_name' => 'Pak Joko',
            'phone_whatsapp' => '6281777888999',
            'category' => 'jasa',
            'promo_badge' => 'Diskon 20% Kilat',
            'description' => 'Laundry syariah bersih wangi.',
            'status' => 'pending',
        ]);

        $this->get(route('admin.partners.index'))->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->get(route('admin.partners.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Partners/Index')
                ->where('stats.pending', 1)
            );

        $this->actingAs($admin)
            ->post(route('admin.partners.approve', $pending))
            ->assertRedirect();

        $this->assertEquals('active', $pending->fresh()->status);

        $this->mock(WebPushService::class, function ($mock) use ($pending) {
            $mock->shouldReceive('isConfigured')->once()->andReturn(true);
            $mock->shouldReceive('sendNotification')
                ->once()
                ->withArgs(function ($title, $body, $url) use ($pending) {
                    return $url === "/kemitraan/{$pending->slug}";
                })
                ->andReturn(['sent' => 3, 'failed' => 0]);
        });

        $this->actingAs($admin)
            ->post(route('admin.partners.broadcast-push', $pending))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.partners.reject', $pending))
            ->assertRedirect();

        $this->assertEquals('rejected', $pending->fresh()->status);
    }

    public function test_retention_reminders_command_runs_and_records_campaigns(): void
    {
        $this->mock(WebPushService::class, function ($mock) {
            $mock->shouldReceive('sendNotification')
                ->times(3)
                ->andReturnUsing(function ($title, $body, $url, $roleGroup, $imageUrl, $announcementId, $createdBy, $recordCampaign, $subscriptionFilter, $targetGroupLabel) {
                    PushCampaign::create([
                        'uuid' => (string) \Illuminate\Support\Str::uuid(),
                        'title' => $title,
                        'body' => $body,
                        'target_url' => $url,
                        'target_group' => $targetGroupLabel ?? 'all',
                        'sent_count' => 1,
                        'failed_count' => 0,
                    ]);

                    return ['sent' => 1, 'failed' => 0];
                });
        });

        $this->artisan('app:send-retention-reminders', ['type' => 'sedekah_subuh'])->assertExitCode(0);
        $this->artisan('app:send-retention-reminders', ['type' => 'friday_kahfi'])->assertExitCode(0);
        $this->artisan('app:send-retention-reminders', ['type' => 'fasting_sunnah'])->assertExitCode(0);

        $this->assertDatabaseHas('push_campaigns', ['target_group' => 'sedekah_subuh']);
        $this->assertDatabaseHas('push_campaigns', ['target_group' => 'friday_kahfi']);
        $this->assertDatabaseHas('push_campaigns', ['target_group' => 'fasting_sunnah']);
    }
}
