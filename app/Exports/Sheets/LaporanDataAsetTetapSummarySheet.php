<?php

namespace App\Exports\Sheets;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanDataAsetTetapSummarySheet implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle, WithColumnFormatting
{
    protected array $monthlyRecaps;
    protected int $rowNumber = 0;

    public function __construct(array $monthlyRecaps)
    {
        $this->monthlyRecaps = $monthlyRecaps;
    }

    public function title(): string
    {
        return 'Rekap Per Bulan';
    }

    public function collection(): Collection
    {
        return collect($this->monthlyRecaps);
    }

    public function headings(): array
    {
        return [
            'No',
            'Bulan',
            'Kode Bulan',
            'Jumlah Item Aset',
            'Total Unit',
            'Kondisi Baik',
            'Rusak Ringan',
            'Rusak Berat',
            'Transaksi Keluar',
            'Mutasi Lokasi',
            'Total Nilai Perolehan',
        ];
    }

    public function map($recap): array
    {
        return [
            ++$this->rowNumber,
            $recap['label'],
            $recap['bulan'],
            (int) ($recap['total_aset'] ?? 0),
            (int) ($recap['total_unit'] ?? 0),
            (int) ($recap['baik'] ?? 0),
            (int) ($recap['rusak_ringan'] ?? 0),
            (int) ($recap['rusak_berat'] ?? 0),
            (int) ($recap['keluar_bulan'] ?? 0),
            (int) ($recap['mutasi_bulan'] ?? 0),
            (float) ($recap['total_nilai'] ?? 0),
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
                    'startColor' => ['argb' => 'FFC2410C'],
                ],
            ],
        ];
    }

    public function columnFormats(): array
    {
        return [
            'K' => '"Rp "#,##0',
        ];
    }
}
