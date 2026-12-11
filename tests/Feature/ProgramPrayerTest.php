<?php

namespace Tests\Feature;

use App\Jobs\SendWaNotificationJob;
use App\Models\Donor;
use App\Models\FundCategory;
use App\Models\Program;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\PrayerVoiceService;
use App\Services\WaResponderService;
use Database\Seeders\FundCategorySeeder;
use Database\Seeders\ProgramSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgramPrayerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, FundCategorySeeder::class, ProgramSeeder::class]);
    }

    public function test_program_renders_personalized_prayer_text_with_placeholders(): void
    {
        $program = Program::where('code', 'PRG-YTM')->firstOrFail();

        $text = $program->renderPrayerText('Ahmad Fauzi', 150000);

        $this->assertStringContainsString('Ahmad Fauzi', $text);
        $this->assertStringContainsString('Santunan Anak Yatim', $text);
        $this->assertStringContainsString('Rp 150.000', $text);
    }

    public function test_admin_can_upload_prayer_voice_and_template_on_program(): void
    {
        Storage::fake('public');

        $adminProgram = User::where('role', 'admin_program')->firstOrFail();
        $category = FundCategory::firstOrFail();
        $audioFile = UploadedFile::fake()->create('doa-anak-yatim.mp3', 200, 'audio/mpeg');

        $this->actingAs($adminProgram)->post(route('admin.programs.store'), [
            'category_id' => $category->id,
            'code' => 'PRG-DOA',
            'title' => 'Program Doa Spesial',
            'description' => 'Deskripsi program uji doa.',
            'prayer_text_template' => 'Terima kasih {nama} atas donasi {nominal} di {program}.',
            'prayer_voice' => $audioFile,
            'target_amount' => 10000000,
            'status' => 'active',
        ])->assertRedirect();

        $program = Program::where('code', 'PRG-DOA')->firstOrFail();
        $this->assertSame('Terima kasih {nama} atas donasi {nominal} di {program}.', $program->prayer_text_template);
        $this->assertNotNull($program->prayer_voice_path);
        Storage::disk('public')->assertExists($program->prayer_voice_path);
    }

    public function test_paid_transaction_exposes_prayer_response_and_sends_wa_text_and_voice(): void
    {
        config()->set('services.waresponder.base_url', 'https://crm.waresponder.com/api/v1');
        config()->set('services.waresponder.api_key', 'test-key');

        Http::fake([
            'crm.waresponder.com/api/v1/messages/send' => Http::response(['status' => 'sent'], 200),
            'crm.waresponder.com/api/v1/contacts*' => Http::response(['total' => 1, 'data' => [['id' => 'c1']]], 200),
        ]);

        $program = Program::where('code', 'PRG-YTM')->firstOrFail();
        $program->update(['prayer_voice_path' => 'programs/prayers/doa-yatim.mp3']);

        $donor = Donor::create([
            'name' => 'Fatimah Az-Zahra',
            'phone_whatsapp' => '6281234567890',
        ]);

        $tx = Transaction::create([
            'invoice_number' => 'LAZ-20261204-DOA1',
            'donor_id' => $donor->id,
            'is_anonymous' => false,
            'gross_amount' => 250000,
            'admin_fee' => 0,
            'net_amount' => 250000,
            'payment_type' => 'offline',
            'payment_channel' => 'tunai',
            'status' => 'paid',
            'paid_at' => now('Asia/Jakarta'),
        ]);

        TransactionItem::create([
            'transaction_id' => $tx->id,
            'program_id' => $program->id,
            'amount' => 250000,
        ]);

        // Status API returns personalized prayer_response + voice_url
        $this->getJson(route('api.transactions.status', $tx->invoice_number))
            ->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('prayer_response.program_title', 'Santunan Anak Yatim')
            ->assertJsonPath('prayer_response.voice_url', asset('storage/programs/prayers/doa-yatim.mp3'));

        // Job sends PDF receipt, personalized text prayer, and voice audio
        $job = new SendWaNotificationJob('payment_receipt', $tx->id);
        $job->handle(app(WaResponderService::class));

        Http::assertSent(fn ($req) => $req->url() === 'https://crm.waresponder.com/api/v1/messages/send'
            && $req['type'] === 'document');

        Http::assertSent(fn ($req) => $req->url() === 'https://crm.waresponder.com/api/v1/messages/send'
            && $req['type'] === 'text'
            && str_contains($req['text'], 'Fatimah Az-Zahra')
            && str_contains($req['text'], 'Rp 250.000'));

        Http::assertSent(fn ($req) => $req->url() === 'https://crm.waresponder.com/api/v1/messages/send'
            && $req['type'] === 'audio'
            && str_contains($req['url'], 'programs/prayers/doa-yatim.mp3'));
    }

    public function test_pdf_receipt_renders_custom_institution_branding_and_logo(): void
    {
        Storage::fake('public');
        UploadedFile::fake()->image('logo-laz.png', 120, 120)->storeAs('settings', 'logo-laz.png', 'public');

        Setting::setValue('brand_name', 'LAZ Berkah Nusantara');
        Setting::setValue('brand_subtitle', 'Cabang Banyumas');
        Setting::setValue('institution_name', 'LAZ Berkah Nusantara Banyumas');
        Setting::setValue('institution_leader_name', 'H. Ridwan Kamil');
        Setting::setValue('legal_npwp', 'NPWP: 01.234.567.8-901.000');
        Setting::setValue('institution_logo_path', 'settings/logo-laz.png');

        $program = Program::where('code', 'PRG-YTM')->firstOrFail();
        $donor = Donor::create(['name' => 'Ahmad Branding', 'phone_whatsapp' => '628111222333']);
        $tx = Transaction::create([
            'invoice_number' => 'INV-BRAND-01',
            'donor_id' => $donor->id,
            'gross_amount' => 150000,
            'admin_fee' => 0,
            'net_amount' => 150000,
            'payment_type' => 'offline',
            'payment_channel' => 'tunai',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        TransactionItem::create([
            'transaction_id' => $tx->id,
            'program_id' => $program->id,
            'amount' => 150000,
        ]);

        $html = view('pdf.receipt', [
            'transaction' => $tx->load(['donor', 'items.program.category']),
            'terbilang' => 'Seratus Lima Puluh Ribu Rupiah',
            'branding' => [
                'brand_name' => 'LAZ Berkah Nusantara',
                'brand_subtitle' => 'Cabang Banyumas',
                'institution_name' => 'LAZ Berkah Nusantara Banyumas',
                'tagline' => 'Amanah Membangun Umat',
                'address' => 'Purwokerto Selatan',
                'phone' => '0811223344',
                'email' => 'info@lazberkah.org',
                'leader_name' => 'H. Ridwan Kamil',
                'legal_npwp' => 'NPWP: 01.234.567.8-901.000',
                'legal_sk_baznas' => 'SK Kemenag RI No. 99',
                'logo_data_uri' => 'data:image/png;base64,iVBORw0KGgo=',
            ],
        ])->render();

        $this->assertStringContainsString('LAZ BERKAH NUSANTARA BANYUMAS', $html);
        $this->assertStringContainsString('H. Ridwan Kamil', $html);
        $this->assertStringContainsString('NPWP: 01.234.567.8-901.000', $html);
        $this->assertStringContainsString('data:image/png;base64,iVBORw0KGgo=', $html);
        $this->assertStringNotContainsString('LAZ Al Azhar Cilacap', $html);
    }

    public function test_wa_receipt_falls_back_to_text_when_document_send_fails_and_resend_updates_timestamp(): void
    {
        Http::fake([
            'crm.waresponder.com/*' => Http::sequence()
                ->push(['error' => 'timeout'], 500) // sendDocument fails
                ->push(['status' => 'sent'], 200)  // fallback text receipt
                ->push(['status' => 'sent'], 200)  // prayer text
                ->push(['data' => [['id' => 'crm-1']]], 200), // syncContact
        ]);

        $admin = User::where('role', 'super_admin')->firstOrFail();
        $program = Program::where('code', 'PRG-YTM')->firstOrFail();
        $donor = Donor::create(['name' => 'Siti Fallback', 'phone_whatsapp' => '628555666777']);
        $tx = Transaction::create([
            'invoice_number' => 'INV-FALLBACK-01',
            'donor_id' => $donor->id,
            'gross_amount' => 100000,
            'admin_fee' => 0,
            'net_amount' => 100000,
            'payment_type' => 'offline',
            'payment_channel' => 'tunai',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        TransactionItem::create([
            'transaction_id' => $tx->id,
            'program_id' => $program->id,
            'amount' => 100000,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.transactions.resend-receipt', $tx))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($tx->fresh()->wa_receipt_sent_at);

        Http::assertSent(fn ($req) => $req->url() === 'https://crm.waresponder.com/api/v1/messages/send'
            && $req['type'] === 'text'
            && str_contains($req['text'], 'BUKTI SETOR / E-KWITANSI RESMI')
            && str_contains($req['text'], '/kw/INV-FALLBACK-01/')
            && ! str_contains($req['text'], '?signature='));
    }

    public function test_classic_and_modern_receipt_templates_qr_verification_and_tax_ids(): void
    {
        Storage::fake('public');

        $admin = User::where('role', 'super_admin')->firstOrFail();
        $stamp = UploadedFile::fake()->image('stempel.png', 160, 80);

        // Save receipt template settings including stamp PNG & bank info
        $this->actingAs($admin)->post(route('admin.settings.profile.update'), [
            'brand_name' => 'LAZ Al Azhar',
            'brand_subtitle' => 'Kantor Layanan Cilacap - Jateng',
            'name' => 'LAZ Al Azhar Cilacap',
            'tagline' => 'Berbagi Kebaikan Menebar Manfaat',
            'address' => 'Cilacap, Jawa Tengah',
            'leader_name' => "Arba'ul Barkah",
            'receipt_template' => 'classic',
            'receipt_bank_info' => "BSI 7125 777 777\na.n LAZ Al Azhar Cilacap",
            'receipt_checklist_items' => 'Zakat Maal, Infaq/Sedekah, Peduli Anak Yatim, Wakaf Sumur',
            'receipt_stamp' => $stamp,
        ])->assertRedirect();

        $this->assertSame('classic', Setting::getValue('receipt_template'));
        $this->assertNotNull(Setting::getValue('receipt_stamp_path'));
        Storage::disk('public')->assertExists(Setting::getValue('receipt_stamp_path'));

        // Donor updates NPWP & NIK in Portal
        $donor = Donor::create([
            'name' => 'Shofiy Muzakki',
            'phone_whatsapp' => '6281234567890',
        ]);

        $this->withSession(['donor_id' => $donor->id])
            ->post(route('donor.profile.update'), [
                'name' => 'Shofiy Muzakki',
                'npwp' => '09.123.456.7-522.000',
                'nik' => '3301012345670001',
                'address' => 'Jl. Rinjani No. 9 Cilacap',
            ])
            ->assertRedirect();

        $donor->refresh();
        $this->assertSame('09.123.456.7-522.000', $donor->npwp);
        $this->assertSame('3301012345670001', $donor->nik);

        $program = Program::where('code', 'PRG-YTM')->firstOrFail();
        $tx = Transaction::create([
            'invoice_number' => 'KW-CLASSIC-001',
            'donor_id' => $donor->id,
            'gross_amount' => 157000,
            'admin_fee' => 0,
            'net_amount' => 157000,
            'payment_type' => 'offline',
            'payment_channel' => 'tunai',
            'status' => 'paid',
            'paid_at' => now(),
            'created_by' => $admin->id,
        ]);
        TransactionItem::create([
            'transaction_id' => $tx->id,
            'program_id' => $program->id,
            'amount' => 157000,
            'prayer_message' => 'Semoga menjadi amal berkah',
        ]);

        // Public QR verification route works & QR Data URI generates non-null base64 image
        $controller = app(\App\Http\Controllers\ReceiptController::class);
        $qrMethod = new \ReflectionMethod($controller, 'generateQrDataUri');
        $qrMethod->setAccessible(true);
        $qrDataUri = $qrMethod->invoke($controller, route('receipts.verify', 'KW-CLASSIC-001'));
        $this->assertNotNull($qrDataUri);
        $this->assertStringStartsWith('data:image/', (string) $qrDataUri);

        $this->get(route('receipts.verify', 'KW-CLASSIC-001'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/VerifyReceipt')
                ->where('found', true)
                ->where('verified', true)
                ->where('receipt.invoice_number', 'KW-CLASSIC-001')
            );

        $this->get(route('receipts.verify', 'NOT-FOUND-999'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/VerifyReceipt')
                ->where('verified', false)
            );

        // Both Classic & Modern PDF endpoints return 200 application/pdf
        $classicPdf = $this->actingAs($admin)->get(route('admin.transactions.receipt', ['transaction' => $tx->id, 'template' => 'classic']));
        $classicPdf->assertOk();
        $this->assertSame('application/pdf', $classicPdf->headers->get('content-type'));

        $modernPdf = $this->actingAs($admin)->get(route('admin.transactions.receipt', ['transaction' => $tx->id, 'template' => 'modern']));
        $modernPdf->assertOk();
        $this->assertSame('application/pdf', $modernPdf->headers->get('content-type'));

        // Short receipt URL (/kw/{invoice}/{token}) works cleanly & rejects forged token
        $shortUrl = $tx->shortReceiptUrl();
        $this->assertStringContainsString('/kw/KW-CLASSIC-001/', $shortUrl);
        $this->assertStringNotContainsString('?signature=', $shortUrl);

        $shortRes = $this->get($shortUrl);
        $shortRes->assertOk();
        $this->assertSame('application/pdf', $shortRes->headers->get('content-type'));

        $this->get(route('receipts.short', [
            'invoiceNumber' => 'KW-CLASSIC-001',
            'token' => 'wrongtoken',
        ]))->assertStatus(403);
    }

    public function test_personalized_prayer_voice_combines_donor_intro_with_program_template_and_skips_anonymous(): void
    {
        Storage::fake('public');
        Http::fake([
            'crm.waresponder.com/*' => Http::response(['status' => 'sent'], 200),
        ]);

        $program = Program::where('code', 'PRG-YTM')->firstOrFail();
        $voiceService = app(PrayerVoiceService::class);

        $donorMale = Donor::create(['name' => 'Akhyar!', 'gender' => 'L', 'phone_whatsapp' => '628111111111']);
        $donorFemale = Donor::create(['name' => 'Siti Aminah', 'gender' => 'P', 'phone_whatsapp' => '628222222222']);

        $txMale = Transaction::create([
            'invoice_number' => 'LAZ-VOICE-01',
            'donor_id' => $donorMale->id,
            'is_anonymous' => false,
            'gross_amount' => 100000,
            'admin_fee' => 0,
            'net_amount' => 100000,
            'payment_type' => 'qris',
            'payment_channel' => 'qris',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        TransactionItem::create([
            'transaction_id' => $txMale->id,
            'program_id' => $program->id,
            'amount' => 100000,
        ]);

        $introMale = $voiceService->buildIntroText($txMale, $program);
        $this->assertStringContainsString('Bapak Akhyar', $introMale);
        $this->assertStringNotContainsString('!', $introMale);
        $this->assertStringContainsString('Santunan Anak Yatim', $introMale);

        $txFemale = Transaction::create([
            'invoice_number' => 'LAZ-VOICE-02',
            'donor_id' => $donorFemale->id,
            'is_anonymous' => true,
            'gross_amount' => 50000,
            'admin_fee' => 0,
            'net_amount' => 50000,
            'payment_type' => 'qris',
            'payment_channel' => 'qris',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        TransactionItem::create([
            'transaction_id' => $txFemale->id,
            'program_id' => $program->id,
            'amount' => 50000,
        ]);

        $this->assertStringContainsString('Sahabat Dermawan, Hamba Allah', $voiceService->buildIntroText($txFemale, $program));
        $txFemale->is_anonymous = false;
        $this->assertStringContainsString('Ibu Siti Aminah', $voiceService->buildIntroText($txFemale, $program));
        $txFemale->is_anonymous = true;

        // Ensure real FFmpeg is available for full audio concatenation test; skip merge step only if missing
        $ffmpeg = $voiceService->findFfmpeg();
        if (! $ffmpeg) {
            $this->markTestSkipped('FFmpeg binary not found on host.');
        }

        // Create a real short valid MP3 template using FFmpeg lavfi sine source
        Storage::disk('public')->makeDirectory('programs/prayers');
        $templateRelative = 'programs/prayers/template-test.mp3';
        $templateAbs = Storage::disk('public')->path($templateRelative);
        $genProcess = new \Symfony\Component\Process\Process([
            $ffmpeg, '-y', '-f', 'lavfi', '-i', 'sine=frequency=440:duration=0.4', '-c:a', 'libmp3lame', '-b:a', '64k', $templateAbs,
        ]);
        $genProcess->run();
        $this->assertTrue($genProcess->isSuccessful());
        $program->update(['prayer_voice_path' => $templateRelative]);

        // Anonymous donor stays on template without exposing personal voice file
        $anonPath = $voiceService->ensurePersonalizedVoice($txFemale);
        $this->assertSame($templateRelative, $anonPath);
        $this->assertNull($txFemale->fresh()->prayer_voice_generated_path);

        // Bind offline subclass that synthesizes deterministic valid MP3 intro clip (no external TTS network needed in test)
        $fakeService = new class($ffmpeg) extends PrayerVoiceService {
            public function __construct(private string $ffmpegBin) {}

            protected function synthesizeSegment(string $text, string $voice, string $outputPath, ?string $rate = null, ?string $pitch = null): bool
            {
                $p = new \Symfony\Component\Process\Process([
                    $this->ffmpegBin, '-y', '-f', 'lavfi', '-i', 'sine=frequency=660:duration=0.4', '-c:a', 'libmp3lame', '-b:a', '64k', $outputPath,
                ]);
                $p->run();

                return $p->isSuccessful();
            }
        };
        app()->instance(PrayerVoiceService::class, $fakeService);

        $job = new SendWaNotificationJob('payment_receipt', $txMale->id);
        $job->handle(app(WaResponderService::class));

        $expectedPath = 'prayers/generated/LAZ-VOICE-01.mp3';
        $this->assertSame($expectedPath, $txMale->fresh()->prayer_voice_generated_path);
        Storage::disk('public')->assertExists($expectedPath);

        Http::assertSent(fn ($req) => $req->url() === 'https://crm.waresponder.com/api/v1/messages/send'
            && $req['type'] === 'audio'
            && str_contains($req['url'], $expectedPath));

        $this->getJson(route('api.transactions.status', $txMale->invoice_number))
            ->assertOk()
            ->assertJsonPath('prayer_response.voice_url', asset('storage/' . $expectedPath));
    }

    public function test_full_ai_multilingual_arabic_indonesian_english_voice_and_admin_preview(): void
    {
        Storage::fake('public');
        Http::fake([
            'crm.waresponder.com/*' => Http::response(['status' => 'sent'], 200),
        ]);

        $voiceService = app(PrayerVoiceService::class);
        $this->assertSame('ar-SA-HamedNeural', $voiceService->resolveVoiceId('ar', 'male'));
        $this->assertSame('id-ID-ArdiNeural', $voiceService->resolveVoiceId('id', 'male'));
        $this->assertSame('en-US-AndrewNeural', $voiceService->resolveVoiceId('en', 'male'));
        $this->assertSame('ar-SA-ZariyahNeural', $voiceService->resolveVoiceId('ar', 'female'));
        $this->assertSame('id-ID-GadisNeural', $voiceService->resolveVoiceId('id', 'female'));
        $this->assertSame('en-US-JennyNeural', $voiceService->resolveVoiceId('en', 'female'));

        $program = Program::where('code', 'PRG-AIR')->firstOrFail();
        $program->update([
            'prayer_voice_path' => null,
            'prayer_voice_mode' => 'full_ai',
            'prayer_voice_language' => 'id',
            'prayer_voice_gender' => 'male',
            'prayer_voice_script' => "[ar]بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ[/ar] Semoga berkah bagi {nama_sapaan} atas donasi {program} sebesar {nominal_terbilang}. [en]May Allah bless {nama_en} for {nominal_en}.[/en]",
        ]);

        $donor = Donor::create(['name' => 'Ahmad', 'gender' => 'L', 'phone_whatsapp' => '628123400001']);
        $tx = Transaction::create([
            'invoice_number' => 'LAZ-3LANG-01',
            'donor_id' => $donor->id,
            'is_anonymous' => false,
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
        ]);

        $script = $voiceService->buildFullAiScript($program, $donor->name, $donor->gender, 250000);
        $this->assertStringContainsString('Bapak Ahmad', $script);
        $this->assertStringContainsString('Air Bersih', $script);
        $this->assertStringContainsString('dua ratus lima puluh ribu rupiah', $script);
        $this->assertStringContainsString('Mr. Ahmad', $script);
        $this->assertStringContainsString('250,000 Indonesian Rupiah', $script);

        $segments = $voiceService->splitMultilingualSegments($script, 'id');
        $this->assertCount(3, $segments);
        $this->assertSame('ar', $segments[0]['lang']);
        $this->assertSame('id', $segments[1]['lang']);
        $this->assertSame('en', $segments[2]['lang']);

        $ffmpeg = $voiceService->findFfmpeg();
        if (! $ffmpeg) {
            $this->markTestSkipped('FFmpeg binary not found on host.');
        }

        $capturedVoices = [];
        $fakeMultilingualService = new class($ffmpeg, $capturedVoices) extends PrayerVoiceService {
            public function __construct(private string $ffmpegBin, public array &$capturedVoices) {}

            protected function synthesizeSegment(string $text, string $voice, string $outputPath, ?string $rate = null, ?string $pitch = null): bool
            {
                $this->capturedVoices[] = $voice;
                $freq = str_starts_with($voice, 'ar-') ? 520 : (str_starts_with($voice, 'en-') ? 720 : 440);
                $p = new \Symfony\Component\Process\Process([
                    $this->ffmpegBin, '-y', '-f', 'lavfi', '-i', "sine=frequency={$freq}:duration=0.35", '-c:a', 'libmp3lame', '-b:a', '64k', $outputPath,
                ]);
                $p->run();

                return $p->isSuccessful();
            }
        };
        app()->instance(PrayerVoiceService::class, $fakeMultilingualService);

        $job = new SendWaNotificationJob('payment_receipt', $tx->id);
        $job->handle(app(WaResponderService::class));

        $this->assertSame(['ar-SA-HamedNeural', 'id-ID-ArdiNeural', 'en-US-AndrewNeural'], $capturedVoices);

        $expectedPath = 'prayers/generated/LAZ-3LANG-01.mp3';
        $this->assertSame($expectedPath, $tx->fresh()->prayer_voice_generated_path);
        Storage::disk('public')->assertExists($expectedPath);

        Http::assertSent(fn ($req) => $req->url() === 'https://crm.waresponder.com/api/v1/messages/send'
            && $req['type'] === 'audio'
            && str_contains($req['url'], $expectedPath));

        // Admin preview endpoint works and rejects unauthorized roles
        $pimpinan = User::where('role', 'pimpinan')->firstOrFail();
        $this->actingAs($pimpinan)->postJson(route('admin.programs.preview-voice'), [
            'title' => 'Air Bersih',
        ])->assertStatus(403);

        $admin = User::where('role', 'admin_program')->firstOrFail();
        $this->actingAs($admin)->postJson(route('admin.programs.preview-voice'), [
            'title' => 'Air Bersih',
            'donor_name' => 'Akhyar',
            'amount' => 100000,
            'prayer_voice_language' => 'id',
            'prayer_voice_gender' => 'male',
            'prayer_voice_script' => $program->prayer_voice_script,
        ])->assertOk()->assertJsonStructure(['url']);
    }

    public function test_pure_php_mp3_merge_works_without_ffmpeg_or_python(): void
    {
        Storage::fake('public');

        $program = Program::where('code', 'PRG-AIR')->firstOrFail();
        $program->update([
            'prayer_voice_mode' => 'full_ai',
            'prayer_voice_language' => 'id',
            'prayer_voice_gender' => 'male',
            'prayer_voice_script' => '[ar]بِسْمِ اللَّهِ[/ar] Semoga berkah untuk {nama_sapaan}.',
        ]);

        $donor = Donor::create(['name' => 'Fajar', 'gender' => 'L', 'phone_whatsapp' => '628123400099']);
        $tx = Transaction::create([
            'invoice_number' => 'LAZ-NOFFMPEG-01',
            'donor_id' => $donor->id,
            'is_anonymous' => false,
            'gross_amount' => 100000,
            'admin_fee' => 0,
            'net_amount' => 100000,
            'payment_type' => 'qris',
            'payment_channel' => 'qris',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        TransactionItem::create([
            'transaction_id' => $tx->id,
            'program_id' => $program->id,
            'amount' => 100000,
        ]);

        // Simulate shared hosting with neither FFmpeg nor Python binaries
        $noBinaryService = new class extends PrayerVoiceService {
            public function findFfmpeg(): ?string
            {
                return null;
            }

            public function findPython(): ?string
            {
                return null;
            }

            protected function synthesizeSegment(string $text, string $voice, string $outputPath, ?string $rate = null, ?string $pitch = null): bool
            {
                $fakeMp3Frame = "\xFF\xF3\x64\xC4" . str_repeat("\x11", 140);
                file_put_contents($outputPath, "ID3\x03\x00\x00\x00\x00\x00\x00" . str_repeat($fakeMp3Frame, 8) . 'TAG' . str_repeat("\x00", 125));

                return true;
            }
        };

        $path = $noBinaryService->ensurePersonalizedVoice($tx);

        $this->assertSame('prayers/generated/LAZ-NOFFMPEG-01.mp3', $path);
        Storage::disk('public')->assertExists($path);

        $mergedBytes = Storage::disk('public')->get($path);
        $this->assertGreaterThan(2000, strlen($mergedBytes));
        $this->assertStringStartsWith("\xFF\xF3\x64", $mergedBytes);
        $this->assertStringNotContainsString('ID3', $mergedBytes);
    }
}
