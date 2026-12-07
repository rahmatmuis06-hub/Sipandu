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

class LaporanDataPersediaanSummarySheet implements FromArray, WithHeadings, WithStyles, ShouldAutoSize, WithTitle, WithColumnFormatting
{
    protected array $monthlyRecaps;

    public function __construct(array $monthlyRecaps)
    {
        $this->monthlyRecaps = $monthlyRecaps;
    }

    public function title(): string
    {
        return 'Rekap Per Bulan';
    }

    public function headings(): array
    {
        return [
            'No',
            'Bulan',
            'Kode Bulan',
            'Jumlah Jenis Barang',
            'Total Saldo Awal',
            'Total Masuk',
            'Total Keluar',
            'Total Stok Akhir',
            'Stok Menipis',
            'Stok Habis',
            'Total Nilai Persediaan',
        ];
    }

    public function array(): array
    {
        $rows = [];
        $uniqueItemIds = [];
        $sumMasuk = 0;
        $sumKeluar = 0;

        foreach ($this->monthlyRecaps as $idx => $recap) {
            foreach (($recap['items'] ?? []) as $item) {
                $uniqueItemIds[$item->id] = true;
            }
            $masuk = (int) ($recap['total_masuk'] ?? 0);
            $keluar = (int) ($recap['total_keluar'] ?? 0);
            $sumMasuk += $masuk;
            $sumKeluar += $keluar;

            $rows[] = [
                $idx + 1,
                $recap['label'],
                $recap['bulan'],
                (int) ($recap['total_jenis'] ?? 0),
                (int) ($recap['total_saldo_awal'] ?? 0),
                $masuk,
                $keluar,
                (int) ($recap['total_stok_akhir'] ?? 0),
                (int) ($recap['stok_menipis'] ?? 0),
                (int) ($recap['stok_habis'] ?? 0),
                (float) ($recap['total_nilai_akhir'] ?? 0),
            ];
        }

        if (!empty($this->monthlyRecaps)) {
            $firstRecap = $this->monthlyRecaps[0];
            $lastRecap = end($this->monthlyRecaps);

            $rows[] = [
                '',
                'TOTAL PERIODE (' . count($this->monthlyRecaps) . ' BULAN)',
                '-',
                count($uniqueItemIds),
                (int) ($firstRecap['total_saldo_awal'] ?? 0),
                $sumMasuk,
                $sumKeluar,
                (int) ($lastRecap['total_stok_akhir'] ?? 0),
                (int) ($lastRecap['stok_menipis'] ?? 0),
                (int) ($lastRecap['stok_habis'] ?? 0),
                (float) ($lastRecap['total_nilai_akhir'] ?? 0),
            ];
        }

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
        ];
    }
}
