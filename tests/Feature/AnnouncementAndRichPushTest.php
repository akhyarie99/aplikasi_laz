<?php

namespace Tests\Feature;

use App\Jobs\SendWaNotificationJob;
use App\Jobs\SendWebPushNotificationJob;
use App\Models\Announcement;
use App\Models\User;
use App\Services\AnnouncementBroadcastService;
use Carbon\Carbon;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnouncementAndRichPushTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UserSeeder::class);
    }

    public function test_admin_can_create_info_with_image_and_auto_dispatch_rich_push(): void
    {
        Queue::fake();
        Storage::fake('public');

        $admin = User::where('role', 'admin_program')->firstOrFail();
        $banner = UploadedFile::fake()->create('kabar-bencana.jpg', 150, 'image/jpeg');

        $this->actingAs($admin)->post(route('admin.infos.store'), [
            'title' => 'Penyaluran Logistik Banjir Kroya',
            'category' => 'Darurat Bencana',
            'excerpt' => 'Tim LAZ Al Azhar Cilacap menyalurkan 100 paket sembako.',
            'content' => 'Artikel lengkap mengenai penyaluran logistik darurat banjir di Kecamatan Kroya.',
            'cta_label' => 'Donasi Tanggap Bencana',
            'cta_url' => '/program/tanggap-bencana-alam',
            'is_published' => true,
            'send_push' => true,
            'target_group' => 'donor',
            'image' => $banner,
        ])->assertRedirect();

        $info = Announcement::firstOrFail();
        $this->assertSame('penyaluran-logistik-banjir-kroya', $info->slug);
        $this->assertNotNull($info->image_path);
        $this->assertNotNull($info->last_pushed_at);
        Storage::disk('public')->assertExists($info->image_path);

        Queue::assertPushed(SendWebPushNotificationJob::class, function (SendWebPushNotificationJob $job) use ($info) {
            return $job->title === $info->title
                && $job->body === $info->excerpt
                && $job->roleGroup === 'donor'
                && $job->imageUrl === $info->image_url
                && str_contains($job->url, '/info/' . $info->slug);
        });

        // Public Info list & detail render 200
        $this->get(route('public.infos.index'))->assertOk();
        $this->get(route('public.infos.show', $info->slug))->assertOk();
    }

    public function test_draft_info_returns_404_on_public_page(): void
    {
        $admin = User::where('role', 'admin_program')->firstOrFail();

        $draft = Announcement::create([
            'title' => 'Info Masih Draft',
            'slug' => 'info-masih-draft',
            'category' => 'Pengumuman',
            'excerpt' => 'Ringkasan draft.',
            'content' => 'Konten draft.',
            'is_published' => false,
            'created_by' => $admin->id,
        ]);

        $this->get(route('public.infos.show', $draft->slug))->assertStatus(404);
    }

    public function test_broadcast_push_supports_uploaded_banner_image(): void
    {
        Storage::fake('public');
        $admin = User::where('role', 'admin_keuangan')->firstOrFail();

        config()->set('services.webpush.public_key', 'test-pub');
        config()->set('services.webpush.private_key', 'test-priv');

        $banner = UploadedFile::fake()->create('promo-ramadan.png', 120, 'image/png');

        $this->actingAs($admin)->post(route('admin.settings.push.broadcast'), [
            'title' => 'Program Ramadan Tiba',
            'body' => 'Yuk berwakaf dan bersedekah di bulan berkah.',
            'url' => '/program',
            'target_group' => 'all',
            'image' => $banner,
        ])->assertRedirect();

        $files = Storage::disk('public')->files('push-broadcasts');
        $this->assertCount(1, $files);
    }

    public function test_recurring_friday_and_one_time_scheduled_broadcasts_execute_accurately(): void
    {
        Queue::fake();

        $admin = User::where('role', 'admin_program')->firstOrFail();

        // Thursday 2026-12-10 06:30 WIB (dayOfWeek = 4)
        $thursday = Carbon::create(2026, 12, 10, 6, 30, 0, 'Asia/Jakarta');
        Carbon::setTestNow($thursday);

        $fridayInfo = Announcement::create([
            'title' => 'Jumat Berkah Al-Kahfi & Sedekah',
            'slug' => 'jumat-berkah-al-kahfi',
            'category' => 'Kajian',
            'excerpt' => 'Mari baca Al-Kahfi dan sedekah hari Jumat.',
            'content' => 'Konten lengkap Jumat Berkah.',
            'is_published' => true,
            'schedule_mode' => 'recurring',
            'recurrence_type' => 'weekly',
            'recurrence_day' => 5, // Friday
            'recurrence_time' => '06:30',
            'broadcast_channels' => ['push', 'whatsapp'],
            'broadcast_target_group' => 'donor',
            'is_schedule_active' => true,
            'published_at' => $thursday,
            'created_by' => $admin->id,
        ]);

        // One-time scheduled for Friday 07:00 WIB
        $onceInfo = Announcement::create([
            'title' => 'Pengumuman Sekali Kirim',
            'slug' => 'pengumuman-sekali-kirim',
            'category' => 'Pengumuman',
            'excerpt' => 'Pengumuman khusus.',
            'content' => 'Isi pengumuman.',
            'is_published' => true,
            'schedule_mode' => 'once',
            'scheduled_at' => Carbon::create(2026, 12, 11, 7, 0, 0, 'Asia/Jakarta'),
            'broadcast_channels' => ['push'],
            'broadcast_target_group' => 'all',
            'is_schedule_active' => true,
            'published_at' => $thursday,
            'created_by' => $admin->id,
        ]);

        config()->set('services.waresponder.report_group_jid', '120363999@g.us');

        $service = app(AnnouncementBroadcastService::class);

        // On Thursday: neither should run
        $this->assertSame(0, $service->processDue($thursday));

        // On Friday 06:30 WIB: Friday recurring runs, one-time (07:00) waits
        $friday0630 = Carbon::create(2026, 12, 11, 6, 30, 0, 'Asia/Jakarta');
        Carbon::setTestNow($friday0630);
        $this->assertSame(1, $service->processDue($friday0630));

        Queue::assertPushed(SendWebPushNotificationJob::class, 1);
        Queue::assertPushed(SendWaNotificationJob::class, 1);

        // Running again on same Friday 06:31 must NOT double-send
        $this->assertSame(0, $service->processDue($friday0630->copy()->addMinute()));

        // On Friday 07:00 WIB: one-time runs and auto-disables schedule
        $friday0700 = Carbon::create(2026, 12, 11, 7, 0, 0, 'Asia/Jakarta');
        $this->assertSame(1, $service->processDue($friday0700));
        $this->assertFalse($onceInfo->fresh()->is_schedule_active);

        // Next Friday 06:30 WIB (2026-12-18): Friday recurring runs again!
        $nextFriday = Carbon::create(2026, 12, 18, 6, 30, 0, 'Asia/Jakarta');
        $this->assertSame(1, $service->processDue($nextFriday));

        Carbon::setTestNow();
    }
}
