<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Donor;
use App\Models\PushSubscription;
use App\Models\Transaction;
use App\Services\DonorNotificationInboxService;
use App\Services\PrayerVoiceService;
use App\Services\WaResponderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class DonorPortalController extends Controller
{
    public function index(Request $request, DonorNotificationInboxService $inboxService): Response
    {
        $donorId = $request->session()->get('donor_id');
        $donor = $donorId ? Donor::find($donorId) : null;
        $initialTab = $request->string('tab')->toString() === 'notifikasi' ? 'notifikasi' : 'riwayat';

        if (! $donor) {
            $request->session()->forget('donor_id');

            return Inertia::render('Public/DonorPortal', [
                'donor' => null,
                'stats' => null,
                'transactions' => [],
                'notifications' => [],
                'initialTab' => $initialTab,
                'otpPhone' => $request->session()->get('otp_phone'),
            ]);
        }

        $transactions = Transaction::with(['items.program.category'])
            ->where('donor_id', $donor->id)
            ->latest('id')
            ->get();

        $paidTransactions = $transactions->where('status', 'paid');
        $totalPaid = (int) $paidTransactions->sum('gross_amount');
        $currentMonthPaid = (int) $paidTransactions
            ->filter(fn (Transaction $t) => $t->paid_at?->timezone('Asia/Jakarta')->format('Y-m') === now('Asia/Jakarta')->format('Y-m'))
            ->sum('gross_amount');
        $paidCount = $paidTransactions->count();
        $programCount = $paidTransactions
            ->flatMap(fn (Transaction $t) => $t->items->pluck('program_id'))
            ->unique()
            ->count();

        $formattedTransactions = $transactions->map(function (Transaction $t) {
            $firstItem = $t->items->first();
            $program = $firstItem?->program;

            $receiptUrl = $t->status === 'paid'
                ? $t->shortReceiptUrl()
                : null;

            $prayerText = null;
            $prayerVoiceUrl = null;
            if ($t->status === 'paid' && $program) {
                $prayerText = $program->renderPrayerText($t->display_donor_name, (int) $t->gross_amount);
                $voicePath = app(PrayerVoiceService::class)->resolveEffectiveVoicePath($t);
                $prayerVoiceUrl = $voicePath ? asset('storage/' . $voicePath) : null;
            }

            return [
                'id' => $t->id,
                'invoice_number' => $t->invoice_number,
                'gross_amount' => (int) $t->gross_amount,
                'payment_type' => $t->payment_type,
                'payment_channel' => strtoupper((string) $t->payment_channel),
                'status' => $t->status,
                'is_anonymous' => (bool) $t->is_anonymous,
                'created_at_formatted' => $t->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'paid_at_formatted' => $t->paid_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'receipt_url' => $receiptUrl,
                'prayer_text' => $prayerText,
                'prayer_voice_url' => $prayerVoiceUrl,
                'items' => $t->items->map(fn ($item) => [
                    'program_title' => $item->program?->title ?? 'Program Kebaikan',
                    'program_slug' => $item->program?->slug,
                    'category_name' => $item->program?->category?->name,
                    'amount' => (int) $item->amount,
                    'prayer_message' => $item->prayer_message,
                ]),
            ];
        })->values();

        return Inertia::render('Public/DonorPortal', [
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
                'monthly_donation_target' => (int) ($donor->monthly_donation_target ?? 0),
                'reminder_sedekah_subuh' => (bool) $donor->reminder_sedekah_subuh,
                'reminder_sedekah_friday' => (bool) $donor->reminder_sedekah_friday,
                'joined_at' => $donor->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
            ],
            'stats' => [
                'total_paid' => $totalPaid,
                'current_month_paid' => $currentMonthPaid,
                'paid_count' => $paidCount,
                'program_count' => $programCount,
                'total_transactions' => $transactions->count(),
            ],
            'transactions' => $formattedTransactions,
            'notifications' => $inboxService->getFeed($donor, 30),
            'initialTab' => $initialTab,
            'otpPhone' => null,
        ]);
    }

    public function notificationsInbox(Request $request, DonorNotificationInboxService $inboxService): JsonResponse
    {
        $donorId = $request->session()->get('donor_id');
        $donor = $donorId ? Donor::find($donorId) : null;

        return response()->json([
            'items' => $inboxService->getFeed($donor, 20),
            'latest_at' => $inboxService->latestNotificationTimestamp($donor),
        ]);
    }

    public function requestOtp(Request $request, WaResponderService $waResponder): RedirectResponse
    {
        $validated = $request->validate([
            'phone_whatsapp' => ['required', 'string', 'min:9', 'max:25'],
            'name' => ['nullable', 'string', 'max:120'],
        ], [
            'phone_whatsapp.required' => 'Masukkan nomor WhatsApp Anda.',
        ]);

        $phone = $waResponder->normalizePhone($validated['phone_whatsapp']);
        if (strlen($phone) < 10) {
            return back()->withErrors(['phone_whatsapp' => 'Format nomor WhatsApp tidak valid.']);
        }

        $donor = Donor::where('phone_whatsapp', $phone)->first();
        if (! $donor) {
            if (! empty(trim((string) ($validated['name'] ?? '')))) {
                $donor = Donor::create([
                    'name' => trim($validated['name']),
                    'phone_whatsapp' => $phone,
                ]);
            } else {
                return back()
                    ->withInput()
                    ->withErrors([
                        'phone_whatsapp' => 'Nomor WhatsApp belum terdaftar. Masukkan Nama Lengkap di bawah untuk membuat akun otomatis, atau lakukan donasi pertama Anda.',
                    ])
                    ->with('needs_registration', true);
            }
        }

        $throttleKey = "donor_otp_wait_{$phone}";
        if (Cache::has($throttleKey)) {
            return back()
                ->with('otp_phone', $phone)
                ->with('error', 'Kode OTP baru saja dikirim. Silakan tunggu beberapa detik sebelum meminta ulang.');
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put("donor_otp_{$phone}", $otp, now()->addMinutes(5));
        Cache::put($throttleKey, true, now()->addSeconds(45));

        try {
            $waResponder->sendText(
                $phone,
                "Assalamu'alaikum *{$donor->name}*,\n\nKode OTP akses Portal Donatur Anda adalah:\n*{$otp}*\n\nBerlaku selama 5 menit. Jangan bagikan kode ini kepada siapa pun."
            );
        } catch (Throwable $e) {
            Cache::forget($throttleKey);

            return back()
                ->with('otp_phone', $phone)
                ->with('error', 'Gagal mengirim OTP ke WhatsApp saat ini: ' . $e->getMessage());
        }

        return back()
            ->with('otp_phone', $phone)
            ->with('success', "Kode OTP 6 digit telah dikirim ke WhatsApp ({$phone}).");
    }

    public function verifyOtp(Request $request, WaResponderService $waResponder): RedirectResponse
    {
        $validated = $request->validate([
            'phone_whatsapp' => ['required', 'string', 'min:9', 'max:25'],
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.digits' => 'Kode OTP harus terdiri dari 6 angka.',
        ]);

        $phone = $waResponder->normalizePhone($validated['phone_whatsapp']);
        $cachedOtp = Cache::get("donor_otp_{$phone}");

        if (! $cachedOtp || ! hash_equals((string) $cachedOtp, (string) $validated['otp'])) {
            return back()
                ->with('otp_phone', $phone)
                ->withErrors(['otp' => 'Kode OTP tidak sesuai atau sudah kedaluwarsa.']);
        }

        $donor = Donor::where('phone_whatsapp', $phone)->first();
        if (! $donor) {
            return back()->withErrors(['phone_whatsapp' => 'Akun donatur tidak ditemukan.']);
        }

        Cache::forget("donor_otp_{$phone}");
        Cache::forget("donor_otp_wait_{$phone}");

        $request->session()->put('donor_id', $donor->id);
        $request->session()->regenerateToken();

        return redirect()
            ->route('donor.portal')
            ->with('success', "Selamat datang, {$donor->name}! Anda berhasil masuk ke Portal Donatur.");
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $donor = Donor::find($request->session()->get('donor_id'));
        if (! $donor) {
            return redirect()->route('donor.portal')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:120'],
            'gender' => ['nullable', 'in:L,P'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'npwp' => ['nullable', 'string', 'max:40'],
            'nik' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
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
            'email' => filled($validated['email'] ?? null) ? trim($validated['email']) : null,
            'gender' => $validated['gender'] ?? null,
            'city' => filled($validated['city'] ?? null) ? trim($validated['city']) : null,
            'address' => filled($validated['address'] ?? null) ? trim($validated['address']) : null,
            'npwp' => filled($validated['npwp'] ?? null) ? trim($validated['npwp']) : null,
            'nik' => filled($validated['nik'] ?? null) ? trim($validated['nik']) : null,
            'avatar_path' => $avatarPath,
        ]);

        return back()->with('success', 'Profil donatur berhasil diperbarui.');
    }

    public function updateGoalAndReminders(Request $request): RedirectResponse
    {
        $donor = Donor::find($request->session()->get('donor_id'));
        if (! $donor) {
            return redirect()->route('donor.portal')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $validated = $request->validate([
            'monthly_donation_target' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'reminder_sedekah_subuh' => ['boolean'],
            'reminder_sedekah_friday' => ['boolean'],
            'endpoint' => ['nullable', 'url', 'max:500'],
        ]);

        $donor->update([
            'monthly_donation_target' => (int) ($validated['monthly_donation_target'] ?? 0),
            'reminder_sedekah_subuh' => (bool) ($validated['reminder_sedekah_subuh'] ?? false),
            'reminder_sedekah_friday' => (bool) ($validated['reminder_sedekah_friday'] ?? false),
        ]);

        if (! empty($validated['endpoint'])) {
            PushSubscription::where('endpoint', $validated['endpoint'])->update([
                'notify_sedekah_subuh' => (bool) ($validated['reminder_sedekah_subuh'] ?? false),
                'notify_friday_kahfi' => (bool) ($validated['reminder_sedekah_friday'] ?? false),
            ]);
        }

        return back()->with('success', 'Target kebaikan & pengingat sedekah pribadi berhasil disimpan.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('donor_id');

        return redirect()->route('donor.portal')->with('success', 'Anda telah keluar dari sesi Donatur.');
    }
}
