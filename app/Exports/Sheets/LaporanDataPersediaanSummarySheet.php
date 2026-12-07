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

class LaporanDataPersediaanSummarySheet implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle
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

    public function map($recap): array
    {
        return [
            ++$this->rowNumber,
            $recap['label'],
            $recap['bulan'],
            (int) ($recap['total_jenis'] ?? 0),
            (int) ($recap['total_saldo_awal'] ?? 0),
            (int) ($recap['total_masuk'] ?? 0),
            (int) ($recap['total_keluar'] ?? 0),
            (int) ($recap['total_stok_akhir'] ?? 0),
            (int) ($recap['stok_menipis'] ?? 0),
            (int) ($recap['stok_habis'] ?? 0),
            (float) ($recap['total_nilai_akhir'] ?? 0),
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
