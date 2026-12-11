<?php

namespace Tests\Feature;

use App\Jobs\SendWaNotificationJob;
use App\Jobs\SendWebPushNotificationJob;
use App\Models\Program;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Services\MootaService;
use Database\Seeders\FundCategorySeeder;
use Database\Seeders\ProgramSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MootaPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, FundCategorySeeder::class, ProgramSeeder::class]);
    }

    protected function enableMootaAccounts(): void
    {
        Setting::setValue('moota_enabled', '1');
        Setting::setValue('moota_secret_token', 'moota-secret-xyz');
        Setting::setValue('moota_api_key', 'moota-bearer-key-123');
        Setting::setValue('moota_accounts', json_encode([
            [
                'bank_code' => 'bsi',
                'bank_name' => 'Bank Syariah Indonesia (BSI)',
                'account_number' => '7125777777',
                'account_holder' => 'LAZ Al Azhar Cilacap',
                'moota_bank_id' => 'bank-bsi-1',
            ],
            [
                'bank_code' => 'bca',
                'bank_name' => 'Bank BCA',
                'account_number' => '8899001122',
                'account_holder' => 'LAZ Al Azhar Cilacap',
                'moota_bank_id' => 'bank-bca-2',
            ],
        ]));
    }

    public function test_admin_can_configure_moota_and_import_remote_banks(): void
    {
        $admin = User::where('role', 'admin_keuangan')->firstOrFail();
        $pimpinan = User::where('role', 'pimpinan')->firstOrFail();

        $this->actingAs($pimpinan)->post(route('admin.settings.moota.update'), [
            'enabled' => true,
            'secret_token' => 'sec',
            'accounts' => [],
        ])->assertStatus(403);

        // Enabling without accounts returns validation error
        $this->actingAs($admin)->post(route('admin.settings.moota.update'), [
            'enabled' => true,
            'secret_token' => 'moota-secret-01',
            'accounts' => [],
        ])->assertSessionHasErrors(['accounts']);

        // Valid configuration saves cleanly
        $this->actingAs($admin)->post(route('admin.settings.moota.update'), [
            'enabled' => true,
            'secret_token' => 'moota-secret-01',
            'api_key' => 'moota-api-token-01',
            'accounts' => [
                [
                    'bank_code' => 'bsi',
                    'bank_name' => 'Bank Syariah Indonesia (BSI)',
                    'account_number' => '7125777777',
                    'account_holder' => 'LAZ Al Azhar Cilacap',
                ],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $moota = app(MootaService::class);
        $this->assertTrue($moota->isEnabled());
        $this->assertSame('moota-secret-01', $moota->webhookSecret());
        $this->assertCount(1, $moota->accounts());

        Http::fake([
            'https://app.moota.co/api/v2/bank' => Http::response([
                'data' => [
                    [
                        'bank_id' => 'moota-99',
                        'bank_type' => 'bri',
                        'label' => 'BRI Operasional',
                        'account_number' => '001122334455',
                        'atas_nama' => 'Yayasan LAZ Cilacap',
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)->getJson(route('admin.settings.moota.banks'))
            ->assertOk()
            ->assertJsonPath('banks.0.bank_code', 'bri')
            ->assertJsonPath('banks.0.account_number', '001122334455');
    }

    public function test_moota_checkout_generates_collision_free_unique_amount_and_zero_admin_fee(): void
    {
        Queue::fake();
        $this->enableMootaAccounts();
        $program = Program::where('code', 'PRG-YTM')->firstOrFail();

        $this->post(route('donations.store'), [
            'program_id' => $program->id,
            'amount' => 100000,
            'donor_name' => 'Donatur Pertama',
            'phone_whatsapp' => '081234567801',
            'payment_method' => 'moota',
            'payment_channel' => 'bsi',
        ])->assertRedirect();

        $this->post(route('donations.store'), [
            'program_id' => $program->id,
            'amount' => 100000,
            'donor_name' => 'Donatur Kedua',
            'phone_whatsapp' => '081234567802',
            'payment_method' => 'moota',
            'payment_channel' => 'bsi',
        ])->assertRedirect();

        $txs = Transaction::orderBy('id')->get();
        $this->assertCount(2, $txs);
        $this->assertSame('moota_bsi', $txs[0]->payment_channel);
        $this->assertGreaterThanOrEqual(11, $txs[0]->unique_code);
        $this->assertLessThanOrEqual(999, $txs[0]->unique_code);
        $this->assertSame(100000 + $txs[0]->unique_code, $txs[0]->transfer_amount);
        $this->assertNotSame($txs[0]->transfer_amount, $txs[1]->transfer_amount);
        $this->assertSame(0, $txs[0]->admin_fee);

        Queue::assertPushed(SendWaNotificationJob::class, 2);

        $this->get(route('donations.status', $txs[0]->invoice_number))
            ->assertOk()
            ->assertSee('7125777777')
            ->assertSee((string) $txs[0]->transfer_amount);
    }

    public function test_moota_webhook_validates_hmac_signature_matches_credit_mutation_and_marks_paid(): void
    {
        Queue::fake();
        $this->enableMootaAccounts();
        $program = Program::where('code', 'PRG-AIR')->firstOrFail();

        $this->post(route('donations.store'), [
            'program_id' => $program->id,
            'amount' => 200000,
            'donor_name' => 'Haji Sulaiman',
            'phone_whatsapp' => '081322223333',
            'payment_method' => 'moota',
            'payment_channel' => 'bsi',
        ])->assertRedirect();

        $tx = Transaction::latest('id')->firstOrFail();
        $exactTransfer = $tx->transfer_amount;

        // Invalid signature rejected
        $this->postJson(route('api.webhooks.moota'), [
            ['type' => 'CR', 'amount' => $exactTransfer, 'account_number' => '7125777777'],
        ], ['X-Moota-Signature' => 'invalid-sig'])->assertStatus(403);

        // Debit or wrong-account mutation is ignored safely
        $wrongPayload = json_encode([
            ['mutation_id' => 'm-db-1', 'type' => 'DB', 'amount' => $exactTransfer, 'account_number' => '7125777777'],
            ['mutation_id' => 'm-other-acct', 'type' => 'CR', 'amount' => $exactTransfer, 'account_number' => '9999999999'],
        ]);
        $wrongSig = hash_hmac('sha256', $wrongPayload, 'moota-secret-xyz');

        $this->call('POST', '/api/webhooks/moota', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_MOOTA_SIGNATURE' => $wrongSig,
        ], $wrongPayload)->assertOk()->assertJson(['matched' => 0]);

        $this->assertSame('pending', $tx->fresh()->status);

        // Valid matching credit mutation settles transaction with zero admin fee
        $validPayload = json_encode([
            [
                'mutation_id' => 'm-cr-777',
                'type' => 'CR',
                'amount' => $exactTransfer,
                'account_number' => '7125777777',
                'bank' => 'bsi',
                'date' => '2026-12-11 10:50:00',
            ],
        ]);
        $validSig = hash_hmac('sha256', $validPayload, 'moota-secret-xyz');

        $this->call('POST', '/api/webhooks/moota', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_MOOTA_SIGNATURE' => $validSig,
        ], $validPayload)->assertOk()->assertJson(['status' => 'ok', 'matched' => 1]);

        $tx->refresh();
        $this->assertSame('paid', $tx->status);
        $this->assertSame(0, $tx->admin_fee);
        $this->assertSame(200000, $tx->net_amount);
        $this->assertSame('MOOTA-m-cr-777', $tx->midtrans_transaction_id);

        Queue::assertPushed(SendWaNotificationJob::class, fn ($job) => $job->type === 'payment_receipt' && $job->transactionId === $tx->id);
        Queue::assertPushed(SendWebPushNotificationJob::class);

        // Replay webhook is idempotent (matched = 0)
        $this->call('POST', '/api/webhooks/moota', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_MOOTA_SIGNATURE' => $validSig,
        ], $validPayload)->assertOk()->assertJson(['matched' => 0]);
    }

    public function test_status_polling_reconciles_moota_transfer_via_api_fallback(): void
    {
        Queue::fake();
        $this->enableMootaAccounts();
        $program = Program::where('code', 'PRG-BDH')->firstOrFail();

        $this->post(route('donations.store'), [
            'program_id' => $program->id,
            'amount' => 150000,
            'donor_name' => 'Ibu Kartini',
            'phone_whatsapp' => '081355556666',
            'payment_method' => 'moota',
            'payment_channel' => 'bca',
        ])->assertRedirect();

        $tx = Transaction::latest('id')->firstOrFail();

        Http::fake([
            'https://app.moota.co/api/v2/mutation*' => Http::response([
                'data' => [
                    [
                        'mutation_id' => 'api-cr-555',
                        'type' => 'CR',
                        'amount' => $tx->transfer_amount,
                        'account_number' => '8899001122',
                        'bank_id' => 'bank-bca-2',
                    ],
                ],
            ], 200),
        ]);

        $this->getJson(route('api.transactions.status', $tx->invoice_number))
            ->assertOk()
            ->assertJson([
                'invoice_number' => $tx->invoice_number,
                'status' => 'paid',
            ]);

        $this->assertSame('paid', $tx->fresh()->status);
        $this->assertSame(0, $tx->fresh()->admin_fee);
    }
}
