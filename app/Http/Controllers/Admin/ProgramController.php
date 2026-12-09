<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FundCategory;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProgramController extends Controller
{
    public function index(): Response
    {
        $programs = Program::with('category')
            ->withSum([
                'transactionItems as collected_amount' => fn ($q) => $q->whereHas(
                    'transaction',
                    fn ($t) => $t->where('status', 'paid')
                ),
            ], 'amount')
            ->withSum('disbursements as disbursed_amount', 'amount')
            ->orderBy('code')
            ->get()
            ->map(fn (Program $p) => [
                'id' => $p->id,
                'category_id' => $p->category_id,
                'category_name' => $p->category?->name,
                'code' => $p->code,
                'title' => $p->title,
                'slug' => $p->slug,
                'description' => $p->description,
                'prayer_text_template' => $p->prayer_text_template,
                'prayer_voice_url' => $p->prayer_voice_path ? asset('storage/' . $p->prayer_voice_path) : null,
                'image_url' => $p->image_path ? asset('storage/' . $p->image_path) : null,
                'target_amount' => (int) $p->target_amount,
                'collected_amount' => (int) ($p->collected_amount ?? 0),
                'disbursed_amount' => (int) ($p->disbursed_amount ?? 0),
                'start_date' => $p->start_date?->toDateString(),
                'end_date' => $p->end_date?->toDateString(),
                'is_featured' => (bool) $p->is_featured,
                'status' => $p->status,
            ]);

        $categories = FundCategory::orderBy('id')->get();

        return Inertia::render('Admin/Programs/Index', [
            'programs' => $programs,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:fund_categories,id'],
            'code' => ['required', 'string', 'max:30', 'unique:programs,code'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string'],
            'prayer_text_template' => ['nullable', 'string', 'max:2000'],
            'target_amount' => ['required', 'integer', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_featured' => ['boolean'],
            'status' => ['required', 'in:active,completed,archived'],
            'image' => ['nullable', 'image', 'max:2048'],
            'prayer_voice' => ['nullable', 'file', 'mimes:mp3,ogg,oga,wav,m4a', 'max:5120'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('programs', 'public');
        }

        $prayerVoicePath = null;
        if ($request->hasFile('prayer_voice')) {
            $prayerVoicePath = $request->file('prayer_voice')->store('programs/prayers', 'public');
        }

        Program::create([
            'category_id' => $validated['category_id'],
            'code' => strtoupper(trim($validated['code'])),
            'title' => $validated['title'],
            'slug' => $this->uniqueSlug($validated['title']),
            'description' => $validated['description'],
            'prayer_text_template' => $validated['prayer_text_template'] ?? null,
            'prayer_voice_path' => $prayerVoicePath,
            'image_path' => $imagePath,
            'target_amount' => (int) $validated['target_amount'],
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'status' => $validated['status'],
        ]);

        return back()->with('success', 'Program donasi baru berhasil ditambahkan.');
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:fund_categories,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('programs', 'code')->ignore($program->id)],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string'],
            'prayer_text_template' => ['nullable', 'string', 'max:2000'],
            'target_amount' => ['required', 'integer', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_featured' => ['boolean'],
            'status' => ['required', 'in:active,completed,archived'],
            'image' => ['nullable', 'image', 'max:2048'],
            'prayer_voice' => ['nullable', 'file', 'mimes:mp3,ogg,oga,wav,m4a', 'max:5120'],
            'remove_prayer_voice' => ['boolean'],
        ]);

        $imagePath = $program->image_path;
        if ($request->hasFile('image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('programs', 'public');
        }

        $prayerVoicePath = $program->prayer_voice_path;
        if ($request->boolean('remove_prayer_voice') && $prayerVoicePath) {
            Storage::disk('public')->delete($prayerVoicePath);
            $prayerVoicePath = null;
        }
        if ($request->hasFile('prayer_voice')) {
            if ($prayerVoicePath) {
                Storage::disk('public')->delete($prayerVoicePath);
            }
            $prayerVoicePath = $request->file('prayer_voice')->store('programs/prayers', 'public');
        }

        $program->update([
            'category_id' => $validated['category_id'],
            'code' => strtoupper(trim($validated['code'])),
            'title' => $validated['title'],
            'slug' => $program->title !== $validated['title']
                ? $this->uniqueSlug($validated['title'], $program->id)
                : $program->slug,
            'description' => $validated['description'],
            'prayer_text_template' => $validated['prayer_text_template'] ?? null,
            'prayer_voice_path' => $prayerVoicePath,
            'image_path' => $imagePath,
            'target_amount' => (int) $validated['target_amount'],
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'status' => $validated['status'],
        ]);

        return back()->with('success', 'Program donasi berhasil diperbarui.');
    }

    public function destroy(Program $program): RedirectResponse
    {
        $program->delete();

        return back()->with('success', 'Program donasi berhasil diarsipkan/dihapus.');
    }

    protected function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 1;

        while (Program::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
