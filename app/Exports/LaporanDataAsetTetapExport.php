<?php

namespace App\Exports;

use App\Exports\Sheets\LaporanDataAsetTetapMonthSheet;
use App\Exports\Sheets\LaporanDataAsetTetapSummarySheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LaporanDataAsetTetapExport implements WithMultipleSheets
{
    protected array $monthlyRecaps;

    public function __construct(array $monthlyRecaps)
    {
        $this->monthlyRecaps = $monthlyRecaps;
    }

    public function sheets(): array
    {
        $sheets = [];

        if (count($this->monthlyRecaps) > 1) {
            $sheets[] = new LaporanDataAsetTetapSummarySheet($this->monthlyRecaps);
        }

        foreach ($this->monthlyRecaps as $recap) {
            $sheets[] = new LaporanDataAsetTetapMonthSheet($recap);
        }

        return $sheets;
    }
}
