<?php

namespace App\Services;

use App\Models\PeminjamanGedung;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class LaporanPeminjamanGedungService
{
    public const APPROVED_STATUSES = ['disetujui', 'disetujui_kasubag', 'dipinjam', 'selesai'];
    public const WAITING_STATUSES = ['pending', 'dalam_review', 'diteruskan_kasubag'];
    public const EXCLUDED_REVENUE_STATUSES = ['ditolak', 'dibatalkan'];

    /**
     * Normalisasi parameter filter rentang tanggal, status, status pembayaran, dan pencarian.
     *
     * @return array{
     *     tanggal_mulai: ?string,
     *     tanggal_akhir: ?string,
     *     status: ?string,
     *     status_pembayaran: ?string,
     *     search: ?string,
     *     periode_label: string
     * }
     */
    public static function resolveFilters(Request $request): array
    {
        $mulai = self::parseDateString($request->input('tanggal_mulai') ?: $request->input('start_date'));
        $akhir = self::parseDateString($request->input('tanggal_akhir') ?: $request->input('end_date'));

        if ($mulai !== null && $akhir !== null && $mulai > $akhir) {
            [$mulai, $akhir] = [$akhir, $mulai];
        }

        $status = trim((string) $request->input('status', ''));
        $statusPembayaran = trim((string) $request->input('status_pembayaran', ''));
        $search = trim((string) $request->input('search', ''));

        if ($mulai !== null && $akhir !== null) {
            $periodeLabel = Carbon::parse($mulai)->format('d/m/Y') . ' s/d ' . Carbon::parse($akhir)->format('d/m/Y');
        } elseif ($mulai !== null) {
            $periodeLabel = 'Mulai ' . Carbon::parse($mulai)->format('d/m/Y');
        } elseif ($akhir !== null) {
            $periodeLabel = 'Sampai ' . Carbon::parse($akhir)->format('d/m/Y');
        } else {
            $periodeLabel = 'Semua Periode';
        }

        return [
            'tanggal_mulai'     => $mulai,
            'tanggal_akhir'     => $akhir,
            'status'            => $status !== '' ? $status : null,
            'status_pembayaran' => in_array($statusPembayaran, ['lunas', 'belum_lunas'], true) ? $statusPembayaran : null,
            'search'            => $search !== '' ? $search : null,
            'periode_label'     => $periodeLabel,
        ];
    }

    /**
     * Bangun query terfilter berdasarkan tanggal_pinjam, status, status_pembayaran, dan pencarian.
     *
     * @param array<string, mixed> $filters
     */
    public static function buildFilteredQuery(array $filters): Builder
    {
        $query = PeminjamanGedung::with(['user', 'gedung', 'reviewer', 'approver']);

        if (!empty($filters['tanggal_mulai'])) {
            $query->whereDate('tanggal_pinjam', '>=', $filters['tanggal_mulai']);
        }
        if (!empty($filters['tanggal_akhir'])) {
            $query->whereDate('tanggal_pinjam', '<=', $filters['tanggal_akhir']);
        }

        if (!empty($filters['status'])) {
            $st = $filters['status'];
            if ($st === 'menunggu') {
                $query->whereIn('status', self::WAITING_STATUSES);
            } elseif ($st === 'disetujui') {
                $query->whereIn('status', self::APPROVED_STATUSES);
            } else {
                $query->where('status', $st);
            }
        }

        if (!empty($filters['status_pembayaran'])) {
            $query->where('status_pembayaran', $filters['status_pembayaran']);
        }

        if (!empty($filters['search'])) {
            $s = $filters['search'];
            $query->where(function (Builder $q) use ($s) {
                $q->where('nama_lengkap', 'like', "%{$s}%")
                    ->orWhere('instansi_lembaga', 'like', "%{$s}%")
                    ->orWhere('tujuan_penggunaan', 'like', "%{$s}%")
                    ->orWhere('nama_fasilitas', 'like', "%{$s}%")
                    ->orWhere('fasilitas', 'like', "%{$s}%")
                    ->orWhereHas('gedung', fn(Builder $gq) => $gq->where('nama_gedung', 'like', "%{$s}%"));
            });
        }

        return $query;
    }

    /**
     * Bangun payload halaman web Laporan Peminjaman Gedung untuk Admin Sarpras, Kasubag, dan Kepala BPMP.
     *
     * @return array<string, mixed>
     */
    public static function buildWebData(Request $request): array
    {
        $filters = self::resolveFilters($request);
        $baseQuery = self::buildFilteredQuery($filters);
        $allRows = (clone $baseQuery)->get();

        $totalPeminjaman = $allRows->count();
        $disetujuiCount = $allRows->whereIn('status', self::APPROVED_STATUSES)->count();
        $pendingCount = $allRows->whereIn('status', self::WAITING_STATUSES)->count();
        $ditolakCount = $allRows->where('status', 'ditolak')->count();
        $sedangDipinjamCount = $allRows->whereIn('status', ['disetujui', 'disetujui_kasubag', 'dipinjam'])->count();
        $terlambatCount = $allRows->where('status', 'terlambat')->count();

        $activeRows = $allRows->reject(fn($r) => in_array($r->status, self::EXCLUDED_REVENUE_STATUSES, true));
        $activeCount = $activeRows->count();
        $lunasCount = $activeRows->where('status_pembayaran', 'lunas')->count();
        $belumLunasCount = $activeRows->where('status_pembayaran', '!=', 'lunas')->count();
        $persentaseLunas = $activeCount > 0 ? (int) round(($lunasCount / $activeCount) * 100) : 0;

        $totalPendapatan = (float) $activeRows->sum('total_pembayaran');
        $totalLunas = (float) $activeRows->where('status_pembayaran', 'lunas')->sum('total_pembayaran');
        $totalBelumLunas = (float) $activeRows->where('status_pembayaran', '!=', 'lunas')->sum('total_pembayaran');

        $stats = [
            'total_peminjaman'    => $totalPeminjaman,
            'sedang_dipinjam'     => $sedangDipinjamCount,
            'terlambat'           => $terlambatCount,
            'disetujui'           => $disetujuiCount,
            'pending'             => $pendingCount,
            'ditolak'             => $ditolakCount,
            'lunas_count'         => $lunasCount,
            'belum_lunas_count'   => $belumLunasCount,
            'persentase_lunas'    => $persentaseLunas,
            'total_pembayaran'    => (float) $allRows->sum('total_pembayaran'),
            'total_pendapatan'    => $totalPendapatan,
            'total_lunas'         => $totalLunas,
            'total_belum_lunas'   => $totalBelumLunas,
            'rata_rata_hari'      => $totalPeminjaman > 0 ? (int) round((float) $allRows->avg('lama_peminjaman_hari')) : 0,
            'persentase_approval' => $totalPeminjaman > 0 ? (int) round(($disetujuiCount / $totalPeminjaman) * 100) : 0,
        ];

        $donutData = [
            'total'           => $totalPeminjaman,
            'active_total'    => $activeCount,
            'disetujui'       => $disetujuiCount,
            'pending'         => $pendingCount,
            'ditolak'         => $ditolakCount,
            'lunas'           => $lunasCount,
            'belum_lunas'     => $belumLunasCount,
            'disetujui_pct'   => $totalPeminjaman > 0 ? (int) round(($disetujuiCount / $totalPeminjaman) * 100) : 0,
            'pending_pct'     => $totalPeminjaman > 0 ? (int) round(($pendingCount / $totalPeminjaman) * 100) : 0,
            'ditolak_pct'     => $totalPeminjaman > 0 ? (int) round(($ditolakCount / $totalPeminjaman) * 100) : 0,
            'lunas_pct'       => $persentaseLunas,
            'belum_lunas_pct' => $activeCount > 0 ? (int) round(($belumLunasCount / $activeCount) * 100) : 0,
        ];

        $bulanIniQuery = PeminjamanGedung::whereYear('tanggal_pinjam', now()->year)
            ->whereMonth('tanggal_pinjam', now()->month);
        $statusBulanIni = [
            'disetujui'   => (clone $bulanIniQuery)->whereIn('status', self::APPROVED_STATUSES)->count(),
            'pending'     => (clone $bulanIniQuery)->whereIn('status', self::WAITING_STATUSES)->count(),
            'ditolak'     => (clone $bulanIniQuery)->where('status', 'ditolak')->count(),
            'lunas'       => (clone $bulanIniQuery)->whereNotIn('status', self::EXCLUDED_REVENUE_STATUSES)->where('status_pembayaran', 'lunas')->count(),
            'belum_lunas' => (clone $bulanIniQuery)->whereNotIn('status', self::EXCLUDED_REVENUE_STATUSES)->where('status_pembayaran', '!=', 'lunas')->count(),
            'total'       => (clone $bulanIniQuery)->count(),
        ];

        $peminjaman = (clone $baseQuery)
            ->latest('tanggal_pinjam')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return [
            'peminjaman'     => $peminjaman,
            'stats'          => $stats,
            'statusBulanIni' => $statusBulanIni,
            'donutData'      => $donutData,
            'filters'        => $filters,
            'periodeLabel'   => $filters['periode_label'],
        ];
    }

    /**
     * Bangun data cetak PDF Laporan Peminjaman Gedung lengkap dengan rincian PNBP Lunas / Belum Lunas.
     *
     * @return array<string, mixed>
     */
    public static function buildPdfData(Request $request): array
    {
        $filters = self::resolveFilters($request);
        $peminjaman = self::buildFilteredQuery($filters)
            ->latest('tanggal_pinjam')
            ->latest('id')
            ->get();

        $activeRows = $peminjaman->reject(fn($r) => in_array($r->status, self::EXCLUDED_REVENUE_STATUSES, true));
        $totalPendapatan = (float) $activeRows->sum('total_pembayaran');
        $totalLunas = (float) $activeRows->where('status_pembayaran', 'lunas')->sum('total_pembayaran');
        $totalBelumLunas = (float) $activeRows->where('status_pembayaran', '!=', 'lunas')->sum('total_pembayaran');

        if (!empty($filters['tanggal_mulai']) && !empty($filters['tanggal_akhir'])) {
            $filename = 'Laporan_Peminjaman_Gedung_'
                . Carbon::parse($filters['tanggal_mulai'])->format('d-m-Y')
                . '_sd_'
                . Carbon::parse($filters['tanggal_akhir'])->format('d-m-Y')
                . '.pdf';
        } else {
            $filename = 'Laporan_Peminjaman_Gedung_' . now()->format('Y-m-d') . '.pdf';
        }

        $userRole = auth()->user()?->role;
        $signerTitle = match ($userRole) {
            'kepalabpmp' => 'Kepala BPMP Provinsi Gorontalo',
            'kasubag'    => 'Kepala Sub Bagian Umum',
            default      => 'Admin Sarana Prasarana',
        };

        return [
            'peminjaman'      => $peminjaman,
            'totalPendapatan' => $totalPendapatan,
            'totalLunas'      => $totalLunas,
            'totalBelumLunas' => $totalBelumLunas,
            'filters'         => $filters,
            'periodeLabel'    => $filters['periode_label'],
            'signerTitle'     => $signerTitle,
            'filename'        => $filename,
        ];
    }

    private static function parseDateString(mixed $value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
