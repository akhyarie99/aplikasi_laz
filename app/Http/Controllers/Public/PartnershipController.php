<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Services\WaResponderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PartnershipController extends Controller
{
    public function index(Request $request): Response
    {
        $category = trim((string) $request->string('category'));
        $search = trim((string) $request->string('search'));

        $baseQuery = Partner::query()->where('status', 'active');

        $partners = (clone $baseQuery)
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('business_name', 'like', "%{$search}%")
                    ->orWhere('promo_badge', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->orderByDesc('is_featured')
            ->latest('id')
            ->get()
            ->map(fn (Partner $p) => $this->serializePartner($p));

        $categories = (clone $baseQuery)
            ->distinct()
            ->pluck('category')
            ->values();

        return Inertia::render('Public/Kemitraan', [
            'partners' => $partners,
            'categories' => $categories,
            'filters' => [
                'category' => $category,
                'search' => $search,
            ],
        ]);
    }

    public function show(Partner $partner): Response
    {
        abort_unless($partner->status === 'active', 404);

        $relatedPartners = Partner::query()
            ->where('status', 'active')
            ->where('id', '!=', $partner->id)
            ->orderByDesc('is_featured')
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn (Partner $p) => $this->serializePartner($p));

        return Inertia::render('Public/KemitraanDetail', [
            'partner' => $this->serializePartner($partner),
            'relatedPartners' => $relatedPartners,
        ]);
    }

    protected function serializePartner(Partner $p): array
    {
        return [
            'id' => $p->id,
            'business_name' => $p->business_name,
            'slug' => $p->slug,
            'owner_name' => $p->owner_name,
            'category' => $p->category,
            'city' => $p->city,
            'address' => $p->address,
            'promo_badge' => $p->promo_badge,
            'description' => $p->description,
            'partnership_scheme' => $p->partnership_scheme,
            'image_url' => $p->image_url,
            'website_url' => $p->website_url,
            'whatsapp_url' => $p->whatsapp_url,
            'is_featured' => (bool) $p->is_featured,
            'wa_clicks_count' => $p->wa_clicks_count,
            'created_at_formatted' => $p->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
        ];
    }

    public function apply(Request $request, WaResponderService $waResponder): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'owner_name' => ['required', 'string', 'max:120'],
            'phone_whatsapp' => ['required', 'string', 'min:9', 'max:30'],
            'category' => ['required', 'string', 'max:60'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'promo_badge' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:1500'],
            'partnership_scheme' => ['nullable', 'string', 'max:120'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'image' => ['nullable', 'image', 'max:4096'],
        ], [
            'business_name.required' => 'Nama usaha wajib diisi.',
            'promo_badge.required' => 'Tuliskan penawaran promo atau komitmen kebaikan usaha Anda.',
            'image.max' => 'Ukuran foto usaha maksimal 4 MB.',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('partners', 'public');
        }

        Partner::create([
            'business_name' => $validated['business_name'],
            'slug' => Str::slug($validated['business_name']) . '-' . Str::lower(Str::random(5)),
            'owner_name' => $validated['owner_name'],
            'phone_whatsapp' => $waResponder->normalizePhone($validated['phone_whatsapp']),
            'category' => $validated['category'],
            'city' => $validated['city'] ?? 'Cilacap',
            'address' => $validated['address'] ?? '',
            'promo_badge' => $validated['promo_badge'],
            'description' => $validated['description'],
            'partnership_scheme' => $validated['partnership_scheme'] ?? 'Mitra Promo Donatur & Infak Usaha',
            'image_path' => $imagePath,
            'website_url' => $validated['website_url'] ?? null,
            'status' => 'pending',
            'donor_id' => $request->session()->get('donor_id'),
        ]);

        return back()->with('success', 'Pengajuan Kemitraan Usaha Anda berhasil dikirim! Tim LAZ Al Azhar akan mengkurasi dan menayangkannya segera.');
    }

    public function trackWhatsappClick(Partner $partner): JsonResponse
    {
        if ($partner->status === 'active') {
            $partner->increment('wa_clicks_count');
        }

        return response()->json([
            'wa_clicks_count' => $partner->wa_clicks_count,
        ]);
    }
}
