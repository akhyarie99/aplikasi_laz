<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GeneratePersonalizedPrayerVoiceJob;
use App\Jobs\SendWaNotificationJob;
use App\Models\Donor;
use App\Models\Program;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\WaResponderService;
use App\Services\WebPushService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function index(Request $request): Response
    {
        $status = (string) $request->string('status', 'all');
        $channel = (string) $request->string('channel', 'all');
        $search = trim((string) $request->string('search'));

        $query = Transaction::with(['donor', 'items.program', 'creator'])
            ->when($status !== 'all' && $status !== '', fn ($q) => $q->where('status', $status))
            ->when($channel === 'online', fn ($q) => $q->where('payment_type', '!=', 'offline'))
            ->when($channel === 'offline', fn ($q) => $q->where('payment_type', 'offline'))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('donor', fn ($d) => $d->where('name', 'like', "%{$search}%")
                            ->orWhere('phone_whatsapp', 'like', "%{$search}%"));
                });
            })
            ->latest('id');

        $transactions = $query->paginate(15)->withQueryString()->through(fn (Transaction $tx) => [
            'id' => $tx->id,
            'invoice_number' => $tx->invoice_number,
            'donor_name' => $tx->donor?->name ?? '-',
            'donor_phone' => $tx->donor?->phone_whatsapp ?? '-',
            'is_anonymous' => $tx->is_anonymous,
            'program_titles' => $tx->items->pluck('program.title')->filter()->implode(', '),
            'gross_amount' => (int) $tx->gross_amount,
            'admin_fee' => (int) $tx->admin_fee,
            'net_amount' => (int) $tx->net_amount,
            'payment_type' => $tx->payment_type,
            'payment_channel' => $tx->payment_channel,
            'status' => $tx->status,
            'paid_at' => $tx->paid_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            'wa_receipt_sent_at' => $tx->wa_receipt_sent_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            'receipt_url' => $tx->status === 'paid'
                ? $tx->shortReceiptUrl()
                : null,
            'created_at' => $tx->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
        ]);

        return Inertia::render('Admin/Transactions/Index', [
            'transactions' => $transactions,
            'filters' => [
                'status' => $status,
                'channel' => $channel,
                'search' => $search,
            ],
        ]);
    }

    public function createOffline(): Response
    {
        $programs = Program::with('category')
            ->where('status', 'active')
            ->orderBy('title')
            ->get(['id', 'code', 'title', 'category_id']);

        return Inertia::render('Admin/Transactions/CreateOffline', [
            'programs' => $programs,
        ]);
    }

    public function storeOffline(Request $request, WaResponderService $waResponder): RedirectResponse
    {
        $validated = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'donor_name' => ['required', 'string', 'max:120'],
            'phone_whatsapp' => ['required', 'string', 'min:9', 'max:25'],
            'email' => ['nullable', 'email', 'max:120'],
            'amount' => ['required', 'integer', 'min:1000', 'max:1000000000'],
            'payment_channel' => ['required', 'string', 'in:tunai,kotak_amal,transfer_bsi,transfer_bri,transfer_mandiri,transfer_bni'],
            'paid_at' => ['required', 'date'],
            'prayer_message' => ['nullable', 'string', 'max:1000'],
            'is_anonymous' => ['boolean'],
            'send_wa_receipt' => ['boolean'],
        ]);

        $normalizedPhone = $waResponder->normalizePhone($validated['phone_whatsapp']);

        $transaction = DB::transaction(function () use ($validated, $normalizedPhone, $request) {
            $donor = Donor::firstOrCreate(
                ['phone_whatsapp' => $normalizedPhone],
                [
                    'name' => $validated['donor_name'],
                    'email' => $validated['email'] ?? null,
                ]
            );

            $donor->update([
                'name' => $validated['donor_name'],
                'email' => $validated['email'] ?? $donor->email,
            ]);

            $amount = (int) $validated['amount'];

            $transaction = Transaction::create([
                'invoice_number' => Transaction::generateInvoiceNumber(),
                'donor_id' => $donor->id,
                'is_anonymous' => (bool) ($validated['is_anonymous'] ?? false),
                'gross_amount' => $amount,
                'admin_fee' => 0,
                'net_amount' => $amount,
                'payment_type' => 'offline',
                'payment_channel' => $validated['payment_channel'],
                'status' => 'paid',
                'paid_at' => Carbon::parse($validated['paid_at'], 'Asia/Jakarta'),
                'created_by' => $request->user()->id,
            ]);

            TransactionItem::create([
                'transaction_id' => $transaction->id,
                'program_id' => $validated['program_id'],
                'amount' => $amount,
                'prayer_message' => $validated['prayer_message'] ?? null,
            ]);

            return $transaction;
        });

        if ($request->boolean('send_wa_receipt')) {
            SendWaNotificationJob::dispatch('payment_receipt', $transaction->id);
            WebPushService::dispatchDonorReceiptPush($transaction);
        } elseif (Program::whereKey($validated['program_id'])
            ->where(fn ($q) => $q->whereNotNull('prayer_voice_path')->orWhere('prayer_voice_mode', 'full_ai'))
            ->exists()
        ) {
            GeneratePersonalizedPrayerVoiceJob::dispatch($transaction->id);
        }

        return redirect()
            ->route('admin.transactions.index')
            ->with('success', "Donasi offline {$transaction->invoice_number} berhasil dicatat dan masuk laporan.");
    }

    public function resendReceipt(Transaction $transaction): RedirectResponse
    {
        if ($transaction->status !== 'paid') {
            return back()->with('error', 'E-Kwitansi hanya dapat dikirim untuk transaksi berstatus paid.');
        }

        try {
            SendWaNotificationJob::dispatchSync('payment_receipt', $transaction->id);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim E-Kwitansi ke WhatsApp: ' . $e->getMessage());
        }

        $pushDevices = WebPushService::dispatchDonorReceiptPush($transaction);
        $pushInfo = $pushDevices > 0
            ? " serta Push Web ke {$pushDevices} perangkat donatur"
            : '';

        return back()->with('success', "E-Kwitansi & doa untuk {$transaction->invoice_number} berhasil dikirim ke WhatsApp{$pushInfo}.");
    }
}
