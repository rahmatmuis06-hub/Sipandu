<?php

namespace App\Exports\Sheets;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanDataPersediaanMonthSheet implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle
{
    protected array $recap;
    protected int $rowNumber = 0;

    public function __construct(array $recap)
    {
        $this->recap = $recap;
    }

    public function title(): string
    {
        $clean = str_replace(['*', ':', '/', '\\', '?', '[', ']'], '', (string) ($this->recap['label'] ?? $this->recap['bulan']));

        return mb_substr($clean, 0, 31);
    }

    public function collection(): Collection
    {
        return collect($this->recap['items'] ?? []);
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Barang',
            'Nama Barang',
            'Kategori',
            'Satuan',
            'Saldo Awal',
            'Masuk',
            'Keluar',
            'Stok Akhir',
            'Status Stok',
            'Harga Satuan',
            'Nilai Akhir',
            'Bulan',
        ];
    }

    public function map($item): array
    {
        return [
            ++$this->rowNumber,
            $item->kode_unik_barang,
            $item->nama_barang ?? '-',
            $item->kategori ?? '-',
            $item->satuan ?? '-',
            (int) ($item->saldo_awal ?? 0),
            (int) ($item->masuk_periode ?? 0),
            (int) ($item->keluar_periode ?? 0),
            (int) ($item->stok_akhir ?? 0),
            $item->status_stok ?? 'Tersedia',
            (float) ($item->harga_satuan ?? 0),
            (float) ($item->nilai_akhir ?? 0),
            $this->recap['label'] ?? $this->recap['bulan'],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold'  => true,
                    'color' => ['argb' => 'FFFFFFFF'],
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF1E3A8A'],
                ],
            ],
        ];
    }
}
