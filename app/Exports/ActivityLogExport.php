<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ActivityLogExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithStyles,
    ShouldAutoSize,
    WithTitle
{
    protected Collection $logs;

    protected int $rowNumber = 0;

    public function __construct(Collection $logs)
    {
        $this->logs = $logs;
    }

    public function title(): string
    {
        return 'Log Aktivitas';
    }

    public function collection(): Collection
    {
        return $this->logs;
    }

    public function headings(): array
    {
        return [
            'No',
            'Waktu',
            'Pengguna',
            'Username',
            'Peran',
            'Modul',
            'Aksi',
            'Objek',
            'Deskripsi',
            'Ringkasan Perubahan',
            'IP Address',
            'Path',
        ];
    }

    public function map($log): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '-',
            $log->user_name ?: 'Tamu / Sistem',
            $log->user_username ?: '-',
            $log->role_label,
            $log->module_label,
            $log->action_label,
            $log->subject_label ?: '-',
            $log->description ?: '-',
            $log->formatChangesForExport(),
            $log->ip_address ?: '-',
            $log->url ?: '-',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E2A4A'],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }
}
