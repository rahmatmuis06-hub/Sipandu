<?php

namespace App\Services;

use App\Models\Persediaan;
use App\Models\PersediaanBatch;
use App\Models\TransaksiKeluarPersediaan;
use App\Models\TransaksiMasukPersediaan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KartuPersediaanService
{
    /**
     * Ambil daftar tahun unik dari histori persediaan (urutan menurun), selalu sertakan tahun berjalan.
     *
     * @return array<int, int>
     */
    public static function getAvailableYears(): array
    {
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $years = [(int) now()->year];

        $extractYears = function (string $table, string $column, ?callable $scope = null) use ($isSqlite, &$years): void {
            if (!Schema::hasTable($table)) {
                return;
            }
            $expr = $isSqlite
                ? "DISTINCT CAST(strftime('%Y', {$column}) AS INTEGER) as yr"
                : "DISTINCT YEAR({$column}) as yr";

            $q = DB::table($table)->whereNotNull($column);
            if ($scope) {
                $scope($q);
            }

            foreach ($q->selectRaw($expr)->pluck('yr') as $yr) {
                $yrInt = (int) $yr;
                if ($yrInt >= 2000 && $yrInt <= 2100) {
                    $years[] = $yrInt;
                }
            }
        };

        $extractYears('persediaan', 'tanggal_masuk', function ($q) {
            $q->where(function ($w) {
                $w->where('kode_kategori', '!=', 'BLN')->orWhereNull('kode_kategori');
            });
        });
        $extractYears('persediaan_batches', 'tanggal_masuk');
        $extractYears('transaksi_masuk_persediaan', 'tanggal_input');
        $extractYears('transaksi_keluar_persediaan', 'tanggal_input');

        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    /**
     * Ambil penandatangan Atasan Langsung (Kasubag) dan Pengelola Persediaan (Admin Persediaan).
     *
     * @return array{kasubag: ?User, pengelola: ?User, ttd_kasubag: ?string, ttd_pengelola: ?string}
     */
    public static function resolveSigners(?User $currentUser = null): array
    {
        $kasubag = User::where('role', 'kasubag')
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->first();

        if ($currentUser && $currentUser->role === 'adminpersediaan') {
            $pengelola = $currentUser;
        } else {
            $pengelola = User::where('role', 'adminpersediaan')
                ->orderByDesc('is_active')
                ->orderBy('id')
                ->first() ?? $currentUser;
        }

        return [
            'kasubag'       => $kasubag,
            'pengelola'     => $pengelola,
            'ttd_kasubag'   => $kasubag?->signature_base64,
            'ttd_pengelola' => $pengelola?->signature_base64,
        ];
    }

    /**
     * Ringkaskan keterangan transaksi keluar agar rapi di kolom Ket kartu persediaan.
     */
    public static function formatKeterangan(?string $keterangan): string
    {
        $clean = trim((string) $keterangan);
        if ($clean === '') {
            return '';
        }

        $clean = preg_replace('/^Disetujui otomatis dari Permintaan Pegawai:\s*/i', '', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * Bangun data Kartu Persediaan lengkap dengan saldo berjalan untuk 1 barang persediaan.
     *
     * @return array<string, mixed>
     */
    public static function buildCardForItem(Persediaan $item, ?int $tahun = null): array
    {
        PersediaanBatchService::ensureBatchesForItem($item);
        $fifoEnabled = PersediaanBatchService::isFifoEnabled();

        $events = [];

        // A. Batch stok awal (yang tidak terhubung ke transaksi_masuk_persediaan)
        if (Schema::hasTable('persediaan_batches')) {
            $initialBatches = PersediaanBatch::where('persediaan_id', $item->id)
                ->whereNull('transaksi_masuk_id')
                ->where('jumlah_awal', '>', 0)
                ->orderBy('tanggal_masuk', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            foreach ($initialBatches as $batch) {
                $qty = (int) $batch->jumlah_awal;
                $harga = (float) ($batch->getRawOriginal('harga_satuan') ?? $batch->harga_satuan ?? 0);
                $tgl = self::normalizeDate($batch->tanggal_masuk ?: $item->tanggal_masuk ?: $item->created_at);

                $events[] = [
                    'tanggal'      => $tgl,
                    'priority'     => 0,
                    'source_id'    => (int) $batch->id,
                    'sub_index'    => 0,
                    'type'         => 'masuk',
                    'uraian'       => ($batch->sumber === 'import') ? 'Pembelian' : 'Stok Awal',
                    'qty'          => $qty,
                    'harga_satuan' => $harga,
                    'nilai'        => round($qty * $harga, 2),
                    'ket'          => '',
                ];
            }
        }

        // B. Transaksi Masuk (Pembelian)
        $masukList = TransaksiMasukPersediaan::where('kode_kategori', $item->kode_kategori)
            ->where('kode_barang', $item->kode_barang)
            ->orderBy('tanggal_input', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($masukList as $masuk) {
            $qty = (int) ($masuk->jumlah_masuk ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $harga = (float) ($masuk->getRawOriginal('harga_satuan') ?? $masuk->harga_satuan ?? 0);
            $nilai = (float) ($masuk->getRawOriginal('total') ?? $masuk->total ?? ($qty * $harga));

            $events[] = [
                'tanggal'      => self::normalizeDate($masuk->tanggal_input ?: $masuk->created_at),
                'priority'     => 1,
                'source_id'    => (int) $masuk->id,
                'sub_index'    => 0,
                'type'         => 'masuk',
                'uraian'       => 'Pembelian',
                'qty'          => $qty,
                'harga_satuan' => $harga,
                'nilai'        => round($nilai, 2),
                'ket'          => '',
            ];
        }

        // C. Transaksi Keluar (Pengeluaran)
        $keluarList = TransaksiKeluarPersediaan::where(function ($q) use ($item) {
                $q->where('persediaan_id', $item->id)
                    ->orWhere(function ($sub) use ($item) {
                        $sub->where('kode_kategori', $item->kode_kategori)
                            ->where('kode_barang', $item->kode_barang);
                    });
            })
            ->orderBy('tanggal_input', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($keluarList as $keluar) {
            $qtyTotal = (int) ($keluar->jumlah_keluar ?? 0);
            if ($qtyTotal <= 0) {
                continue;
            }

            $tgl = self::normalizeDate($keluar->tanggal_input ?: $keluar->created_at);
            $ket = self::formatKeterangan($keluar->keterangan ?? null);
            $fifoGroups = $fifoEnabled ? $keluar->getFifoPriceGroups() : [];

            if (count($fifoGroups) > 1) {
                foreach (array_values($fifoGroups) as $subIdx => $grp) {
                    $gQty = (int) ($grp['qty'] ?? 0);
                    if ($gQty <= 0) {
                        continue;
                    }
                    $events[] = [
                        'tanggal'      => $tgl,
                        'priority'     => 2,
                        'source_id'    => (int) $keluar->id,
                        'sub_index'    => $subIdx,
                        'type'         => 'keluar',
                        'uraian'       => 'Pengeluaran',
                        'qty'          => $gQty,
                        'harga_satuan' => (float) ($grp['harga_satuan'] ?? 0),
                        'nilai'        => round((float) ($grp['subtotal'] ?? 0), 2),
                        'ket'          => $ket,
                    ];
                }
            } else {
                $harga = (float) ($keluar->getRawOriginal('harga') ?? $keluar->harga ?? 0);
                $nilai = (float) ($keluar->getRawOriginal('total') ?? $keluar->total ?? ($qtyTotal * $harga));

                $events[] = [
                    'tanggal'      => $tgl,
                    'priority'     => 2,
                    'source_id'    => (int) $keluar->id,
                    'sub_index'    => 0,
                    'type'         => 'keluar',
                    'uraian'       => 'Pengeluaran',
                    'qty'          => $qtyTotal,
                    'harga_satuan' => $harga,
                    'nilai'        => round($nilai, 2),
                    'ket'          => $ket,
                ];
            }
        }

        // D. Pengaman legacy apabila belum terdapat catatan batch/masuk yang menutupi stok historis
        $totalInQty = 0;
        $totalOutQty = 0;
        foreach ($events as $ev) {
            if ($ev['type'] === 'masuk') {
                $totalInQty += $ev['qty'];
            } else {
                $totalOutQty += $ev['qty'];
            }
        }

        $expectedIn = max(0, (int) $item->jumlah) + $totalOutQty;
        if ($totalInQty < $expectedIn) {
            $missingQty = $expectedIn - $totalInQty;
            $earliestDate = self::normalizeDate($item->tanggal_masuk ?: $item->created_at);
            foreach ($events as $ev) {
                if ($ev['tanggal'] < $earliestDate) {
                    $earliestDate = $ev['tanggal'];
                }
            }
            $hargaFallback = (float) ($item->getRawOriginal('harga_satuan') ?? $item->harga_satuan ?? 0);
            if ($hargaFallback <= 0 && !empty($events)) {
                $hargaFallback = (float) $events[0]['harga_satuan'];
            }

            $events[] = [
                'tanggal'      => $earliestDate,
                'priority'     => 0,
                'source_id'    => 0,
                'sub_index'    => 0,
                'type'         => 'masuk',
                'uraian'       => 'Stok Awal',
                'qty'          => $missingQty,
                'harga_satuan' => $hargaFallback,
                'nilai'        => round($missingQty * $hargaFallback, 2),
                'ket'          => '',
            ];
        }

        usort($events, function (array $a, array $b): int {
            return [$a['tanggal'], $a['priority'], $a['source_id'], $a['sub_index']]
                <=> [$b['tanggal'], $b['priority'], $b['source_id'], $b['sub_index']];
        });

        $startBound = $tahun !== null ? sprintf('%04d-01-01', $tahun) : null;
        $endBound = $tahun !== null ? sprintf('%04d-12-31', $tahun) : null;

        $saldoAwalQty = 0;
        $saldoAwalNilai = 0.0;

        if ($startBound !== null) {
            foreach ($events as $ev) {
                if ($ev['tanggal'] < $startBound) {
                    if ($ev['type'] === 'masuk') {
                        $saldoAwalQty += $ev['qty'];
                        $saldoAwalNilai += $ev['nilai'];
                    } else {
                        $saldoAwalQty -= $ev['qty'];
                        $saldoAwalNilai -= $ev['nilai'];
                    }
                }
            }
            $saldoAwalQty = max(0, $saldoAwalQty);
            if ($saldoAwalQty === 0 || abs($saldoAwalNilai) < 1.0) {
                $saldoAwalNilai = 0.0;
            } else {
                $saldoAwalNilai = max(0.0, round($saldoAwalNilai, 2));
            }
        }

        $rows = [];
        $runningQty = $saldoAwalQty;
        $runningNilai = $saldoAwalNilai;
        $totalMasukQty = 0;
        $totalKeluarQty = 0;
        $totalBertambah = 0.0;
        $totalBerkurang = 0.0;

        if ($tahun !== null && ($saldoAwalQty > 0 || $saldoAwalNilai > 0)) {
            $hargaAvgAwal = $saldoAwalQty > 0 ? round($saldoAwalNilai / $saldoAwalQty, 2) : 0.0;
            $rows[] = [
                'no'              => 1,
                'tanggal'         => $startBound,
                'tanggal_display' => '01/01/' . $tahun,
                'uraian'          => "Saldo Awal Tahun {$tahun}",
                'masuk'           => null,
                'keluar'          => null,
                'sisa_qty'        => $runningQty,
                'harga_satuan'    => $hargaAvgAwal,
                'bertambah'       => null,
                'berkurang'       => null,
                'sisa_nilai'      => $runningNilai,
                'ket'             => 'Saldo pindahan',
            ];
        }

        foreach ($events as $ev) {
            if ($startBound !== null && $ev['tanggal'] < $startBound) {
                continue;
            }
            if ($endBound !== null && $ev['tanggal'] > $endBound) {
                continue;
            }

            if ($ev['type'] === 'masuk') {
                $runningQty += $ev['qty'];
                $runningNilai = round($runningNilai + $ev['nilai'], 2);
                $totalMasukQty += $ev['qty'];
                $totalBertambah += $ev['nilai'];
            } else {
                $runningQty = max(0, $runningQty - $ev['qty']);
                $runningNilai = round($runningNilai - $ev['nilai'], 2);
                $totalKeluarQty += $ev['qty'];
                $totalBerkurang += $ev['nilai'];
            }

            if ($runningQty <= 0) {
                $runningQty = 0;
                $runningNilai = 0.0;
            } elseif (abs($runningNilai) < 1.0) {
                $runningNilai = 0.0;
            } else {
                $runningNilai = max(0.0, $runningNilai);
            }

            $rows[] = [
                'no'              => count($rows) + 1,
                'tanggal'         => $ev['tanggal'],
                'tanggal_display' => Carbon::parse($ev['tanggal'])->format('j/m/Y'),
                'uraian'          => $ev['uraian'],
                'masuk'           => $ev['type'] === 'masuk' ? $ev['qty'] : null,
                'keluar'          => $ev['type'] === 'keluar' ? $ev['qty'] : null,
                'sisa_qty'        => $runningQty,
                'harga_satuan'    => $ev['harga_satuan'],
                'bertambah'       => $ev['type'] === 'masuk' ? $ev['nilai'] : null,
                'berkurang'       => $ev['type'] === 'keluar' ? $ev['nilai'] : null,
                'sisa_nilai'      => $runningNilai,
                'ket'             => $ev['ket'],
            ];
        }

        $tahunHeading = $tahun ? "TAHUN {$tahun}" : 'SEMUA TAHUN';
        $tanggalTtd = ($tahun && $tahun < (int) now()->year)
            ? "Gorontalo, Desember {$tahun}"
            : 'Gorontalo, ' . now()->locale('id')->isoFormat('MMMM YYYY');

        return [
            'persediaan'      => $item,
            'tahun'           => $tahun,
            'tahun_heading'   => $tahunHeading,
            'tanggal_ttd'     => $tanggalTtd,
            'rows'            => $rows,
            'akhir_qty'       => $runningQty,
            'akhir_nilai'     => $runningNilai,
            'total_masuk_qty' => $totalMasukQty,
            'total_keluar_qty'=> $totalKeluarQty,
            'total_bertambah' => round($totalBertambah, 2),
            'total_berkurang' => round($totalBerkurang, 2),
        ];
    }

    /**
     * Bangun Kartu Persediaan untuk sekumpulan barang.
     *
     * @param iterable<int, Persediaan> $items
     * @return array<int, array<string, mixed>>
     */
    public static function buildCardsForItems(iterable $items, ?int $tahun = null): array
    {
        $cards = [];
        foreach ($items as $item) {
            $cards[] = self::buildCardForItem($item, $tahun);
        }

        return $cards;
    }

    private static function normalizeDate(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return now()->toDateString();
            }
        }

        return now()->toDateString();
    }
}
