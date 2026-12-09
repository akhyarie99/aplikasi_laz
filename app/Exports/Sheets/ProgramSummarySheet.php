<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProgramSummarySheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(protected array $reportData)
    {
    }

    public function title(): string
    {
        return 'Rekap per Program';
    }

    public function headings(): array
    {
        return [
            'Kode Program',
            'Nama Program',
            'Kategori Akad',
            'Jumlah Transaksi',
            'Bruto (Rp)',
            'Biaya MDR (Rp)',
            'Neto (Rp)',
            'Target (Rp)',
            'Capaian (%)',
            'Total Penyaluran (Rp)',
            'Sisa Saldo (Rp)',
        ];
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->reportData['programs'] as $row) {
            $rows[] = [
                $row['code'],
                $row['title'],
                $row['category_name'],
                $row['transaction_count'],
                $row['gross_amount'],
                $row['admin_fee'],
                $row['net_amount'],
                $row['target_amount'],
                $row['achievement_percent'] . '%',
                $row['disbursed_amount'],
                $row['remaining_balance'],
            ];
        }

        $grand = $this->reportData['grand_total'];
        $rows[] = [
            'TOTAL KESELURUHAN (GRAND TOTAL)',
            '',
            '',
            $grand['transaction_count'],
            $grand['gross_amount'],
            $grand['admin_fee'],
            $grand['net_amount'],
            $grand['target_amount'],
            $grand['achievement_percent'] . '%',
            $grand['disbursed_amount'],
            $grand['remaining_balance'],
        ];

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = count($this->reportData['programs']) + 2;

        return [
            1 => ['font' => ['bold' => true]],
            $lastRow => ['font' => ['bold' => true]],
        ];
    }
}
