<?php

namespace App\Services;

use App\Models\DetailPermintaanPersediaan;
use App\Models\PermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\PersediaanBatch;
use App\Models\TransaksiKeluarPersediaan;
use App\Models\TransaksiMasukPersediaan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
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
     * Pastikan kolom keterangan tersedia pada tabel transaksi_keluar_persediaan.
     * JANGAN dipanggil di dalam DB::transaction atau setelah DB::beginTransaction().
     */
    public static function ensureKeteranganColumn(): void
    {
        try {
            if (
                Schema::hasTable('transaksi_keluar_persediaan')
                && !Schema::hasColumn('transaksi_keluar_persediaan', 'keterangan')
            ) {
                Schema::table('transaksi_keluar_persediaan', function (Blueprint $table) {
                    $table->string('keterangan', 500)->nullable();
                });
            }
        } catch (\Throwable $e) {
            // Abaikan jika skema tidak dapat diubah saat runtime
        }
    }

    /**
     * Susun teks keterangan standar ketika permintaan persediaan pegawai disetujui.
     */
    public static function buildPermintaanKeterangan(PermintaanPersediaan $permintaan): string
    {
        $permintaan->loadMissing('user');

        $namaUser = trim((string) ($permintaan->user?->name ?? ''));
        $namaLengkap = trim((string) ($permintaan->nama_lengkap ?? ''));
        $namaPemohon = $namaUser !== '' ? $namaUser : ($namaLengkap !== '' ? $namaLengkap : 'Pegawai');

        $tujuan = trim((string) (preg_replace('/\s+/', ' ', (string) ($permintaan->tujuan_penggunaan ?? '')) ?? ''));
        $text = 'Disetujui otomatis dari Permintaan Pegawai: ' . $namaPemohon
            . ($tujuan !== '' ? ' (' . $tujuan . ')' : '');

        return mb_substr($text, 0, 500);
    }

    /**
     * Format keterangan transaksi keluar untuk tampilan Kartu Persediaan dan daftar transaksi keluar
     * dengan membedakan pengeluaran dari Permintaan Pegawai dan pengeluaran oleh Admin.
     *
     * @param array{nama?: string, tujuan?: string}|null $matchedPermintaan
     */
    public static function formatKeluarKeterangan(TransaksiKeluarPersediaan $keluar, ?array $matchedPermintaan = null): string
    {
        $actor = $keluar->relationLoaded('user')
            ? $keluar->user
            : ($keluar->user_id ? $keluar->user : null);

        return self::formatKeluarText($keluar->keterangan ?? null, $actor, $matchedPermintaan);
    }

    /**
     * Ringkaskan keterangan transaksi keluar agar rapi di kolom Ket kartu persediaan.
     */
    public static function formatKeterangan(?string $keterangan, ?User $actor = null): string
    {
        return self::formatKeluarText($keterangan, $actor, null);
    }

    /**
     * @param array{nama?: string, tujuan?: string}|null $matchedPermintaan
     */
    private static function formatKeluarText(?string $keterangan, ?User $actor = null, ?array $matchedPermintaan = null): string
    {
        $raw = trim((string) $keterangan);

        // Kasus A: Sudah bertanda Permintaan Pegawai
        if ($raw !== '' && preg_match('/^(?:Disetujui otomatis dari\s+)?Permintaan Pegawai\s*[:\-]\s*(.+)$/i', $raw, $m)) {
            $detail = trim($m[1]);
            $matchedTujuan = trim((string) ($matchedPermintaan['tujuan'] ?? ''));
            if (!str_contains($detail, '(') && $matchedTujuan !== '') {
                $detail .= ' (' . $matchedTujuan . ')';
            }

            return 'Permintaan Pegawai: ' . $detail;
        }

        // Kasus B: Keterangan kosong, namun cocok dengan Permintaan Pegawai historis (legacy)
        if ($raw === '' && $matchedPermintaan !== null) {
            $nama = trim((string) ($matchedPermintaan['nama'] ?? ''));
            if ($nama === '') {
                $nama = 'Pegawai';
            }
            $tujuan = trim((string) ($matchedPermintaan['tujuan'] ?? ''));

            return 'Permintaan Pegawai: ' . $nama . ($tujuan !== '' ? ' (' . $tujuan . ')' : '');
        }

        // Kasus C: Keterangan kosong dan user pembuat ber-role pegawai
        if ($raw === '' && $actor?->role === 'pegawai') {
            $nama = trim((string) $actor->name);

            return 'Permintaan Pegawai: ' . ($nama !== '' ? $nama : 'Pegawai');
        }

        // Kasus D: Pengeluaran manual Admin dengan keterangan
        if ($raw !== '') {
            if (preg_match('/^(?:Pengeluaran\s+Admin(?:\s*\([^)]+\))?(?:\s*[:\-].*)?|Admin(?:\s*\([^)]+\))?\s*[:\-].*)$/i', $raw)) {
                return $raw;
            }

            $actorName = trim((string) ($actor->name ?? ''));

            return $actorName !== ''
                ? "Admin ({$actorName}): {$raw}"
                : "Admin: {$raw}";
        }

        // Kasus E: Pengeluaran manual Admin tanpa keterangan
        $actorName = trim((string) ($actor->name ?? ''));

        return $actorName !== ''
            ? "Pengeluaran Admin ({$actorName})"
            : 'Pengeluaran Admin';
    }

    /**
     * Bangun peta metadata tampilan untuk daftar TransaksiKeluarPersediaan tanpa query N+1,
     * berisi sumber pengeluaran, ID permintaan (REQ-xxxx), nama pemohon/pengambil, tujuan/keterangan,
     * tanggal permintaan vs tanggal disetujui, serta perbandingan jumlah diminta vs disetujui/keluar.
     *
     * @param iterable<int, TransaksiKeluarPersediaan> $keluarList
     * @return array<int, array<string, mixed>>
     */
    public static function resolveKeluarDisplayMap(iterable $keluarList): array
    {
        $rows = [];
        foreach ($keluarList as $item) {
            if ($item instanceof TransaksiKeluarPersediaan) {
                $rows[] = $item;
            }
        }

        if (empty($rows)) {
            return [];
        }

        $hasPermintaanTable = Schema::hasTable('permintaan_persediaan');
        $hasPermintaanIdCol = $hasPermintaanTable && Schema::hasColumn('transaksi_keluar_persediaan', 'permintaan_persediaan_id');
        $hasDetailTable = $hasPermintaanTable && Schema::hasTable('detail_permintaan_persediaan');

        // 1. Batch-load PermintaanPersediaan yang sudah terhubung langsung lewat permintaan_persediaan_id
        $linkedPermintaanById = [];
        if ($hasPermintaanIdCol) {
            $missingPermIds = [];
            foreach ($rows as $row) {
                $pid = $row->permintaan_persediaan_id ?? null;
                if (!$pid) {
                    continue;
                }
                if ($row->relationLoaded('permintaanPersediaan') && $row->permintaanPersediaan) {
                    $linkedPermintaanById[(int) $pid] = $row->permintaanPersediaan;
                } else {
                    $missingPermIds[(int) $pid] = (int) $pid;
                }
            }

            if (!empty($missingPermIds)) {
                $loaded = PermintaanPersediaan::with(['user', 'items'])
                    ->whereIn('id', array_values($missingPermIds))
                    ->get();
                foreach ($loaded as $perm) {
                    $linkedPermintaanById[(int) $perm->id] = $perm;
                }
            }
        }

        $resolvePermPemohon = static function (PermintaanPersediaan $perm): string {
            $namaUser = trim((string) ($perm->user?->name ?? ''));
            $namaLengkap = trim((string) ($perm->nama_lengkap ?? ''));
            return $namaUser !== '' ? $namaUser : ($namaLengkap !== '' ? $namaLengkap : 'Pegawai');
        };

        $map = [];
        $unlinkedRows = [];

        foreach ($rows as $row) {
            $pid = $hasPermintaanIdCol ? ($row->permintaan_persediaan_id ?? null) : null;
            if ($pid && isset($linkedPermintaanById[(int) $pid])) {
                /** @var PermintaanPersediaan $perm */
                $perm = $linkedPermintaanById[(int) $pid];
                $qtyKeluar = (int) ($row->jumlah_keluar ?? 0);
                $matchedDetail = self::matchDetailForKeluar($perm, $row, $qtyKeluar);
                $jumlahDiminta = $matchedDetail
                    ? (int) $matchedDetail->jumlah_diminta
                    : ($perm->jumlah_diminta !== null ? (int) $perm->jumlah_diminta : null);

                $map[$row->id] = self::assembleKeluarMeta($row, [
                    'permintaan_id'      => (int) $perm->id,
                    'request_code'       => 'REQ-' . str_pad((string) $perm->id, 4, '0', STR_PAD_LEFT),
                    'sumber'             => 'Permintaan Pegawai',
                    'pemohon'            => $resolvePermPemohon($perm),
                    'tujuan'             => trim((string) (preg_replace('/\s+/', ' ', (string) ($perm->tujuan_penggunaan ?? '')) ?? '')),
                    'tanggal_permintaan' => $perm->tanggal_permintaan ? Carbon::parse($perm->tanggal_permintaan)->format('d/m/Y') : null,
                    'tanggal_disetujui'  => $perm->tanggal_penerimaan
                        ? Carbon::parse($perm->tanggal_penerimaan)->format('d/m/Y')
                        : ($row->tanggal_input ? Carbon::parse($row->tanggal_input)->format('d/m/Y') : null),
                    'jumlah_diminta'     => $jumlahDiminta,
                ]);
            } else {
                $unlinkedRows[] = $row;
            }
        }

        // 2. Untuk baris historis yang belum punya permintaan_persediaan_id, cocokkan batch dengan PermintaanPersediaan
        if (!empty($unlinkedRows) && $hasPermintaanTable) {
            $rowsNeedingLookup = [];
            $persediaanIds = [];
            $kodeBarangs = [];

            foreach ($unlinkedRows as $row) {
                $rawKet = trim((string) ($row->keterangan ?? ''));
                $isTaggedPermintaan = $rawKet !== '' && preg_match('/^(?:Disetujui otomatis dari\s+)?Permintaan Pegawai\s*[:\-]\s*(.+)$/i', $rawKet);
                if ($isTaggedPermintaan || $rawKet === '') {
                    $rowsNeedingLookup[] = $row;
                    if (!empty($row->persediaan_id)) {
                        $persediaanIds[(int) $row->persediaan_id] = (int) $row->persediaan_id;
                    }
                    $kode = trim((string) ($row->kode_barang ?? ''));
                    if ($kode !== '') {
                        $kodeBarangs[$kode] = $kode;
                    }
                }
            }

            if (!empty($rowsNeedingLookup) && (!empty($persediaanIds) || !empty($kodeBarangs))) {
                $approvedStatuses = ['disetujui', 'disetujui_admin', 'disetujui_kasubag', 'selesai'];
                $candidates = [];

                if ($hasDetailTable) {
                    $details = DetailPermintaanPersediaan::with('permintaanPersediaan.user')
                        ->where(function ($q) use ($persediaanIds, $kodeBarangs) {
                            if (!empty($persediaanIds)) {
                                $q->whereIn('persediaan_id', array_values($persediaanIds));
                            }
                            if (!empty($kodeBarangs)) {
                                $method = !empty($persediaanIds) ? 'orWhere' : 'where';
                                $q->{$method}(function ($sub) use ($kodeBarangs) {
                                    $sub->whereIn('kode_barang', array_values($kodeBarangs));
                                });
                            }
                        })
                        ->whereHas('permintaanPersediaan', fn($q) => $q->whereIn('status', $approvedStatuses))
                        ->orderBy('id', 'asc')
                        ->get();

                    foreach ($details as $detail) {
                        $perm = $detail->permintaanPersediaan;
                        if (!$perm) {
                            continue;
                        }
                        $qty = (int) ($detail->jumlah_disetujui ?? $detail->jumlah_diminta ?? 0);
                        if ($qty <= 0) {
                            continue;
                        }
                        $cand = self::buildPermintaanCandidate($perm, $qty);
                        $cand['permintaan_id'] = (int) $perm->id;
                        $cand['request_code'] = 'REQ-' . str_pad((string) $perm->id, 4, '0', STR_PAD_LEFT);
                        $cand['persediaan_id'] = $detail->persediaan_id ? (int) $detail->persediaan_id : null;
                        $cand['kode_barang'] = strtolower(trim((string) ($detail->kode_barang ?? '')));
                        $cand['jumlah_diminta'] = (int) $detail->jumlah_diminta;
                        $cand['tanggal_permintaan'] = $perm->tanggal_permintaan ? Carbon::parse($perm->tanggal_permintaan)->format('d/m/Y') : null;
                        $cand['tanggal_disetujui'] = $perm->tanggal_penerimaan ? Carbon::parse($perm->tanggal_penerimaan)->format('d/m/Y') : null;
                        $candidates[] = $cand;
                    }
                }

                $singleQuery = PermintaanPersediaan::with('user')
                    ->whereIn('status', $approvedStatuses)
                    ->where(function ($q) use ($persediaanIds, $kodeBarangs) {
                        if (!empty($persediaanIds)) {
                            $q->whereIn('persediaan_id', array_values($persediaanIds));
                        }
                        if (!empty($kodeBarangs)) {
                            $method = !empty($persediaanIds) ? 'orWhere' : 'where';
                            $q->{$method}(function ($sub) use ($kodeBarangs) {
                                $sub->whereIn('kode_barang', array_values($kodeBarangs));
                            });
                        }
                    })
                    ->orderBy('id', 'asc');

                if ($hasDetailTable) {
                    $singleQuery->doesntHave('items');
                }

                foreach ($singleQuery->get() as $perm) {
                    $qty = (int) ($perm->jumlah_disetujui ?? $perm->jumlah_diminta ?? 0);
                    if ($qty <= 0) {
                        continue;
                    }
                    $cand = self::buildPermintaanCandidate($perm, $qty);
                    $cand['permintaan_id'] = (int) $perm->id;
                    $cand['request_code'] = 'REQ-' . str_pad((string) $perm->id, 4, '0', STR_PAD_LEFT);
                    $cand['persediaan_id'] = $perm->persediaan_id ? (int) $perm->persediaan_id : null;
                    $cand['kode_barang'] = strtolower(trim((string) ($perm->kode_barang ?? '')));
                    $cand['jumlah_diminta'] = (int) $perm->jumlah_diminta;
                    $cand['tanggal_permintaan'] = $perm->tanggal_permintaan ? Carbon::parse($perm->tanggal_permintaan)->format('d/m/Y') : null;
                    $cand['tanggal_disetujui'] = $perm->tanggal_penerimaan ? Carbon::parse($perm->tanggal_penerimaan)->format('d/m/Y') : null;
                    $candidates[] = $cand;
                }

                $matchesItem = static function (TransaksiKeluarPersediaan $keluar, array $cand): bool {
                    $kPersId = $keluar->persediaan_id ? (int) $keluar->persediaan_id : null;
                    if ($kPersId !== null && $cand['persediaan_id'] !== null) {
                        return $kPersId === $cand['persediaan_id'];
                    }
                    $kKode = strtolower(trim((string) ($keluar->kode_barang ?? '')));
                    return $kKode !== '' && $cand['kode_barang'] !== '' && $kKode === $cand['kode_barang'];
                };

                if (!empty($candidates)) {
                    // Pass 1: Transaksi dengan penanda Permintaan Pegawai
                    foreach ($rowsNeedingLookup as $row) {
                        $rawKet = trim((string) ($row->keterangan ?? ''));
                        if ($rawKet === '' || !preg_match('/^(?:Disetujui otomatis dari\s+)?Permintaan Pegawai\s*[:\-]\s*(.+)$/i', $rawKet)) {
                            continue;
                        }
                        $tgl = self::normalizeDate($row->tanggal_input ?: $row->created_at);
                        $qtyTotal = (int) ($row->jumlah_keluar ?? 0);

                        foreach ($candidates as $idx => $cand) {
                            if (
                                !$cand['used']
                                && $matchesItem($row, $cand)
                                && $cand['date'] === $tgl
                                && $cand['qty'] === $qtyTotal
                                && $cand['nama'] !== ''
                                && stripos($rawKet, $cand['nama']) !== false
                            ) {
                                $candidates[$idx]['used'] = true;
                                $map[$row->id] = self::assembleKeluarMeta($row, [
                                    'permintaan_id'      => $cand['permintaan_id'],
                                    'request_code'       => $cand['request_code'],
                                    'sumber'             => 'Permintaan Pegawai',
                                    'pemohon'            => $cand['nama'],
                                    'tujuan'             => $cand['tujuan'],
                                    'tanggal_permintaan' => $cand['tanggal_permintaan'],
                                    'tanggal_disetujui'  => $cand['tanggal_disetujui'] ?: ($row->tanggal_input ? Carbon::parse($row->tanggal_input)->format('d/m/Y') : null),
                                    'jumlah_diminta'     => $cand['jumlah_diminta'],
                                ]);
                                break;
                            }
                        }
                    }

                    // Pass 2: Transaksi legacy dengan keterangan kosong
                    foreach ($rowsNeedingLookup as $row) {
                        if (isset($map[$row->id])) {
                            continue;
                        }
                        $rawKet = trim((string) ($row->keterangan ?? ''));
                        if ($rawKet !== '') {
                            continue;
                        }
                        $tgl = self::normalizeDate($row->tanggal_input ?: $row->created_at);
                        $qtyTotal = (int) ($row->jumlah_keluar ?? 0);

                        foreach ($candidates as $idx => $cand) {
                            if (!$cand['used'] && $matchesItem($row, $cand) && $cand['date'] === $tgl && $cand['qty'] === $qtyTotal) {
                                $candidates[$idx]['used'] = true;
                                $map[$row->id] = self::assembleKeluarMeta($row, [
                                    'permintaan_id'      => $cand['permintaan_id'],
                                    'request_code'       => $cand['request_code'],
                                    'sumber'             => 'Permintaan Pegawai',
                                    'pemohon'            => $cand['nama'],
                                    'tujuan'             => $cand['tujuan'],
                                    'tanggal_permintaan' => $cand['tanggal_permintaan'],
                                    'tanggal_disetujui'  => $cand['tanggal_disetujui'] ?: ($row->tanggal_input ? Carbon::parse($row->tanggal_input)->format('d/m/Y') : null),
                                    'jumlah_diminta'     => $cand['jumlah_diminta'],
                                ]);
                                break;
                            }
                        }
                    }
                }
            }
        }

        // 3. Fallback untuk baris yang tersisa (manual admin atau keterangan bertanda permintaan tanpa baris di tabel)
        foreach ($rows as $row) {
            if (isset($map[$row->id])) {
                continue;
            }
            $rawKet = trim((string) ($row->keterangan ?? ''));
            $actor = $row->relationLoaded('user')
                ? $row->user
                : ($row->user_id ? $row->user : null);

            if ($rawKet !== '' && preg_match('/^(?:Disetujui otomatis dari\s+)?Permintaan Pegawai\s*[:\-]\s*(.+)$/i', $rawKet, $m)) {
                $detail = trim($m[1]);
                $parsedNama = $detail;
                $parsedTujuan = '';
                if (preg_match('/^(.+?)\s*\((.+)\)\s*$/u', $detail, $parts)) {
                    $parsedNama = trim($parts[1]);
                    $parsedTujuan = trim($parts[2]);
                }

                $map[$row->id] = self::assembleKeluarMeta($row, [
                    'sumber'  => 'Permintaan Pegawai',
                    'pemohon' => $parsedNama !== '' ? $parsedNama : 'Pegawai',
                    'tujuan'  => $parsedTujuan,
                ]);
            } elseif ($actor?->role === 'pegawai') {
                $nama = trim((string) $actor->name);
                $map[$row->id] = self::assembleKeluarMeta($row, [
                    'sumber'  => 'Permintaan Pegawai',
                    'pemohon' => $nama !== '' ? $nama : 'Pegawai',
                    'tujuan'  => $rawKet,
                ]);
            } else {
                $adminName = trim((string) ($actor?->name ?? ''));
                $map[$row->id] = self::assembleKeluarMeta($row, [
                    'sumber'  => 'Pengeluaran Admin',
                    'pemohon' => $adminName !== '' ? $adminName : 'Admin Persediaan',
                    'tujuan'  => $rawKet,
                ]);
            }
        }

        return $map;
    }

    private static function matchDetailForKeluar(PermintaanPersediaan $perm, TransaksiKeluarPersediaan $keluar, int $qtyKeluar): ?DetailPermintaanPersediaan
    {
        $details = $perm->relationLoaded('items') ? $perm->items : collect();
        if ($details->isEmpty()) {
            return null;
        }

        $kPersId = $keluar->persediaan_id ? (int) $keluar->persediaan_id : null;
        $kKode = strtolower(trim((string) ($keluar->kode_barang ?? '')));

        $matchesItem = static function (DetailPermintaanPersediaan $d) use ($kPersId, $kKode): bool {
            $dPersId = $d->persediaan_id ? (int) $d->persediaan_id : null;
            if ($kPersId !== null && $dPersId !== null) {
                return $kPersId === $dPersId;
            }
            $dKode = strtolower(trim((string) ($d->kode_barang ?? '')));
            return $kKode !== '' && $dKode !== '' && $kKode === $dKode;
        };

        foreach ($details as $d) {
            $dQty = (int) ($d->jumlah_disetujui ?? $d->jumlah_diminta ?? 0);
            if ($matchesItem($d) && $dQty === $qtyKeluar) {
                return $d;
            }
        }

        foreach ($details as $d) {
            if ($matchesItem($d)) {
                return $d;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private static function assembleKeluarMeta(TransaksiKeluarPersediaan $row, array $overrides): array
    {
        $actor = $row->relationLoaded('user')
            ? $row->user
            : ($row->user_id ? $row->user : null);
        $adminName = trim((string) ($actor?->name ?? ''));
        $jumlahDisetujui = (int) ($row->jumlah_keluar ?? 0);
        $jumlahDiminta = array_key_exists('jumlah_diminta', $overrides) && $overrides['jumlah_diminta'] !== null
            ? (int) $overrides['jumlah_diminta']
            : null;
        $satuan = trim((string) ($row->satuan ?? ''))
            ?: trim((string) ($row->persediaan?->satuan ?? ''))
            ?: 'Unit';

        return array_merge([
            'permintaan_id'      => null,
            'request_code'       => null,
            'sumber'             => 'Pengeluaran Admin',
            'pemohon'            => $adminName !== '' ? $adminName : 'Admin Persediaan',
            'admin_input'        => $adminName !== '' ? $adminName : 'Admin Persediaan',
            'tujuan'             => '',
            'tanggal_permintaan' => null,
            'tanggal_disetujui'  => $row->tanggal_input ? Carbon::parse($row->tanggal_input)->format('d/m/Y') : null,
            'jumlah_diminta'     => $jumlahDiminta,
            'jumlah_disetujui'   => $jumlahDisetujui,
            'satuan'             => $satuan,
            'is_adjusted'        => $jumlahDiminta !== null && $jumlahDiminta !== $jumlahDisetujui,
            'keterangan'         => trim((string) ($row->keterangan ?? '')),
        ], $overrides, [
            'is_adjusted' => $jumlahDiminta !== null && $jumlahDiminta !== $jumlahDisetujui,
        ]);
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
        $keluarList = TransaksiKeluarPersediaan::with('user')
            ->where(function ($q) use ($item) {
                $q->where('persediaan_id', $item->id)
                    ->orWhere(function ($sub) use ($item) {
                        $sub->where('kode_kategori', $item->kode_kategori)
                            ->where('kode_barang', $item->kode_barang);
                    });
            })
            ->orderBy('tanggal_input', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $matchedByKeluarId = self::resolveLegacyPermintaanMatches($item, $keluarList);

        foreach ($keluarList as $keluar) {
            $qtyTotal = (int) ($keluar->jumlah_keluar ?? 0);
            if ($qtyTotal <= 0) {
                continue;
            }

            $tgl = self::normalizeDate($keluar->tanggal_input ?: $keluar->created_at);
            $ket = self::formatKeluarKeterangan($keluar, $matchedByKeluarId[$keluar->id] ?? null);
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

    /**
     * Cocokkan transaksi keluar yang keterangan-nya kosong atau belum memuat tujuan
     * dengan data PermintaanPersediaan yang sudah disetujui secara 1-to-1.
     *
     * @param iterable<int, TransaksiKeluarPersediaan> $keluarList
     * @return array<int, array{date: string, qty: int, nama: string, tujuan: string, used: bool}>
     */
    private static function resolveLegacyPermintaanMatches(Persediaan $item, iterable $keluarList): array
    {
        if (!Schema::hasTable('permintaan_persediaan')) {
            return [];
        }

        $needsMatching = false;
        foreach ($keluarList as $keluar) {
            $raw = trim((string) ($keluar->keterangan ?? ''));
            if ($raw === '') {
                $needsMatching = true;
                break;
            }
            if (
                preg_match('/^(?:Disetujui otomatis dari\s+)?Permintaan Pegawai\s*[:\-]\s*(.+)$/i', $raw, $m)
                && !str_contains($m[1], '(')
            ) {
                $needsMatching = true;
                break;
            }
        }

        if (!$needsMatching) {
            return [];
        }

        $approvedStatuses = ['disetujui', 'disetujui_admin', 'selesai'];
        $candidates = [];

        if (Schema::hasTable('detail_permintaan_persediaan')) {
            $details = DetailPermintaanPersediaan::with('permintaanPersediaan.user')
                ->where(function ($q) use ($item) {
                    $q->where('persediaan_id', $item->id);
                    if (!empty($item->kode_barang)) {
                        $q->orWhere(function ($sub) use ($item) {
                            $sub->whereNull('persediaan_id')
                                ->where('kode_barang', $item->kode_barang);
                        });
                    }
                })
                ->whereHas('permintaanPersediaan', function ($q) use ($approvedStatuses) {
                    $q->whereIn('status', $approvedStatuses);
                })
                ->orderBy('id', 'asc')
                ->get();

            foreach ($details as $detail) {
                $perm = $detail->permintaanPersediaan;
                if (!$perm) {
                    continue;
                }
                $qty = (int) ($detail->jumlah_disetujui ?? $detail->jumlah_diminta ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                $candidates[] = self::buildPermintaanCandidate($perm, $qty);
            }
        }

        $singleQuery = PermintaanPersediaan::with('user')
            ->whereIn('status', $approvedStatuses)
            ->where(function ($q) use ($item) {
                $q->where('persediaan_id', $item->id);
                if (!empty($item->kode_barang)) {
                    $q->orWhere(function ($sub) use ($item) {
                        $sub->whereNull('persediaan_id')
                            ->where('kode_barang', $item->kode_barang);
                    });
                }
            })
            ->orderBy('id', 'asc');

        if (Schema::hasTable('detail_permintaan_persediaan')) {
            $singleQuery->doesntHave('items');
        }

        foreach ($singleQuery->get() as $perm) {
            $qty = (int) ($perm->jumlah_disetujui ?? $perm->jumlah_diminta ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $candidates[] = self::buildPermintaanCandidate($perm, $qty);
        }

        if (empty($candidates)) {
            return [];
        }

        $matchedByKeluarId = [];

        // Pass 1: Cocokkan transaksi keluar yang sudah bertanda Permintaan Pegawai untuk memperkaya tujuan
        foreach ($keluarList as $keluar) {
            $raw = trim((string) ($keluar->keterangan ?? ''));
            if ($raw === '' || !preg_match('/^(?:Disetujui otomatis dari\s+)?Permintaan Pegawai\s*[:\-]\s*(.+)$/i', $raw)) {
                continue;
            }

            $tgl = self::normalizeDate($keluar->tanggal_input ?: $keluar->created_at);
            $qtyTotal = (int) ($keluar->jumlah_keluar ?? 0);

            foreach ($candidates as $idx => $cand) {
                if (
                    !$cand['used']
                    && $cand['date'] === $tgl
                    && $cand['qty'] === $qtyTotal
                    && $cand['nama'] !== ''
                    && stripos($raw, $cand['nama']) !== false
                ) {
                    $candidates[$idx]['used'] = true;
                    $matchedByKeluarId[$keluar->id] = $candidates[$idx];
                    break;
                }
            }
        }

        // Pass 2: Cocokkan transaksi keluar legacy dengan keterangan kosong
        foreach ($keluarList as $keluar) {
            $raw = trim((string) ($keluar->keterangan ?? ''));
            if ($raw !== '') {
                continue;
            }

            $tgl = self::normalizeDate($keluar->tanggal_input ?: $keluar->created_at);
            $qtyTotal = (int) ($keluar->jumlah_keluar ?? 0);

            foreach ($candidates as $idx => $cand) {
                if (!$cand['used'] && $cand['date'] === $tgl && $cand['qty'] === $qtyTotal) {
                    $candidates[$idx]['used'] = true;
                    $matchedByKeluarId[$keluar->id] = $candidates[$idx];
                    break;
                }
            }
        }

        return $matchedByKeluarId;
    }

    /**
     * @return array{date: string, qty: int, nama: string, tujuan: string, used: bool}
     */
    private static function buildPermintaanCandidate(PermintaanPersediaan $perm, int $qty): array
    {
        $namaUser = trim((string) ($perm->user?->name ?? ''));
        $namaLengkap = trim((string) ($perm->nama_lengkap ?? ''));
        $nama = $namaUser !== '' ? $namaUser : ($namaLengkap !== '' ? $namaLengkap : 'Pegawai');
        $tujuan = trim((string) (preg_replace('/\s+/', ' ', (string) ($perm->tujuan_penggunaan ?? '')) ?? ''));

        return [
            'date'   => self::normalizeDate($perm->tanggal_penerimaan ?: $perm->updated_at ?: $perm->tanggal_permintaan),
            'qty'    => $qty,
            'nama'   => $nama,
            'tujuan' => $tujuan,
            'used'   => false,
        ];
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
