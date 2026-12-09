<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hadith;
use App\Models\IslamicContent;
use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class IslamicContentController extends Controller
{
    public function index(): Response
    {
        $contents = IslamicContent::query()
            ->latest('id')
            ->get()
            ->map(fn (IslamicContent $item) => [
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
                'is_published' => (bool) $item->is_published,
                'created_at_formatted' => $item->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
            ]);

        $hadiths = Hadith::query()->orderBy('id')->get();

        return Inertia::render('Admin/IslamicContents/Index', [
            'contents' => $contents,
            'hadiths' => $hadiths,
            'subscriberStats' => [
                'dzikir_count' => PushSubscription::where('notify_dzikir_daily', true)->count(),
                'prayer_count' => PushSubscription::where('notify_prayer_times', true)->count(),
                'total_count' => PushSubscription::count(),
            ],
        ]);
    }

    public function storeContent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:ebook,video'],
            'title' => ['required', 'string', 'max:180'],
            'speaker_or_author' => ['nullable', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'cover' => ['nullable', 'image', 'max:2048'],
            'file' => ['required_if:type,ebook', 'nullable', 'file', 'mimes:pdf', 'max:20480'],
            'video_url' => ['required_if:type,video', 'nullable', 'url', 'max:255'],
            'is_published' => ['boolean'],
        ]);

        $coverPath = null;
        if ($request->hasFile('cover')) {
            $coverPath = $request->file('cover')->store('islamic-covers', 'public');
        }

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('islamic-ebooks', 'public');
        }

        IslamicContent::create([
            'type' => $validated['type'],
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . Str::lower(Str::random(5)),
            'speaker_or_author' => $validated['speaker_or_author'] ?? null,
            'category' => $validated['category'],
            'description' => $validated['description'] ?? '',
            'cover_path' => $coverPath,
            'file_path' => $filePath,
            'video_url' => $validated['type'] === 'video' ? ($validated['video_url'] ?? null) : null,
            'is_published' => (bool) ($validated['is_published'] ?? true),
            'created_by' => $request->user()?->id,
        ]);

        return back()->with('success', $validated['type'] === 'ebook' ? 'E-Book PDF berhasil ditambahkan.' : 'Video Tausyiah berhasil ditambahkan.');
    }

    public function updateContent(Request $request, IslamicContent $islamicContent): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:ebook,video'],
            'title' => ['required', 'string', 'max:180'],
            'speaker_or_author' => ['nullable', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'cover' => ['nullable', 'image', 'max:2048'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'video_url' => ['required_if:type,video', 'nullable', 'url', 'max:255'],
            'is_published' => ['boolean'],
        ]);

        $coverPath = $islamicContent->cover_path;
        if ($request->hasFile('cover')) {
            if ($coverPath) {
                Storage::disk('public')->delete($coverPath);
            }
            $coverPath = $request->file('cover')->store('islamic-covers', 'public');
        }

        $filePath = $islamicContent->file_path;
        if ($request->hasFile('file')) {
            if ($filePath) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = $request->file('file')->store('islamic-ebooks', 'public');
        }

        $islamicContent->update([
            'type' => $validated['type'],
            'title' => $validated['title'],
            'speaker_or_author' => $validated['speaker_or_author'] ?? null,
            'category' => $validated['category'],
            'description' => $validated['description'] ?? '',
            'cover_path' => $coverPath,
            'file_path' => $filePath,
            'video_url' => $validated['type'] === 'video' ? ($validated['video_url'] ?? null) : null,
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        return back()->with('success', 'Konten pustaka berhasil diperbarui.');
    }

    public function destroyContent(IslamicContent $islamicContent): RedirectResponse
    {
        if ($islamicContent->cover_path) {
            Storage::disk('public')->delete($islamicContent->cover_path);
        }
        if ($islamicContent->file_path) {
            Storage::disk('public')->delete($islamicContent->file_path);
        }

        $islamicContent->delete();

        return back()->with('success', 'Konten pustaka telah dihapus.');
    }

    public function broadcastContentPush(IslamicContent $islamicContent, WebPushService $webPush): RedirectResponse
    {
        if (! $webPush->isConfigured()) {
            return back()->with('error', 'VAPID keys Web Push belum dikonfigurasi.');
        }

        $typeLabel = $islamicContent->type === 'ebook' ? 'E-Book Baru' : 'Video Tausyiah Baru';
        $result = $webPush->sendNotification(
            title: "📚 {$typeLabel}: {$islamicContent->title}",
            body: Str::limit($islamicContent->description ?: ($islamicContent->speaker_or_author ? "Oleh {$islamicContent->speaker_or_author}" : 'Akses gratis di Pojok Ibadah LAZ Al Azhar'), 140),
            url: '/ibadah?tab=pustaka',
            roleGroup: null,
            imageUrl: $islamicContent->cover_url ?: '/icons/icon-512x512.png',
            announcementId: null,
            createdBy: request()->user()?->id,
            recordCampaign: true
        );

        return back()->with('success', "Push notifikasi pustaka terkirim ke {$result['sent']} perangkat.");
    }

    public function storeHadith(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'narrator' => ['required', 'string', 'max:80'],
            'arabic_text' => ['required', 'string', 'max:1500'],
            'latin_text' => ['nullable', 'string', 'max:1500'],
            'translation' => ['required', 'string', 'max:2000'],
            'category' => ['required', 'string', 'max:60'],
            'is_memorization_target' => ['boolean'],
        ]);

        Hadith::create([
            ...$validated,
            'is_memorization_target' => (bool) ($validated['is_memorization_target'] ?? true),
        ]);

        return back()->with('success', 'Hadits hafalan berhasil ditambahkan.');
    }

    public function updateHadith(Request $request, Hadith $hadith): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'narrator' => ['required', 'string', 'max:80'],
            'arabic_text' => ['required', 'string', 'max:1500'],
            'latin_text' => ['nullable', 'string', 'max:1500'],
            'translation' => ['required', 'string', 'max:2000'],
            'category' => ['required', 'string', 'max:60'],
            'is_memorization_target' => ['boolean'],
        ]);

        $hadith->update([
            ...$validated,
            'is_memorization_target' => (bool) ($validated['is_memorization_target'] ?? true),
        ]);

        return back()->with('success', 'Hadits hafalan berhasil diperbarui.');
    }

    public function destroyHadith(Hadith $hadith): RedirectResponse
    {
        $hadith->delete();

        return back()->with('success', 'Hadits hafalan telah dihapus.');
    }

    public function triggerDzikirReminder(Request $request): RedirectResponse
    {
        $period = $request->input('period') === 'petang' ? 'petang' : 'pagi';
        Artisan::call('app:send-dzikir-hadith-reminder', ['period' => $period]);
        $output = trim(Artisan::output());

        return back()->with('success', $output ?: "Pengingat Dzikir {$period} berhasil dipicu.");
    }
}
