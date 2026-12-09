<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DonorImportTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function headings(): array
    {
        return [
            'Nama Lengkap',
            'No. WhatsApp',
            'Email',
            'Jenis Kelamin (L/P)',
            'Kota / Kabupaten',
            'Alamat',
            'Kategori Kontak (pisahkan koma)',
        ];
    }

    public function array(): array
    {
        return [
            [
                'Ahmad Muzakki',
                '081234567890',
                'ahmad@example.com',
                'L',
                'Cilacap',
                'Jl. S. Parman No. 12 Cilacap',
                'Donatur Tetap, Muzakki Zakat',
            ],
            [
                'Siti Aminah',
                '6285678901234',
                'siti@example.com',
                'P',
                'Banyumas',
                'Jl. Jenderal Sudirman Purwokerto',
                'Komunitas Pengajian',
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '1D4ED8'],
                ],
            ],
        ];
    }
}
