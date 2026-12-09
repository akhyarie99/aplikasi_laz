<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DonorsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function __construct(protected Builder $query)
    {
    }

    public function query()
    {
        return $this->query->with('categories');
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nama Lengkap',
            'No. WhatsApp',
            'Email',
            'Jenis Kelamin',
            'Kota / Kabupaten',
            'Alamat',
            'Kategori Kontak',
            'Jumlah Donasi Berhasil',
            'Total Donasi (Rp)',
            'Terakhir Berdonasi',
            'Terdaftar Sejak',
        ];
    }

    public function map($donor): array
    {
        $genderLabel = match ($donor->gender) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };

        return [
            $donor->id,
            $donor->name,
            $donor->phone_whatsapp,
            $donor->email ?: '-',
            $genderLabel,
            $donor->city ?: '-',
            $donor->address ?: '-',
            $donor->categories->pluck('name')->implode(', ') ?: '-',
            (int) ($donor->paid_count ?? 0),
            (int) ($donor->total_donated ?? 0),
            $donor->last_donated_at
                ? Carbon::parse($donor->last_donated_at)->timezone('Asia/Jakarta')->format('Y-m-d H:i')
                : '-',
            $donor->created_at?->timezone('Asia/Jakarta')->format('Y-m-d') ?? '-',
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
