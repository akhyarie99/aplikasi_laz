<?php

namespace Tests\Feature;

use App\Models\Disbursement;
use App\Models\Donor;
use App\Models\Program;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\FundCategorySeeder;
use Database\Seeders\ProgramSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReportAndAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, FundCategorySeeder::class, ProgramSeeder::class]);
    }

    public function test_report_service_separates_programs_and_calculates_accurate_grand_total(): void
    {
        $donor1 = Donor::create(['name' => 'Donatur A', 'phone_whatsapp' => '628111111111']);
        $donor2 = Donor::create(['name' => 'Donatur B', 'phone_whatsapp' => '628222222222']);

        $yatim = Program::where('code', 'PRG-YTM')->firstOrFail();
        $air = Program::where('code', 'PRG-AIR')->firstOrFail();

        // Online QRIS donation to Yatim: Gross 100,000, MDR 700, Net 99,300
        $tx1 = Transaction::create([
            'invoice_number' => 'LAZ-20261204-0001',
            'donor_id' => $donor1->id,
            'gross_amount' => 100000,
            'admin_fee' => 700,
            'net_amount' => 99300,
            'payment_type' => 'qris',
            'payment_channel' => 'qris',
            'status' => 'paid',
            'paid_at' => now('Asia/Jakarta'),
        ]);
        TransactionItem::create([
            'transaction_id' => $tx1->id,
            'program_id' => $yatim->id,
            'amount' => 100000,
        ]);

        // Offline donation to Air Bersih: Gross 500,000, MDR 0, Net 500,000
        $tx2 = Transaction::create([
            'invoice_number' => 'LAZ-20261204-0002',
            'donor_id' => $donor2->id,
            'gross_amount' => 500000,
            'admin_fee' => 0,
            'net_amount' => 500000,
            'payment_type' => 'offline',
            'payment_channel' => 'tunai',
            'status' => 'paid',
            'paid_at' => now('Asia/Jakarta'),
        ]);
        TransactionItem::create([
            'transaction_id' => $tx2->id,
            'program_id' => $air->id,
            'amount' => 500000,
        ]);

        // Pending transaction must NOT be counted
        $txPending = Transaction::create([
            'invoice_number' => 'LAZ-20261204-0003',
            'donor_id' => $donor1->id,
            'gross_amount' => 999000,
            'admin_fee' => 0,
            'net_amount' => 999000,
            'payment_type' => 'qris',
            'payment_channel' => 'qris',
            'status' => 'pending',
        ]);
        TransactionItem::create([
            'transaction_id' => $txPending->id,
            'program_id' => $yatim->id,
            'amount' => 999000,
        ]);

        $admin = User::where('role', 'admin_keuangan')->firstOrFail();
        Disbursement::create([
            'program_id' => $yatim->id,
            'amount' => 40000,
            'disbursed_at' => now('Asia/Jakarta')->toDateString(),
            'description' => 'Penyaluran tahap 1',
            'created_by' => $admin->id,
        ]);

        $report = app(ReportService::class)->getReportData();

        $this->assertSame(600000, $report['summary']['gross_total']);
        $this->assertSame(700, $report['summary']['mdr_total']);
        $this->assertSame(599300, $report['summary']['net_total']);
        $this->assertSame(2, $report['summary']['transaction_count']);
        $this->assertSame(2, $report['summary']['unique_donor_count']);
        $this->assertSame(40000, $report['summary']['disbursement_total']);
        $this->assertSame(559300, $report['summary']['remaining_balance']);

        $programsByCode = collect($report['programs'])->keyBy('code');
        $this->assertSame(100000, $programsByCode['PRG-YTM']['gross_amount']);
        $this->assertSame(99300, $programsByCode['PRG-YTM']['net_amount']);
        $this->assertSame(40000, $programsByCode['PRG-YTM']['disbursed_amount']);
        $this->assertSame(59300, $programsByCode['PRG-YTM']['remaining_balance']);
        $this->assertSame(500000, $programsByCode['PRG-AIR']['gross_amount']);
        $this->assertSame(500000, $programsByCode['PRG-AIR']['remaining_balance']);
    }

    public function test_rbac_permissions_and_offline_donation_and_exports(): void
    {
        $pimpinan = User::where('role', 'pimpinan')->firstOrFail();
        $adminProgram = User::where('role', 'admin_program')->firstOrFail();
        $adminKeuangan = User::where('role', 'admin_keuangan')->firstOrFail();
        $program = Program::where('code', 'PRG-JMT')->firstOrFail();

        // Pimpinan has read-only access to dashboard & reports, blocked from write endpoints
        $this->actingAs($pimpinan)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($pimpinan)->get(route('admin.reports.programs'))->assertOk();
        $this->actingAs($pimpinan)->get(route('admin.transactions.offline.create'))->assertStatus(403);
        $this->actingAs($pimpinan)->post(route('admin.disbursements.store'), [])->assertStatus(403);

        // Admin Program cannot create offline financial transactions
        $this->actingAs($adminProgram)->get(route('admin.programs.index'))->assertOk();
        $this->actingAs($adminProgram)->get(route('admin.transactions.offline.create'))->assertStatus(403);

        // Admin Keuangan can record offline donation & export Excel/PDF
        $this->actingAs($adminKeuangan)->post(route('admin.transactions.offline.store'), [
            'program_id' => $program->id,
            'donor_name' => 'Haji Sulaiman',
            'phone_whatsapp' => '085612341234',
            'amount' => 300000,
            'payment_channel' => 'tunai',
            'paid_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'send_wa_receipt' => false,
        ])->assertRedirect(route('admin.transactions.index'));

        $this->assertDatabaseHas('transactions', [
            'payment_type' => 'offline',
            'payment_channel' => 'tunai',
            'gross_amount' => 300000,
            'admin_fee' => 0,
            'net_amount' => 300000,
            'status' => 'paid',
        ]);

        // Excel Export (.xlsx)
        $excelRes = $this->actingAs($adminKeuangan)->get(route('admin.reports.programs.excel'));
        $excelRes->assertOk();

        // PDF Report Export (.pdf)
        $pdfRes = $this->actingAs($adminKeuangan)->get(route('admin.reports.programs.pdf'));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
    }

    public function test_daily_report_command_sends_formatted_summary_to_wa_group(): void
    {
        config()->set('services.waresponder.base_url', 'https://crm.waresponder.com/api/v1');
        config()->set('services.waresponder.api_key', 'test-key');
        config()->set('services.waresponder.report_group_jid', '120363999999@g.us');

        Http::fake([
            'crm.waresponder.com/api/v1/messages/send' => Http::response(['status' => 'sent'], 200),
        ]);

        $donor = Donor::create(['name' => 'Donatur Harian', 'phone_whatsapp' => '62812340001']);
        $program = Program::where('code', 'PRG-BNC')->firstOrFail();

        $tx = Transaction::create([
            'invoice_number' => 'LAZ-20261204-8888',
            'donor_id' => $donor->id,
            'gross_amount' => 200000,
            'admin_fee' => 0,
            'net_amount' => 200000,
            'payment_type' => 'offline',
            'payment_channel' => 'tunai',
            'status' => 'paid',
            'paid_at' => now('Asia/Jakarta'),
        ]);
        TransactionItem::create([
            'transaction_id' => $tx->id,
            'program_id' => $program->id,
            'amount' => 200000,
        ]);

        $this->artisan('app:send-daily-report')->assertExitCode(0);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://crm.waresponder.com/api/v1/messages/send'
                && $request['phone'] === '120363999999@g.us'
                && str_contains($request['text'], 'Tanggap Bencana Alam')
                && str_contains($request['text'], 'TOTAL KESELURUHAN (GRAND TOTAL)')
                && str_contains($request['text'], 'Rp 200.000');
        });
    }
}
