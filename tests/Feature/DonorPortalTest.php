<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Donor;
use App\Models\DonorBroadcast;
use App\Models\DonorBroadcastRecipient;
use App\Models\DonorCategory;
use App\Models\Program;
use App\Models\PushCampaign;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Database\Seeders\FundCategorySeeder;
use Database\Seeders\ProgramSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DonorPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([FundCategorySeeder::class, ProgramSeeder::class]);
        Cache::flush();
    }

    public function test_first_time_donor_checkout_auto_creates_account_and_binds_session(): void
    {
        Queue::fake();

        Http::fake([
            '*v2/charge*' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'mid-auto-donor-1',
                'actions' => [
                    ['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/qr-auto.png'],
                ],
            ], 200),
        ]);

        $program = Program::where('status', 'active')->firstOrFail();

        $this->post(route('donations.store'), [
            'program_id' => $program->id,
            'amount' => 100000,
            'donor_name' => 'Ahmad Muzakki',
            'phone_whatsapp' => '081234567899',
            'email' => 'ahmad@example.com',
            'payment_method' => 'qris',
            'payment_channel' => 'qris',
        ])->assertRedirect();

        $donor = Donor::where('phone_whatsapp', '6281234567899')->firstOrFail();
        $this->assertEquals('Ahmad Muzakki', $donor->name);

        // Session is already bound -> visiting /donatur shows full history immediately
        $this->get(route('donor.portal'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/DonorPortal')
                ->where('donor.name', 'Ahmad Muzakki')
                ->has('transactions', 1)
            );
    }

    public function test_donor_can_login_with_whatsapp_otp_update_profile_and_logout(): void
    {
        Http::fake([
            '*/messages/send' => Http::response(['status' => 'sent'], 200),
        ]);

        $program = Program::where('status', 'active')->firstOrFail();
        $donor = Donor::create([
            'name' => 'Siti Aminah',
            'phone_whatsapp' => '6281299988877',
            'email' => 'siti@example.com',
        ]);

        $tx = Transaction::create([
            'invoice_number' => 'INV-TEST-001',
            'donor_id' => $donor->id,
            'gross_amount' => 250000,
            'admin_fee' => 0,
            'net_amount' => 250000,
            'payment_type' => 'qris',
            'payment_channel' => 'qris',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        TransactionItem::create([
            'transaction_id' => $tx->id,
            'program_id' => $program->id,
            'amount' => 250000,
            'prayer_message' => 'Semoga berkah',
        ]);

        // Unauthenticated shows login screen
        $this->get(route('donor.portal'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/DonorPortal')
                ->where('donor', null)
            );

        // Request OTP
        $this->post(route('donor.otp.request'), [
            'phone_whatsapp' => '081299988877',
        ])->assertRedirect();

        $otp = Cache::get('donor_otp_6281299988877');
        $this->assertNotNull($otp);
        $this->assertEquals(6, strlen($otp));

        // Wrong OTP rejected
        $this->post(route('donor.otp.verify'), [
            'phone_whatsapp' => '081299988877',
            'otp' => '000000',
        ])->assertSessionHasErrors('otp');

        // Correct OTP logs donor in
        $this->post(route('donor.otp.verify'), [
            'phone_whatsapp' => '081299988877',
            'otp' => $otp,
        ])->assertRedirect(route('donor.portal'));

        // Portal shows paid stats & transaction
        $this->get(route('donor.portal'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/DonorPortal')
                ->where('donor.name', 'Siti Aminah')
                ->where('stats.total_paid', 250000)
                ->where('stats.paid_count', 1)
                ->has('transactions', 1)
            );

        // Update profile with extended fields & avatar upload
        Storage::fake('public');
        $avatarFile = UploadedFile::fake()->image('donor-avatar.png', 150, 150);

        $this->post(route('donor.profile.update'), [
            'name' => 'Hj. Siti Aminah',
            'email' => 'hj.siti@example.com',
            'gender' => 'P',
            'city' => 'Cilacap',
            'address' => 'Jl. Ahmad Yani No. 12, Cilacap Tengah',
            'avatar' => $avatarFile,
        ])->assertRedirect();

        $fresh = $donor->fresh();
        $this->assertSame('Hj. Siti Aminah', $fresh->name);
        $this->assertSame('hj.siti@example.com', $fresh->email);
        $this->assertSame('P', $fresh->gender);
        $this->assertSame('Cilacap', $fresh->city);
        $this->assertSame('Jl. Ahmad Yani No. 12, Cilacap Tengah', $fresh->address);
        $this->assertNotNull($fresh->avatar_path);
        Storage::disk('public')->assertExists($fresh->avatar_path);

        $oldPath = $fresh->avatar_path;

        // Remove avatar
        $this->post(route('donor.profile.update'), [
            'name' => 'Hj. Siti Aminah',
            'email' => 'hj.siti@example.com',
            'gender' => 'P',
            'city' => 'Cilacap',
            'address' => 'Jl. Ahmad Yani No. 12, Cilacap Tengah',
            'remove_avatar' => true,
        ])->assertRedirect();

        $this->assertNull($donor->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($oldPath);

        // Logout
        $this->post(route('donor.logout'))->assertRedirect(route('donor.portal'));
        $this->assertNull(session('donor_id'));
    }

    public function test_donor_notification_inbox_shows_public_and_category_items_while_hiding_admin_alerts(): void
    {
        $this->seed(UserSeeder::class);
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $donorA = Donor::create([
            'name' => 'Donatur A',
            'phone_whatsapp' => '628111000111',
        ]);
        $donorB = Donor::create([
            'name' => 'Donatur B',
            'phone_whatsapp' => '628111000222',
        ]);

        // 1. Public announcement (published without push)
        Announcement::create([
            'title' => 'Penyaluran Sembako Desember',
            'slug' => 'penyaluran-sembako-desember',
            'category' => 'Laporan',
            'excerpt' => 'Ringkasan penyaluran sembako Desember.',
            'content' => 'Alhamdulillah 200 paket telah disalurkan.',
            'is_published' => true,
            'published_at' => now()->subHours(3),
            'created_by' => $admin->id,
        ]);

        // 2. Public Push Campaign
        PushCampaign::create([
            'uuid' => 'uuid-public-1',
            'title' => 'Promo Kemitraan Berkah',
            'body' => 'Diskon 15% untuk sahabat dermawan.',
            'target_url' => '/kemitraan',
            'target_group' => 'donor',
            'sent_count' => 10,
            'sent_at' => now()->subHours(2),
            'created_by' => $admin->id,
        ]);

        // 3. Admin-only internal push alert (must NEVER appear in public/donor inbox)
        PushCampaign::create([
            'uuid' => 'uuid-admin-only',
            'title' => 'Donasi Online Masuk!',
            'body' => 'Nominal Rp 5.000.000 masuk ke admin.',
            'target_url' => '/admin/transactions',
            'target_group' => 'admin',
            'sent_count' => 2,
            'sent_at' => now()->subHour(),
        ]);

        // 4. Personal/Category broadcast sent exclusively to Donor A
        $cat = DonorCategory::create(['name' => 'Donatur Rutin', 'slug' => 'donatur-rutin']);
        $broadcast = DonorBroadcast::create([
            'donor_category_id' => $cat->id,
            'title' => 'Undangan Santunan Khusus Donatur Rutin',
            'message' => 'Assalamu alaikum {nama}, hadirilah majelis doa.',
            'target_url' => '/info',
            'channels' => ['whatsapp'],
            'status' => 'completed',
            'wa_total' => 1,
            'wa_sent_count' => 1,
            'created_by' => $admin->id,
        ]);
        DonorBroadcastRecipient::create([
            'donor_broadcast_id' => $broadcast->id,
            'donor_id' => $donorA->id,
            'donor_name' => $donorA->name,
            'phone_whatsapp' => $donorA->phone_whatsapp,
            'rendered_message' => 'Assalamu alaikum Donatur A, hadirilah majelis doa.',
            'status' => 'sent',
            'sent_at' => now()->subMinutes(10),
        ]);

        // Guest sees public items only, NO admin alerts and NO Donor A's private category message
        $guestRes = $this->getJson(route('notifications.inbox'))->assertOk();
        $guestTitles = collect($guestRes->json('items'))->pluck('title')->all();
        $this->assertContains('Penyaluran Sembako Desember', $guestTitles);
        $this->assertContains('Promo Kemitraan Berkah', $guestTitles);
        $this->assertNotContains('Donasi Online Masuk!', $guestTitles);
        $this->assertNotContains('Undangan Santunan Khusus Donatur Rutin', $guestTitles);

        // Donor B also does NOT see Donor A's personal category broadcast
        $donorBRes = $this->withSession(['donor_id' => $donorB->id])
            ->getJson(route('notifications.inbox'))
            ->assertOk();
        $this->assertNotContains('Undangan Santunan Khusus Donatur Rutin', collect($donorBRes->json('items'))->pluck('title')->all());

        // Donor A sees public items + their own category broadcast, and /donatur?tab=notifikasi renders it
        $this->withSession(['donor_id' => $donorA->id])
            ->getJson(route('notifications.inbox'))
            ->assertOk()
            ->assertJsonFragment(['title' => 'Undangan Santunan Khusus Donatur Rutin'])
            ->assertJsonMissing(['title' => 'Donasi Online Masuk!']);

        $this->withSession(['donor_id' => $donorA->id])
            ->get(route('donor.portal', ['tab' => 'notifikasi']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/DonorPortal')
                ->where('initialTab', 'notifikasi')
                ->has('notifications', 3)
            );
    }
}
