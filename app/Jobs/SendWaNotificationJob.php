<?php

namespace App\Jobs;

use App\Models\Setting;
use App\Models\Transaction;
use App\Services\PrayerVoiceService;
use App\Services\WaResponderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

class SendWaNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public string $type,
        public ?int $transactionId = null,
        public ?string $targetPhone = null,
        public ?string $message = null,
        public ?string $imageUrl = null
    ) {
    }

    public function handle(WaResponderService $waResponder): void
    {
        if ($this->type === 'raw_image' && $this->targetPhone && $this->imageUrl) {
            $waResponder->sendImage($this->targetPhone, $this->imageUrl, (string) ($this->message ?? ''));

            return;
        }

        if ($this->type === 'daily_report' || $this->type === 'raw_text') {
            if ($this->targetPhone && $this->message) {
                $waResponder->sendText($this->targetPhone, $this->message);
            }

            return;
        }

        if (! $this->transactionId) {
            return;
        }

        $transaction = Transaction::with(['donor', 'items.program'])->find($this->transactionId);
        if (! $transaction || ! $transaction->donor || empty($transaction->donor->phone_whatsapp)) {
            return;
        }

        $donor = $transaction->donor;
        $programTitles = $transaction->items->pluck('program.title')->filter()->implode(', ');
        $formattedAmount = 'Rp ' . number_format($transaction->gross_amount, 0, ',', '.');
        $institutionName = Setting::getValue('institution_name', 'LAZ Al Azhar Perwakilan Cilacap');

        if ($this->type === 'checkout_instruction') {
            if ($transaction->payment_type === 'qris' && $transaction->qr_url) {
                $caption = "*{$institutionName}*\n\n"
                    . "Assalamu'alaikum Bapak/Ibu *{$donor->name}*,\n"
                    . "Terima kasih atas niat baik Anda untuk program *{$programTitles}*.\n\n"
                    . "No. Invoice: `{$transaction->invoice_number}`\n"
                    . "Nominal Donasi: *{$formattedAmount}*\n\n"
                    . "Silakan scan QRIS Dinamis pada gambar di atas melalui aplikasi e-wallet atau mobile banking Anda sebelum kedaluwarsa.";

                $waResponder->sendImage($donor->phone_whatsapp, $transaction->qr_url, $caption);
            } elseif (str_starts_with((string) $transaction->payment_channel, 'moota_') && $transaction->transfer_amount) {
                $bankInfo = $transaction->midtrans_payload['moota_bank'] ?? [];
                $bankName = $bankInfo['bank_name'] ?? strtoupper(str_replace('moota_', '', (string) $transaction->payment_channel));
                $acctNo = $bankInfo['account_number'] ?? '-';
                $acctHolder = $bankInfo['account_holder'] ?? $institutionName;
                $exactTransfer = 'Rp ' . number_format((int) $transaction->transfer_amount, 0, ',', '.');

                $text = "*{$institutionName}*\n\n"
                    . "Assalamu'alaikum Bapak/Ibu *{$donor->name}*,\n"
                    . "Berikut rincian *Transfer Langsung ke Rekening Lembaga* (Verifikasi Otomatis, Biaya 0%):\n\n"
                    . "Program: *{$programTitles}*\n"
                    . "No. Invoice: `{$transaction->invoice_number}`\n"
                    . "Bank Tujuan: *{$bankName}*\n"
                    . "No. Rekening: *{$acctNo}*\n"
                    . "Atas Nama: *{$acctHolder}*\n"
                    . "Nominal Transfer PERSIS: *{$exactTransfer}*\n\n"
                    . "Mohon transfer *persis hingga 3 digit terakhir* agar sistem otomatis memverifikasi donasi & menerbitkan E-Kwitansi Anda.";

                $waResponder->sendText($donor->phone_whatsapp, $text);
            } elseif ($transaction->payment_type === 'bank_transfer' && $transaction->va_number) {
                $bankLabel = strtoupper($transaction->payment_channel);
                $text = "*{$institutionName}*\n\n"
                    . "Assalamu'alaikum Bapak/Ibu *{$donor->name}*,\n"
                    . "Berikut rincian Virtual Account donasi Anda:\n\n"
                    . "Program: *{$programTitles}*\n"
                    . "No. Invoice: `{$transaction->invoice_number}`\n"
                    . "Bank Tujuan: *VA {$bankLabel}*\n"
                    . "Nomor VA: *{$transaction->va_number}*\n"
                    . "Nominal: *{$formattedAmount}*\n\n"
                    . "Mohon selesaikan transfer sebelum batas waktu berakhir. Jazakumullahu khairan katsiran.";

                $waResponder->sendText($donor->phone_whatsapp, $text);
            }

            return;
        }

        if ($this->type === 'payment_receipt') {
            $receiptUrl = $transaction->shortReceiptUrl();

            $caption = "*Alhamdulillah, Donasi Telah Diterima*\n"
                . "*{$institutionName}*\n\n"
                . "Assalamu'alaikum Bapak/Ibu *{$donor->name}*,\n"
                . "Jazakumullahu khairan katsiran. Donasi Anda untuk program *{$programTitles}* sebesar *{$formattedAmount}* telah kami terima.\n\n"
                . "No. Invoice: `{$transaction->invoice_number}`\n"
                . "Terlampir E-Kwitansi resmi {$institutionName}. Semoga menjadi amal jariyah yang penuh keberkahan.";

            $paidAtFormatted = ($transaction->paid_at ?? now())->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB';
            $textReceiptFallback = "*BUKTI SETOR / E-KWITANSI RESMI*\n"
                . "*{$institutionName}*\n\n"
                . "Assalamu'alaikum Bapak/Ibu *{$donor->name}*,\n"
                . "Alhamdulillah donasi Anda telah kami terima:\n\n"
                . "• No. Invoice: `{$transaction->invoice_number}`\n"
                . "• Tanggal: {$paidAtFormatted}\n"
                . "• Program: *{$programTitles}*\n"
                . "• Nominal: *{$formattedAmount}*\n"
                . "• Metode: " . strtoupper($transaction->payment_type) . ' - ' . strtoupper($transaction->payment_channel) . "\n"
                . "• Link PDF E-Kwitansi: {$receiptUrl}\n\n"
                . "Jazakumullahu khairan katsiran. Semoga menjadi amal jariyah penuh keberkahan.";

            if (! app()->runningUnitTests() && $this->isLocalUrl($receiptUrl)) {
                // Server WA Responder cloud tidak dapat mengunduh PDF dari localhost/127.0.0.1, kirim teks kwitansi lengkap agar langsung masuk.
                $waResponder->sendText($donor->phone_whatsapp, $textReceiptFallback);
            } else {
                try {
                    $waResponder->sendDocument(
                        $donor->phone_whatsapp,
                        $receiptUrl,
                        "Kwitansi-{$transaction->invoice_number}.pdf",
                        $caption,
                        'application/pdf'
                    );
                } catch (Throwable $docError) {
                    Log::warning('Gagal kirim dokumen PDF kwitansi ke WA, beralih ke teks kwitansi.', [
                        'invoice' => $transaction->invoice_number,
                        'error' => $docError->getMessage(),
                    ]);
                    $waResponder->sendText($donor->phone_whatsapp, $textReceiptFallback);
                }
            }

            $primaryProgram = $transaction->items->first()?->program;
            if ($primaryProgram) {
                $prayerText = $primaryProgram->renderPrayerText($donor->name, (int) $transaction->gross_amount);
                $waResponder->sendText($donor->phone_whatsapp, $prayerText);

                $effectiveVoicePath = app(PrayerVoiceService::class)->ensurePersonalizedVoice($transaction);

                if ($effectiveVoicePath) {
                    $audioUrl = asset('storage/' . $effectiveVoicePath);
                    if (app()->runningUnitTests() || ! $this->isLocalUrl($audioUrl)) {
                        $ext = strtolower(pathinfo($effectiveVoicePath, PATHINFO_EXTENSION)) ?: 'mp3';
                        $mimetype = match ($ext) {
                            'ogg', 'oga' => 'audio/ogg',
                            'wav' => 'audio/wav',
                            'm4a' => 'audio/mp4',
                            default => 'audio/mpeg',
                        };

                        try {
                            $waResponder->sendAudio(
                                $donor->phone_whatsapp,
                                $audioUrl,
                                "Doa-{$transaction->invoice_number}.{$ext}",
                                $mimetype
                            );
                        } catch (Throwable $audioError) {
                            Log::warning('Gagal kirim voice doa ke WA.', [
                                'invoice' => $transaction->invoice_number,
                                'error' => $audioError->getMessage(),
                            ]);
                        }
                    }
                }
            }

            $transaction->update(['wa_receipt_sent_at' => now()]);

            try {
                $waResponder->syncContact($donor);
            } catch (Throwable $syncError) {
                Log::warning('Sync kontak WA CRM gagal (non-fatal).', ['error' => $syncError->getMessage()]);
            }
        }
    }

    protected function isLocalUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test');
    }
}
