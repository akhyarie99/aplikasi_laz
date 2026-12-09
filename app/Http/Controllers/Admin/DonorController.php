<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DonorImportTemplateExport;
use App\Exports\DonorsExport;
use App\Http\Controllers\Controller;
use App\Imports\DonorsImport;
use App\Models\Donor;
use App\Models\DonorBroadcast;
use App\Models\DonorCategory;
use App\Models\Transaction;
use App\Services\WaResponderService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DonorController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $gender = (string) $request->string('gender', 'all');
        $city = trim((string) $request->string('city', 'all'));
        $donationStatus = (string) $request->string('donation_status', 'all');
        $profileStatus = (string) $request->string('profile_status', 'all');
        $categoryId = (string) $request->string('category_id', 'all');
        $sort = (string) $request->string('sort', 'latest');
        $perPage = (int) $request->integer('per_page', 15);
        if (! in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $query = Donor::query()
            ->with('categories:id,name,color')
            ->withCount(['transactions as paid_count' => fn ($q) => $q->where('status', 'paid')])
            ->withSum(['transactions as total_donated' => fn ($q) => $q->where('status', 'paid')], 'gross_amount')
            ->withMax(['transactions as last_donated_at' => fn ($q) => $q->where('status', 'paid')], 'paid_at');

        $this->applyFilters($query, $search, $gender, $city, $donationStatus, $profileStatus, $categoryId);

        match ($sort) {
            'highest' => $query->orderByRaw('COALESCE(total_donated, 0) DESC')->orderByDesc('id'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('id'),
        };

        $donors = $query->paginate($perPage)->withQueryString()->through(fn (Donor $donor) => [
            'id' => $donor->id,
            'name' => $donor->name,
            'phone_whatsapp' => $donor->phone_whatsapp,
            'email' => $donor->email,
            'gender' => $donor->gender,
            'city' => $donor->city,
            'address' => $donor->address,
            'npwp' => $donor->npwp,
            'nik' => $donor->nik,
            'avatar_url' => $donor->avatar_url,
            'categories' => $donor->categories->map(fn (DonorCategory $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'color' => $c->color,
            ])->values(),
            'paid_count' => (int) ($donor->paid_count ?? 0),
            'total_donated' => (int) ($donor->total_donated ?? 0),
            'last_donated_at' => $donor->last_donated_at
                ? Carbon::parse($donor->last_donated_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y')
                : null,
            'joined_at' => $donor->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
        ]);

        $summary = [
            'total_donors' => Donor::count(),
            'active_donors' => Donor::whereHas('transactions', fn ($q) => $q->where('status', 'paid'))->count(),
            'with_email' => Donor::whereNotNull('email')->where('email', '!=', '')->count(),
            'complete_profiles' => Donor::whereNotNull('gender')
                ->whereNotNull('city')
                ->where('city', '!=', '')
                ->whereNotNull('address')
                ->where('address', '!=', '')
                ->count(),
        ];

        $cities = Donor::query()
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
            ->values();

        $categories = DonorCategory::query()
            ->withCount('donors')
            ->orderBy('name')
            ->get()
            ->map(fn (DonorCategory $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'color' => $c->color,
                'description' => $c->description,
                'donors_count' => (int) $c->donors_count,
            ]);

        $recentBroadcasts = DonorBroadcast::with('category:id,name')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (DonorBroadcast $b) => [
                'id' => $b->id,
                'title' => $b->title,
                'category_name' => $b->category?->name ?? 'Semua Kategori',
                'channels' => $b->channels ?? ['whatsapp'],
                'schedule_mode' => $b->schedule_mode,
                'scheduled_at' => $b->scheduled_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'safe_mode' => (bool) $b->safe_mode,
                'daily_limit' => $b->daily_limit,
                'status' => $b->status,
                'wa_total' => $b->wa_total,
                'wa_sent_count' => $b->wa_sent_count,
                'wa_failed_count' => $b->wa_failed_count,
                'push_sent_count' => $b->push_sent_count,
                'created_at' => $b->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            ]);

        return Inertia::render('Admin/Donors/Index', [
            'donors' => $donors,
            'summary' => $summary,
            'cities' => $cities,
            'categories' => $categories,
            'recentBroadcasts' => $recentBroadcasts,
            'filters' => [
                'search' => $search,
                'gender' => $gender,
                'city' => $city,
                'donation_status' => $donationStatus,
                'profile_status' => $profileStatus,
                'category_id' => $categoryId,
                'sort' => $sort,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request, WaResponderService $waResponder): RedirectResponse
    {
        $rawPhone = (string) $request->input('phone_whatsapp', '');
        $normalizedPhone = $waResponder->normalizePhone($rawPhone);

        if ($normalizedPhone !== '') {
            $request->merge(['phone_whatsapp' => $normalizedPhone]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone_whatsapp' => ['required', 'string', 'min:10', 'max:25', 'unique:donors,phone_whatsapp'],
            'email' => ['nullable', 'email', 'max:120'],
            'gender' => ['nullable', 'in:L,P'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'npwp' => ['nullable', 'string', 'max:40'],
            'nik' => ['nullable', 'string', 'max:30'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:donor_categories,id'],
        ], [
            'phone_whatsapp.unique' => 'Nomor WhatsApp sudah terdaftar sebagai donatur.',
        ]);

        $donor = Donor::create([
            'name' => trim($validated['name']),
            'phone_whatsapp' => $validated['phone_whatsapp'],
            'email' => filled($validated['email'] ?? null) ? trim($validated['email']) : null,
            'gender' => $validated['gender'] ?? null,
            'city' => filled($validated['city'] ?? null) ? trim($validated['city']) : null,
            'address' => filled($validated['address'] ?? null) ? trim($validated['address']) : null,
            'npwp' => filled($validated['npwp'] ?? null) ? trim($validated['npwp']) : null,
            'nik' => filled($validated['nik'] ?? null) ? trim($validated['nik']) : null,
        ]);

        if (! empty($validated['category_ids'])) {
            $donor->categories()->sync($validated['category_ids']);
        }

        return back()->with('success', "Kontak donatur \"{$donor->name}\" berhasil ditambahkan.");
    }

    public function show(Donor $donor): JsonResponse
    {
        $transactions = Transaction::with(['items.program'])
            ->where('donor_id', $donor->id)
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (Transaction $tx) => [
                'id' => $tx->id,
                'invoice_number' => $tx->invoice_number,
                'program_titles' => $tx->items->pluck('program.title')->filter()->implode(', ') ?: 'Donasi Umum',
                'gross_amount' => (int) $tx->gross_amount,
                'status' => $tx->status,
                'payment_type' => $tx->payment_type,
                'payment_channel' => $tx->payment_channel,
                'paid_at' => $tx->paid_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'created_at' => $tx->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'receipt_url' => $tx->status === 'paid'
                    ? $tx->shortReceiptUrl()
                    : null,
            ]);

        return response()->json([
            'donor' => [
                'id' => $donor->id,
                'name' => $donor->name,
                'phone_whatsapp' => $donor->phone_whatsapp,
                'email' => $donor->email,
                'gender' => $donor->gender,
                'city' => $donor->city,
                'address' => $donor->address,
                'npwp' => $donor->npwp,
                'nik' => $donor->nik,
                'avatar_url' => $donor->avatar_url,
                'joined_at' => $donor->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
            ],
            'transactions' => $transactions,
        ]);
    }

    public function update(Request $request, Donor $donor, WaResponderService $waResponder): RedirectResponse
    {
        $rawPhone = (string) $request->input('phone_whatsapp', '');
        $normalizedPhone = $waResponder->normalizePhone($rawPhone);

        if ($normalizedPhone !== '') {
            $request->merge(['phone_whatsapp' => $normalizedPhone]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone_whatsapp' => [
                'required',
                'string',
                'min:9',
                'max:25',
                Rule::unique('donors', 'phone_whatsapp')->ignore($donor->id),
            ],
            'email' => ['nullable', 'email', 'max:120'],
            'gender' => ['nullable', 'in:L,P'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'npwp' => ['nullable', 'string', 'max:40'],
            'nik' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:donor_categories,id'],
        ]);

        $avatarPath = $donor->avatar_path;

        if ($request->boolean('remove_avatar') && $avatarPath) {
            Storage::disk('public')->delete($avatarPath);
            $avatarPath = null;
        }

        if ($request->hasFile('avatar')) {
            if ($avatarPath) {
                Storage::disk('public')->delete($avatarPath);
            }
            $avatarPath = $request->file('avatar')->store('donors/avatars', 'public');
        }

        $donor->update([
            'name' => trim($validated['name']),
            'phone_whatsapp' => $validated['phone_whatsapp'],
            'email' => filled($validated['email'] ?? null) ? trim($validated['email']) : null,
            'gender' => $validated['gender'] ?? null,
            'city' => filled($validated['city'] ?? null) ? trim($validated['city']) : null,
            'address' => filled($validated['address'] ?? null) ? trim($validated['address']) : null,
            'npwp' => filled($validated['npwp'] ?? null) ? trim($validated['npwp']) : null,
            'nik' => filled($validated['nik'] ?? null) ? trim($validated['nik']) : null,
            'avatar_path' => $avatarPath,
        ]);

        if ($request->has('category_ids')) {
            $donor->categories()->sync($validated['category_ids'] ?? []);
        }

        return back()->with('success', "Data donatur \"{$donor->name}\" berhasil diperbarui.");
    }

    public function bulkAssignCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'donor_ids' => ['required', 'array', 'min:1'],
            'donor_ids.*' => ['integer', 'exists:donors,id'],
            'category_id' => ['required', 'integer', 'exists:donor_categories,id'],
            'action' => ['nullable', 'in:attach,detach'],
        ]);

        $category = DonorCategory::findOrFail($validated['category_id']);
        $action = $validated['action'] ?? 'attach';

        if ($action === 'detach') {
            $category->donors()->detach($validated['donor_ids']);
            $msg = count($validated['donor_ids']) . " kontak dilepas dari kategori \"{$category->name}\".";
        } else {
            $category->donors()->syncWithoutDetaching($validated['donor_ids']);
            $msg = count($validated['donor_ids']) . " kontak ditambahkan ke kategori \"{$category->name}\".";
        }

        return back()->with('success', $msg);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $query = $this->buildFilteredQuery($request);
        $filename = 'data-donatur-' . now('Asia/Jakarta')->format('Ymd-His') . '.xlsx';

        return Excel::download(new DonorsExport($query), $filename);
    }

    public function downloadImportTemplate(): BinaryFileResponse
    {
        return Excel::download(new DonorImportTemplateExport(), 'template-import-donatur.xlsx');
    }

    public function importExcel(Request $request, WaResponderService $waResponder): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
            'default_category_id' => ['nullable', 'integer', 'exists:donor_categories,id'],
            'new_category_name' => ['nullable', 'string', 'max:80'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx/.xls) atau CSV untuk diimpor.',
            'file.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
        ]);

        $categoryId = $validated['default_category_id'] ?? null;
        if (filled($validated['new_category_name'] ?? null)) {
            $catName = trim($validated['new_category_name']);
            $cat = DonorCategory::firstOrCreate(
                ['slug' => Str::slug($catName) ?: ('kategori-' . Str::lower(Str::random(5)))],
                [
                    'name' => $catName,
                    'color' => 'blue',
                    'created_by' => $request->user()?->id,
                ]
            );
            $categoryId = $cat->id;
        }

        $importer = new DonorsImport(
            waResponder: $waResponder,
            defaultCategoryId: $categoryId ? (int) $categoryId : null,
            createdBy: $request->user()?->id
        );

        Excel::import($importer, $request->file('file'));

        return back()->with(
            'success',
            "Import selesai: {$importer->created} kontak baru ditambahkan, {$importer->updated} diperbarui, {$importer->skipped} baris dilewati."
        );
    }

    protected function buildFilteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->string('search'));
        $gender = (string) $request->string('gender', 'all');
        $city = trim((string) $request->string('city', 'all'));
        $donationStatus = (string) $request->string('donation_status', 'all');
        $profileStatus = (string) $request->string('profile_status', 'all');
        $categoryId = (string) $request->string('category_id', 'all');

        $query = Donor::query()
            ->withCount(['transactions as paid_count' => fn ($q) => $q->where('status', 'paid')])
            ->withSum(['transactions as total_donated' => fn ($q) => $q->where('status', 'paid')], 'gross_amount')
            ->withMax(['transactions as last_donated_at' => fn ($q) => $q->where('status', 'paid')], 'paid_at')
            ->orderByDesc('id');

        $this->applyFilters($query, $search, $gender, $city, $donationStatus, $profileStatus, $categoryId);

        return $query;
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = $this->buildFilteredQuery($request);

        $filename = 'data-donatur-' . now('Asia/Jakarta')->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar terbuka rapi di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID',
                'Nama Lengkap',
                'No. WhatsApp',
                'Email',
                'Jenis Kelamin',
                'Kota / Kabupaten',
                'Alamat',
                'Jumlah Donasi Berhasil',
                'Total Donasi (Rp)',
                'Terakhir Berdonasi',
                'Terdaftar Sejak',
            ]);

            $query->chunk(200, function ($donors) use ($handle) {
                foreach ($donors as $donor) {
                    $genderLabel = match ($donor->gender) {
                        'L' => 'Laki-laki',
                        'P' => 'Perempuan',
                        default => '-',
                    };

                    fputcsv($handle, [
                        $donor->id,
                        $donor->name,
                        $donor->phone_whatsapp,
                        $donor->email ?: '-',
                        $genderLabel,
                        $donor->city ?: '-',
                        $donor->address ?: '-',
                        (int) ($donor->paid_count ?? 0),
                        (int) ($donor->total_donated ?? 0),
                        $donor->last_donated_at
                            ? Carbon::parse($donor->last_donated_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i')
                            : '-',
                        $donor->created_at?->timezone('Asia/Jakarta')->format('Y-m-d') ?? '-',
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function applyFilters(
        Builder $query,
        string $search,
        string $gender,
        string $city,
        string $donationStatus = 'all',
        string $profileStatus = 'all',
        string $categoryId = 'all'
    ): void {
        $query
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone_whatsapp', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            })
            ->when($categoryId === 'uncategorized', fn (Builder $q) => $q->whereDoesntHave('categories'))
            ->when(ctype_digit($categoryId), fn (Builder $q) => $q->whereHas('categories', fn ($cq) => $cq->where('donor_categories.id', (int) $categoryId)))
            ->when(in_array($gender, ['L', 'P'], true), fn (Builder $q) => $q->where('gender', $gender))
            ->when($gender === 'unknown', fn (Builder $q) => $q->whereNull('gender'))
            ->when($city !== '' && $city !== 'all', fn (Builder $q) => $q->where('city', $city))
            ->when($donationStatus === 'paid', fn (Builder $q) => $q->whereHas('transactions', fn ($tx) => $tx->where('status', 'paid')))
            ->when($donationStatus === 'never', fn (Builder $q) => $q->whereDoesntHave('transactions', fn ($tx) => $tx->where('status', 'paid')))
            ->when($profileStatus === 'complete', function (Builder $q) {
                $q->whereNotNull('gender')
                    ->whereNotNull('city')
                    ->where('city', '!=', '')
                    ->whereNotNull('address')
                    ->where('address', '!=', '');
            })
            ->when($profileStatus === 'incomplete', function (Builder $q) {
                $q->where(function (Builder $sub) {
                    $sub->whereNull('gender')
                        ->orWhereNull('city')
                        ->orWhere('city', '')
                        ->orWhereNull('address')
                        ->orWhere('address', '');
                });
            });
    }
}
