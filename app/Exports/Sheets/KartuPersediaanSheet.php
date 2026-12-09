<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class KartuPersediaanSheet implements FromArray, WithTitle, WithEvents
{
    /** @var array<string, mixed> */
    protected array $card;

    /** @var array<string, mixed> */
    protected array $signers;

    protected string $sheetTitle;
    protected int $lastDataRow = 8;
    protected int $signTopRow = 11;

    /**
     * @param array<string, mixed> $card
     * @param array<string, mixed> $signers
     */
    public function __construct(array $card, array $signers, string $sheetTitle)
    {
        $this->card = $card;
        $this->signers = $signers;
        $this->sheetTitle = $sheetTitle;
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function array(): array
    {
        $item = $this->card['persediaan'];
        $rows = [];

        // Row 1: Title
        $rows[] = [
            'KARTU PERSEDIAAN BARANG BPMP PROVINSI GORONTALO ' . ($this->card['tahun_heading'] ?? 'SEMUA TAHUN'),
            '', '', '', '', '', '', '', '', '', '',
        ];
        // Row 2: Spacer
        $rows[] = array_fill(0, 11, '');
        // Row 3: Nama Barang & Kode/Satuan
        $rows[] = [
            'Nama Barang',
            '',
            ': ' . ($item->nama_barang ?? '-'),
            '', '', '', '',
            'Kode: ' . ($item->kode_unik_barang ?? '-') . ' | Satuan: ' . ($item->satuan ?? '-'),
            '', '', '',
        ];
        // Row 4: Spacer
        $rows[] = array_fill(0, 11, '');
        // Row 5: Header Line 1
        $rows[] = [
            'No',
            'Tanggal',
            'Uraian',
            'Jumlah Barang yang Diterima / Dikeluarkan / Sisa',
            '',
            '',
            'Harga Satuan',
            'Harga Barang yang Diterima / Dikeluarkan / Sisa',
            '',
            '',
            'Ket',
        ];
        // Row 6: Header Line 2
        $rows[] = [
            '',
            '',
            '',
            'Masuk',
            'Keluar',
            'Sisa',
            '',
            'Bertambah',
            'Berkurang',
            'Sisa',
            '',
        ];
        // Row 7: Column Numbers 1..11
        $rows[] = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];

        $dataRows = $this->card['rows'] ?? [];
        if (empty($dataRows)) {
            $rows[] = ['Belum ada transaksi mutasi persediaan untuk periode ini.', '', '', '', '', '', '', '', '', '', ''];
            $this->lastDataRow = 8;
        } else {
            foreach ($dataRows as $r) {
                $rows[] = [
                    $r['no'],
                    $r['tanggal_display'],
                    $r['uraian'],
                    $r['masuk'] !== null ? (int) $r['masuk'] : null,
                    $r['keluar'] !== null ? (int) $r['keluar'] : null,
                    $r['sisa_qty'] > 0 ? (int) $r['sisa_qty'] : '-',
                    (float) ($r['harga_satuan'] ?? 0),
                    $r['bertambah'] !== null ? (float) $r['bertambah'] : null,
                    $r['berkurang'] !== null ? ($r['berkurang'] > 0 ? (float) $r['berkurang'] : '-') : '-',
                    $r['sisa_nilai'] > 0 ? (float) $r['sisa_nilai'] : '-',
                    $r['ket'] ?? '',
                ];
            }
            $this->lastDataRow = 7 + count($dataRows);
        }

        // 2 empty rows before signature block
        $rows[] = array_fill(0, 11, '');
        $rows[] = array_fill(0, 11, '');

        $this->signTopRow = count($rows) + 1;

        $kasubag = $this->signers['kasubag'] ?? null;
        $pengelola = $this->signers['pengelola'] ?? null;
        $kasubagName = $kasubag->name ?? '........................................';
        $kasubagNip = 'NIP. ' . (!empty($kasubag?->nip) ? $kasubag->nip : '........................................');
        $pengelolaName = $pengelola->name ?? '........................................';
        $pengelolaNip = 'NIP. ' . (!empty($pengelola?->nip) ? $pengelola->nip : '........................................');

        // Signature rows
        $rows[] = ['', '', '', '', '', '', '', $this->card['tanggal_ttd'] ?? '', '', '', ''];
        $rows[] = ['', 'Atasan Langsung', '', '', '', '', '', 'Pengelola Persediaan', '', '', ''];
        $rows[] = array_fill(0, 11, '');
        $rows[] = array_fill(0, 11, '');
        $rows[] = array_fill(0, 11, '');
        $rows[] = ['', $kasubagName, '', '', '', '', '', $pengelolaName, '', '', ''];
        $rows[] = ['', $kasubagNip, '', '', '', '', '', $pengelolaNip, '', '', ''];

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->getPageSetup()
                    ->setPaperSize(PageSetup::PAPERSIZE_A4)
                    ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0);

                // Title & meta merges
                $sheet->mergeCells('A1:K1');
                $sheet->mergeCells('A3:B3');
                $sheet->mergeCells('C3:G3');
                $sheet->mergeCells('H3:K3');

                // Header merges
                $sheet->mergeCells('A5:A6');
                $sheet->mergeCells('B5:B6');
                $sheet->mergeCells('C5:C6');
                $sheet->mergeCells('D5:F5');
                $sheet->mergeCells('G5:G6');
                $sheet->mergeCells('H5:J5');
                $sheet->mergeCells('K5:K6');

                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                $sheet->getStyle('A3:B3')->getFont()->setBold(true);
                $sheet->getStyle('C3:G3')->getFont()->setBold(true);
                $sheet->getStyle('H3:K3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->getStyle('A5:K7')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                        'wrapText'   => true,
                    ],
                ]);
                $sheet->getRowDimension(5)->setRowHeight(36);
                $sheet->getRowDimension(6)->setRowHeight(22);

                // Table borders
                $sheet->getStyle("A5:K{$this->lastDataRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['argb' => 'FF000000'],
                        ],
                    ],
                ]);

                if (empty($this->card['rows'])) {
                    $sheet->mergeCells('A8:K8');
                    $sheet->getStyle('A8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                } else {
                    $sheet->getStyle("A8:J{$this->lastDataRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle("A8:B{$this->lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D8:F{$this->lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("G8:J{$this->lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle("D8:J{$this->lastDataRow}")->getNumberFormat()->setFormatCode('#,##0');
                    $sheet->getStyle("K8:K{$this->lastDataRow}")->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                        ->setVertical(Alignment::VERTICAL_CENTER)
                        ->setWrapText(true);
                }

                $colWidths = [
                    'A' => 6,
                    'B' => 13,
                    'C' => 18,
                    'D' => 10,
                    'E' => 10,
                    'F' => 10,
                    'G' => 14,
                    'H' => 15,
                    'I' => 15,
                    'J' => 15,
                    'K' => 38,
                ];
                foreach ($colWidths as $col => $width) {
                    $sheet->getColumnDimension($col)->setAutoSize(false);
                    $sheet->getColumnDimension($col)->setWidth($width);
                }

                // Signature styling
                $nameRow = $this->signTopRow + 5;
                $sheet->getStyle("B{$nameRow}")->getFont()->setBold(true);
                $sheet->getStyle("H{$nameRow}")->getFont()->setBold(true);

                // Embed signature images if GD and valid base64 are available
                $this->attachSignatureImage($sheet, $this->signers['ttd_kasubag'] ?? null, 'B' . ($this->signTopRow + 2), 'kartu_ttd_kasubag');
                $this->attachSignatureImage($sheet, $this->signers['ttd_pengelola'] ?? null, 'H' . ($this->signTopRow + 2), 'kartu_ttd_pengelola');
            },
        ];
    }

    private function attachSignatureImage(mixed $sheet, ?string $base64Data, string $coordinates, string $name): void
    {
        if (empty($base64Data) || !function_exists('imagecreatefromstring')) {
            return;
        }

        try {
            $raw = $base64Data;
            if (str_contains($raw, ',')) {
                [, $raw] = explode(',', $raw, 2);
            }
            $binary = base64_decode($raw, true);
            if ($binary === false || $binary === '') {
                return;
            }

            $gdImage = @imagecreatefromstring($binary);
            if ($gdImage === false) {
                return;
            }

            $drawing = new MemoryDrawing();
            $drawing->setName($name);
            $drawing->setImageResource($gdImage);
            $drawing->setRenderingFunction(MemoryDrawing::RENDERING_PNG);
            $drawing->setMimeType(MemoryDrawing::MIMETYPE_DEFAULT);
            $drawing->setHeight(52);
            $drawing->setCoordinates($coordinates);
            $drawing->setWorksheet($sheet);
        } catch (\Throwable $e) {
            // Abaikan gambar jika format TTD tidak dapat diproses GD
        }
    }
}
