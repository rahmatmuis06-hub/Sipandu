<?php

namespace App\Exports;

use App\Exports\Sheets\LaporanDataPersediaanMonthSheet;
use App\Exports\Sheets\LaporanDataPersediaanSummarySheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LaporanDataPersediaanExport implements WithMultipleSheets
{
    protected array $monthlyRecaps;
    protected string $periodeLabel;

    public function __construct(array $monthlyRecaps, string $periodeLabel = 'Semua Periode')
    {
        $this->monthlyRecaps = $monthlyRecaps;
        $this->periodeLabel = $periodeLabel;
    }

    public function sheets(): array
    {
        $sheets = [];

        if (count($this->monthlyRecaps) > 1) {
            $sheets[] = new LaporanDataPersediaanSummarySheet($this->monthlyRecaps);
        }

        foreach ($this->monthlyRecaps as $recap) {
            $sheets[] = new LaporanDataPersediaanMonthSheet($recap);
        }

        return $sheets;
    }
}
