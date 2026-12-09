<?php

namespace App\Exports;

use App\Exports\Sheets\KartuPersediaanSheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class KartuPersediaanExport implements WithMultipleSheets
{
    /** @var array<int, array<string, mixed>> */
    protected array $cards;

    /** @var array<string, mixed> */
    protected array $signers;

    /**
     * @param array<int, array<string, mixed>> $cards
     * @param array<string, mixed> $signers
     */
    public function __construct(array $cards, array $signers)
    {
        $this->cards = $cards;
        $this->signers = $signers;
    }

    public function sheets(): array
    {
        $sheets = [];
        $usedTitles = [];

        foreach ($this->cards as $index => $card) {
            $rawName = trim((string) ($card['persediaan']->nama_barang ?? ('Barang_' . ($index + 1))));
            $clean = str_replace(['*', ':', '/', '\\', '?', '[', ']'], ' ', $rawName);
            $clean = preg_replace('/\s+/', ' ', trim($clean)) ?: ('Barang_' . ($index + 1));

            $baseTitle = mb_substr($clean, 0, 31);
            $title = $baseTitle;
            $counter = 2;

            while (isset($usedTitles[mb_strtolower($title)])) {
                $suffix = " ({$counter})";
                $maxLen = max(1, 31 - mb_strlen($suffix));
                $title = mb_substr($clean, 0, $maxLen) . $suffix;
                $counter++;
            }

            $usedTitles[mb_strtolower($title)] = true;
            $sheets[] = new KartuPersediaanSheet($card, $this->signers, $title);
        }

        return $sheets;
    }
}
