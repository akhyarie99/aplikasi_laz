<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonorBroadcast;
use App\Models\DonorCategory;
use App\Services\DonorBroadcastService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DonorCategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:donor_categories,name'],
            'color' => ['nullable', 'in:blue,emerald,amber,purple,rose,indigo,slate'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama kategori kontak wajib diisi.',
            'name.unique' => 'Nama kategori kontak sudah digunakan.',
        ]);

        DonorCategory::create([
            'name' => trim($validated['name']),
            'slug' => $this->uniqueSlug($validated['name']),
            'color' => $validated['color'] ?? 'blue',
            'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
            'created_by' => $request->user()?->id,
        ]);

        return back()->with('success', "Kategori kontak \"{$validated['name']}\" berhasil dibuat.");
    }

    public function update(Request $request, DonorCategory $donorCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('donor_categories', 'name')->ignore($donorCategory->id),
            ],
            'color' => ['nullable', 'in:blue,emerald,amber,purple,rose,indigo,slate'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $donorCategory->update([
            'name' => trim($validated['name']),
            'slug' => $donorCategory->name !== trim($validated['name'])
                ? $this->uniqueSlug($validated['name'], $donorCategory->id)
                : $donorCategory->slug,
            'color' => $validated['color'] ?? $donorCategory->color,
            'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
        ]);

        return back()->with('success', "Kategori kontak \"{$donorCategory->name}\" berhasil diperbarui.");
    }

    public function destroy(DonorCategory $donorCategory): RedirectResponse
    {
        $name = $donorCategory->name;
        $donorCategory->delete();

        return back()->with('success', "Kategori kontak \"{$name}\" berhasil dihapus.");
    }

    public function broadcastWhatsapp(
        Request $request,
        DonorCategory $donorCategory,
        DonorBroadcastService $broadcastService
    ): RedirectResponse {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
            'message' => ['required', 'string', 'min:3', 'max:2500'],
            'target_url' => ['nullable', 'string', 'max:255'],
            'channels' => ['nullable', 'array', 'min:1'],
            'channels.*' => ['in:whatsapp,push'],
            'push_target_group' => ['nullable', 'in:all,donor,admin'],
            'schedule_mode' => ['nullable', 'in:now,once'],
            'scheduled_at' => ['nullable', 'required_if:schedule_mode,once', 'date'],
            'safe_mode' => ['nullable', 'boolean'],
            'min_delay_seconds' => ['nullable', 'integer', 'min:2', 'max:120'],
            'max_delay_seconds' => ['nullable', 'integer', 'min:2', 'max:180'],
            'batch_size' => ['nullable', 'integer', 'min:5', 'max:200'],
            'batch_pause_minutes' => ['nullable', 'integer', 'min:1', 'max:60'],
            'daily_limit' => ['nullable', 'integer', 'min:10', 'max:2000'],
            'active_start_hour' => ['nullable', 'integer', 'min:0', 'max:22'],
            'active_end_hour' => ['nullable', 'integer', 'min:1', 'max:23'],
            'image' => ['nullable', 'image', 'max:2048'],
        ], [
            'message.required' => 'Pesan broadcast wajib diisi.',
        ]);

        $channels = $validated['channels'] ?? ['whatsapp'];

        if (in_array('whatsapp', $channels, true)) {
            $validPhones = $donorCategory->donors()
                ->whereNotNull('phone_whatsapp')
                ->where('phone_whatsapp', '!=', '')
                ->pluck('phone_whatsapp')
                ->filter(fn ($p) => strlen(trim((string) $p)) >= 10)
                ->count();

            if ($validPhones === 0) {
                return back()->with('error', "Kategori \"{$donorCategory->name}\" belum memiliki kontak dengan nomor WhatsApp valid.");
            }
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('broadcasts/whatsapp', 'public');
        }

        $scheduleMode = $validated['schedule_mode'] ?? 'now';
        $scheduledAt = $scheduleMode === 'once' && ! empty($validated['scheduled_at'])
            ? Carbon::parse($validated['scheduled_at'], 'Asia/Jakarta')
            : null;

        $minDelay = (int) ($validated['min_delay_seconds'] ?? 15);
        $maxDelay = max($minDelay, (int) ($validated['max_delay_seconds'] ?? 35));
        $startHour = (int) ($validated['active_start_hour'] ?? 7);
        $endHour = max($startHour + 1, (int) ($validated['active_end_hour'] ?? 20));

        $broadcast = DonorBroadcast::create([
            'donor_category_id' => $donorCategory->id,
            'title' => filled($validated['title'] ?? null)
                ? trim($validated['title'])
                : "Info {$donorCategory->name}",
            'message' => $validated['message'],
            'target_url' => filled($validated['target_url'] ?? null) ? trim($validated['target_url']) : '/program',
            'image_path' => $imagePath,
            'channels' => $channels,
            'push_target_group' => $validated['push_target_group'] ?? 'all',
            'schedule_mode' => $scheduleMode,
            'scheduled_at' => $scheduledAt,
            'safe_mode' => $request->has('safe_mode') ? $request->boolean('safe_mode') : true,
            'min_delay_seconds' => $minDelay,
            'max_delay_seconds' => $maxDelay,
            'batch_size' => (int) ($validated['batch_size'] ?? 25),
            'batch_pause_minutes' => (int) ($validated['batch_pause_minutes'] ?? 5),
            'daily_limit' => (int) ($validated['daily_limit'] ?? 200),
            'active_start_hour' => $startHour,
            'active_end_hour' => $endHour,
            'status' => 'queued',
            'created_by' => $request->user()?->id,
        ]);

        $broadcastService->prepareAndStart($broadcast);
        $broadcast->refresh();

        if ($broadcast->status === 'scheduled' && $broadcast->scheduled_at) {
            $waktu = $broadcast->scheduled_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i');

            return back()->with('success', "Broadcast kategori \"{$donorCategory->name}\" dijadwalkan pada {$waktu} WIB.");
        }

        $parts = [];
        if ($broadcast->wa_total > 0) {
            $modeLabel = $broadcast->safe_mode ? 'bertahap Mode Aman Anti-Blokir' : 'cepat';
            $parts[] = "{$broadcast->wa_total} kontak WA ({$modeLabel})";
        }
        if (in_array('push', $channels, true)) {
            $parts[] = "Push Web terkirim ke {$broadcast->push_sent_count} perangkat";
        }

        return back()->with(
            'success',
            "Broadcast kategori \"{$donorCategory->name}\" diproses: " . implode(' & ', $parts) . '.'
        );
    }

    public function cancelBroadcast(DonorBroadcast $donorBroadcast): RedirectResponse
    {
        if (in_array($donorBroadcast->status, ['scheduled', 'processing', 'queued'], true)) {
            $donorBroadcast->update(['status' => 'cancelled']);
            $donorBroadcast->recipients()
                ->whereIn('status', ['pending', 'queued'])
                ->update(['status' => 'cancelled']);
        }

        return back()->with('success', 'Jadwal / sisa antrean broadcast telah dibatalkan.');
    }

    protected function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        $i = 1;

        while (DonorCategory::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
