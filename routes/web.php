<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DisbursementController;
use App\Http\Controllers\Admin\DonorCategoryController;
use App\Http\Controllers\Admin\DonorController;
use App\Http\Controllers\Admin\HeroSlideController;
use App\Http\Controllers\Admin\IslamicContentController;
use App\Http\Controllers\Admin\MarketingAnalyticsController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\WhatsappSettingController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DeployController;
use App\Http\Controllers\Public\DonationController;
use App\Http\Controllers\Public\DonorPortalController;
use App\Http\Controllers\Public\IslamicPortalController;
use App\Http\Controllers\Public\PartnershipController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

// Shared Hosting Helpers (Storage Fallback without Symlink + Browser Setup & Cron)
Route::withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    \App\Http\Middleware\HandleInertiaRequests::class,
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
])->group(function () {
    Route::get('/storage/{path}', [DeployController::class, 'storageFallback'])
        ->where('path', '.*')
        ->name('storage.fallback');
    Route::get('/deploy-setup', [DeployController::class, 'setup'])->name('deploy.setup');
    Route::get('/cron/tick', [DeployController::class, 'cron'])->name('deploy.cron');
});

// PWA Manifest & Offline Fallback
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/offline', [PwaController::class, 'offline'])->name('pwa.offline');

// Web Push Subscriptions
Route::post('/push/subscribe', [PushSubscriptionController::class, 'subscribe'])->name('push.subscribe');
Route::post('/push/bind-donor', [PushSubscriptionController::class, 'bindDonor'])->name('push.bind-donor');
Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'unsubscribe'])->name('push.unsubscribe');

// Public Donation Flow (No Login Required)
Route::get('/', [DonationController::class, 'index'])->name('home');
Route::get('/program', [DonationController::class, 'programs'])->name('programs.index');
Route::get('/program/{program:slug}', [DonationController::class, 'show'])->name('programs.show');
Route::get('/laporan', [DonationController::class, 'reports'])->name('public.reports');
Route::get('/laporan/pdf', [DonationController::class, 'publicReportPdf'])->name('public.reports.pdf');
Route::get('/doa', [DonationController::class, 'prayers'])->name('public.prayers');
Route::get('/zakat', [DonationController::class, 'zakatCalculator'])->name('public.zakat');
Route::get('/kemitraan', [PartnershipController::class, 'index'])->name('public.partners');
Route::post('/kemitraan/daftar', [PartnershipController::class, 'apply'])->name('public.partners.apply');
Route::get('/kemitraan/{partner:slug}', [PartnershipController::class, 'show'])->name('public.partners.show');
Route::get('/ibadah', [IslamicPortalController::class, 'index'])->name('public.ibadah');
Route::get('/ibadah/ebook/{islamicContent}/download', [IslamicPortalController::class, 'downloadEbook'])->name('public.ibadah.ebook.download');
Route::get('/info', [DonationController::class, 'infos'])->name('public.infos.index');
Route::get('/info/{announcement:slug}', [DonationController::class, 'infoShow'])->name('public.infos.show');
Route::get('/kontak', [DonationController::class, 'contact'])->name('public.contact');
Route::get('/kebijakan-privasi', [DonationController::class, 'privacyPolicy'])->name('public.privacy');
Route::get('/syarat-ketentuan', [DonationController::class, 'termsConditions'])->name('public.terms');
Route::post('/donate', [DonationController::class, 'store'])->name('donations.store');
Route::get('/donasi/status/{invoiceNumber}', [DonationController::class, 'status'])->name('donations.status');

// Portal Donatur & Riwayat Donasi (Auto-Account + WhatsApp OTP)
Route::get('/donatur', [DonorPortalController::class, 'index'])->name('donor.portal');
Route::get('/notifications/inbox', [DonorPortalController::class, 'notificationsInbox'])->name('notifications.inbox');
Route::post('/donatur/otp', [DonorPortalController::class, 'requestOtp'])->name('donor.otp.request');
Route::post('/donatur/verify', [DonorPortalController::class, 'verifyOtp'])->name('donor.otp.verify');
Route::post('/donatur/profile', [DonorPortalController::class, 'updateProfile'])->name('donor.profile.update');
Route::post('/donatur/goal-reminders', [DonorPortalController::class, 'updateGoalAndReminders'])->name('donor.goal-reminders.update');
Route::post('/donatur/logout', [DonorPortalController::class, 'logout'])->name('donor.logout');

// Signed PDF E-Kwitansi & Public QR Verification
Route::get('/receipts/signed-url/{invoiceNumber}', [ReceiptController::class, 'download'])
    ->middleware('signed')
    ->name('receipts.pdf');
Route::get('/kw/{invoiceNumber}/{token}', [ReceiptController::class, 'shortDownload'])
    ->name('receipts.short');
Route::get('/verifikasi-kwitansi/{invoiceNumber}', [ReceiptController::class, 'verify'])
    ->name('receipts.verify');

// Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Admin Panel Routes (RBAC Protected)
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {
    // Shared Dashboard & Read-Only Reports (All staff roles including Pimpinan)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [MarketingAnalyticsController::class, 'index'])->name('analytics.marketing');
    Route::get('/reports/programs', [ReportController::class, 'index'])->name('reports.programs');
    Route::get('/reports/programs/{program}/transactions', [ReportController::class, 'programTransactions'])
        ->name('reports.programs.transactions');
    Route::get('/reports/programs/export/excel', [ReportController::class, 'exportExcel'])
        ->name('reports.programs.excel');
    Route::get('/reports/programs/export/pdf', [ReportController::class, 'exportPdf'])
        ->name('reports.programs.pdf');

    // Transactions View (Admin Keuangan, Pimpinan, Admin Program)
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaction}/receipt', [ReceiptController::class, 'adminDownload'])
        ->name('transactions.receipt');

    // Data Donatur (View/Export: All Admin & Pimpinan Read-Only; Import/Edit/Kategori/Broadcast: Admin Program, Admin Keuangan, Super Admin)
    Route::get('/donors', [DonorController::class, 'index'])->name('donors.index');
    Route::get('/donors/export', [DonorController::class, 'exportCsv'])->name('donors.export');
    Route::get('/donors/export/excel', [DonorController::class, 'exportExcel'])->name('donors.export-excel');
    Route::get('/donors/import/template', [DonorController::class, 'downloadImportTemplate'])->name('donors.import-template');
    Route::get('/donors/{donor}', [DonorController::class, 'show'])->name('donors.show');
    Route::middleware('role:admin_program,admin_keuangan')->group(function () {
        Route::post('/donors', [DonorController::class, 'store'])->name('donors.store');
        Route::post('/donors/import', [DonorController::class, 'importExcel'])->name('donors.import');
        Route::post('/donors/bulk-category', [DonorController::class, 'bulkAssignCategory'])->name('donors.bulk-category');
        Route::post('/donors/{donor}', [DonorController::class, 'update'])->name('donors.update');

        Route::post('/donor-categories', [DonorCategoryController::class, 'store'])->name('donor-categories.store');
        Route::put('/donor-categories/{donorCategory}', [DonorCategoryController::class, 'update'])->name('donor-categories.update');
        Route::delete('/donor-categories/{donorCategory}', [DonorCategoryController::class, 'destroy'])->name('donor-categories.destroy');
        Route::post('/donor-categories/{donorCategory}/broadcast-wa', [DonorCategoryController::class, 'broadcastWhatsapp'])->name('donor-categories.broadcast-wa');
        Route::post('/donor-broadcasts/{donorBroadcast}/cancel', [DonorCategoryController::class, 'cancelBroadcast'])->name('donor-broadcasts.cancel');
    });

    // Finance Write Operations (Admin Keuangan & Super Admin)
    Route::middleware('role:admin_keuangan')->group(function () {
        Route::get('/transactions/offline/create', [TransactionController::class, 'createOffline'])
            ->name('transactions.offline.create');
        Route::post('/transactions/offline', [TransactionController::class, 'storeOffline'])
            ->name('transactions.offline.store');
        Route::post('/transactions/{transaction}/resend-receipt', [TransactionController::class, 'resendReceipt'])
            ->name('transactions.resend-receipt');

        Route::get('/settings/whatsapp', [WhatsappSettingController::class, 'index'])->name('settings.whatsapp');
        Route::get('/settings/whatsapp/groups', [WhatsappSettingController::class, 'groups'])->name('settings.whatsapp.groups');
        Route::post('/settings/whatsapp', [WhatsappSettingController::class, 'update'])->name('settings.whatsapp.update');
        Route::post('/settings/whatsapp/test', [WhatsappSettingController::class, 'sendTest'])->name('settings.whatsapp.test');
        Route::post('/settings/whatsapp/daily-now', [WhatsappSettingController::class, 'sendDailyNow'])->name('settings.whatsapp.daily-now');
        Route::post('/settings/profile', [WhatsappSettingController::class, 'updateProfile'])->name('settings.profile.update');
        Route::post('/settings/users', [WhatsappSettingController::class, 'storeUser'])->name('settings.users.store');
        Route::put('/settings/users/{user}', [WhatsappSettingController::class, 'updateUser'])->name('settings.users.update');
        Route::delete('/settings/users/{user}', [WhatsappSettingController::class, 'destroyUser'])->name('settings.users.destroy');
        Route::post('/settings/payment', [WhatsappSettingController::class, 'updatePayment'])->name('settings.payment.update');
        Route::post('/settings/payment/test', [WhatsappSettingController::class, 'testPayment'])->name('settings.payment.test');
        Route::post('/settings/moota', [WhatsappSettingController::class, 'updateMoota'])->name('settings.moota.update');
        Route::post('/settings/moota/test', [WhatsappSettingController::class, 'testMoota'])->name('settings.moota.test');
        Route::get('/settings/moota/banks', [WhatsappSettingController::class, 'mootaBanks'])->name('settings.moota.banks');
        Route::post('/settings/push/broadcast', [PushSubscriptionController::class, 'sendBroadcast'])->name('settings.push.broadcast');
    });

    // Program Management (Admin Program, Admin Keuangan, Super Admin)
    Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
    Route::middleware('role:admin_program,admin_keuangan')->group(function () {
        Route::post('/programs/preview-voice', [ProgramController::class, 'previewVoice'])->name('programs.preview-voice');
        Route::post('/programs', [ProgramController::class, 'store'])->name('programs.store');
        Route::put('/programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
        Route::delete('/programs/{program}', [ProgramController::class, 'destroy'])->name('programs.destroy');
    });

    // Disbursements (Admin Keuangan & Admin Program can record; Pimpinan read-only)
    Route::get('/disbursements', [DisbursementController::class, 'index'])->name('disbursements.index');
    Route::middleware('role:admin_keuangan,admin_program')->group(function () {
        Route::post('/disbursements', [DisbursementController::class, 'store'])->name('disbursements.store');
        Route::delete('/disbursements/{disbursement}', [DisbursementController::class, 'destroy'])->name('disbursements.destroy');

        // Info & Pengumuman CRUD + 1-Click Broadcast
        Route::get('/infos', [AnnouncementController::class, 'index'])->name('infos.index');
        Route::post('/infos', [AnnouncementController::class, 'store'])->name('infos.store');
        Route::put('/infos/{announcement}', [AnnouncementController::class, 'update'])->name('infos.update');
        Route::delete('/infos/{announcement}', [AnnouncementController::class, 'destroy'])->name('infos.destroy');
        Route::post('/infos/{announcement}/broadcast-push', [AnnouncementController::class, 'broadcastPush'])->name('infos.broadcast-push');
        Route::post('/infos/{announcement}/broadcast-wa', [AnnouncementController::class, 'broadcastWhatsapp'])->name('infos.broadcast-wa');

        // Hero Banner & Slider Highlight Beranda
        Route::get('/hero-slides', [HeroSlideController::class, 'index'])->name('hero-slides.index');
        Route::post('/hero-slides', [HeroSlideController::class, 'store'])->name('hero-slides.store');
        Route::post('/hero-slides/{heroSlide}', [HeroSlideController::class, 'update'])->name('hero-slides.update');
        Route::delete('/hero-slides/{heroSlide}', [HeroSlideController::class, 'destroy'])->name('hero-slides.destroy');

        // Program Kemitraan Usaha & Promo Donatur
        Route::get('/partners', [PartnerController::class, 'index'])->name('partners.index');
        Route::post('/partners', [PartnerController::class, 'store'])->name('partners.store');
        Route::post('/partners/{partner}', [PartnerController::class, 'update'])->name('partners.update');
        Route::post('/partners/{partner}/approve', [PartnerController::class, 'approve'])->name('partners.approve');
        Route::post('/partners/{partner}/reject', [PartnerController::class, 'reject'])->name('partners.reject');
        Route::post('/partners/{partner}/broadcast-push', [PartnerController::class, 'broadcastPush'])->name('partners.broadcast-push');
        Route::delete('/partners/{partner}', [PartnerController::class, 'destroy'])->name('partners.destroy');

        // Pustaka Islami (E-Book PDF, Video Tausyiah, Hadits Hafalan & Dzikir Reminder)
        Route::get('/islamic-contents', [IslamicContentController::class, 'index'])->name('islamic-contents.index');
        Route::post('/islamic-contents', [IslamicContentController::class, 'storeContent'])->name('islamic-contents.store');
        Route::post('/islamic-contents/{islamicContent}', [IslamicContentController::class, 'updateContent'])->name('islamic-contents.update');
        Route::delete('/islamic-contents/{islamicContent}', [IslamicContentController::class, 'destroyContent'])->name('islamic-contents.destroy');
        Route::post('/islamic-contents/{islamicContent}/broadcast-push', [IslamicContentController::class, 'broadcastContentPush'])->name('islamic-contents.broadcast-push');
        Route::post('/hadiths', [IslamicContentController::class, 'storeHadith'])->name('hadiths.store');
        Route::put('/hadiths/{hadith}', [IslamicContentController::class, 'updateHadith'])->name('hadiths.update');
        Route::delete('/hadiths/{hadith}', [IslamicContentController::class, 'destroyHadith'])->name('hadiths.destroy');
        Route::post('/dzikir-reminder/trigger', [IslamicContentController::class, 'triggerDzikirReminder'])->name('dzikir-reminder.trigger');
    });
});
