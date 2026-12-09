<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Hadith;
use App\Models\IslamicContent;
use App\Models\PushSubscription;
use App\Services\IslamicApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IslamicPortalController extends Controller
{
    public function index(Request $request, IslamicApiService $apiService): Response
    {
        $cityId = (string) $request->query('city_id', IslamicApiService::DEFAULT_CITY_ID);
        $hadiths = Hadith::query()->orderBy('id')->get();
        $dailyHadith = $hadiths->isNotEmpty()
            ? $hadiths->values()->get(now('Asia/Jakarta')->dayOfYear % $hadiths->count())
            : null;

        $ebooks = IslamicContent::query()
            ->where('type', 'ebook')
            ->where('is_published', true)
            ->latest('id')
            ->get()
            ->map(fn (IslamicContent $item) => $this->formatContent($item));

        $videos = IslamicContent::query()
            ->where('type', 'video')
            ->where('is_published', true)
            ->latest('id')
            ->get()
            ->map(fn (IslamicContent $item) => $this->formatContent($item));

        return Inertia::render('Public/IslamicPortal', [
            'initialTab' => (string) $request->query('tab', 'sholat'),
            'prayerSchedule' => $apiService->getPrayerSchedule($cityId),
            'cities' => $apiService->getCities(),
            'surahs' => $apiService->getSurahList(),
            'hadiths' => $hadiths,
            'dailyHadith' => $dailyHadith,
            'ebooks' => $ebooks,
            'videos' => $videos,
        ]);
    }

    public function prayerScheduleApi(Request $request, IslamicApiService $apiService): JsonResponse
    {
        $cityId = (string) $request->query('city_id', IslamicApiService::DEFAULT_CITY_ID);
        $date = $request->query('date') ? (string) $request->query('date') : null;

        return response()->json($apiService->getPrayerSchedule($cityId, $date));
    }

    public function detectCityApi(Request $request, IslamicApiService $apiService): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $city = $apiService->detectCityFromCoordinates(
            (float) $validated['lat'],
            (float) $validated['lng']
        );

        if (! $city) {
            return response()->json([
                'found' => false,
                'message' => 'Wilayah kab/kota di Indonesia belum terdeteksi otomatis. Silakan pilih manual dari daftar.',
            ], 404);
        }

        return response()->json([
            'found' => true,
            'city' => $city,
            'schedule' => $apiService->getPrayerSchedule((string) $city['id']),
        ]);
    }

    public function quranSurahApi(int $nomor, IslamicApiService $apiService): JsonResponse
    {
        $surah = $apiService->getSurahDetail($nomor);
        if (! $surah) {
            return response()->json([
                'message' => 'Data surat Al-Qur\'an tidak tersedia saat ini. Periksa koneksi internet Anda.',
            ], 404);
        }

        return response()->json(['data' => $surah]);
    }

    public function quranTafsirApi(int $nomor, IslamicApiService $apiService): JsonResponse
    {
        $tafsir = $apiService->getSurahTafsir($nomor);
        if (! $tafsir) {
            return response()->json([
                'message' => 'Data tafsir Kemenag belum tersedia saat ini.',
            ], 404);
        }

        return response()->json(['data' => $tafsir]);
    }

    public function downloadEbook(IslamicContent $islamicContent): StreamedResponse
    {
        abort_unless($islamicContent->type === 'ebook' && $islamicContent->is_published && $islamicContent->file_path, 404);
        abort_unless(Storage::disk('public')->exists($islamicContent->file_path), 404);

        $islamicContent->increment('downloads_count');

        $filename = str($islamicContent->title)->slug() . '.pdf';

        return Storage::disk('public')->download($islamicContent->file_path, $filename);
    }

    public function trackVideoView(IslamicContent $islamicContent): JsonResponse
    {
        if ($islamicContent->type === 'video' && $islamicContent->is_published) {
            $islamicContent->increment('views_count');
        }

        return response()->json([
            'views_count' => $islamicContent->views_count,
        ]);
    }

    public function getPushPreferences(Request $request): JsonResponse
    {
        $endpoint = (string) $request->query('endpoint', '');
        if ($endpoint === '') {
            return response()->json(['found' => false]);
        }

        $sub = PushSubscription::where('endpoint', $endpoint)->first();
        if (! $sub) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'notify_dzikir_daily' => (bool) $sub->notify_dzikir_daily,
            'notify_prayer_times' => (bool) $sub->notify_prayer_times,
            'notify_sedekah_subuh' => (bool) $sub->notify_sedekah_subuh,
            'notify_friday_kahfi' => (bool) $sub->notify_friday_kahfi,
            'notify_fasting_sunnah' => (bool) $sub->notify_fasting_sunnah,
            'city_id' => $sub->city_id ?: IslamicApiService::DEFAULT_CITY_ID,
        ]);
    }

    public function updatePushPreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:500'],
            'notify_dzikir_daily' => ['required', 'boolean'],
            'notify_prayer_times' => ['required', 'boolean'],
            'notify_sedekah_subuh' => ['nullable', 'boolean'],
            'notify_friday_kahfi' => ['nullable', 'boolean'],
            'notify_fasting_sunnah' => ['nullable', 'boolean'],
            'city_id' => ['nullable', 'string', 'max:16'],
        ]);

        $sub = PushSubscription::where('endpoint', $validated['endpoint'])->first();
        if (! $sub) {
            return response()->json([
                'message' => 'Perangkat belum berlangganan Push Notif. Aktifkan notifikasi terlebih dahulu.',
            ], 404);
        }

        $sub->update([
            'notify_dzikir_daily' => $validated['notify_dzikir_daily'],
            'notify_prayer_times' => $validated['notify_prayer_times'],
            'notify_sedekah_subuh' => array_key_exists('notify_sedekah_subuh', $validated)
                ? (bool) $validated['notify_sedekah_subuh']
                : (bool) $sub->notify_sedekah_subuh,
            'notify_friday_kahfi' => array_key_exists('notify_friday_kahfi', $validated)
                ? (bool) $validated['notify_friday_kahfi']
                : (bool) $sub->notify_friday_kahfi,
            'notify_fasting_sunnah' => array_key_exists('notify_fasting_sunnah', $validated)
                ? (bool) $validated['notify_fasting_sunnah']
                : (bool) $sub->notify_fasting_sunnah,
            'city_id' => $validated['city_id'] ?: ($sub->city_id ?: IslamicApiService::DEFAULT_CITY_ID),
        ]);

        return response()->json([
            'status' => 'updated',
            'notify_dzikir_daily' => (bool) $sub->notify_dzikir_daily,
            'notify_prayer_times' => (bool) $sub->notify_prayer_times,
            'notify_sedekah_subuh' => (bool) $sub->notify_sedekah_subuh,
            'notify_friday_kahfi' => (bool) $sub->notify_friday_kahfi,
            'notify_fasting_sunnah' => (bool) $sub->notify_fasting_sunnah,
            'city_id' => $sub->city_id,
        ]);
    }

    protected function formatContent(IslamicContent $item): array
    {
        return [
            'id' => $item->id,
            'type' => $item->type,
            'title' => $item->title,
            'slug' => $item->slug,
            'speaker_or_author' => $item->speaker_or_author,
            'category' => $item->category,
            'description' => $item->description,
            'cover_url' => $item->cover_url,
            'file_url' => $item->file_url,
            'video_url' => $item->video_url,
            'youtube_embed_url' => $item->youtube_embed_url,
            'views_count' => $item->views_count,
            'downloads_count' => $item->downloads_count,
            'created_at_formatted' => $item->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
        ];
    }
}
