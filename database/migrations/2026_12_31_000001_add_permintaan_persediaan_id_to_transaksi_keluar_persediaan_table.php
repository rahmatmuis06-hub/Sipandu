<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transaksi_keluar_persediaan')) {
            return;
        }

        if (!Schema::hasColumn('transaksi_keluar_persediaan', 'permintaan_persediaan_id')) {
            $hasPermintaanTable = Schema::hasTable('permintaan_persediaan');
            $hasPersediaanIdCol = Schema::hasColumn('transaksi_keluar_persediaan', 'persediaan_id');

            Schema::table('transaksi_keluar_persediaan', function (Blueprint $table) use ($hasPermintaanTable, $hasPersediaanIdCol) {
                $col = $table->unsignedBigInteger('permintaan_persediaan_id')->nullable();
                if ($hasPersediaanIdCol) {
                    $col->after('persediaan_id');
                }
                if ($hasPermintaanTable) {
                    $table->foreign('permintaan_persediaan_id')
                        ->references('id')
                        ->on('permintaan_persediaan')
                        ->nullOnDelete();
                } else {
                    $table->index('permintaan_persediaan_id');
                }
            });
        }

        $this->backfillHistoricalPermintaanIds();
    }

    public function down(): void
    {
        if (
            !Schema::hasTable('transaksi_keluar_persediaan')
            || !Schema::hasColumn('transaksi_keluar_persediaan', 'permintaan_persediaan_id')
        ) {
            return;
        }

        try {
            Schema::table('transaksi_keluar_persediaan', function (Blueprint $table) {
                $table->dropForeign(['permintaan_persediaan_id']);
            });
        } catch (\Throwable $e) {
            // Abaikan bila constraint tidak ada pada driver tertentu
        }

        Schema::table('transaksi_keluar_persediaan', function (Blueprint $table) {
            $table->dropColumn('permintaan_persediaan_id');
        });
    }

    private function backfillHistoricalPermintaanIds(): void
    {
        if (!Schema::hasTable('permintaan_persediaan') || !Schema::hasColumn('transaksi_keluar_persediaan', 'permintaan_persediaan_id')) {
            return;
        }

        try {
            $approvedStatuses = ['disetujui', 'disetujui_admin', 'disetujui_kasubag', 'selesai'];
            $hasDeletedAt = Schema::hasColumn('permintaan_persediaan', 'deleted_at');
            $hasTglPenerimaan = Schema::hasColumn('permintaan_persediaan', 'tanggal_penerimaan');
            $hasNamaLengkap = Schema::hasColumn('permintaan_persediaan', 'nama_lengkap');
            $hasDetailTable = Schema::hasTable('detail_permintaan_persediaan');
            $hasKetCol = Schema::hasColumn('transaksi_keluar_persediaan', 'keterangan');

            $permintaanRows = DB::table('permintaan_persediaan')
                ->whereIn('status', $approvedStatuses)
                ->when($hasDeletedAt, fn($q) => $q->whereNull('deleted_at'))
                ->orderBy('id', 'asc')
                ->get();

            if ($permintaanRows->isEmpty()) {
                return;
            }

            $userNames = DB::table('users')->pluck('name', 'id');
            $detailsByPermintaan = $hasDetailTable
                ? DB::table('detail_permintaan_persediaan')->orderBy('id', 'asc')->get()->groupBy('permintaan_persediaan_id')
                : collect();

            $normalizeDate = static function ($val): ?string {
                if (blank($val)) {
                    return null;
                }
                try {
                    return Carbon::parse($val)->format('Y-m-d');
                } catch (\Throwable $e) {
                    return null;
                }
            };

            $candidates = [];
            foreach ($permintaanRows as $perm) {
                $userName = trim((string) ($userNames[$perm->user_id] ?? ''));
                $namaLengkap = $hasNamaLengkap ? trim((string) ($perm->nama_lengkap ?? '')) : '';
                $pemohon = $userName !== '' ? $userName : ($namaLengkap !== '' ? $namaLengkap : 'Pegawai');
                $date = $normalizeDate(
                    ($hasTglPenerimaan ? ($perm->tanggal_penerimaan ?? null) : null)
                    ?: ($perm->updated_at ?? null)
                    ?: ($perm->tanggal_permintaan ?? null)
                );

                $details = $detailsByPermintaan->get($perm->id);
                if ($details && $details->count() > 0) {
                    foreach ($details as $det) {
                        $qty = (int) ($det->jumlah_disetujui ?? $det->jumlah_diminta ?? 0);
                        if ($qty <= 0) {
                            continue;
                        }
                        $candidates[] = [
                            'permintaan_id' => (int) $perm->id,
                            'persediaan_id' => $det->persediaan_id ? (int) $det->persediaan_id : null,
                            'kode_barang'   => strtolower(trim((string) ($det->kode_barang ?? ''))),
                            'date'          => $date,
                            'qty'           => $qty,
                            'pemohon'       => $pemohon,
                            'used'          => false,
                        ];
                    }
                } else {
                    $qty = (int) ($perm->jumlah_disetujui ?? $perm->jumlah_diminta ?? 0);
                    if ($qty > 0) {
                        $candidates[] = [
                            'permintaan_id' => (int) $perm->id,
                            'persediaan_id' => $perm->persediaan_id ? (int) $perm->persediaan_id : null,
                            'kode_barang'   => strtolower(trim((string) ($perm->kode_barang ?? ''))),
                            'date'          => $date,
                            'qty'           => $qty,
                            'pemohon'       => $pemohon,
                            'used'          => false,
                        ];
                    }
                }
            }

            if (empty($candidates)) {
                return;
            }

            $keluarRows = DB::table('transaksi_keluar_persediaan')
                ->whereNull('permintaan_persediaan_id')
                ->orderBy('id', 'asc')
                ->get();

            if ($keluarRows->isEmpty()) {
                return;
            }

            $matchesItem = static function (object $keluar, array $cand): bool {
                $kPersId = $keluar->persediaan_id ? (int) $keluar->persediaan_id : null;
                if ($kPersId !== null && $cand['persediaan_id'] !== null) {
                    return $kPersId === $cand['persediaan_id'];
                }
                $kKode = strtolower(trim((string) ($keluar->kode_barang ?? '')));
                return $kKode !== '' && $cand['kode_barang'] !== '' && $kKode === $cand['kode_barang'];
            };

            $matchedIds = [];

            // Pass 1: Cocokkan baris yang sudah memiliki tanda "Permintaan Pegawai" di keterangan
            foreach ($keluarRows as $keluar) {
                $rawKet = $hasKetCol ? trim((string) ($keluar->keterangan ?? '')) : '';
                if ($rawKet === '' || !preg_match('/^(?:Disetujui otomatis dari\s+)?Permintaan Pegawai\s*[:\-]\s*(.+)$/i', $rawKet)) {
                    continue;
                }

                $tgl = $normalizeDate($keluar->tanggal_input ?: $keluar->created_at);
                $qtyTotal = (int) ($keluar->jumlah_keluar ?? 0);

                foreach ($candidates as $idx => $cand) {
                    if (
                        !$cand['used']
                        && $matchesItem($keluar, $cand)
                        && $cand['date'] === $tgl
                        && $cand['qty'] === $qtyTotal
                        && $cand['pemohon'] !== ''
                        && stripos($rawKet, $cand['pemohon']) !== false
                    ) {
                        $candidates[$idx]['used'] = true;
                        $matchedIds[$keluar->id] = $cand['permintaan_id'];
                        break;
                    }
                }
            }

            // Pass 2: Cocokkan transaksi keluar legacy dengan keterangan kosong
            foreach ($keluarRows as $keluar) {
                if (isset($matchedIds[$keluar->id])) {
                    continue;
                }
                $rawKet = $hasKetCol ? trim((string) ($keluar->keterangan ?? '')) : '';
                if ($rawKet !== '') {
                    continue;
                }

                $tgl = $normalizeDate($keluar->tanggal_input ?: $keluar->created_at);
                $qtyTotal = (int) ($keluar->jumlah_keluar ?? 0);

                foreach ($candidates as $idx => $cand) {
                    if (!$cand['used'] && $matchesItem($keluar, $cand) && $cand['date'] === $tgl && $cand['qty'] === $qtyTotal) {
                        $candidates[$idx]['used'] = true;
                        $matchedIds[$keluar->id] = $cand['permintaan_id'];
                        break;
                    }
                }
            }

            foreach ($matchedIds as $keluarId => $permintaanId) {
                DB::table('transaksi_keluar_persediaan')
                    ->where('id', $keluarId)
                    ->update(['permintaan_persediaan_id' => $permintaanId]);
            }
        } catch (\Throwable $e) {
            // Abaikan error backfill agar skema kolom tetap berhasil dibuat
        }
    }
};
