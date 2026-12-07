<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanDataPersediaanMonthSheet implements FromArray, WithHeadings, WithStyles, ShouldAutoSize, WithTitle, WithColumnFormatting
{
    protected array $recap;

    public function __construct(array $recap)
    {
        $this->recap = $recap;
    }

    public function title(): string
    {
        $clean = str_replace(['*', ':', '/', '\\', '?', '[', ']'], '', (string) ($this->recap['label'] ?? $this->recap['bulan']));

        return mb_substr($clean, 0, 31);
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

    public function array(): array
    {
        $rows = [];
        $items = collect($this->recap['items'] ?? []);

        foreach ($items->values() as $idx => $item) {
            $rows[] = [
                $idx + 1,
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

        $label = (string) ($this->recap['label'] ?? $this->recap['bulan']);
        $rows[] = [
            '',
            '',
            'TOTAL ' . strtoupper($label),
            '',
            '',
            (int) ($this->recap['total_saldo_awal'] ?? 0),
            (int) ($this->recap['total_masuk'] ?? 0),
            (int) ($this->recap['total_keluar'] ?? 0),
            (int) ($this->recap['total_stok_akhir'] ?? 0),
            '',
            '',
            (float) ($this->recap['total_nilai_akhir'] ?? 0),
            $label,
        ];

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $styles = [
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

        $lastRow = $sheet->getHighestRow();
        if ($lastRow > 1) {
            $styles[$lastRow] = [
                'font' => [
                    'bold'  => true,
                    'color' => ['argb' => 'FF1E3A8A'],
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FFEFF6FF'],
                ],
            ];
        }

        return $styles;
    }

    public function columnFormats(): array
    {
        return [
            'K' => '"Rp "#,##0',
            'L' => '"Rp "#,##0',
        ];
    }
}
