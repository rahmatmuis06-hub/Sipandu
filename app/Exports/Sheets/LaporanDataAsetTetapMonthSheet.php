<?php

namespace App\Exports\Sheets;

use Carbon\Carbon;
use Carbon\CarbonInterface;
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

class LaporanDataAsetTetapMonthSheet implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle, WithColumnFormatting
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
            'NUP',
            'Nama Barang',
            'Merek',
            'Kategori',
            'Tanggal Perolehan',
            'Kondisi',
            'Lokasi',
            'Status',
            'Jumlah',
            'Nilai Perolehan',
            'Bulan Rekap',
        ];
    }

    public function map($item): array
    {
        $tglPerolehan = '-';
        if (!empty($item->tanggal_perolehan)) {
            $tglPerolehan = $item->tanggal_perolehan instanceof CarbonInterface
                ? $item->tanggal_perolehan->format('d/m/Y')
                : Carbon::parse($item->tanggal_perolehan)->format('d/m/Y');
        }

        return [
            ++$this->rowNumber,
            $item->kode_barang ?? '-',
            $item->nup ?? '-',
            $item->nama_barang ?? '-',
            $item->merek ?? '-',
            $item->kategori ?? '-',
            $tglPerolehan,
            $item->kondisi ?? '-',
            $item->lokasi ?? '-',
            $item->status ?? 'Tersedia',
            (int) ($item->jumlah ?? 1),
            (float) ($item->getRawOriginal('nilai_perolehan') ?? $item->nilai_perolehan ?? 0),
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
                    'startColor' => ['argb' => 'FFC2410C'],
                ],
            ],
        ];
    }

    public function columnFormats(): array
    {
        return [
            'L' => '"Rp "#,##0',
        ];
    }
}
