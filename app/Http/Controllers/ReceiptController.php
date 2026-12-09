<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Transaction;
use App\Support\RupiahHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

class ReceiptController extends Controller
{
    public function download(Request $request, string $invoiceNumber): Response
    {
        $transaction = Transaction::with(['donor', 'items.program.category', 'creator'])
            ->where('invoice_number', $invoiceNumber)
            ->firstOrFail();

        abort_if($transaction->status !== 'paid', 404, 'E-Kwitansi hanya tersedia untuk transaksi yang telah lunas.');

        $template = Setting::getValue('receipt_template', 'modern');

        return $this->renderPdfResponse($transaction, $template);
    }

    public function shortDownload(string $invoiceNumber, string $token): Response
    {
        $transaction = Transaction::with(['donor', 'items.program.category', 'creator'])
            ->where('invoice_number', $invoiceNumber)
            ->firstOrFail();

        abort_unless(hash_equals($transaction->receiptVerificationToken(), $token), 403, 'Tautan kwitansi tidak valid.');
        abort_if($transaction->status !== 'paid', 404, 'E-Kwitansi hanya tersedia untuk transaksi yang telah lunas.');

        $template = Setting::getValue('receipt_template', 'modern');

        return $this->renderPdfResponse($transaction, $template);
    }

    public function adminDownload(Request $request, Transaction $transaction): Response
    {
        abort_if($transaction->status !== 'paid', 404, 'E-Kwitansi hanya tersedia untuk transaksi yang telah lunas.');
        $transaction->load(['donor', 'items.program.category', 'creator']);

        $requestedTemplate = (string) $request->string('template', '');
        $template = in_array($requestedTemplate, ['modern', 'classic'], true)
            ? $requestedTemplate
            : Setting::getValue('receipt_template', 'modern');

        return $this->renderPdfResponse($transaction, $template);
    }

    public function verify(string $invoiceNumber): InertiaResponse
    {
        $transaction = Transaction::with(['donor', 'items.program.category'])
            ->where('invoice_number', $invoiceNumber)
            ->first();

        $verified = $transaction && $transaction->status === 'paid';

        return Inertia::render('Public/VerifyReceipt', [
            'found' => (bool) $transaction,
            'verified' => $verified,
            'receipt' => $verified ? [
                'invoice_number' => $transaction->invoice_number,
                'donor_name' => $transaction->display_donor_name,
                'gross_amount' => (int) $transaction->gross_amount,
                'payment_channel' => strtoupper($transaction->payment_type . ' - ' . $transaction->payment_channel),
                'program_titles' => $transaction->items->map(
                    fn ($i) => $i->program->title . ($i->program->category ? " ({$i->program->category->name})" : '')
                )->implode(', '),
                'paid_at' => ($transaction->paid_at ?? $transaction->created_at)?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i'),
                'institution_name' => Setting::getValue('institution_name', 'LAZ Al Azhar Perwakilan Cilacap'),
            ] : null,
        ]);
    }

    protected function renderPdfResponse(Transaction $transaction, string $template): Response
    {
        $template = in_array($template, ['modern', 'classic'], true) ? $template : 'modern';

        $checklistRaw = Setting::getValue(
            'receipt_checklist_items',
            "Zakat Maal, Zakat Fitrah, Infaq/Sedekah, DSKL, Jumat Berkah, GOTAAZ, Bedah Rumah, Mobil Ambulance, Peduli Anak Yatim, Wakaf Sumur, Wakaf Al Quran"
        );
        $checklistItems = collect(preg_split('/[,\r\n]+/', (string) $checklistRaw))
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->values()
            ->all();

        $hasZakat = $transaction->items->contains(function ($item) {
            $cat = strtolower((string) ($item->program?->category?->name ?? ''));
            $title = strtolower((string) ($item->program?->title ?? ''));

            return str_contains($cat, 'zakat') || str_contains($title, 'zakat');
        });

        $branding = [
            'brand_name' => Setting::getValue('brand_name', 'LAZ Al Azhar'),
            'brand_subtitle' => Setting::getValue('brand_subtitle', 'Perwakilan Cilacap'),
            'institution_name' => Setting::getValue('institution_name', 'LAZ Al Azhar Perwakilan Cilacap'),
            'tagline' => Setting::getValue('institution_tagline', 'Berbagi Kebaikan Menebar Manfaat'),
            'address' => Setting::getValue('institution_address', 'Kabupaten Cilacap, Provinsi Jawa Tengah'),
            'phone' => Setting::getValue('institution_phone', ''),
            'email' => Setting::getValue('institution_email', ''),
            'leader_name' => Setting::getValue('institution_leader_name', 'Petugas / Sistem Otomatis'),
            'legal_npwp' => Setting::getValue('legal_npwp', ''),
            'legal_sk_baznas' => Setting::getValue('legal_sk_baznas', ''),
            'legal_sk_kemenkumham' => Setting::getValue('legal_sk_kemenkumham', ''),
            'logo_data_uri' => $this->imageSettingToDataUri('institution_logo_path'),
            'stamp_data_uri' => $this->imageSettingToDataUri('receipt_stamp_path'),
            'receipt_bank_info' => Setting::getValue('receipt_bank_info', "BSI 7125 777 777\na.n LAZ Al Azhar Cilacap"),
            'receipt_quote' => Setting::getValue(
                'receipt_quote',
                "“Perumpamaan orang-orang yang menginfakkan hartanya di jalan Allah adalah seperti (orang-orang yang menabur) sebutir biji (benih) yang menumbuhkan tujuh tangkai, pada setiap tangkai ada seratus biji. Allah melipatgandakan (pahala) bagi siapa yang Dia kehendaki. Allah Maha Luas lagi Maha Mengetahui” (QS Al Baqarah ayat 261)."
            ),
            'checklist_items' => $checklistItems,
            'has_zakat' => $hasZakat,
            'verify_url' => route('receipts.verify', ['invoiceNumber' => $transaction->invoice_number]),
            'qr_data_uri' => $this->generateQrDataUri(route('receipts.verify', ['invoiceNumber' => $transaction->invoice_number])),
        ];

        $viewName = $template === 'classic' ? 'pdf.receipt-classic' : 'pdf.receipt';
        $paperOrientation = $template === 'classic' ? 'landscape' : 'portrait';

        $pdf = Pdf::loadView($viewName, [
            'transaction' => $transaction,
            'terbilang' => RupiahHelper::terbilang((int) $transaction->gross_amount),
            'branding' => $branding,
        ])->setPaper('a4', $paperOrientation);

        return $pdf->stream("Kwitansi-{$transaction->invoice_number}.pdf");
    }

    protected function imageSettingToDataUri(string $settingKey): ?string
    {
        $path = Setting::getValue($settingKey);
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($path);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/jpeg',
        };

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    protected function generateQrDataUri(string $text): ?string
    {
        try {
            if (extension_loaded('gd')) {
                $options = new QROptions([
                    'outputInterface' => QRGdImagePNG::class,
                    'scale' => 5,
                    'outputBase64' => true,
                    'quietzoneSize' => 1,
                ]);

                return (new QRCode($options))->render($text);
            }
        } catch (Throwable) {
            // Fall through to SVG fallback
        }

        try {
            $svgOptions = new QROptions([
                'outputInterface' => QRMarkupSVG::class,
                'outputBase64' => true,
                'quietzoneSize' => 1,
            ]);

            return (new QRCode($svgOptions))->render($text);
        } catch (Throwable) {
            return null;
        }
    }
}
