<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Services\WaResponderService;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PartnerController extends Controller
{
    public function index(): Response
    {
        $partners = Partner::query()
            ->latest('id')
            ->get()
            ->map(fn (Partner $p) => [
                'id' => $p->id,
                'business_name' => $p->business_name,
                'slug' => $p->slug,
                'owner_name' => $p->owner_name,
                'phone_whatsapp' => $p->phone_whatsapp,
                'category' => $p->category,
                'city' => $p->city,
                'address' => $p->address,
                'promo_badge' => $p->promo_badge,
                'description' => $p->description,
                'partnership_scheme' => $p->partnership_scheme,
                'image_url' => $p->image_url,
                'website_url' => $p->website_url,
                'status' => $p->status,
                'is_featured' => (bool) $p->is_featured,
                'wa_clicks_count' => $p->wa_clicks_count,
                'created_at_formatted' => $p->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
            ]);

        return Inertia::render('Admin/Partners/Index', [
            'partners' => $partners,
            'stats' => [
                'total' => $partners->count(),
                'pending' => $partners->where('status', 'pending')->count(),
                'active' => $partners->where('status', 'active')->count(),
                'clicks' => $partners->sum('wa_clicks_count'),
            ],
        ]);
    }

    public function store(Request $request, WaResponderService $waResponder): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'owner_name' => ['required', 'string', 'max:120'],
            'phone_whatsapp' => ['required', 'string', 'min:9', 'max:30'],
            'category' => ['required', 'string', 'max:60'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'promo_badge' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1500'],
            'partnership_scheme' => ['nullable', 'string', 'max:120'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'status' => ['required', 'in:pending,active,rejected'],
            'is_featured' => ['boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('partners', 'public')
            : null;

        Partner::create([
            'business_name' => $validated['business_name'],
            'slug' => Str::slug($validated['business_name']) . '-' . Str::lower(Str::random(5)),
            'owner_name' => $validated['owner_name'],
            'phone_whatsapp' => $waResponder->normalizePhone($validated['phone_whatsapp']),
            'category' => $validated['category'],
            'city' => $validated['city'] ?? 'Cilacap',
            'address' => $validated['address'] ?? '',
            'promo_badge' => $validated['promo_badge'],
            'description' => $validated['description'] ?? '',
            'partnership_scheme' => $validated['partnership_scheme'] ?? 'Mitra Promo Donatur & Infak Usaha',
            'image_path' => $imagePath,
            'website_url' => $validated['website_url'] ?? null,
            'status' => $validated['status'],
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
            'approved_by' => $validated['status'] === 'active' ? $request->user()?->id : null,
            'approved_at' => $validated['status'] === 'active' ? now() : null,
        ]);

        return back()->with('success', 'Mitra usaha baru berhasil ditambahkan.');
    }

    public function update(Request $request, Partner $partner, WaResponderService $waResponder): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'owner_name' => ['required', 'string', 'max:120'],
            'phone_whatsapp' => ['required', 'string', 'min:9', 'max:30'],
            'category' => ['required', 'string', 'max:60'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'promo_badge' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1500'],
            'partnership_scheme' => ['nullable', 'string', 'max:120'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'status' => ['required', 'in:pending,active,rejected'],
            'is_featured' => ['boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $imagePath = $partner->image_path;
        if ($request->hasFile('image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('partners', 'public');
        }

        $partner->update([
            'business_name' => $validated['business_name'],
            'owner_name' => $validated['owner_name'],
            'phone_whatsapp' => $waResponder->normalizePhone($validated['phone_whatsapp']),
            'category' => $validated['category'],
            'city' => $validated['city'] ?? 'Cilacap',
            'address' => $validated['address'] ?? '',
            'promo_badge' => $validated['promo_badge'],
            'description' => $validated['description'] ?? '',
            'partnership_scheme' => $validated['partnership_scheme'] ?? $partner->partnership_scheme,
            'image_path' => $imagePath,
            'website_url' => $validated['website_url'] ?? null,
            'status' => $validated['status'],
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
            'approved_by' => $validated['status'] === 'active' ? ($partner->approved_by ?: $request->user()?->id) : $partner->approved_by,
            'approved_at' => $validated['status'] === 'active' ? ($partner->approved_at ?: now()) : $partner->approved_at,
        ]);

        return back()->with('success', 'Data mitra usaha berhasil diperbarui.');
    }

    public function approve(Request $request, Partner $partner): RedirectResponse
    {
        $partner->update([
            'status' => 'active',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
        ]);

        return back()->with('success', "Mitra \"{$partner->business_name}\" telah disetujui dan tampil di halaman Kemitraan.");
    }

    public function reject(Partner $partner): RedirectResponse
    {
        $partner->update(['status' => 'rejected']);

        return back()->with('success', "Pengajuan mitra \"{$partner->business_name}\" telah ditandai ditolak.");
    }

    public function destroy(Partner $partner): RedirectResponse
    {
        if ($partner->image_path) {
            Storage::disk('public')->delete($partner->image_path);
        }
        $partner->delete();

        return back()->with('success', 'Data mitra usaha telah dihapus.');
    }

    public function broadcastPush(Partner $partner, WebPushService $webPush): RedirectResponse
    {
        if (! $webPush->isConfigured()) {
            return back()->with('error', 'VAPID keys Web Push belum dikonfigurasi.');
        }

        $result = $webPush->sendNotification(
            title: "🤝 Promo Mitra Kebaikan: {$partner->business_name}",
            body: "{$partner->promo_badge}. " . Str::limit((string) $partner->description, 110),
            url: "/kemitraan/{$partner->slug}",
            roleGroup: null,
            imageUrl: $partner->image_url ?: '/icons/icon-512x512.png',
            announcementId: null,
            createdBy: request()->user()?->id,
            recordCampaign: true
        );

        return back()->with('success', "Promo mitra berhasil di-push ke {$result['sent']} perangkat.");
    }
}
