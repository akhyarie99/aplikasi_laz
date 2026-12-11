<?php

namespace Tests\Feature;

use App\Jobs\SendWaNotificationJob;
use App\Models\Program;
use App\Models\Transaction;
use Database\Seeders\FundCategorySeeder;
use Database\Seeders\ProgramSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PublicDonationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([FundCategorySeeder::class, ProgramSeeder::class]);
    }

    public function test_public_home_and_program_detail_pages_load_without_auth(): void
    {
        $program = Program::where('code', 'PRG-YTM')->firstOrFail();

        $this->get(route('home'))->assertStatus(200);
        $this->get(route('programs.index'))->assertStatus(200);
        $this->get(route('programs.show', $program->slug))->assertStatus(200);
        $this->get(route('public.reports'))->assertStatus(200);
        $this->get(route('public.reports.pdf'))->assertStatus(200);
        $this->get(route('public.prayers'))->assertStatus(200);
        $this->get(route('public.contact'))->assertStatus(200);
    }

    public function test_public_qris_checkout_creates_transaction_calls_midtrans_and_queues_wa(): void
    {
        Queue::fake();
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
        config()->set('services.midtrans.is_production', false);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'mid-tx-qris-001',
                'transaction_status' => 'pending',
                'expiry_time' => now('Asia/Jakarta')->addMinutes(15)->format('Y-m-d H:i:s'),
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/mid-tx-qris-001/qr-code',
                    ],
                ],
            ], 200),
        ]);

        $program = Program::where('code', 'PRG-YTM')->firstOrFail();

        $response = $this->post(route('donations.store'), [
            'program_id' => $program->id,
            'amount' => 100000,
            'donor_name' => 'Ahmad Fauzi',
            'is_anonymous' => true,
            'phone_whatsapp' => '081234567890',
            'email' => 'ahmad@example.com',
            'prayer_message' => 'Semoga berkah bagi anak yatim',
            'payment_method' => 'qris',
            'payment_channel' => 'qris',
        ]);

        $transaction = Transaction::first();
        $this->assertNotNull($transaction);
        $this->assertMatchesRegularExpression('/^LAZ-\d{8}-[A-Z0-9]{4}$/', $transaction->invoice_number);
        $this->assertSame('pending', $transaction->status);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/qris/mid-tx-qris-001/qr-code', $transaction->qr_url);
        $this->assertSame('6281234567890', $transaction->donor->phone_whatsapp);
        $this->assertTrue($transaction->is_anonymous);
        $this->assertSame(100000, $transaction->items()->first()->amount);

        $response->assertRedirect(route('donations.status', $transaction->invoice_number));

        Queue::assertPushed(SendWaNotificationJob::class, function ($job) use ($transaction) {
            return $job->type === 'checkout_instruction' && $job->transactionId === $transaction->id;
        });

        // Status polling API returns pending initially
        $this->getJson(route('api.transactions.status', $transaction->invoice_number))
            ->assertOk()
            ->assertJson([
                'invoice_number' => $transaction->invoice_number,
                'status' => 'pending',
                'receipt_url' => null,
            ]);
    }

    public function test_public_virtual_account_checkout_stores_va_number(): void
    {
        Queue::fake();
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'mid-tx-va-002',
                'transaction_status' => 'pending',
                'va_numbers' => [
                    ['bank' => 'bri', 'va_number' => '123456789012345'],
                ],
            ], 200),
        ]);

        $program = Program::where('code', 'PRG-AIR')->firstOrFail();

        $this->post(route('donations.store'), [
            'program_id' => $program->id,
            'amount' => 250000,
            'donor_name' => 'Siti Aminah',
            'is_anonymous' => false,
            'phone_whatsapp' => '+62 813-9999-8888',
            'payment_method' => 'bank_transfer',
            'payment_channel' => 'bri',
        ])->assertRedirect();

        $tx = Transaction::latest('id')->first();
        $this->assertSame('bank_transfer', $tx->payment_type);
        $this->assertSame('bri', $tx->payment_channel);
        $this->assertSame('123456789012345', $tx->va_number);
    }

    public function test_qris_checkout_falls_back_to_midtrans_snap_when_core_channel_not_activated(): void
    {
        Queue::fake();
        config()->set('services.midtrans.server_key', 'Mid-server-prod-test');
        config()->set('services.midtrans.client_key', 'Mid-client-prod-test');
        config()->set('services.midtrans.is_production', true);

        Http::fake([
            'https://api.midtrans.com/v2/charge' => Http::response([
                'status_code' => '402',
                'status_message' => 'Payment channel is not activated.',
            ], 200),
            'https://app.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-tok-12345',
                'redirect_url' => 'https://app.midtrans.com/snap/v4/redirection/snap-tok-12345',
            ], 201),
        ]);

        $program = Program::where('code', 'PRG-YTM')->firstOrFail();

        $response = $this->post(route('donations.store'), [
            'program_id' => $program->id,
            'amount' => 50000,
            'donor_name' => 'Budi Santoso',
            'phone_whatsapp' => '081234567899',
            'payment_method' => 'qris',
            'payment_channel' => 'qris',
        ]);

        $tx = Transaction::latest('id')->first();
        $this->assertNotNull($tx);
        $this->assertSame('pending', $tx->status);
        $this->assertSame('snap-tok-12345', $tx->midtrans_payload['snap_token'] ?? null);
        $this->assertSame('https://app.midtrans.com/snap/v4/redirection/snap-tok-12345', $tx->midtrans_payload['snap_redirect_url'] ?? null);

        $response->assertRedirect(route('donations.status', $tx->invoice_number));

        $this->get(route('donations.status', $tx->invoice_number))
            ->assertOk()
            ->assertSee('snap-tok-12345');
    }
}
