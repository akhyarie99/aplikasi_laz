<?php

namespace Tests\Feature;

use App\Jobs\SendWaNotificationJob;
use App\Models\Donor;
use App\Models\Program;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Database\Seeders\FundCategorySeeder;
use Database\Seeders\ProgramSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([FundCategorySeeder::class, ProgramSeeder::class]);
        config()->set('services.midtrans.server_key', 'SB-Mid-server-secret');
    }

    protected function createPendingTransaction(int $amount = 100000, string $type = 'qris', string $channel = 'qris'): Transaction
    {
        $donor = Donor::create([
            'name' => 'Hendra Wijaya',
            'phone_whatsapp' => '6281234567890',
        ]);

        $program = Program::where('code', 'PRG-YTM')->firstOrFail();

        $tx = Transaction::create([
            'invoice_number' => Transaction::generateInvoiceNumber(),
            'donor_id' => $donor->id,
            'is_anonymous' => false,
            'gross_amount' => $amount,
            'admin_fee' => 0,
            'net_amount' => $amount,
            'payment_type' => $type,
            'payment_channel' => $channel,
            'status' => 'pending',
        ]);

        TransactionItem::create([
            'transaction_id' => $tx->id,
            'program_id' => $program->id,
            'amount' => $amount,
        ]);

        return $tx;
    }

    public function test_webhook_rejects_invalid_signature_with_403(): void
    {
        $tx = $this->createPendingTransaction();

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $tx->invoice_number,
            'status_code' => '200',
            'gross_amount' => '100000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertStatus(403);

        $this->assertSame('pending', $tx->fresh()->status);
    }

    public function test_webhook_marks_settlement_as_paid_is_idempotent_and_allows_signed_pdf_receipt(): void
    {
        Queue::fake();
        $tx = $this->createPendingTransaction(100000, 'qris', 'qris');

        $statusCode = '200';
        $grossAmount = '100000.00';
        $signature = hash('sha512', $tx->invoice_number . $statusCode . $grossAmount . 'SB-Mid-server-secret');

        $payload = [
            'order_id' => $tx->invoice_number,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-999',
            'signature_key' => $signature,
        ];

        $this->postJson('/api/webhooks/midtrans', $payload)
            ->assertOk()
            ->assertJson(['result' => 'paid']);

        $tx->refresh();
        $this->assertSame('paid', $tx->status);
        $this->assertNotNull($tx->paid_at);
        $this->assertSame(700, $tx->admin_fee); // 0.7% of 100,000
        $this->assertSame(99300, $tx->net_amount);

        Queue::assertPushedTimes(SendWaNotificationJob::class, 1);

        // Duplicate webhook must be idempotent
        $this->postJson('/api/webhooks/midtrans', $payload)
            ->assertOk()
            ->assertJson(['result' => 'already_paid']);

        Queue::assertPushedTimes(SendWaNotificationJob::class, 1);

        // Unsigned receipt URL must be forbidden
        $this->get('/receipts/signed-url/' . $tx->invoice_number)->assertStatus(403);

        // Signed receipt URL renders PDF
        $signedUrl = URL::signedRoute('receipts.pdf', ['invoiceNumber' => $tx->invoice_number]);
        $pdfResponse = $this->get($signedUrl);
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }

    public function test_webhook_handles_expire_and_cancel_statuses(): void
    {
        $tx1 = $this->createPendingTransaction(50000);
        $sig1 = hash('sha512', $tx1->invoice_number . '20250000.00' . 'SB-Mid-server-secret');

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $tx1->invoice_number,
            'status_code' => '202',
            'gross_amount' => '50000.00',
            'transaction_status' => 'expire',
            'signature_key' => $sig1,
        ])->assertOk();

        $this->assertSame('expired', $tx1->fresh()->status);

        $tx2 = $this->createPendingTransaction(50000);
        $sig2 = hash('sha512', $tx2->invoice_number . '20250000.00' . 'SB-Mid-server-secret');

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $tx2->invoice_number,
            'status_code' => '202',
            'gross_amount' => '50000.00',
            'transaction_status' => 'cancel',
            'signature_key' => $sig2,
        ])->assertOk();

        $this->assertSame('failed', $tx2->fresh()->status);
    }

    public function test_status_polling_reconciles_pending_transaction_via_midtrans_status_api_fallback(): void
    {
        Queue::fake();
        $tx = $this->createPendingTransaction(100000, 'qris', 'qris');

        Http::fake([
            "https://api.sandbox.midtrans.com/v2/{$tx->invoice_number}/status" => Http::response([
                'status_code' => '200',
                'order_id' => $tx->invoice_number,
                'gross_amount' => '100000.00',
                'transaction_status' => 'settlement',
                'transaction_id' => 'mid-fallback-777',
            ], 200),
        ]);

        $this->getJson(route('api.transactions.status', $tx->invoice_number))
            ->assertOk()
            ->assertJson([
                'invoice_number' => $tx->invoice_number,
                'status' => 'paid',
            ]);

        $tx->refresh();
        $this->assertSame('paid', $tx->status);
        $this->assertSame(700, $tx->admin_fee);
        Queue::assertPushedTimes(SendWaNotificationJob::class, 1);
    }

    public function test_charge_adds_override_notification_header_on_public_domain(): void
    {
        config()->set('services.midtrans.is_production', false);
        $tx = $this->createPendingTransaction(100000, 'qris', 'qris');
        URL::forceRootUrl('https://laz.kgumcilacap.com');
        URL::forceScheme('https');

        try {
            Http::fake([
                'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                    'status_code' => '201',
                    'transaction_id' => 'mid-override-001',
                    'transaction_status' => 'pending',
                ], 200),
            ]);

            app(\App\Services\MidtransService::class)->charge($tx);

            Http::assertSent(function ($request) {
                return $request->url() === 'https://api.sandbox.midtrans.com/v2/charge'
                    && $request->header('X-Override-Notification') === ['https://laz.kgumcilacap.com/api/webhooks/midtrans'];
            });
        } finally {
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }
    }
}
