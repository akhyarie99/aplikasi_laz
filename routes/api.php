<?php

use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\MootaWebhookController;
use App\Http\Controllers\Api\TelemetryController;
use App\Http\Controllers\Public\DonationController;
use App\Http\Controllers\Public\IslamicPortalController;
use App\Http\Controllers\Public\PartnershipController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])
    ->name('api.webhooks.midtrans');
Route::post('/webhooks/moota', [MootaWebhookController::class, 'handle'])
    ->name('api.webhooks.moota');

Route::get('/transactions/{invoiceNumber}/status', [DonationController::class, 'statusApi'])
    ->name('api.transactions.status');

Route::post('/pwa/track-install', [TelemetryController::class, 'trackPwaInstall'])
    ->name('api.pwa.track-install');
Route::post('/push/track/{uuid}/delivered', [TelemetryController::class, 'trackPushDelivered'])
    ->name('api.push.track-delivered');
Route::post('/push/track/{uuid}/clicked', [TelemetryController::class, 'trackPushClicked'])
    ->name('api.push.track-clicked');

Route::get('/islamic/prayer-schedule', [IslamicPortalController::class, 'prayerScheduleApi'])
    ->name('api.islamic.prayer-schedule');
Route::get('/islamic/detect-city', [IslamicPortalController::class, 'detectCityApi'])
    ->name('api.islamic.detect-city');
Route::get('/islamic/quran/{nomor}', [IslamicPortalController::class, 'quranSurahApi'])
    ->name('api.islamic.quran-surah');
Route::get('/islamic/tafsir/{nomor}', [IslamicPortalController::class, 'quranTafsirApi'])
    ->name('api.islamic.quran-tafsir');
Route::post('/islamic/video/{islamicContent}/view', [IslamicPortalController::class, 'trackVideoView'])
    ->name('api.islamic.video-view');
Route::get('/push/preferences', [IslamicPortalController::class, 'getPushPreferences'])
    ->name('api.push.preferences.get');
Route::post('/push/preferences', [IslamicPortalController::class, 'updatePushPreferences'])
    ->name('api.push.preferences.update');

Route::post('/prayers/{transactionItem}/aamiin', [DonationController::class, 'aamiinPrayer'])
    ->name('api.prayers.aamiin');
Route::post('/partners/{partner}/click-wa', [PartnershipController::class, 'trackWhatsappClick'])
    ->name('api.partners.click-wa');
