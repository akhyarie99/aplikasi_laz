<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FundCategory;
use App\Models\Program;
use App\Services\PrayerVoiceService;
use Illuminate\Http\JsonResponse;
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
                'prayer_voice_mode' => $p->prayer_voice_mode ?: 'hybrid',
                'prayer_voice_language' => $p->prayer_voice_language ?: 'id',
                'prayer_voice_gender' => $p->prayer_voice_gender ?: 'male',
                'prayer_voice_script' => $p->prayer_voice_script,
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
            'prayer_voice_mode' => ['nullable', 'in:hybrid,full_ai,template_only,disabled'],
            'prayer_voice_language' => ['nullable', 'in:id,ar,en'],
            'prayer_voice_gender' => ['nullable', 'in:male,female'],
            'prayer_voice_script' => ['nullable', 'string', 'max:3000'],
            'target_amount' => ['required', 'integer', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_featured' => ['boolean'],
            'status' => ['required', 'in:active,completed,archived'],
            'image' => ['nullable', 'image', 'max:2048'],
            'prayer_voice' => ['nullable', 'file', 'mimes:mp3,ogg,oga,wav,m4a', 'max:10240'],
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
            'prayer_voice_mode' => $validated['prayer_voice_mode'] ?? 'hybrid',
            'prayer_voice_language' => $validated['prayer_voice_language'] ?? 'id',
            'prayer_voice_gender' => $validated['prayer_voice_gender'] ?? 'male',
            'prayer_voice_script' => $validated['prayer_voice_script'] ?? null,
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
            'prayer_voice_mode' => ['nullable', 'in:hybrid,full_ai,template_only,disabled'],
            'prayer_voice_language' => ['nullable', 'in:id,ar,en'],
            'prayer_voice_gender' => ['nullable', 'in:male,female'],
            'prayer_voice_script' => ['nullable', 'string', 'max:3000'],
            'target_amount' => ['required', 'integer', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_featured' => ['boolean'],
            'status' => ['required', 'in:active,completed,archived'],
            'image' => ['nullable', 'image', 'max:2048'],
            'prayer_voice' => ['nullable', 'file', 'mimes:mp3,ogg,oga,wav,m4a', 'max:10240'],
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
            'prayer_voice_mode' => $validated['prayer_voice_mode'] ?? ($program->prayer_voice_mode ?: 'hybrid'),
            'prayer_voice_language' => $validated['prayer_voice_language'] ?? ($program->prayer_voice_language ?: 'id'),
            'prayer_voice_gender' => $validated['prayer_voice_gender'] ?? ($program->prayer_voice_gender ?: 'male'),
            'prayer_voice_script' => $validated['prayer_voice_script'] ?? null,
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

    public function previewVoice(Request $request, PrayerVoiceService $voiceService): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'donor_name' => ['nullable', 'string', 'max:80'],
            'amount' => ['nullable', 'integer', 'min:1000', 'max:1000000000'],
            'prayer_voice_language' => ['nullable', 'in:id,ar,en'],
            'prayer_voice_gender' => ['nullable', 'in:male,female'],
            'prayer_voice_script' => ['nullable', 'string', 'max:3000'],
            'prayer_text_template' => ['nullable', 'string', 'max:2000'],
        ]);

        $tempProgram = new Program([
            'title' => $validated['title'],
            'prayer_text_template' => $validated['prayer_text_template'] ?? null,
            'prayer_voice_language' => $validated['prayer_voice_language'] ?? 'id',
            'prayer_voice_gender' => $validated['prayer_voice_gender'] ?? 'male',
            'prayer_voice_script' => $validated['prayer_voice_script'] ?? null,
        ]);
        $tempProgram->id = 0;

        $relativePath = $voiceService->generatePreview(
            program: $tempProgram,
            donorName: trim((string) ($validated['donor_name'] ?: 'Akhyar')),
            amount: (int) ($validated['amount'] ?: 100000),
            overrideScript: $validated['prayer_voice_script'] ?? $validated['prayer_text_template'] ?? null,
            overrideLang: $validated['prayer_voice_language'] ?? 'id',
            overrideGender: $validated['prayer_voice_gender'] ?? 'male'
        );

        if (! $relativePath) {
            return response()->json([
                'message' => 'Gagal memproses audio preview. Pastikan koneksi internet server ke layanan TTS tersedia.',
            ], 422);
        }

        return response()->json([
            'url' => asset('storage/' . $relativePath),
        ]);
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
