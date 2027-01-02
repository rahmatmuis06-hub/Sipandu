<?php

namespace App\Exports;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DataBmnKeseluruhanExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithStyles,
    ShouldAutoSize,
    WithTitle,
    WithColumnFormatting,
    WithEvents
{
    protected Collection $assets;
    protected int $rowNumber = 0;

    public function __construct(Collection $assets)
    {
        $this->assets = $assets;
    }

    public function title(): string
    {
        return 'Data BMN Keseluruhan';
    }

    public function collection(): Collection
    {
        return $this->assets;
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
            'Tanggal Input',
            'Kondisi',
            'Lokasi',
            'Status',
            'Jumlah',
            'Nilai Perolehan',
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

        $tglInput = '-';
        if (!empty($item->tanggal_input)) {
            $tglInput = $item->tanggal_input instanceof CarbonInterface
                ? $item->tanggal_input->format('d/m/Y')
                : Carbon::parse($item->tanggal_input)->format('d/m/Y');
        }

        return [
            ++$this->rowNumber,
            $item->kode_barang ?? '-',
            $item->nup ?? '-',
            $item->nama_barang ?? '-',
            $item->merek ?? '-',
            $item->kategori ?? '-',
            $tglPerolehan,
            $tglInput,
            $item->kondisi ?? '-',
            $item->lokasi ?? '-',
            $item->status ?? 'Tersedia',
            (int) ($item->jumlah ?? 1),
            (float) ($item->getRawOriginal('nilai_perolehan') ?? $item->nilai_perolehan ?? 0),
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
            'M' => '"Rp "#,##0',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $totalItems = $this->assets->count();
                if ($totalItems === 0) {
                    return;
                }

                $sheet = $event->sheet->getDelegate();
                $totalRow = $totalItems + 2;
                $totalUnit = (int) $this->assets->sum(fn ($item) => (int) ($item->jumlah ?? 1));
                $totalNilai = round((float) $this->assets->sum(
                    fn ($item) => (float) ($item->getRawOriginal('nilai_perolehan') ?? $item->nilai_perolehan ?? 0)
                ), 2);

                $sheet->mergeCells("A{$totalRow}:K{$totalRow}");
                $sheet->setCellValue("A{$totalRow}", "TOTAL KESELURUHAN ({$totalItems} Item)");
                $sheet->setCellValue("L{$totalRow}", $totalUnit);
                $sheet->setCellValue("M{$totalRow}", $totalNilai);

                $sheet->getStyle("A{$totalRow}:M{$totalRow}")->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'color' => ['argb' => 'FF9A3412'],
                    ],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFFFEDD5'],
                    ],
                    'borders' => [
                        'top' => [
                            'borderStyle' => Border::BORDER_MEDIUM,
                            'color'       => ['argb' => 'FFC2410C'],
                        ],
                    ],
                ]);
                $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("L{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("M{$totalRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
            },
        ];
    }
}
