<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\PushSubscription;
use App\Models\Setting;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\MootaService;
use App\Services\WaResponderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class WhatsappSettingController extends Controller
{
    public function index(Request $request): Response
    {
        $reportGroupJid = Setting::getValue(
            'waresponder_report_group_jid',
            (string) config('services.waresponder.report_group_jid')
        );

        $baseUrl = Setting::getValue(
            'waresponder_base_url',
            (string) config('services.waresponder.base_url')
        );

        $apiKey = Setting::getValue(
            'waresponder_api_key',
            (string) config('services.waresponder.api_key')
        );

        $logoPath = Setting::getValue('institution_logo_path');
        $stampPath = Setting::getValue('receipt_stamp_path');

        $profile = [
            'brand_name' => Setting::getValue('brand_name', 'LAZ Al Azhar'),
            'brand_subtitle' => Setting::getValue('brand_subtitle', 'Perwakilan Cilacap'),
            'name' => Setting::getValue('institution_name', 'LAZ Al Azhar Perwakilan Cilacap'),
            'tagline' => Setting::getValue('institution_tagline', 'Berbagi Kebaikan Menebar Manfaat'),
            'address' => Setting::getValue('institution_address', 'Kabupaten Cilacap, Provinsi Jawa Tengah'),
            'phone' => Setting::getValue('institution_phone', '0812-3456-7890'),
            'email' => Setting::getValue('institution_email', 'info@lazalazharcilacap.org'),
            'hours' => Setting::getValue('institution_hours', 'Senin - Jumat: 08.00 - 16.30 WIB'),
            'leader_name' => Setting::getValue('institution_leader_name', 'Kepala Perwakilan LAZ Al Azhar Cilacap'),
            'logo_url' => $logoPath ? asset('storage/' . $logoPath) : null,
            'social_facebook' => Setting::getValue('social_facebook', 'https://facebook.com'),
            'social_instagram' => Setting::getValue('social_instagram', 'https://instagram.com'),
            'social_youtube' => Setting::getValue('social_youtube', 'https://youtube.com'),
            'social_tiktok' => Setting::getValue('social_tiktok', ''),
            'legal_sk_kemenkumham' => Setting::getValue('legal_sk_kemenkumham', 'SK Kemenkumham: AHU-0001076.AH.01.04'),
            'legal_sk_baznas' => Setting::getValue('legal_sk_baznas', 'Izin Operasional LAZNAS Kementerian Agama RI'),
            'legal_npwp' => Setting::getValue('legal_npwp', 'NPWP: 84.070.338.3-522.000'),
            'legal_akta_notaris' => Setting::getValue('legal_akta_notaris', 'Akta Notaris: Nomor 48 tanggal 23 Januari 2018'),
            'privacy_policy' => Setting::getValue('privacy_policy', self::defaultPrivacyPolicy()),
            'terms_conditions' => Setting::getValue('terms_conditions', self::defaultTermsConditions()),
            'google_maps_url' => Setting::getValue('google_maps_url', ''),
            'google_maps_embed' => Setting::getValue('google_maps_embed', ''),
            'receipt_template' => Setting::getValue('receipt_template', 'modern'),
            'receipt_stamp_url' => $stampPath ? asset('storage/' . $stampPath) : null,
            'receipt_bank_info' => Setting::getValue('receipt_bank_info', "BSI 7125 777 777\na.n LAZ Al Azhar Cilacap"),
            'receipt_quote' => Setting::getValue(
                'receipt_quote',
                "“Perumpamaan orang-orang yang menginfakkan hartanya di jalan Allah adalah seperti (orang-orang yang menabur) sebutir biji (benih) yang menumbuhkan tujuh tangkai, pada setiap tangkai ada seratus biji. Allah melipatgandakan (pahala) bagi siapa yang Dia kehendaki. Allah Maha Luas lagi Maha Mengetahui” (QS Al Baqarah ayat 261)."
            ),
            'receipt_checklist_items' => Setting::getValue(
                'receipt_checklist_items',
                'Zakat Maal, Zakat Fitrah, Infaq/Sedekah, DSKL, Jumat Berkah, GOTAAZ, Bedah Rumah, Mobil Ambulance, Peduli Anak Yatim, Wakaf Sumur, Wakaf Al Quran'
            ),
        ];

        $payment = [
            'midtrans_enabled' => Setting::getValue('midtrans_enabled', '1') !== '0',
            'is_production' => Setting::getValue('midtrans_is_production') !== null
                ? in_array(Setting::getValue('midtrans_is_production'), ['1', 'true'], true)
                : (bool) config('services.midtrans.is_production', false),
            'server_key' => Setting::getValue('midtrans_server_key', (string) config('services.midtrans.server_key')),
            'client_key' => Setting::getValue('midtrans_client_key', (string) config('services.midtrans.client_key')),
        ];

        $mootaService = app(MootaService::class);
        $moota = [
            'enabled' => Setting::getValue('moota_enabled', '0') === '1',
            'secret_token' => $mootaService->webhookSecret(),
            'api_key' => $mootaService->apiKey(),
            'accounts' => $mootaService->accounts(),
            'webhook_url' => route('api.webhooks.moota'),
        ];

        $users = User::orderBy('id')->get(['id', 'name', 'email', 'role', 'phone', 'created_at']);

        $activeTab = (string) $request->string('tab', 'whatsapp');
        if (! in_array($activeTab, ['profile', 'users', 'whatsapp', 'payment'], true)) {
            $activeTab = 'whatsapp';
        }

        return Inertia::render('Admin/Settings/Whatsapp', [
            'activeTab' => $activeTab,
            'reportGroupJid' => $reportGroupJid,
            'baseUrl' => $baseUrl,
            'apiKey' => $apiKey,
            'profile' => $profile,
            'payment' => $payment,
            'moota' => $moota,
            'users' => $users,
            'pushStats' => [
                'total' => PushSubscription::count(),
                'admin' => PushSubscription::where('role_group', 'admin')->count(),
                'donor' => PushSubscription::where('role_group', 'donor')->count(),
            ],
            'publishedInfos' => Announcement::where('is_published', true)
                ->latest('published_at')
                ->limit(20)
                ->get(['id', 'title', 'slug', 'excerpt', 'image_path'])
                ->map(fn (Announcement $a) => [
                    'id' => $a->id,
                    'title' => $a->title,
                    'slug' => $a->slug,
                    'excerpt' => $a->excerpt,
                    'image_url' => $a->image_url,
                    'url' => route('public.infos.show', $a->slug, false),
                ]),
        ]);
    }

    public function groups(WaResponderService $waResponder): JsonResponse
    {
        try {
            $groups = $waResponder->getGroups();

            return response()->json([
                'groups' => is_array($groups) ? $groups : [],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'groups' => [],
                'error' => 'Gagal mengambil daftar grup dari WaResponder: ' . $e->getMessage(),
            ], 502);
        }
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'report_group_jid' => ['required', 'string', 'max:120'],
            'base_url' => ['nullable', 'url', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:255'],
        ]);

        Setting::setValue('waresponder_report_group_jid', trim($validated['report_group_jid']));

        if (! empty($validated['base_url'])) {
            Setting::setValue('waresponder_base_url', rtrim(trim($validated['base_url']), '/'));
        }
        if (! empty($validated['api_key'])) {
            Setting::setValue('waresponder_api_key', trim($validated['api_key']));
        }

        return back()->with('success', 'Pengaturan WhatsApp & grup laporan harian berhasil disimpan.');
    }

    public function sendTest(Request $request, WaResponderService $waResponder): RedirectResponse
    {
        $validated = $request->validate([
            'target' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $waResponder->sendText($validated['target'], $validated['message']);

            return back()->with('success', 'Pesan tes WhatsApp berhasil dikirim.');
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal mengirim pesan tes: ' . $e->getMessage());
        }
    }

    public function sendDailyNow(): RedirectResponse
    {
        try {
            Artisan::call('app:send-daily-report');

            return back()->with('success', 'Rekap laporan harian berhasil dipicu dan dikirim ke Grup WA.');
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal mengirim laporan harian: ' . $e->getMessage());
        }
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'brand_name' => ['required', 'string', 'max:80'],
            'brand_subtitle' => ['required', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:150'],
            'tagline' => ['required', 'string', 'max:200'],
            'address' => ['required', 'string', 'max:300'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'hours' => ['nullable', 'string', 'max:120'],
            'leader_name' => ['nullable', 'string', 'max:150'],
            'social_facebook' => ['nullable', 'string', 'max:255'],
            'social_instagram' => ['nullable', 'string', 'max:255'],
            'social_youtube' => ['nullable', 'string', 'max:255'],
            'social_tiktok' => ['nullable', 'string', 'max:255'],
            'legal_sk_kemenkumham' => ['nullable', 'string', 'max:200'],
            'legal_sk_baznas' => ['nullable', 'string', 'max:200'],
            'legal_npwp' => ['nullable', 'string', 'max:120'],
            'legal_akta_notaris' => ['nullable', 'string', 'max:200'],
            'privacy_policy' => ['nullable', 'string', 'max:15000'],
            'terms_conditions' => ['nullable', 'string', 'max:15000'],
            'google_maps_url' => ['nullable', 'string', 'max:500'],
            'google_maps_embed' => ['nullable', 'string', 'max:1500'],
            'receipt_template' => ['nullable', 'in:modern,classic'],
            'receipt_bank_info' => ['nullable', 'string', 'max:300'],
            'receipt_quote' => ['nullable', 'string', 'max:1000'],
            'receipt_checklist_items' => ['nullable', 'string', 'max:600'],
            'receipt_stamp' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_receipt_stamp' => ['boolean'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'remove_logo' => ['boolean'],
        ]);

        $logoPath = Setting::getValue('institution_logo_path');
        if ($request->boolean('remove_logo') && $logoPath) {
            Storage::disk('public')->delete($logoPath);
            $logoPath = null;
        }
        if ($request->hasFile('logo')) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $request->file('logo')->store('branding', 'public');
        }

        $stampPath = Setting::getValue('receipt_stamp_path');
        if ($request->boolean('remove_receipt_stamp') && $stampPath) {
            Storage::disk('public')->delete($stampPath);
            $stampPath = null;
        }
        if ($request->hasFile('receipt_stamp')) {
            if ($stampPath) {
                Storage::disk('public')->delete($stampPath);
            }
            $stampPath = $request->file('receipt_stamp')->store('branding', 'public');
        }

        Setting::setValue('brand_name', $validated['brand_name']);
        Setting::setValue('brand_subtitle', $validated['brand_subtitle']);
        Setting::setValue('institution_name', $validated['name']);
        Setting::setValue('institution_tagline', $validated['tagline']);
        Setting::setValue('institution_address', $validated['address']);
        Setting::setValue('institution_phone', $validated['phone'] ?? '');
        Setting::setValue('institution_email', $validated['email'] ?? '');
        Setting::setValue('institution_hours', $validated['hours'] ?? '');
        Setting::setValue('institution_leader_name', $validated['leader_name'] ?? '');
        Setting::setValue('social_facebook', trim((string) ($validated['social_facebook'] ?? '')));
        Setting::setValue('social_instagram', trim((string) ($validated['social_instagram'] ?? '')));
        Setting::setValue('social_youtube', trim((string) ($validated['social_youtube'] ?? '')));
        Setting::setValue('social_tiktok', trim((string) ($validated['social_tiktok'] ?? '')));
        Setting::setValue('legal_sk_kemenkumham', trim((string) ($validated['legal_sk_kemenkumham'] ?? '')));
        Setting::setValue('legal_sk_baznas', trim((string) ($validated['legal_sk_baznas'] ?? '')));
        Setting::setValue('legal_npwp', trim((string) ($validated['legal_npwp'] ?? '')));
        Setting::setValue('legal_akta_notaris', trim((string) ($validated['legal_akta_notaris'] ?? '')));
        if (array_key_exists('privacy_policy', $validated)) {
            Setting::setValue('privacy_policy', (string) ($validated['privacy_policy'] ?? ''));
        }
        if (array_key_exists('terms_conditions', $validated)) {
            Setting::setValue('terms_conditions', (string) ($validated['terms_conditions'] ?? ''));
        }
        if (array_key_exists('google_maps_url', $validated)) {
            Setting::setValue('google_maps_url', trim((string) ($validated['google_maps_url'] ?? '')));
        }
        if (array_key_exists('google_maps_embed', $validated)) {
            Setting::setValue('google_maps_embed', $this->sanitizeGoogleMapsEmbed((string) ($validated['google_maps_embed'] ?? '')));
        }
        if (! empty($validated['receipt_template'])) {
            Setting::setValue('receipt_template', $validated['receipt_template']);
        }
        if (array_key_exists('receipt_bank_info', $validated)) {
            Setting::setValue('receipt_bank_info', trim((string) ($validated['receipt_bank_info'] ?? '')));
        }
        if (array_key_exists('receipt_quote', $validated)) {
            Setting::setValue('receipt_quote', trim((string) ($validated['receipt_quote'] ?? '')));
        }
        if (array_key_exists('receipt_checklist_items', $validated)) {
            Setting::setValue('receipt_checklist_items', trim((string) ($validated['receipt_checklist_items'] ?? '')));
        }
        Setting::setValue('institution_logo_path', $logoPath);
        Setting::setValue('receipt_stamp_path', $stampPath);

        return back()->with('success', 'Logo, profil, footer & legalitas lembaga berhasil diperbarui.');
    }

    protected function sanitizeGoogleMapsEmbed(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/src=["\']([^"\']+)["\']/i', $trimmed, $m)) {
            $trimmed = trim($m[1]);
        }

        if (! preg_match('#^https://(www\.)?(google\.com|maps\.google\.com)/maps#i', $trimmed)) {
            return '';
        }

        return $trimmed;
    }

    public static function defaultPrivacyPolicy(): string
    {
        return "1. Pengumpulan Data Donatur\nLAZ Al Azhar Perwakilan Cilacap mengumpulkan data dasar donatur (nama, nomor WhatsApp, email opsional, serta nominal dan tujuan akad ZISWAF) semata-mata untuk kepentingan pencatatan transaksi syariah, penerbitan E-Kwitansi resmi, pengiriman doa program, dan laporan penyaluran.\n\n2. Keamanan Transaksi & Pembayaran\nSeluruh pembayaran digital (QRIS Dinamis & Virtual Account) diproses secara terenkripsi melalui payment gateway berlisensi (Midtrans). Kami tidak pernah menyimpan PIN, CVV, atau kredensial perbankan donatur.\n\n3. Hak Privasi & Kerahasiaan\nDonatur dapat memilih opsi 'Hamba Allah' (anonim) agar nama tidak ditampilkan di daftar donatur publik. Data pribadi tidak pernah dijual atau dibagikan kepada pihak ketiga di luar kepentingan audit kepatuhan syariah & pelaporan resmi.\n\n4. Notifikasi Web Push & Lokasi Ibadah\nData lokasi GPS pada fitur Jadwal Sholat hanya digunakan untuk mencocokkan waktu sholat Kemenag kota Anda dan tidak dilacak secara permanen tanpa izin.";
    }

    public static function defaultTermsConditions(): string
    {
        return "1. Akad Penghimpunan Dana (ZISWAF)\nSetiap dana yang disalurkan melalui platform ini akan dicatat dan dipisahkan secara transparan per program dan jenis akad (Zakat, Infak, Sedekah, Wakaf, dan Kemanusiaan) sesuai standar akuntansi PSAK 109.\n\n2. Penyaluran & Transparansi\nDana yang terkumpul disalurkan kepada mustahik yang berhak sesuai asnaf dan program pilihan donatur, disertai dokumentasi dan laporan periodik pada menu Laporan.\n\n3. Konfirmasi & E-Kwitansi\nSetelah pembayaran terverifikasi oleh payment gateway, sistem akan menerbitkan E-Kwitansi PDF bertanda tangan elektronik serta mengirimkan notifikasi terima kasih dan doa melalui WhatsApp.\n\n4. Layanan Publik Gratis\nFitur Pojok Ibadah (Jadwal Sholat, Al-Qur'an Digital 30 Juz, Target Hafalan, Dzikir, serta E-Book/Video Tausyiah) disediakan gratis sebagai layanan umat dari LAZ Al Azhar Cilacap dan tidak boleh disalahgunakan untuk tujuan komersial.";
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'role' => ['required', 'in:super_admin,admin_keuangan,admin_program,pimpinan'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Pengguna admin baru berhasil ditambahkan.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'in:super_admin,admin_keuangan,admin_program,pimpinan'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return back()->with('success', 'Data pengguna admin berhasil diperbarui.');
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return back()->with('error', 'Tidak dapat menghapus akun yang sedang digunakan.');
        }

        $user->delete();

        return back()->with('success', 'Pengguna admin berhasil dihapus.');
    }

    public function updatePayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'midtrans_enabled' => ['sometimes', 'boolean'],
            'is_production' => ['required', 'boolean'],
            'server_key' => ['nullable', 'string', 'max:255'],
            'client_key' => ['nullable', 'string', 'max:255'],
        ]);

        if (array_key_exists('midtrans_enabled', $validated)) {
            Setting::setValue('midtrans_enabled', $validated['midtrans_enabled'] ? '1' : '0');
        }
        Setting::setValue('midtrans_is_production', $validated['is_production'] ? '1' : '0');
        if (array_key_exists('server_key', $validated) && $validated['server_key'] !== null) {
            Setting::setValue('midtrans_server_key', trim($validated['server_key']));
        }
        if (array_key_exists('client_key', $validated) && $validated['client_key'] !== null) {
            Setting::setValue('midtrans_client_key', trim($validated['client_key']));
        }

        return back()->with('success', 'Pengaturan Midtrans berhasil disimpan.');
    }

    public function updateMoota(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'secret_token' => ['nullable', 'string', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'accounts' => ['nullable', 'array', 'max:10'],
            'accounts.*.bank_code' => ['required_with:accounts', 'string', 'max:30'],
            'accounts.*.bank_name' => ['required_with:accounts', 'string', 'max:100'],
            'accounts.*.account_number' => ['required_with:accounts', 'string', 'max:50'],
            'accounts.*.account_holder' => ['required_with:accounts', 'string', 'max:150'],
            'accounts.*.moota_bank_id' => ['nullable', 'string', 'max:80'],
        ]);

        $accounts = collect($validated['accounts'] ?? [])
            ->map(fn ($row) => [
                'bank_code' => strtolower(trim((string) $row['bank_code'])),
                'bank_name' => trim((string) $row['bank_name']),
                'account_number' => trim((string) $row['account_number']),
                'account_holder' => trim((string) $row['account_holder']),
                'moota_bank_id' => trim((string) ($row['moota_bank_id'] ?? '')),
            ])
            ->filter(fn ($row) => $row['account_number'] !== '')
            ->values()
            ->all();

        if ($validated['enabled'] && empty($accounts)) {
            return back()->withErrors([
                'accounts' => 'Tambahkan minimal 1 rekening bank lembaga sebelum mengaktifkan Moota.',
            ]);
        }

        Setting::setValue('moota_enabled', $validated['enabled'] ? '1' : '0');
        Setting::setValue('moota_secret_token', trim((string) ($validated['secret_token'] ?? '')));
        Setting::setValue('moota_api_key', trim((string) ($validated['api_key'] ?? '')));
        Setting::setValue('moota_accounts', json_encode($accounts, JSON_UNESCAPED_UNICODE));

        return back()->with('success', 'Pengaturan Transfer Bank Moota (Biaya 0%) berhasil disimpan.');
    }

    public function testMoota(MootaService $moota): RedirectResponse
    {
        try {
            $banks = $moota->fetchRemoteBanks();

            return back()->with('success', 'Koneksi API Moota berhasil! Ditemukan ' . count($banks) . ' rekening terdaftar.');
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal terhubung ke API Moota: ' . $e->getMessage());
        }
    }

    public function mootaBanks(MootaService $moota): JsonResponse
    {
        try {
            return response()->json([
                'banks' => $moota->fetchRemoteBanks(),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'banks' => [],
                'message' => 'Gagal mengambil daftar rekening Moota: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function testPayment(MidtransService $midtrans): RedirectResponse
    {
        $serverKey = $midtrans->serverKey();
        if ($serverKey === '' || str_contains($serverKey, 'xxxx')) {
            return back()->with('error', 'Server Key Midtrans masih placeholder/kosong. Masukkan key Sandbox atau Production yang valid terlebih dahulu.');
        }

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(10)
                ->get($midtrans->baseUrl() . '/TEST-CHECK-STATUS-000/status');

            // 404 (transaction doesn't exist) means auth succeeded! 401 means invalid key.
            if ($response->status() === 401) {
                return back()->with('error', 'Koneksi Midtrans gagal: Server Key tidak valid (401 Unauthorized).');
            }

            return back()->with('success', 'Koneksi ke Midtrans ' . ($midtrans->isProduction() ? 'Production' : 'Sandbox') . ' terverifikasi (Server Key valid).');
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal menghubungi Midtrans: ' . $e->getMessage());
        }
    }
}
