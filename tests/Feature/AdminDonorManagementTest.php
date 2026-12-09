<?php

namespace Tests\Feature;

use App\Models\Donor;
use App\Models\Program;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Database\Seeders\FundCategorySeeder;
use Database\Seeders\ProgramSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDonorManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, FundCategorySeeder::class, ProgramSeeder::class]);
    }

    public function test_guest_cannot_access_admin_donors(): void
    {
        $this->get(route('admin.donors.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_list_filter_view_history_edit_and_export_donors(): void
    {
        Storage::fake('public');

        $program = Program::where('status', 'active')->firstOrFail();

        $donorA = Donor::create([
            'name' => 'Budi Santoso',
            'phone_whatsapp' => '628111222333',
            'email' => 'budi@example.com',
            'gender' => 'L',
            'city' => 'Cilacap',
            'address' => 'Jl. Jenderal Sudirman No. 5',
        ]);

        $donorB = Donor::create([
            'name' => 'Aisyah Putri',
            'phone_whatsapp' => '628444555666',
            'email' => null,
            'gender' => 'P',
            'city' => 'Banyumas',
            'address' => null,
        ]);

        $tx = Transaction::create([
            'invoice_number' => 'LAZ-DONOR-001',
            'donor_id' => $donorA->id,
            'gross_amount' => 500000,
            'admin_fee' => 0,
            'net_amount' => 500000,
            'payment_type' => 'qris',
            'payment_channel' => 'qris',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        TransactionItem::create([
            'transaction_id' => $tx->id,
            'program_id' => $program->id,
            'amount' => 500000,
        ]);

        $admin = User::where('role', 'super_admin')->firstOrFail();

        // List & search filter
        $this->actingAs($admin)
            ->get(route('admin.donors.index', ['gender' => 'L', 'city' => 'Cilacap', 'search' => 'Budi']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Donors/Index')
                ->where('summary.total_donors', 2)
                ->where('summary.active_donors', 1)
                ->where('summary.with_email', 1)
                ->has('donors.data', 1)
                ->where('donors.data.0.name', 'Budi Santoso')
                ->where('donors.data.0.total_donated', 500000)
                ->where('donors.data.0.paid_count', 1)
            );

        // View detail & transaction history JSON
        $this->actingAs($admin)
            ->getJson(route('admin.donors.show', $donorA))
            ->assertOk()
            ->assertJsonPath('donor.name', 'Budi Santoso')
            ->assertJsonCount(1, 'transactions')
            ->assertJsonPath('transactions.0.invoice_number', 'LAZ-DONOR-001');

        // Edit donor profile with avatar upload & phone normalization
        $avatar = UploadedFile::fake()->image('budi.jpg', 120, 120);
        $this->actingAs($admin)
            ->post(route('admin.donors.update', $donorB), [
                'name' => 'Aisyah Putri Rahma',
                'phone_whatsapp' => '08444555666',
                'email' => 'aisyah@example.com',
                'gender' => 'P',
                'city' => 'Purwokerto',
                'address' => 'Jl. Overste Isdiman No. 8',
                'avatar' => $avatar,
            ])
            ->assertRedirect();

        $updatedB = $donorB->fresh();
        $this->assertSame('Aisyah Putri Rahma', $updatedB->name);
        $this->assertSame('628444555666', $updatedB->phone_whatsapp);
        $this->assertSame('aisyah@example.com', $updatedB->email);
        $this->assertSame('Purwokerto', $updatedB->city);
        $this->assertNotNull($updatedB->avatar_path);
        Storage::disk('public')->assertExists($updatedB->avatar_path);

        // Test donation_status & profile_status dynamic filters
        $this->actingAs($admin)
            ->get(route('admin.donors.index', [
                'donation_status' => 'paid',
                'profile_status' => 'complete',
                'per_page' => 10,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.donation_status', 'paid')
                ->where('filters.profile_status', 'complete')
                ->where('filters.per_page', 10)
                ->has('donors.data', 1)
                ->where('donors.data.0.name', 'Budi Santoso')
            );

        // Export CSV with gender filter
        $csvResponse = $this->actingAs($admin)
            ->get(route('admin.donors.export', ['gender' => 'L']))
            ->assertOk();

        $content = $csvResponse->streamedContent();
        $this->assertStringContainsString('Budi Santoso', $content);
        $this->assertStringNotContainsString('Aisyah Putri Rahma', $content);
    }

    public function test_pagination_splits_pages_and_respects_per_page(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();

        for ($i = 1; $i <= 12; $i++) {
            Donor::create([
                'name' => sprintf('Donatur %02d', $i),
                'phone_whatsapp' => '628199000' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.donors.index', ['per_page' => 10, 'page' => 2]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('donors.per_page', 10)
                ->where('donors.current_page', 2)
                ->where('donors.total', 12)
                ->has('donors.data', 2)
            );
    }

    public function test_pimpinan_has_read_only_access_to_admin_donors(): void
    {
        $pimpinan = User::where('role', 'pimpinan')->firstOrFail();
        $donor = Donor::create([
            'name' => 'Test Donor',
            'phone_whatsapp' => '628123450000',
        ]);

        $this->actingAs($pimpinan)
            ->get(route('admin.donors.index'))
            ->assertOk();

        $this->actingAs($pimpinan)
            ->post(route('admin.donors.update', $donor), [
                'name' => 'Changed',
                'phone_whatsapp' => '628123450000',
            ])
            ->assertForbidden();
    }
}
