<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Jobs\SendWaNotificationJob;
use App\Models\Announcement;
use App\Models\Disbursement;
use App\Models\Donor;
use App\Models\FundCategory;
use App\Models\HeroSlide;
use App\Models\Program;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\MidtransService;
use App\Services\MootaService;
use App\Services\PrayerVoiceService;
use App\Services\ReportService;
use App\Services\WaResponderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class DonationController extends Controller
{
    public function index(Request $request): Response
    {
        $categoryId = $request->integer('category_id') ?: null;
        $search = trim((string) $request->string('search'));

        $categories = FundCategory::orderBy('id')->get();
        $programs = $this->queryPrograms($categoryId, $search);
        $featuredPrograms = $programs->where('is_featured', true)->values();

        $totalCollected = (int) Transaction::where('status', 'paid')->sum('gross_amount');
        $totalDonors = (int) Transaction::where('status', 'paid')->distinct('donor_id')->count('donor_id');
        $totalDisbursed = (int) Disbursement::sum('amount');

        $customSlides = HeroSlide::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (HeroSlide $s) => [
                'id' => "slide-{$s->id}",
                'badge_text' => $s->badge_text,
                'title' => $s->title,
                'subtitle' => $s->subtitle ?: 'Salurkan kebaikan Anda secara transparan, aman, dan instan via QRIS & Virtual Account.',
                'image_url' => $s->resolved_image_url,
                'cta_label' => $s->cta_label,
                'target_url' => $s->target_url,
                'theme_color' => $s->theme_color,
            ])
            ->values();

        if ($customSlides->isEmpty()) {
            $sourcePrograms = $featuredPrograms->isNotEmpty() ? $featuredPrograms : $programs->take(4);
            $customSlides = $sourcePrograms->map(fn (array $p, int $idx) => [
                'id' => "prog-{$p['id']}",
                'badge_text' => $p['is_featured'] ? 'Program Unggulan' : ($p['category']['name'] ?? 'Program Kebaikan'),
                'title' => $p['title'],
                'subtitle' => \Illuminate\Support\Str::limit((string) ($p['description'] ?? ''), 120)
                    ?: 'Donasi instan tanpa login via QRIS Dinamis & Virtual Account, lengkap dengan E-Kwitansi & doa otomatis.',
                'image_url' => $p['image_url'] ?: '/images/hero-santri.jpg',
                'cta_label' => 'Donasi Sekarang',
                'target_url' => route('programs.show', $p['slug'], false),
                'theme_color' => $idx === 0 ? 'blue' : ($idx % 2 === 1 ? 'emerald' : 'amber'),
            ])->values();
        }

        return Inertia::render('Public/Home', [
            'categories' => $categories,
            'programs' => $programs,
            'featuredPrograms' => $featuredPrograms,
            'heroSlides' => $customSlides,
            'filters' => [
                'category_id' => $categoryId,
                'search' => $search,
            ],
            'stats' => [
                'total_collected' => $totalCollected,
                'total_donors' => $totalDonors,
                'total_programs' => $programs->count(),
                'total_disbursed' => $totalDisbursed,
            ],
            'latestInfos' => Announcement::where('is_published', true)
                ->latest('published_at')
                ->limit(3)
                ->get()
                ->map(fn (Announcement $a) => [
                    'id' => $a->id,
                    'title' => $a->title,
                    'slug' => $a->slug,
                    'category' => $a->category,
                    'excerpt' => $a->excerpt,
                    'image_url' => $a->image_url,
                    'published_at' => $a->published_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
                ]),
        ]);
    }

    public function programs(Request $request): Response
    {
        $categoryId = $request->integer('category_id') ?: null;
        $search = trim((string) $request->string('search'));

        return Inertia::render('Public/Programs', [
            'categories' => FundCategory::orderBy('id')->get(),
            'programs' => $this->queryPrograms($categoryId, $search),
            'filters' => [
                'category_id' => $categoryId,
                'search' => $search,
            ],
        ]);
    }

    public function reports(Request $request, ReportService $reportService): Response
    {
        $report = $reportService->getReportData($request->only(['start_date', 'end_date', 'category_id']));

        $documentations = Disbursement::with(['program.category'])
            ->latest('disbursed_at')
            ->latest('id')
            ->limit(24)
            ->get()
            ->map(fn (Disbursement $d) => [
                'id' => $d->id,
                'program_title' => $d->program?->title,
                'program_code' => $d->program?->code,
                'category_name' => $d->program?->category?->name,
                'amount' => (int) $d->amount,
                'disbursed_at' => $d->disbursed_at?->translatedFormat('d M Y'),
                'description' => $d->description,
                'proof_url' => $d->proof_file_path ? asset('storage/' . $d->proof_file_path) : null,
            ]);

        return Inertia::render('Public/Reports', [
            'report' => $report,
            'categories' => FundCategory::orderBy('id')->get(),
            'documentations' => $documentations,
        ]);
    }

    public function publicReportPdf(Request $request, ReportService $reportService): HttpResponse
    {
        $report = $reportService->getReportData($request->only(['start_date', 'end_date', 'category_id']));
        $pdf = Pdf::loadView('pdf.program-report', ['report' => $report])->setPaper('a4', 'landscape');

        return $pdf->download("Transparansi-LAZ-Cilacap-{$report['filters']['start_date']}.pdf");
    }

    public function prayers(): Response
    {
        $programVoices = Program::with('category')
            ->where('status', 'active')
            ->whereNotNull('prayer_voice_path')
            ->get()
            ->map(fn (Program $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'title' => $p->title,
                'category_name' => $p->category?->name,
                'prayer_text' => $p->renderPrayerText('Sahabat Dermawan', 100000),
                'voice_url' => asset('storage/' . $p->prayer_voice_path),
            ]);

        return Inertia::render('Public/Prayers', [
            'programVoices' => $programVoices,
        ]);
    }

    public function zakatCalculator(): Response
    {
        $programs = Program::with('category')
            ->where('status', 'active')
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->get()
            ->map(fn (Program $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'category_name' => $p->category?->name ?? 'ZISWAF',
                'category_code' => $p->category?->code ?? '',
            ]);

        return Inertia::render('Public/ZakatCalculator', [
            'programs' => $programs,
        ]);
    }

    public function aamiinPrayer(TransactionItem $transactionItem)
    {
        $transactionItem->increment('aamiin_count');

        return response()->json([
            'aamiin_count' => (int) $transactionItem->aamiin_count,
        ]);
    }

    public function contact(): Response
    {
        return Inertia::render('Public/Contact');
    }

    public function privacyPolicy(): Response
    {
        return Inertia::render('Public/LegalPage', [
            'type' => 'privacy',
            'title' => 'Kebijakan Privasi',
            'content' => \App\Models\Setting::getValue(
                'privacy_policy',
                \App\Http\Controllers\Admin\WhatsappSettingController::defaultPrivacyPolicy()
            ),
        ]);
    }

    public function termsConditions(): Response
    {
        return Inertia::render('Public/LegalPage', [
            'type' => 'terms',
            'title' => 'Syarat & Ketentuan',
            'content' => \App\Models\Setting::getValue(
                'terms_conditions',
                \App\Http\Controllers\Admin\WhatsappSettingController::defaultTermsConditions()
            ),
        ]);
    }

    public function infos(Request $request): Response
    {
        $category = trim((string) $request->string('category'));

        $announcements = Announcement::where('is_published', true)
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest('published_at')
            ->latest('id')
            ->get()
            ->map(fn (Announcement $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'slug' => $a->slug,
                'category' => $a->category,
                'excerpt' => $a->excerpt,
                'image_url' => $a->image_url,
                'published_at' => $a->published_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
            ]);

        $categories = Announcement::where('is_published', true)
            ->distinct()
            ->pluck('category')
            ->values();

        return Inertia::render('Public/Infos', [
            'announcements' => $announcements,
            'categories' => $categories,
            'selectedCategory' => $category,
        ]);
    }

    public function infoShow(Request $request, Announcement $announcement): Response
    {
        abort_unless($announcement->is_published, 404);

        $announcement->increment('views_count');
        if ($request->query('ref') === 'wa') {
            $announcement->increment('wa_clicks_count');
        }

        return Inertia::render('Public/InfoDetail', [
            'announcement' => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'slug' => $announcement->slug,
                'category' => $announcement->category,
                'excerpt' => $announcement->excerpt,
                'content' => $announcement->content,
                'image_url' => $announcement->image_url,
                'cta_label' => $announcement->cta_label,
                'cta_url' => $announcement->cta_url,
                'published_at' => $announcement->published_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            ],
        ]);
    }

    protected function queryPrograms(?int $categoryId, string $search)
    {
        return Program::with('category')
            ->where('status', 'active')
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->withSum([
                'transactionItems as collected_amount' => fn ($q) => $q->whereHas(
                    'transaction',
                    fn ($t) => $t->where('status', 'paid')
                ),
            ], 'amount')
            ->withCount([
                'transactionItems as donor_count' => fn ($q) => $q->whereHas(
                    'transaction',
                    fn ($t) => $t->where('status', 'paid')
                ),
            ])
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->get()
            ->map(fn (Program $program) => [
                'id' => $program->id,
                'code' => $program->code,
                'title' => $program->title,
                'slug' => $program->slug,
                'description' => $program->description,
                'image_url' => $program->image_path ? asset('storage/' . $program->image_path) : null,
                'target_amount' => (int) $program->target_amount,
                'collected_amount' => (int) ($program->collected_amount ?? 0),
                'donor_count' => (int) ($program->donor_count ?? 0),
                'is_featured' => (bool) $program->is_featured,
                'category' => $program->category ? [
                    'id' => $program->category->id,
                    'name' => $program->category->name,
                    'code' => $program->category->code,
                ] : null,
            ]);
    }

    public function show(Program $program, MidtransService $midtrans, MootaService $moota): Response
    {
        $program->load('category');

        $collectedAmount = (int) $program->transactionItems()
            ->whereHas('transaction', fn ($q) => $q->where('status', 'paid'))
            ->sum('amount');

        $disbursedAmount = (int) $program->disbursements()->sum('amount');

        $recentDonations = TransactionItem::with(['transaction.donor'])
            ->where('program_id', $program->id)
            ->whereHas('transaction', fn ($q) => $q->where('status', 'paid'))
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(fn (TransactionItem $item) => [
                'id' => $item->id,
                'donor_name' => $item->transaction->display_donor_name,
                'amount' => (int) $item->amount,
                'prayer_message' => $item->prayer_message,
                'aamiin_count' => (int) ($item->aamiin_count ?? 0),
                'paid_at' => $item->transaction->paid_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            ]);

        $disbursements = $program->disbursements()
            ->latest('disbursed_at')
            ->limit(10)
            ->get()
            ->map(fn ($d) => [
                'id' => $d->id,
                'amount' => (int) $d->amount,
                'disbursed_at' => $d->disbursed_at?->translatedFormat('d M Y'),
                'description' => $d->description,
                'proof_url' => $d->proof_file_path ? asset('storage/' . $d->proof_file_path) : null,
            ]);

        return Inertia::render('Public/ProgramDetail', [
            'program' => [
                'id' => $program->id,
                'code' => $program->code,
                'title' => $program->title,
                'slug' => $program->slug,
                'description' => $program->description,
                'image_url' => $program->image_path ? asset('storage/' . $program->image_path) : null,
                'target_amount' => (int) $program->target_amount,
                'collected_amount' => $collectedAmount,
                'disbursed_amount' => $disbursedAmount,
                'status' => $program->status,
                'category' => $program->category,
            ],
            'recentDonations' => $recentDonations,
            'disbursements' => $disbursements,
            'paymentOptions' => [
                'midtrans_enabled' => $midtrans->isEnabled(),
                'moota_enabled' => $moota->isEnabled(),
                'moota_accounts' => $moota->accounts(),
            ],
        ]);
    }

    public function store(
        Request $request,
        MidtransService $midtransService,
        MootaService $mootaService,
        WaResponderService $waResponder
    ): RedirectResponse {
        $validated = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'amount' => ['required', 'integer', 'min:10000', 'max:1000000000'],
            'donor_name' => ['required', 'string', 'max:120'],
            'is_anonymous' => ['boolean'],
            'phone_whatsapp' => ['required', 'string', 'min:9', 'max:25'],
            'email' => ['nullable', 'email', 'max:120'],
            'prayer_message' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:qris,bank_transfer,moota'],
            'payment_channel' => ['required', 'string', 'max:40'],
        ], [
            'amount.min' => 'Nominal donasi minimal adalah Rp 10.000.',
            'phone_whatsapp.required' => 'Nomor WhatsApp wajib diisi untuk pengiriman QRIS & E-Kwitansi.',
        ]);

        $program = Program::findOrFail($validated['program_id']);
        if ($program->status !== 'active') {
            return back()->withErrors(['program_id' => 'Program donasi ini sudah tidak aktif.']);
        }

        $normalizedPhone = $waResponder->normalizePhone($validated['phone_whatsapp']);
        if (strlen($normalizedPhone) < 10) {
            return back()->withErrors(['phone_whatsapp' => 'Format nomor WhatsApp tidak valid.']);
        }

        $paymentMethod = $validated['payment_method'];

        if ($paymentMethod === 'moota') {
            if (! $mootaService->isEnabled()) {
                return back()->withErrors(['payment_method' => 'Pembayaran Transfer Bank Moota belum diaktifkan.']);
            }

            $account = $mootaService->findAccountByBankCode($validated['payment_channel']);
            if (! $account) {
                return back()->withErrors(['payment_channel' => 'Rekening bank tujuan belum tersedia.']);
            }

            try {
                $transaction = DB::transaction(function () use ($validated, $normalizedPhone, $program, $account, $mootaService) {
                    $donor = Donor::firstOrCreate(
                        ['phone_whatsapp' => $normalizedPhone],
                        [
                            'name' => $validated['donor_name'],
                            'email' => $validated['email'] ?? null,
                        ]
                    );

                    $donor->update([
                        'name' => $validated['donor_name'],
                        'email' => $validated['email'] ?? $donor->email,
                    ]);

                    $amount = (int) $validated['amount'];
                    $uniqueCode = $mootaService->allocateUniqueCode($amount);

                    $transaction = Transaction::create([
                        'invoice_number' => Transaction::generateInvoiceNumber(),
                        'donor_id' => $donor->id,
                        'is_anonymous' => (bool) ($validated['is_anonymous'] ?? false),
                        'gross_amount' => $amount,
                        'admin_fee' => 0,
                        'net_amount' => $amount,
                        'payment_type' => 'bank_transfer',
                        'payment_channel' => 'moota_' . $account['bank_code'],
                        'status' => 'pending',
                    ]);

                    TransactionItem::create([
                        'transaction_id' => $transaction->id,
                        'program_id' => $program->id,
                        'amount' => $amount,
                        'prayer_message' => $validated['prayer_message'] ?? null,
                    ]);

                    return $mootaService->prepareTransfer($transaction, $account, $uniqueCode);
                });

                $request->session()->put('donor_id', $transaction->donor_id);
                SendWaNotificationJob::dispatch('checkout_instruction', $transaction->id);

                return redirect()->route('donations.status', $transaction->invoice_number);
            } catch (Throwable $e) {
                Log::error('Checkout donasi Moota gagal: ' . $e->getMessage());

                return back()->withInput()->with('error', 'Maaf, gagal membuat instruksi transfer: ' . $e->getMessage());
            }
        }

        $paymentType = $paymentMethod;
        $paymentChannel = $paymentType === 'qris' ? 'qris' : $validated['payment_channel'];
        if ($paymentType === 'bank_transfer') {
            if (! in_array($paymentChannel, ['bsi', 'bri', 'bni', 'mandiri', 'bca'], true)) {
                return back()->withErrors(['payment_channel' => 'Pilih bank Virtual Account yang valid.']);
            }
        }

        try {
            $transaction = DB::transaction(function () use ($validated, $normalizedPhone, $program, $paymentType, $paymentChannel) {
                $donor = Donor::firstOrCreate(
                    ['phone_whatsapp' => $normalizedPhone],
                    [
                        'name' => $validated['donor_name'],
                        'email' => $validated['email'] ?? null,
                    ]
                );

                $donor->update([
                    'name' => $validated['donor_name'],
                    'email' => $validated['email'] ?? $donor->email,
                ]);

                $amount = (int) $validated['amount'];

                $transaction = Transaction::create([
                    'invoice_number' => Transaction::generateInvoiceNumber(),
                    'donor_id' => $donor->id,
                    'is_anonymous' => (bool) ($validated['is_anonymous'] ?? false),
                    'gross_amount' => $amount,
                    'admin_fee' => 0,
                    'net_amount' => $amount,
                    'payment_type' => $paymentType,
                    'payment_channel' => $paymentChannel,
                    'status' => 'pending',
                ]);

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'program_id' => $program->id,
                    'amount' => $amount,
                    'prayer_message' => $validated['prayer_message'] ?? null,
                ]);

                return $transaction;
            });

            $transaction = $midtransService->charge($transaction);

            // Auto-create/bind Donor session on checkout so first-time donors instantly access their history
            $request->session()->put('donor_id', $transaction->donor_id);

            SendWaNotificationJob::dispatch('checkout_instruction', $transaction->id);

            return redirect()->route('donations.status', $transaction->invoice_number);
        } catch (Throwable $e) {
            Log::error('Checkout donasi gagal: ' . $e->getMessage(), [
                'program_id' => $program->id,
            ]);

            if (isset($transaction) && $transaction instanceof Transaction) {
                $transaction->update(['status' => 'failed']);
            }

            return back()->withInput()->with('error', 'Maaf, gagal memproses pembayaran ke payment gateway: ' . $e->getMessage());
        }
    }

    public function status(string $invoiceNumber, MidtransService $midtrans, MootaService $moota): Response
    {
        $transaction = Transaction::with(['donor', 'items.program.category'])
            ->where('invoice_number', $invoiceNumber)
            ->firstOrFail();

        if ($transaction->status === 'pending') {
            $transaction = str_starts_with((string) $transaction->payment_channel, 'moota_')
                ? $moota->syncPendingTransaction($transaction)
                : $midtrans->syncPendingTransaction($transaction);
        }

        $receiptUrl = $transaction->status === 'paid'
            ? $transaction->shortReceiptUrl()
            : null;

        return Inertia::render('Public/PaymentStatus', [
            'transaction' => [
                'invoice_number' => $transaction->invoice_number,
                'donor_name' => $transaction->display_donor_name,
                'gross_amount' => (int) $transaction->gross_amount,
                'unique_code' => (int) ($transaction->unique_code ?? 0),
                'transfer_amount' => $transaction->transfer_amount ? (int) $transaction->transfer_amount : null,
                'moota_bank' => $transaction->midtrans_payload['moota_bank'] ?? null,
                'payment_type' => $transaction->payment_type,
                'payment_channel' => $transaction->payment_channel,
                'qr_url' => $transaction->qr_url,
                'va_number' => $transaction->va_number,
                'snap_token' => $transaction->midtrans_payload['snap_token'] ?? null,
                'snap_redirect_url' => $transaction->midtrans_payload['snap_redirect_url'] ?? null,
                'midtrans_client_key' => $midtrans->clientKey(),
                'midtrans_is_production' => $midtrans->isProduction(),
                'status' => $transaction->status,
                'paid_at' => $transaction->paid_at?->toIso8601String(),
                'expired_at' => $transaction->expired_at?->toIso8601String(),
                'receipt_url' => $receiptUrl,
                'prayer_response' => $this->buildPrayerResponse($transaction),
                'items' => $transaction->items->map(fn ($item) => [
                    'program_title' => $item->program->title,
                    'program_slug' => $item->program->slug,
                    'category_name' => $item->program->category?->name,
                    'amount' => (int) $item->amount,
                    'prayer_message' => $item->prayer_message,
                ]),
            ],
        ]);
    }

    public function statusApi(string $invoiceNumber, MidtransService $midtrans, MootaService $moota)
    {
        $transaction = Transaction::with(['donor', 'items.program'])
            ->where('invoice_number', $invoiceNumber)
            ->firstOrFail();

        if ($transaction->status === 'pending') {
            $transaction = str_starts_with((string) $transaction->payment_channel, 'moota_')
                ? $moota->syncPendingTransaction($transaction)
                : $midtrans->syncPendingTransaction($transaction);
        }

        return response()->json([
            'invoice_number' => $transaction->invoice_number,
            'status' => $transaction->status,
            'paid_at' => $transaction->paid_at?->toIso8601String(),
            'expired_at' => $transaction->expired_at?->toIso8601String(),
            'receipt_url' => $transaction->status === 'paid'
                ? $transaction->shortReceiptUrl()
                : null,
            'prayer_response' => $this->buildPrayerResponse($transaction),
        ]);
    }

    protected function buildPrayerResponse(Transaction $transaction): ?array
    {
        if ($transaction->status !== 'paid') {
            return null;
        }

        $primaryProgram = $transaction->items->first()?->program;
        if (! $primaryProgram) {
            return null;
        }

        $voicePath = app(PrayerVoiceService::class)->resolveEffectiveVoicePath($transaction);

        return [
            'text' => $primaryProgram->renderPrayerText($transaction->display_donor_name, (int) $transaction->gross_amount),
            'voice_url' => $voicePath ? asset('storage/' . $voicePath) : null,
            'program_title' => $primaryProgram->title,
        ];
    }
}
