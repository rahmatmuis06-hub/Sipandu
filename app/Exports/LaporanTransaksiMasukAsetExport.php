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

class LaporanTransaksiMasukAsetExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithStyles,
    ShouldAutoSize,
    WithTitle,
    WithColumnFormatting,
    WithEvents
{
    protected Collection $transaksi;

    protected int $rowNumber = 0;

    public function __construct(Collection $transaksi)
    {
        $this->transaksi = $transaksi;
    }

    public function title(): string
    {
        return 'Laporan Transaksi Masuk';
    }

    public function collection(): Collection
    {
        return $this->transaksi;
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal Input',
            'Tanggal Perolehan',
            'Kode Barang',
            'NUP',
            'Nama Barang',
            'Merek',
            'Kategori',
            'Kondisi',
            'Lokasi',
            'Jumlah',
            'Nilai Perolehan',
        ];
    }

    public function map($item): array
    {
        $tglInputRaw = $item->tanggal_input ?? $item->created_at ?? null;
        $tglInput = '-';
        if (!empty($tglInputRaw)) {
            $tglInput = $tglInputRaw instanceof CarbonInterface
                ? $tglInputRaw->format('d/m/Y')
                : Carbon::parse($tglInputRaw)->format('d/m/Y');
        }

        $tglPerolehan = '-';
        if (!empty($item->tanggal_perolehan)) {
            $tglPerolehan = $item->tanggal_perolehan instanceof CarbonInterface
                ? $item->tanggal_perolehan->format('d/m/Y')
                : Carbon::parse($item->tanggal_perolehan)->format('d/m/Y');
        }

        $kondisi = match ($item->kondisi ?? '') {
            'baik' => 'Baik',
            'rusak_ringan' => 'Rusak Ringan',
            'rusak_berat' => 'Rusak Berat',
            default => '-',
        };

        return [
            ++$this->rowNumber,
            $tglInput,
            $tglPerolehan,
            $item->kode_barang ?? '-',
            $item->nup ?? '-',
            $item->nama_barang ?? '-',
            $item->merek ?? '-',
            $item->kategori ?? '-',
            $kondisi,
            $item->lokasi ?? '-',
            (int) ($item->jumlah ?? 1),
            (float) ($item->getRawOriginal('nilai_perolehan') ?? $item->nilai_perolehan ?? 0),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['argb' => 'FFFFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF15803D'],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    public function columnFormats(): array
    {
        return [
            'L' => '#,##0',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $totalItems = $this->transaksi->count();
                if ($totalItems === 0) {
                    return;
                }

                $sheet = $event->sheet->getDelegate();
                $totalRow = $totalItems + 2;
                $totalUnit = (int) $this->transaksi->sum(fn ($item) => (int) ($item->jumlah ?? 1));
                $totalNilai = round((float) $this->transaksi->sum(
                    fn ($item) => (float) ($item->getRawOriginal('nilai_perolehan') ?? $item->nilai_perolehan ?? 0)
                ), 2);

                $sheet->mergeCells("A{$totalRow}:J{$totalRow}");
                $sheet->setCellValue("A{$totalRow}", "TOTAL KESELURUHAN ({$totalItems} Transaksi)");
                $sheet->setCellValue("K{$totalRow}", $totalUnit);
                $sheet->setCellValue("L{$totalRow}", $totalNilai);

                $sheet->getStyle("A{$totalRow}:L{$totalRow}")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['argb' => 'FF14532D'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFDCFCE7'],
                    ],
                    'borders' => [
                        'top' => [
                            'borderStyle' => Border::BORDER_MEDIUM,
                            'color' => ['argb' => 'FF15803D'],
                        ],
                    ],
                ]);
                $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle("K{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("L{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');
            },
        ];
    }
}
