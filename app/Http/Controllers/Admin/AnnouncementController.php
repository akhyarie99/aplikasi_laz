<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\DonorCategory;
use App\Models\Program;
use App\Models\Setting;
use App\Services\AnnouncementBroadcastService;
use App\Services\WaResponderService;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(): Response
    {
        $announcements = Announcement::with(['creator', 'broadcastDonorCategory'])
            ->latest('id')
            ->get()
            ->map(fn (Announcement $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'slug' => $a->slug,
                'category' => $a->category,
                'excerpt' => $a->excerpt,
                'content' => $a->content,
                'image_url' => $a->image_url,
                'cta_label' => $a->cta_label,
                'cta_url' => $a->cta_url,
                'is_published' => (bool) $a->is_published,
                'schedule_mode' => $a->schedule_mode ?? 'none',
                'scheduled_at' => $a->scheduled_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
                'recurrence_type' => $a->recurrence_type ?? 'weekly',
                'recurrence_day' => $a->recurrence_day ?? 5,
                'recurrence_time' => $a->recurrence_time ?? '06:30',
                'broadcast_channels' => $a->broadcast_channels ?? ['push'],
                'broadcast_target_group' => $a->broadcast_target_group ?? 'all',
                'broadcast_donor_category_id' => $a->broadcast_donor_category_id,
                'broadcast_donor_category_name' => $a->broadcastDonorCategory?->name,
                'is_schedule_active' => (bool) $a->is_schedule_active,
                'schedule_summary' => $a->scheduleSummary(),
                'published_at' => $a->published_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'last_pushed_at' => $a->last_pushed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'last_scheduled_run_at' => $a->last_scheduled_run_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'creator_name' => $a->creator?->name ?? '-',
            ]);

        $programs = Program::where('status', 'active')
            ->orderBy('title')
            ->get(['id', 'title', 'slug']);

        $donorCategories = DonorCategory::withCount('donors')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (DonorCategory $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'donors_count' => (int) $c->donors_count,
            ]);

        return Inertia::render('Admin/Announcements/Index', [
            'announcements' => $announcements,
            'programs' => $programs,
            'donorCategories' => $donorCategories,
        ]);
    }

    public function store(Request $request, AnnouncementBroadcastService $broadcastService): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('announcements', 'public');
        }

        $isPublished = $request->boolean('is_published', true);
        $schedulePayload = $this->extractSchedulePayload($request, $validated);

        $announcement = Announcement::create([
            'title' => $validated['title'],
            'slug' => $this->uniqueSlug($validated['title']),
            'category' => $validated['category'],
            'excerpt' => $validated['excerpt'],
            'content' => $validated['content'],
            'image_path' => $imagePath,
            'cta_label' => $validated['cta_label'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now('Asia/Jakarta') : null,
            'created_by' => $request->user()->id,
            ...$schedulePayload,
        ]);

        if ($isPublished && $schedulePayload['schedule_mode'] === 'now') {
            $broadcastService->dispatchForAnnouncement($announcement);
            $announcement->update([
                'last_pushed_at' => $announcement->last_pushed_at ?? now('Asia/Jakarta'),
                'last_scheduled_run_at' => now('Asia/Jakarta'),
            ]);
        }

        return back()->with('success', 'Info & jadwal broadcast berhasil disimpan.');
    }

    public function update(Request $request, Announcement $announcement, AnnouncementBroadcastService $broadcastService): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request);

        $imagePath = $announcement->image_path;
        if ($request->boolean('remove_image') && $imagePath) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }
        if ($request->hasFile('image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('announcements', 'public');
        }

        $isPublished = $request->boolean('is_published', true);
        $schedulePayload = $this->extractSchedulePayload($request, $validated);

        // Reset last_scheduled_run_at if switching to a new 'once' schedule timestamp
        if ($schedulePayload['schedule_mode'] === 'once' &&
            $announcement->scheduled_at?->toIso8601String() !== $schedulePayload['scheduled_at']?->toIso8601String()) {
            $schedulePayload['last_scheduled_run_at'] = null;
        }

        $announcement->update([
            'title' => $validated['title'],
            'slug' => $announcement->title !== $validated['title']
                ? $this->uniqueSlug($validated['title'], $announcement->id)
                : $announcement->slug,
            'category' => $validated['category'],
            'excerpt' => $validated['excerpt'],
            'content' => $validated['content'],
            'image_path' => $imagePath,
            'cta_label' => $validated['cta_label'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($announcement->published_at ?? now('Asia/Jakarta')) : null,
            ...$schedulePayload,
        ]);

        if ($isPublished && $schedulePayload['schedule_mode'] === 'now') {
            $broadcastService->dispatchForAnnouncement($announcement);
            $announcement->update([
                'last_pushed_at' => $announcement->last_pushed_at ?? now('Asia/Jakarta'),
                'last_scheduled_run_at' => now('Asia/Jakarta'),
            ]);
        }

        return back()->with('success', 'Info & jadwal broadcast berhasil diperbarui.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        if ($announcement->image_path) {
            Storage::disk('public')->delete($announcement->image_path);
        }

        $announcement->delete();

        return back()->with('success', 'Info & Pengumuman berhasil dihapus.');
    }

    public function broadcastPush(
        Request $request,
        Announcement $announcement,
        WebPushService $webPush
    ): RedirectResponse {
        if (! $announcement->is_published) {
            return back()->with('error', 'Publikasikan info ini terlebih dahulu sebelum mengirim Push Notif.');
        }

        if (! $webPush->isConfigured()) {
            return back()->with('error', 'VAPID keys Web Push belum dikonfigurasi.');
        }

        $targetGroup = $request->input('target_group', $announcement->broadcast_target_group ?: 'all');
        $roleGroup = in_array($targetGroup, ['donor', 'admin'], true) ? $targetGroup : null;

        $result = $webPush->sendNotification(
            $announcement->title,
            $announcement->excerpt,
            route('public.infos.show', $announcement->slug, false),
            $roleGroup,
            $announcement->image_url,
            $announcement->id,
            $request->user()?->id
        );

        $announcement->update(['last_pushed_at' => now('Asia/Jakarta')]);

        return back()->with(
            'success',
            "Push Notif info \"{$announcement->title}\" dikirim: {$result['sent']} berhasil, {$result['failed']} gagal."
        );
    }

    public function broadcastWhatsapp(
        Announcement $announcement,
        WaResponderService $waResponder,
        AnnouncementBroadcastService $broadcastService
    ): RedirectResponse {
        if ($announcement->broadcast_donor_category_id) {
            $sentCount = $broadcastService->dispatchWhatsappForAnnouncement($announcement);
            if ($sentCount === 0) {
                return back()->with('error', 'Kategori kontak target tidak memiliki nomor WhatsApp valid.');
            }

            return back()->with('success', "Info \"{$announcement->title}\" dijadwalkan ke {$sentCount} kontak kategori.");
        }

        $groupJid = Setting::getValue(
            'waresponder_report_group_jid',
            (string) config('services.waresponder.report_group_jid')
        );

        if (empty($groupJid)) {
            return back()->with('error', 'JID Grup WhatsApp belum diatur di Pengaturan > Notifikasi WhatsApp.');
        }

        $url = route('public.infos.show', $announcement->slug) . '?ref=wa';
        $message = "*[{$announcement->category}] {$announcement->title}*\n\n"
            . "{$announcement->excerpt}\n\n"
            . "Baca selengkapnya: {$url}";

        if ($announcement->image_url) {
            $waResponder->sendImage($groupJid, $announcement->image_url, $message);
        } else {
            $waResponder->sendText($groupJid, $message);
        }

        return back()->with('success', "Info \"{$announcement->title}\" berhasil dikirim ke Grup WhatsApp.");
    }

    protected function validateAnnouncement(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:60'],
            'excerpt' => ['required', 'string', 'max:300'],
            'content' => ['required', 'string'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'is_published' => ['boolean'],
            'send_push' => ['boolean'],
            'schedule_mode' => ['nullable', 'in:none,now,once,recurring'],
            'scheduled_at' => ['nullable', 'required_if:schedule_mode,once', 'date'],
            'recurrence_type' => ['nullable', 'required_if:schedule_mode,recurring', 'in:daily,weekly,monthly'],
            'recurrence_day' => ['nullable', 'integer', 'min:0', 'max:31'],
            'recurrence_time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'broadcast_channels' => ['nullable', 'array'],
            'broadcast_channels.*' => ['in:push,whatsapp'],
            'broadcast_target_group' => ['nullable', 'in:all,donor,admin'],
            'broadcast_donor_category_id' => ['nullable', 'integer', 'exists:donor_categories,id'],
            'target_group' => ['nullable', 'in:all,donor,admin'],
            'is_schedule_active' => ['boolean'],
            'image' => ['nullable', 'image', 'max:2048'],
            'remove_image' => ['boolean'],
        ]);
    }

    protected function extractSchedulePayload(Request $request, array $validated): array
    {
        $mode = $validated['schedule_mode'] ?? ($request->boolean('send_push') ? 'now' : 'none');

        $channels = $validated['broadcast_channels'] ?? ($request->boolean('send_push') ? ['push'] : ['push']);
        $targetGroup = $validated['broadcast_target_group'] ?? ($validated['target_group'] ?? 'all');

        return [
            'schedule_mode' => $mode,
            'scheduled_at' => $mode === 'once' && ! empty($validated['scheduled_at'])
                ? Carbon::parse($validated['scheduled_at'], 'Asia/Jakarta')
                : null,
            'recurrence_type' => $mode === 'recurring' ? ($validated['recurrence_type'] ?? 'weekly') : null,
            'recurrence_day' => $mode === 'recurring' ? (int) ($validated['recurrence_day'] ?? 5) : null,
            'recurrence_time' => $mode === 'recurring' ? ($validated['recurrence_time'] ?? '06:30') : null,
            'broadcast_channels' => $channels,
            'broadcast_target_group' => $targetGroup,
            'broadcast_donor_category_id' => ! empty($validated['broadcast_donor_category_id'])
                ? (int) $validated['broadcast_donor_category_id']
                : null,
            'is_schedule_active' => $mode === 'none' ? false : $request->boolean('is_schedule_active', true),
        ];
    }

    protected function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'info';
        $slug = $base;
        $counter = 1;

        while (Announcement::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
