<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\HeroSlide;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class HeroSlideController extends Controller
{
    public function index(): Response
    {
        $slides = HeroSlide::query()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (HeroSlide $s) => [
                'id' => $s->id,
                'badge_text' => $s->badge_text,
                'title' => $s->title,
                'subtitle' => $s->subtitle,
                'image_url' => $s->resolved_image_url,
                'fallback_image_url' => $s->fallback_image_url,
                'cta_label' => $s->cta_label,
                'target_url' => $s->target_url,
                'theme_color' => $s->theme_color,
                'sort_order' => $s->sort_order,
                'is_active' => (bool) $s->is_active,
            ]);

        $programs = Program::with('category')
            ->where('status', 'active')
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->get()
            ->map(fn (Program $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'description' => $p->description,
                'category_name' => $p->category?->name,
                'image_url' => $p->image_path ? asset('storage/' . $p->image_path) : '/images/hero-santri.jpg',
                'url' => route('programs.show', $p->slug, false),
            ]);

        $infos = Announcement::where('is_published', true)
            ->latest('published_at')
            ->limit(25)
            ->get()
            ->map(fn (Announcement $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'category' => $a->category,
                'excerpt' => $a->excerpt,
                'image_url' => $a->image_url ?: '/images/hero-santri.jpg',
                'url' => route('public.infos.show', $a->slug, false),
            ]);

        return Inertia::render('Admin/HeroSlides/Index', [
            'slides' => $slides,
            'programs' => $programs,
            'infos' => $infos,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'badge_text' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'cta_label' => ['required', 'string', 'max:60'],
            'target_url' => ['required', 'string', 'max:255'],
            'theme_color' => ['required', 'in:blue,urgent,emerald,amber'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
            'fallback_image_url' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'max:8192'],
        ], [
            'image.max' => 'Ukuran file gambar maksimal 8 MB.',
            'image.image' => 'File yang diunggah harus berupa gambar (PNG, JPG, WEBP).',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('hero-slides', 'public');
        }

        HeroSlide::create([
            'badge_text' => $validated['badge_text'],
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? '',
            'image_path' => $imagePath,
            'fallback_image_url' => $validated['fallback_image_url'] ?? null,
            'cta_label' => $validated['cta_label'],
            'target_url' => $validated['target_url'],
            'theme_color' => $validated['theme_color'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'created_by' => $request->user()?->id,
        ]);

        return back()->with('success', 'Banner slider beranda berhasil ditambahkan.');
    }

    public function update(Request $request, HeroSlide $heroSlide): RedirectResponse
    {
        $validated = $request->validate([
            'badge_text' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'cta_label' => ['required', 'string', 'max:60'],
            'target_url' => ['required', 'string', 'max:255'],
            'theme_color' => ['required', 'in:blue,urgent,emerald,amber'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
            'fallback_image_url' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'max:8192'],
            'remove_image' => ['boolean'],
        ], [
            'image.max' => 'Ukuran file gambar maksimal 8 MB.',
            'image.image' => 'File yang diunggah harus berupa gambar (PNG, JPG, WEBP).',
        ]);

        $imagePath = $heroSlide->image_path;
        if ($request->boolean('remove_image') && $imagePath) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }
        if ($request->hasFile('image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('hero-slides', 'public');
        }

        $heroSlide->update([
            'badge_text' => $validated['badge_text'],
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? '',
            'image_path' => $imagePath,
            'fallback_image_url' => $validated['fallback_image_url'] ?? $heroSlide->fallback_image_url,
            'cta_label' => $validated['cta_label'],
            'target_url' => $validated['target_url'],
            'theme_color' => $validated['theme_color'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return back()->with('success', 'Banner slider berhasil diperbarui.');
    }

    public function destroy(HeroSlide $heroSlide): RedirectResponse
    {
        if ($heroSlide->image_path) {
            Storage::disk('public')->delete($heroSlide->image_path);
        }
        $heroSlide->delete();

        return back()->with('success', 'Banner slider berhasil dihapus.');
    }
}
