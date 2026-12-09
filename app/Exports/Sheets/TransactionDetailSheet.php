<?php

namespace App\Exports\Sheets;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TransactionDetailSheet implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(protected Collection $items)
    {
    }

    public function title(): string
    {
        return 'Daftar Rincian Transaksi';
    }

    public function collection(): Collection
    {
        return $this->items;
    }

    public function headings(): array
    {
        return [
            'No. Invoice',
            'Tanggal Lunas (WIB)',
            'Kode Program',
            'Nama Program',
            'Kategori Akad',
            'Nama Donatur',
            'WhatsApp',
            'Anonim',
            'Nominal (Rp)',
            'Tipe Bayar',
            'Kanal',
            'Doa / Catatan',
        ];
    }

    public function map($item): array
    {
        $tx = $item->transaction;

        return [
            $tx->invoice_number,
            $tx->paid_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
            $item->program?->code,
            $item->program?->title,
            $item->program?->category?->name,
            $tx->donor?->name,
            $tx->donor?->phone_whatsapp,
            $tx->is_anonymous ? 'Ya (Hamba Allah)' : 'Tidak',
            (int) $item->amount,
            strtoupper($tx->payment_type),
            strtoupper($tx->payment_channel),
            $item->prayer_message,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
