<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\ReportService;
use App\Services\WaResponderService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendDailyReportCommand extends Command
{
    protected $signature = 'app:send-daily-report {--date= : Tanggal laporan (YYYY-MM-DD)}';

    protected $description = 'Mengirim rekap laporan penghimpunan donasi harian per program & Grand Total ke Grup WA Pimpinan';

    public function handle(ReportService $reportService, WaResponderService $waResponder): int
    {
        $targetDate = $this->option('date')
            ? Carbon::parse($this->option('date'), 'Asia/Jakarta')->toDateString()
            : Carbon::now('Asia/Jakarta')->toDateString();

        $groupJid = Setting::getValue(
            'waresponder_report_group_jid',
            (string) config('services.waresponder.report_group_jid')
        );

        if (empty($groupJid)) {
            $this->warn('WARESPONDER_REPORT_GROUP_JID belum dikonfigurasi.');

            return self::FAILURE;
        }

        $report = $reportService->getReportData([
            'start_date' => $targetDate,
            'end_date' => $targetDate,
            'channel' => 'all',
        ]);

        $dateLabel = Carbon::parse($targetDate, 'Asia/Jakarta')->translatedFormat('d F Y');

        $lines = [
            "*REKAP PENGHIMPUNAN HARIAN*",
            "*LAZ AL AZHAR CILACAP*",
            "Tanggal: {$dateLabel}",
            "--------------------------------",
        ];

        foreach ($report['programs'] as $row) {
            if ($row['gross_amount'] > 0) {
                $grossFmt = 'Rp ' . number_format($row['gross_amount'], 0, ',', '.');
                $lines[] = "• *{$row['title']}* ({$row['code']}): {$grossFmt} ({$row['transaction_count']} trx)";
            }
        }

        if ($report['summary']['transaction_count'] === 0) {
            $lines[] = "_Belum ada transaksi masuk hari ini._";
        }

        $grandGross = 'Rp ' . number_format($report['summary']['gross_total'], 0, ',', '.');
        $grandMdr = 'Rp ' . number_format($report['summary']['mdr_total'], 0, ',', '.');
        $grandNet = 'Rp ' . number_format($report['summary']['net_total'], 0, ',', '.');

        $lines[] = "--------------------------------";
        $lines[] = "*TOTAL KESELURUHAN (GRAND TOTAL)*";
        $lines[] = "Transaksi: *{$report['summary']['transaction_count']}* ({$report['summary']['unique_donor_count']} Donatur Unik)";
        $lines[] = "Bruto: *{$grandGross}*";
        $lines[] = "Biaya MDR: {$grandMdr}";
        $lines[] = "Neto: *{$grandNet}*";
        $lines[] = "";
        $lines[] = "_Laporan otomatis sistem LAZ Al Azhar Cilacap pukul 21:00 WIB_";

        $message = implode("\n", $lines);

        $waResponder->sendText($groupJid, $message);

        $this->info("Rekap laporan harian tanggal {$targetDate} berhasil dikirim ke {$groupJid}.");

        return self::SUCCESS;
    }
}
