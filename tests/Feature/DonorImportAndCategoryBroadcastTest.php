<?php

namespace Tests\Feature;

use App\Jobs\SendDonorBroadcastItemJob;
use App\Jobs\SendWaNotificationJob;
use App\Models\Announcement;
use App\Models\Donor;
use App\Models\DonorBroadcast;
use App\Models\DonorBroadcastRecipient;
use App\Models\DonorCategory;
use App\Models\User;
use App\Services\DonorBroadcastService;
use App\Services\WebPushService;
use Carbon\Carbon;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DonorImportAndCategoryBroadcastTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UserSeeder::class);
    }

    public function test_admin_can_crud_donor_categories_and_filter_donors(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $pimpinan = User::where('role', 'pimpinan')->firstOrFail();

        $this->actingAs($pimpinan)
            ->post(route('admin.donor-categories.store'), ['name' => 'VIP Wakaf'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.donor-categories.store'), [
                'name' => 'Donatur Tetap',
                'color' => 'emerald',
                'description' => 'Donatur bulanan istiqomah',
            ])
            ->assertRedirect();

        $category = DonorCategory::where('name', 'Donatur Tetap')->firstOrFail();

        $donor = Donor::create([
            'name' => 'Budi Santoso',
            'phone_whatsapp' => '6281111000111',
        ]);
        Donor::create([
            'name' => 'Andi Wijaya',
            'phone_whatsapp' => '6282222000222',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.donors.bulk-category'), [
                'donor_ids' => [$donor->id],
                'category_id' => $category->id,
                'action' => 'attach',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.donors.index', ['category_id' => $category->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Donors/Index')
                ->has('donors.data', 1)
                ->where('donors.data.0.name', 'Budi Santoso')
            );

        $this->actingAs($admin)
            ->put(route('admin.donor-categories.update', $category), [
                'name' => 'Muzakki Utama',
                'color' => 'blue',
            ])
            ->assertRedirect();

        $this->assertEquals('Muzakki Utama', $category->fresh()->name);

        $this->actingAs($admin)
            ->delete(route('admin.donor-categories.destroy', $category))
            ->assertRedirect();

        $this->assertDatabaseMissing('donor_categories', ['id' => $category->id]);
    }

    public function test_admin_can_download_excel_export_and_import_template(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        Donor::create([
            'name' => 'Ustadz Umar',
            'phone_whatsapp' => '6281333444555',
            'city' => 'Cilacap',
        ]);

        $exportRes = $this->actingAs($admin)->get(route('admin.donors.export-excel'));
        $exportRes->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportRes->headers->get('content-type')
        );

        $templateRes = $this->actingAs($admin)->get(route('admin.donors.import-template'));
        $templateRes->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $templateRes->headers->get('content-type')
        );
    }

    public function test_admin_can_import_donors_from_xlsx_and_assign_categories(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['Nama Lengkap', 'No. WhatsApp', 'Email', 'Jenis Kelamin (L/P)', 'Kota / Kabupaten', 'Alamat', 'Kategori Kontak (pisahkan koma)'],
            ['Haji Mahmud', '081234500001', 'mahmud@example.com', 'L', 'Cilacap', 'Jl. Gatot Subroto', 'Muzakki Zakat, Pengusaha'],
            ['Ibu Fatimah', '85678900002', 'fatimah@example.com', 'Perempuan', 'Purwokerto', 'Jl. Sudirman', 'Pengajian Ahad'],
            ['Baris Invalid', '123', '', '', '', '', ''],
        ]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'donor_import_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $uploaded = new UploadedFile(
            $tmpPath,
            'donors.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($admin)
            ->post(route('admin.donors.import'), [
                'file' => $uploaded,
                'new_category_name' => 'Import Lembaga A',
            ])
            ->assertRedirect();

        @unlink($tmpPath);

        $mahmud = Donor::where('phone_whatsapp', '6281234500001')->firstOrFail();
        $fatimah = Donor::where('phone_whatsapp', '6285678900002')->firstOrFail();

        $this->assertEquals('L', $mahmud->gender);
        $this->assertEquals('P', $fatimah->gender);
        $this->assertNull(Donor::where('name', 'Baris Invalid')->first());

        $this->assertTrue($mahmud->categories->pluck('name')->contains('Muzakki Zakat'));
        $this->assertTrue($mahmud->categories->pluck('name')->contains('Pengusaha'));
        $this->assertTrue($mahmud->categories->pluck('name')->contains('Import Lembaga A'));
        $this->assertTrue($fatimah->categories->pluck('name')->contains('Pengajian Ahad'));
        $this->assertTrue($fatimah->categories->pluck('name')->contains('Import Lembaga A'));
    }

    public function test_admin_can_broadcast_whatsapp_to_donor_category_and_via_announcement(): void
    {
        Queue::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Jakarta'));

        try {
            $admin = User::where('role', 'super_admin')->firstOrFail();
            $category = DonorCategory::create([
                'name' => 'Kajian Jumat',
                'slug' => 'kajian-jumat',
                'color' => 'blue',
            ]);

            $d1 = Donor::create(['name' => 'Pak Ahmad', 'phone_whatsapp' => '6281111111111']);
            $d2 = Donor::create(['name' => 'Ibu Siti', 'phone_whatsapp' => '6282222222222']);
            Donor::create(['name' => 'Non Kategori', 'phone_whatsapp' => '6283333333333']);

            $category->donors()->attach([$d1->id, $d2->id]);

            $this->mock(WebPushService::class, function ($mock) {
                $mock->shouldReceive('isConfigured')->once()->andReturn(true);
                $mock->shouldReceive('sendNotification')
                    ->once()
                    ->andReturn(['sent' => 4, 'failed' => 0]);
            });

            // Direct category multi-channel broadcast (WhatsApp Safe Mode + Push Web + Spintax)
            $this->actingAs($admin)
                ->post(route('admin.donor-categories.broadcast-wa', $category), [
                    'title' => 'Undangan Kajian Jumat',
                    'message' => '{Assalamu alaikum|Salam berkah} {nama}, mari hadir kajian Jumat pagi.',
                    'channels' => ['whatsapp', 'push'],
                    'push_target_group' => 'donor',
                    'schedule_mode' => 'now',
                    'safe_mode' => true,
                    'min_delay_seconds' => 15,
                    'max_delay_seconds' => 25,
                    'batch_size' => 25,
                    'batch_pause_minutes' => 5,
                    'daily_limit' => 200,
                ])
                ->assertRedirect();

            $broadcast = DonorBroadcast::latest('id')->firstOrFail();
            $this->assertEquals(2, $broadcast->wa_total);
            $this->assertEquals(4, $broadcast->push_sent_count);
            $this->assertTrue($broadcast->safe_mode);

            $recipients = DonorBroadcastRecipient::where('donor_broadcast_id', $broadcast->id)->get();
            $this->assertCount(2, $recipients);
            $this->assertTrue($recipients->contains(fn ($r) => $r->phone_whatsapp === '6281111111111' && str_contains($r->rendered_message, 'Pak Ahmad') && ! str_contains($r->rendered_message, '|')));
            $this->assertTrue($recipients->contains(fn ($r) => $r->phone_whatsapp === '6282222222222' && str_contains($r->rendered_message, 'Ibu Siti') && ! str_contains($r->rendered_message, '|')));
            $this->assertFalse($recipients->contains(fn ($r) => $r->phone_whatsapp === '6283333333333'));

            // First recipient at 10:00:00 should be immediately queued inside active window
            Queue::assertPushed(SendDonorBroadcastItemJob::class);

            // Announcement targeted to donor category
            Queue::fake();
            $this->actingAs($admin)
                ->post(route('admin.infos.store'), [
                    'title' => 'Undangan Wakaf Sumur',
                    'category' => 'Pengumuman',
                    'excerpt' => 'Mari ambil bagian dalam wakaf sumur bor.',
                    'content' => 'Detail program wakaf sumur bor Cilacap.',
                    'is_published' => true,
                    'schedule_mode' => 'now',
                    'broadcast_channels' => ['whatsapp'],
                    'broadcast_donor_category_id' => $category->id,
                ])
                ->assertRedirect();

            $announcement = Announcement::where('title', 'Undangan Wakaf Sumur')->firstOrFail();
            $this->assertEquals($category->id, $announcement->broadcast_donor_category_id);

            Queue::assertPushed(SendWaNotificationJob::class, 2);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_safe_mode_anti_ban_scheduler_respects_daily_cap_active_hours_and_scheduled_execution(): void
    {
        // Verify daily cap & active hours math across multiple days
        $start = Carbon::create(2026, 12, 9, 19, 55, 0, 'Asia/Jakarta');
        $slots = DonorBroadcastService::computeSafeSchedule(
            count: 25,
            startAt: $start,
            minDelay: 20,
            maxDelay: 30,
            batchSize: 10,
            batchPauseMinutes: 5,
            dailyLimit: 10,
            startHour: 7,
            endHour: 20
        );

        $this->assertCount(25, $slots);
        foreach ($slots as $slot) {
            $this->assertGreaterThanOrEqual(7, $slot->hour);
            $this->assertLessThan(20, $slot->hour);
        }

        // First 10 slots can start on 2026-12-09 or spill past 20:00 into next day 07:00;
        // 25 messages with dailyLimit=10 MUST span at least 3 distinct calendar dates
        $distinctDays = collect($slots)->map(fn (Carbon $c) => $c->toDateString())->unique()->count();
        $this->assertGreaterThanOrEqual(3, $distinctDays);

        // Verify scheduled category broadcast + cancellation workflow
        Queue::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 9, 0, 0, 'Asia/Jakarta'));

        try {
            $admin = User::where('role', 'super_admin')->firstOrFail();
            $category = DonorCategory::create([
                'name' => 'VIP Wakaf',
                'slug' => 'vip-wakaf',
                'color' => 'amber',
            ]);
            $donor = Donor::create(['name' => 'Pak Hendra', 'phone_whatsapp' => '6281999111222']);
            $category->donors()->attach($donor->id);

            $this->actingAs($admin)
                ->post(route('admin.donor-categories.broadcast-wa', $category), [
                    'title' => 'Jadwal Besok',
                    'message' => 'Pengingat wakaf besok pagi {nama}.',
                    'channels' => ['whatsapp'],
                    'schedule_mode' => 'once',
                    'scheduled_at' => '2026-12-09T11:00',
                    'safe_mode' => true,
                ])
                ->assertRedirect();

            $scheduled = DonorBroadcast::latest('id')->firstOrFail();
            $this->assertEquals('scheduled', $scheduled->status);
            $this->assertEquals(0, DonorBroadcastRecipient::where('donor_broadcast_id', $scheduled->id)->count());

            // Advance time past scheduled_at and trigger processor
            Carbon::setTestNow(Carbon::create(2026, 12, 9, 11, 1, 0, 'Asia/Jakarta'));
            $this->artisan('app:process-donor-broadcasts')->assertExitCode(0);

            $scheduled->refresh();
            $this->assertEquals('processing', $scheduled->status);
            $this->assertEquals(1, $scheduled->wa_total);
            Queue::assertPushed(SendDonorBroadcastItemJob::class, 1);

            // Cancel workflow
            $this->actingAs($admin)
                ->post(route('admin.donor-broadcasts.cancel', $scheduled))
                ->assertRedirect();

            $this->assertEquals('cancelled', $scheduled->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }
}
