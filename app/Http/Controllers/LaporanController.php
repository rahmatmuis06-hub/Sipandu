<?php
// app/Http/Controllers/LaporanController.php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AssetTetap;
use App\Models\TransaksiMasukAssetTetap;
use App\Models\TransaksiKeluarAssetTetap;
use App\Models\MutasiBarang;
use App\Models\PeminjamanBarang;
use App\Models\PengembalianBarang;
use App\Models\PeminjamanKendaraan;
use App\Models\PengembalianKendaraan;
use App\Models\SurveyKepuasan;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\DataBmnKeseluruhanExport;
use App\Exports\LaporanDataAsetTetapExport;
use App\Exports\LaporanExport;
use App\Exports\LaporanTransaksiMasukAsetExport;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $stats = $this->getDashboardStats($request);
        $charts = $this->getChartsData($request);
        $recentActivities = $this->getRecentActivities($request);
        $summary = $this->getSummaryData();

        return view('adminasettetap.laporan.index', compact(
            'stats', 
            'charts', 
            'recentActivities',
            'summary'
        ));
    }

    /**
     * 📊 Get Dashboard Statistics - DIPERBAIKI
     */
    private function getDashboardStats(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();

        return [
            // 📋 DATA UTAMA
            'total_asset' => AssetTetap::count(),
            'asset_baru' => AssetTetap::whereBetween('created_at', [$startDate, $endDate])->count(),
            
            // 📤 TRANSAKSI
            'transaksi_masuk' => TransaksiMasukAssetTetap::whereBetween('tanggal_perolehan', [$startDate, $endDate])->count(),
            'transaksi_keluar' => TransaksiKeluarAssetTetap::whereBetween('tanggal_input', [$startDate, $endDate])->count(),
            
            // 🔄 MUTASI & PEMINJAMAN
            'mutasi_barang' => MutasiBarang::whereBetween('tanggal_mutasi', [$startDate, $endDate])->count(),
            'peminjaman_barang_aktif' => PeminjamanBarang::whereNotIn('status', ['dikembalikan', 'ditolak'])->count(),
            'peminjaman_kendaraan_aktif' => PeminjamanKendaraan::whereNotIn('status', ['dikembalikan', 'ditolak'])->count(),
            
            // 📊 STATUS UNTUK DOUGHNUT CHART
            'peminjaman_barang_selesai' => PeminjamanBarang::where('status', 'dikembalikan')->count(),
            'peminjaman_kendaraan_selesai' => PeminjamanKendaraan::where('status', 'dikembalikan')->count(),
            'peminjaman_barang_pending' => PeminjamanBarang::whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag'])->count(),
            'peminjaman_kendaraan_pending' => PeminjamanKendaraan::whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag'])->count(),
            
            // 📊 TREND
            'growth_asset' => $this->calculateGrowth(AssetTetap::class, 'created_at'),
        ];
    }

    /**
     * 📈 Get Charts Data - DIPERBAIKI (Ditambah Peminjaman Barang & Selaras Tanggal)
     */
    private function getChartsData(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();

        return [
            // 📊 Transaksi Masuk
            'transaksi_masuk_chart' => TransaksiMasukAssetTetap::selectRaw('DATE(tanggal_perolehan) as date, COUNT(*) as count')
                ->whereBetween('tanggal_perolehan', [$startDate, $endDate])
                ->groupBy('date')
                ->orderBy('date')
                ->get(),
                
            // 📊 Transaksi Keluar
            'transaksi_keluar_chart' => TransaksiKeluarAssetTetap::selectRaw('DATE(tanggal_input) as date, COUNT(*) as count')
                ->whereBetween('tanggal_input', [$startDate, $endDate])
                ->groupBy('date')
                ->orderBy('date')
                ->get(),

            // 📦 Peminjaman Barang
            'peminjaman_barang_chart' => PeminjamanBarang::selectRaw('DATE(tanggal_peminjaman) as date, COUNT(*) as count')
                ->whereBetween('tanggal_peminjaman', [$startDate, $endDate])
                ->groupBy('date')
                ->orderBy('date')
                ->get(),
                
            // 🚗 Peminjaman Kendaraan
            'peminjaman_kendaraan_chart' => PeminjamanKendaraan::selectRaw('DATE(tanggal_peminjaman) as date, COUNT(*) as count')
                ->whereBetween('tanggal_peminjaman', [$startDate, $endDate])
                ->groupBy('date')
                ->orderBy('date')
                ->get(),
        ];
    }

    /**
     * ⏰ Recent Activities
     */
    private function getRecentActivities(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->subDays(7);
        
        $activities = collect();

        // ✅ Transaksi Masuk
        $activities = $activities->merge(
            TransaksiMasukAssetTetap::where('tanggal_perolehan', '>=', $startDate)
                ->latest('tanggal_perolehan')
                ->limit(2)
                ->get(['id', 'tanggal_perolehan', 'nama_barang'])
                ->map(function($item) {
                    return [
                        'type' => 'transaksi_masuk',
                        'title' => 'Transaksi Masuk Barang',
                        'date' => $item->tanggal_perolehan,
                        'desc' => $item->nama_barang,
                        'icon' => 'fas fa-arrow-down',
                        'color' => 'success'
                    ];
                })
        );

        // ✅ Transaksi Keluar
        $activities = $activities->merge(
            TransaksiKeluarAssetTetap::where('tanggal_input', '>=', $startDate)
                ->latest('tanggal_input')
                ->limit(2)
                ->get(['id', 'tanggal_input', 'nama_barang'])
                ->map(function($item) {
                    return [
                        'type' => 'transaksi_keluar',
                        'title' => 'Transaksi Keluar Barang',
                        'date' => $item->tanggal_input,
                        'desc' => $item->nama_barang,
                        'icon' => 'fas fa-arrow-up',
                        'color' => 'danger'
                    ];
                })
        );

        return $activities
            ->sortByDesc('date')
            ->take(10)
            ->values();
    }

    /**
     * 📋 Summary Data
     */
    private function getSummaryData()
    {
        return [
            // 📊 Top 5 Aset Transaksi
            'top_5_asset_masuk' => TransaksiMasukAssetTetap::selectRaw('nama_barang, COUNT(*) as total')
                ->groupBy('nama_barang')
                ->orderByDesc('total')
                ->limit(5)
                ->get(),
                
            'top_5_asset_keluar' => TransaksiKeluarAssetTetap::selectRaw('nama_barang, COUNT(*) as total')
                ->groupBy('nama_barang')
                ->orderByDesc('total')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * 📈 Calculate Growth Percentage
     */
    private function calculateGrowth($model, $dateField)
    {
        $currentPeriod = Carbon::now()->startOfMonth();
        $previousPeriod = Carbon::now()->subMonth()->startOfMonth();
        
        $current = $model::whereMonth($dateField, $currentPeriod->month)
                        ->whereYear($dateField, $currentPeriod->year)
                        ->count();
        $previous = $model::whereMonth($dateField, $previousPeriod->month)
                         ->whereYear($dateField, $previousPeriod->year)
                         ->count();
        
        return $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : 0;
    }

    /**
     * 🔍 Filter AJAX untuk Charts
     */
    public function filter(Request $request)
    {
        $charts = $this->getChartsData($request);
        return response()->json($charts);
    }

    /**
     * 📄 Export Laporan
     */
    public function export(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();

        $data = [
            'periode' => "{$startDate->format('d/m/Y')} - {$endDate->format('d/m/Y')}",
            'stats' => $this->getDashboardStats($request),
        ];

        return response()->json(['message' => 'Export ready', 'data' => $data]);
    }

    /**
     * Halaman Web Laporan Transaksi Masuk Aset Tetap
     */
    public function laporanTransaksiMasuk(Request $request)
    {
        $report = $this->buildTransaksiMasukReportData($request);
        $baseQuery = $report['query'];

        $stats = [
            'total_transaksi' => (clone $baseQuery)->count(),
            'total_unit' => (int) (clone $baseQuery)->sum('jumlah'),
            'total_nilai' => (float) (clone $baseQuery)->sum('nilai_perolehan'),
            'kondisi_baik' => (clone $baseQuery)->where('kondisi', 'baik')->count(),
            'kondisi_rusak' => (clone $baseQuery)->whereIn('kondisi', ['rusak_ringan', 'rusak_berat'])->count(),
        ];

        $laporanTransaksiMasuk = $baseQuery->paginate(15)->withQueryString();

        $kategoriOptions = TransaksiMasukAssetTetap::query()
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        $kondisiOptions = [
            'baik' => 'Baik',
            'rusak_ringan' => 'Rusak Ringan',
            'rusak_berat' => 'Rusak Berat',
        ];

        $filters = $report['filters'];
        $periodeLabel = $report['periode_label'];
        $dasarTanggalLabel = $report['dasar_tanggal_label'];
        $hasFilters = collect($filters)
            ->except('dasar_tanggal')
            ->contains(fn ($val) => $val !== '');

        return view('adminasettetap.laporan_transaksimasuk', compact(
            'laporanTransaksiMasuk',
            'stats',
            'kategoriOptions',
            'kondisiOptions',
            'filters',
            'periodeLabel',
            'dasarTanggalLabel',
            'hasFilters'
        ));
    }

    /**
     * 📥 DOWNLOAD LAPORAN TRANSAKSI MASUK (Excel & PDF)
     */
    public function downloadTransaksiMasuk(Request $request)
    {
        $report = $this->buildTransaksiMasukReportData($request);
        $transaksi = (clone $report['query'])->get();
        $total = $transaksi->count();
        $totalUnit = (int) $transaksi->sum(fn ($item) => (int) ($item->jumlah ?? 1));
        $totalNilai = (float) $transaksi->sum(
            fn ($item) => (float) ($item->getRawOriginal('nilai_perolehan') ?? $item->nilai_perolehan ?? 0)
        );

        $format = strtolower((string) $request->input('format', 'pdf'));

        if ($format === 'excel') {
            return Excel::download(
                new LaporanTransaksiMasukAsetExport($transaksi),
                'Laporan_Transaksi_Masuk_Aset_Tetap_' . now()->format('Y-m-d') . '.xlsx'
            );
        }

        $data = [
            'title' => 'Laporan Transaksi Masuk Aset Tetap',
            'periode' => $report['periode_label'],
            'dasar_tanggal_label' => $report['dasar_tanggal_label'],
            'transaksi' => $transaksi,
            'total' => $total,
            'total_unit' => $totalUnit,
            'total_nilai' => $totalNilai,
            'generated_at' => now(),
        ];

        $pdf = Pdf::loadView('adminasettetap.laporan.exports.transaksi-masuk', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download('Laporan_Transaksi_Masuk_Aset_Tetap_' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * 📤 DOWNLOAD LAPORAN TRANSAKSI KELUAR (Excel & PDF)
     */
    public function downloadTransaksiKeluar(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();

        $data = [
            'title' => 'Laporan Transaksi Keluar Aset Tetap',
            'periode' => "{$startDate->format('d/m/Y')} s/d {$endDate->format('d/m/Y')}",
            'transaksi' => TransaksiKeluarAssetTetap::with('asetTetap')
                ->whereBetween('tanggal_input', [$startDate, $endDate])
                ->orderBy('tanggal_input', 'desc')
                ->get(),
            'total' => TransaksiKeluarAssetTetap::whereBetween('tanggal_input', [$startDate, $endDate])->count(),
            'generated_at' => now()
        ];

        $format = $request->format ?? 'pdf';

        if ($format === 'excel') {
            return Excel::download(new LaporanExport($data), 'laporan-transaksi-keluar-' . now()->format('Y-m-d') . '.xlsx');
        }

        $pdf = Pdf::loadView('adminasettetap.laporan.exports.transaksi-keluar', $data);
        return $pdf->download('Laporan-Transaksi-Keluar-' . now()->format('Y-m-d') . '.pdf');
    }

    
    public function downloadPeminjaman(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();

        $data = [
            'title' => 'Laporan Peminjaman',
            'periode' => "{$startDate->format('d/m/Y')} s/d {$endDate->format('d/m/Y')}",
            'peminjaman_barang' => PeminjamanBarang::whereBetween('created_at', [$startDate, $endDate])->get(),
            'peminjaman_kendaraan' => PeminjamanKendaraan::whereBetween('tanggal_peminjaman', [$startDate, $endDate])->get(),
            'stats' => [
                'total_barang' => PeminjamanBarang::whereBetween('created_at', [$startDate, $endDate])->count(),
                'total_kendaraan' => PeminjamanKendaraan::whereBetween('tanggal_peminjaman', [$startDate, $endDate])->count(),
                'aktif_barang' => PeminjamanBarang::where('status', '!=', 'dikembalikan')->count(),
                'aktif_kendaraan' => PeminjamanKendaraan::where('status', '!=', 'dikembalikan')->count(),
            ],
            'generated_at' => now()
        ];

        $format = $request->format ?? 'pdf';

        if ($format === 'excel') {
            return Excel::download(new LaporanExport($data), 'laporan-peminjaman-' . now()->format('Y-m-d') . '.xlsx');
        }

        $pdf = Pdf::loadView('adminasettetap.laporan.exports.peminjaman', $data);
        return $pdf->download('Laporan-Peminjaman-' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * 📊 DOWNLOAD DASHBOARD SUMMARY (PDF)
     */
    public function downloadDashboardSummary(Request $request)
    {
        $stats = $this->getDashboardStats($request);
        $summary = $this->getSummaryData();

        $data = [
            'title' => 'Dashboard Summary Aset Tetap',
            'stats' => $stats,
            'summary' => $summary,
            'periode' => now()->format('F Y'),
            'generated_at' => now()
        ];

        $pdf = Pdf::loadView('adminasettetap.laporan.exports.dashboard-summary', $data);
        return $pdf->download('Dashboard-Summary-' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * 🎯 SINGLE DOWNLOAD SEMUA LAPORAN (ZIP)
     */
    public function downloadAll(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date)->format('Y-m-d') : now()->format('Y-m-d');
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->format('Y-m-d') : now()->format('Y-m-d');

        // Generate semua PDF
        $files = [];
        
        $pdfFiles = [
            $this->generatePdf('transaksi-masuk', $startDate, $endDate),
            $this->generatePdf('transaksi-keluar', $startDate, $endDate),
            $this->generatePdf('peminjaman', $startDate, $endDate),
        ];

        foreach ($pdfFiles as $file) {
            if ($file) $files[] = $file;
        }

        // Buat ZIP
        $zipFile = 'laporan-lengkap-' . now()->format('Y-m-d-His') . '.zip';
        $zip = new \ZipArchive();
        
        if ($zip->open(storage_path("app/public/{$zipFile}"), \ZipArchive::CREATE) === TRUE) {
            foreach ($files as $file) {
                $zip->addFile(storage_path("app/public/{$file}"), basename($file));
            }
            $zip->close();
            
            // Hapus file sementara
            foreach ($files as $file) {
                unlink(storage_path("app/public/{$file}"));
            }
            
            return response()->download(storage_path("app/public/{$zipFile}"))->deleteFileAfterSend(true);
        }

        return back()->with('error', 'Gagal membuat file ZIP');
    }

    /**
     * Helper untuk generate PDF file
     */
    private function generatePdf($type, $startDate, $endDate)
    {
        $request = new Request(['start_date' => $startDate, 'end_date' => $endDate]);
        
        switch ($type) {
            case 'transaksi-masuk':
                $data = $this->prepareTransaksiMasukData($request);
                $pdf = Pdf::loadView('adminasettetap.laporan.exports.transaksi-masuk', $data);
                break;
            case 'transaksi-keluar':
                $data = $this->prepareTransaksiKeluarData($request);
                $pdf = Pdf::loadView('adminasettetap.laporan.exports.transaksi-keluar', $data);
                break;
            case 'peminjaman':
                $data = $this->preparePeminjamanData($request);
                $pdf = Pdf::loadView('adminasettetap.laporan.exports.peminjaman', $data);
                break;
            default:
                return null;
        }

        $filename = "laporan-{$type}-{$startDate}-to-{$endDate}.pdf";
        $filepath = storage_path("app/public/{$filename}");
        $pdf->save($filepath);
        return $filename;
    }

    // Helper methods untuk prepare data
    private function prepareTransaksiMasukData($request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();
        
        return [
            'title' => 'Laporan Transaksi Masuk Aset Tetap',
            'periode' => "{$startDate->format('d/m/Y')} s/d {$endDate->format('d/m/Y')}",
            'transaksi' => TransaksiMasukAssetTetap::whereBetween('tanggal_perolehan', [$startDate, $endDate])->get(),
            'total' => TransaksiMasukAssetTetap::whereBetween('tanggal_perolehan', [$startDate, $endDate])->count(),
        ];
    }

    /**
     * 🔄 DOWNLOAD LAPORAN PENGEMBALIAN (Barang & Kendaraan)
     */
    public function downloadPengembalian(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();

        $data = [
            'title' => 'Laporan Pengembalian Aset & Kendaraan',
            'periode' => "{$startDate->format('d/m/Y')} s/d {$endDate->format('d/m/Y')}",
            'pengembalian_barang' => PengembalianBarang::with(['peminjamanBarang', 'user'])
                ->whereBetween('tanggal_pengembalian_aktual', [$startDate, $endDate])->get(),
            'pengembalian_kendaraan' => PengembalianKendaraan::with(['peminjamanKendaraan', 'user'])
                ->whereBetween('tanggal_pengembalian_aktual', [$startDate, $endDate])->get(),
            'generated_at' => now()
        ];

        $format = $request->format ?? 'pdf';

        if ($format === 'excel') {
            return Excel::download(new LaporanExport($data, 'pengembalian'), 'laporan-pengembalian-' . now()->format('Y-m-d') . '.xlsx');
        }

        $pdf = Pdf::loadView('adminasettetap.laporan.exports.pengembalian', $data)->setPaper('a4', 'landscape');
        return $pdf->download('Laporan-Pengembalian-' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * 🔄 DOWNLOAD LAPORAN MUTASI BARANG
     */
    public function downloadMutasi(Request $request)
    {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();

        $data = [
            'title' => 'Laporan Mutasi Barang Aset Tetap',
            'periode' => "{$startDate->format('d/m/Y')} s/d {$endDate->format('d/m/Y')}",
            'mutasi' => \App\Models\MutasiBarang::with('barang')
                ->whereBetween('tanggal_mutasi', [$startDate, $endDate])
                ->orderBy('tanggal_mutasi', 'desc')
                ->get(),
            'total' => \App\Models\MutasiBarang::whereBetween('tanggal_mutasi', [$startDate, $endDate])->count(),
            'generated_at' => now()
        ];

        $format = $request->format ?? 'pdf';

        if ($format === 'excel') {
            return Excel::download(new LaporanExport($data, 'mutasi'), 'laporan-mutasi-' . now()->format('Y-m-d') . '.xlsx');
        }

        $pdf = Pdf::loadView('adminasettetap.laporan.exports.mutasi', $data)->setPaper('a4', 'landscape');
        return $pdf->download('Laporan-Mutasi-' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Format string YYYY-MM menjadi label bulan berbahasa Indonesia.
     */
    private function formatIndonesianMonthLabel(string $ym): string
    {
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        [$year, $month] = explode('-', $ym);

        return ($namaBulan[(int) $month] ?? $month) . ' ' . $year;
    }

    /**
     * Hasilkan daftar bulan inklusif dari $startYm s.d. $endYm (maksimal $maxMonths).
     */
    private function generateMonthSequence(string $startYm, string $endYm, int $maxMonths = 36): array
    {
        $months = [];
        $cursor = Carbon::createFromFormat('Y-m', $startYm)->startOfMonth();
        $limit = Carbon::createFromFormat('Y-m', $endYm)->startOfMonth();

        while ($cursor <= $limit && count($months) < $maxMonths) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonthNoOverflow();
        }

        return $months;
    }

    /**
     * Konversi nilai tanggal model/transaksi ke format bulan YYYY-MM.
     */
    private function extractMonthKey($dateValue): ?string
    {
        if (empty($dateValue)) {
            return null;
        }
        try {
            return $dateValue instanceof \Carbon\CarbonInterface
                ? $dateValue->format('Y-m')
                : Carbon::parse($dateValue)->format('Y-m');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Parse filter rentang bulan (bulan_mulai/bulan_selesai) atau fallback tanggal (start_date/end_date) untuk Data Aset Tetap.
     */
    private function parseAsetPeriodFilter(Request $request): array
    {
        $parseMonth = function (?string $value): ?string {
            if (!is_string($value)) {
                return null;
            }
            $value = trim($value);
            if ($value === '' || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
                return null;
            }
            try {
                return Carbon::createFromFormat('Y-m', $value)->format('Y-m');
            } catch (\Throwable $e) {
                return null;
            }
        };

        $parseDate = function (?string $value): ?string {
            if (!is_string($value)) {
                return null;
            }
            $value = trim($value);
            if ($value === '') {
                return null;
            }
            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        };

        $bulanMulai = $parseMonth($request->input('bulan_mulai'));
        $bulanSelesai = $parseMonth($request->input('bulan_selesai'));

        if ($bulanMulai || $bulanSelesai) {
            if ($bulanMulai && $bulanSelesai && $bulanMulai > $bulanSelesai) {
                [$bulanMulai, $bulanSelesai] = [$bulanSelesai, $bulanMulai];
            }

            $startDate = $bulanMulai ? Carbon::createFromFormat('Y-m', $bulanMulai)->startOfMonth()->format('Y-m-d') : null;
            $endDate = $bulanSelesai ? Carbon::createFromFormat('Y-m', $bulanSelesai)->endOfMonth()->format('Y-m-d') : null;

            if ($bulanMulai && $bulanSelesai) {
                $periodeLabel = $bulanMulai === $bulanSelesai
                    ? $this->formatIndonesianMonthLabel($bulanMulai)
                    : $this->formatIndonesianMonthLabel($bulanMulai) . ' s.d. ' . $this->formatIndonesianMonthLabel($bulanSelesai);
                $filenameSuffix = $bulanMulai === $bulanSelesai
                    ? $bulanMulai
                    : $bulanMulai . '_sd_' . $bulanSelesai;
            } elseif ($bulanMulai) {
                $periodeLabel = 'Mulai ' . $this->formatIndonesianMonthLabel($bulanMulai);
                $filenameSuffix = 'mulai_' . $bulanMulai;
            } else {
                $periodeLabel = 'Sampai ' . $this->formatIndonesianMonthLabel($bulanSelesai);
                $filenameSuffix = 'sampai_' . $bulanSelesai;
            }

            return [
                'bulanMulai'      => $bulanMulai,
                'bulanSelesai'    => $bulanSelesai,
                'startDate'       => $startDate,
                'endDate'         => $endDate,
                'hasPeriodFilter' => true,
                'periodeLabel'    => $periodeLabel,
                'filenameSuffix'  => $filenameSuffix,
            ];
        }

        $startDate = $parseDate($request->input('start_date'));
        $endDate = $parseDate($request->input('end_date'));

        if ($startDate || $endDate) {
            if ($startDate && $endDate && $startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }

            if ($startDate && $endDate) {
                $periodeLabel = Carbon::parse($startDate)->format('d/m/Y') . ' s.d. ' . Carbon::parse($endDate)->format('d/m/Y');
                $filenameSuffix = Carbon::parse($startDate)->format('d-m-Y') . '_sd_' . Carbon::parse($endDate)->format('d-m-Y');
            } elseif ($startDate) {
                $periodeLabel = 'Mulai ' . Carbon::parse($startDate)->format('d/m/Y');
                $filenameSuffix = 'mulai_' . Carbon::parse($startDate)->format('d-m-Y');
            } else {
                $periodeLabel = 'Sampai ' . Carbon::parse($endDate)->format('d/m/Y');
                $filenameSuffix = 'sampai_' . Carbon::parse($endDate)->format('d-m-Y');
            }

            return [
                'bulanMulai'      => null,
                'bulanSelesai'    => null,
                'startDate'       => $startDate,
                'endDate'         => $endDate,
                'hasPeriodFilter' => true,
                'periodeLabel'    => $periodeLabel,
                'filenameSuffix'  => $filenameSuffix,
            ];
        }

        return [
            'bulanMulai'      => null,
            'bulanSelesai'    => null,
            'startDate'       => null,
            'endDate'         => null,
            'hasPeriodFilter' => false,
            'periodeLabel'    => 'Semua Periode',
            'filenameSuffix'  => now()->format('d-m-Y_His'),
        ];
    }

    /**
     * Bangun rekap terpisah per bulan, statistik periode, dan rekap kategori Laporan Data Aset Tetap (web, PDF & Excel).
     */
    private function buildLaporanDataAsetTetapData(Request $request): array
    {
        $period = $this->parseAsetPeriodFilter($request);
        $bulanMulai = $period['bulanMulai'];
        $bulanSelesai = $period['bulanSelesai'];
        $startDate = $period['startDate'];
        $endDate = $period['endDate'];
        $hasPeriodFilter = $period['hasPeriodFilter'];

        $query = AssetTetap::query();
        $hasAttributeFilter = $request->filled('search')
            || $request->filled('kategori')
            || $request->filled('kondisi')
            || $request->filled('status');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('kode_barang', 'like', '%' . $search . '%')
                    ->orWhere('nup', 'like', '%' . $search . '%')
                    ->orWhere('merek', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhere('lokasi', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->input('kategori'));
        }

        if ($request->filled('kondisi')) {
            $kondisi = trim((string) $request->input('kondisi'));
            $query->where(function ($sub) use ($kondisi) {
                $sub->where('kondisi', $kondisi)
                    ->orWhere('kondisi', strtolower($kondisi))
                    ->orWhere('kondisi', ucwords(strtolower($kondisi)));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($hasPeriodFilter) {
            $applyBounds = function ($q, string $col) use ($startDate, $endDate) {
                if ($startDate) {
                    $q->whereDate($col, '>=', $startDate);
                }
                if ($endDate) {
                    $q->whereDate($col, '<=', $endDate);
                }
            };

            $query->where(function ($q) use ($applyBounds) {
                $q->where(function ($sub) use ($applyBounds) {
                    $sub->whereNotNull('tanggal_perolehan');
                    $applyBounds($sub, 'tanggal_perolehan');
                })->orWhere(function ($sub) use ($applyBounds) {
                    $sub->whereNull('tanggal_perolehan')->whereNotNull('tanggal_input');
                    $applyBounds($sub, 'tanggal_input');
                })->orWhere(function ($sub) use ($applyBounds) {
                    $sub->whereNull('tanggal_perolehan')->whereNull('tanggal_input');
                    $applyBounds($sub, 'created_at');
                });
            });
        }

        $stats = [
            'total_aset'   => (clone $query)->count(),
            'total_unit'   => (int) ((clone $query)->sum(DB::raw('COALESCE(jumlah, 1)')) ?? 0),
            'total_nilai'  => (float) ((clone $query)->sum('nilai_perolehan') ?? 0),
            'baik'         => (clone $query)->whereRaw("LOWER(COALESCE(kondisi, '')) = 'baik'")->count(),
            'rusak_ringan' => (clone $query)->whereRaw("LOWER(COALESCE(kondisi, '')) = 'rusak ringan'")->count(),
            'rusak_berat'  => (clone $query)->whereRaw("LOWER(COALESCE(kondisi, '')) = 'rusak berat'")->count(),
        ];

        $kategoriSummary = (clone $query)
            ->selectRaw("COALESCE(NULLIF(TRIM(kategori), ''), 'Tanpa Kategori') as kategori_label")
            ->selectRaw('COUNT(*) as total_item')
            ->selectRaw('SUM(COALESCE(jumlah, 1)) as total_unit')
            ->selectRaw('SUM(COALESCE(nilai_perolehan, 0)) as total_nilai')
            ->selectRaw("SUM(CASE WHEN LOWER(COALESCE(kondisi, '')) = 'baik' THEN 1 ELSE 0 END) as baik")
            ->selectRaw("SUM(CASE WHEN LOWER(COALESCE(kondisi, '')) = 'rusak ringan' THEN 1 ELSE 0 END) as rusak_ringan")
            ->selectRaw("SUM(CASE WHEN LOWER(COALESCE(kondisi, '')) = 'rusak berat' THEN 1 ELSE 0 END) as rusak_berat")
            ->groupBy('kategori_label')
            ->orderByDesc('total_nilai')
            ->get();

        $kategoriOptions = AssetTetap::whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->select('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        $allAssets = (clone $query)
            ->orderBy('tanggal_perolehan')
            ->orderBy('kategori')
            ->orderBy('nama_barang')
            ->orderBy('id')
            ->get();

        $assetIdSet = [];
        $assetsByMonth = [];
        foreach ($allAssets as $item) {
            $assetIdSet[$item->id] = true;
            $ym = $this->extractMonthKey($item->tanggal_perolehan ?? $item->tanggal_input ?? $item->created_at)
                ?? now()->format('Y-m');
            $assetsByMonth[$ym][] = $item;
        }

        $keluarByMonth = [];
        foreach (TransaksiKeluarAssetTetap::select('aset_tetap_id', 'tanggal_input')->get() as $row) {
            if ($hasAttributeFilter && !isset($assetIdSet[$row->aset_tetap_id])) {
                continue;
            }
            $ym = $this->extractMonthKey($row->tanggal_input);
            if ($ym) {
                $keluarByMonth[$ym] = ($keluarByMonth[$ym] ?? 0) + 1;
            }
        }

        $mutasiByMonth = [];
        foreach (MutasiBarang::select('aset_tetap_id', 'tanggal_mutasi')->get() as $row) {
            if ($hasAttributeFilter && !isset($assetIdSet[$row->aset_tetap_id])) {
                continue;
            }
            $ym = $this->extractMonthKey($row->tanggal_mutasi);
            if ($ym) {
                $mutasiByMonth[$ym] = ($mutasiByMonth[$ym] ?? 0) + 1;
            }
        }

        $availableMonths = array_keys($assetsByMonth);
        sort($availableMonths);

        if ($bulanMulai && $bulanSelesai) {
            $months = $this->generateMonthSequence($bulanMulai, $bulanSelesai);
        } elseif ($bulanMulai) {
            $endBound = !empty($availableMonths) ? max($bulanMulai, end($availableMonths)) : $bulanMulai;
            $months = $this->generateMonthSequence($bulanMulai, $endBound);
        } elseif ($bulanSelesai) {
            $filteredMonths = array_values(array_filter($availableMonths, fn ($ym) => $ym <= $bulanSelesai));
            $months = !empty($filteredMonths) ? $filteredMonths : [$bulanSelesai];
            if (count($months) > 36) {
                $months = array_slice($months, -36);
            }
        } else {
            $months = !empty($availableMonths) ? $availableMonths : [now()->format('Y-m')];
            if (count($months) > 36) {
                $months = array_slice($months, -36);
            }
        }

        $monthlyRecaps = [];
        foreach ($months as $ym) {
            $monthItems = collect($assetsByMonth[$ym] ?? []);
            $monthlyRecaps[] = [
                'bulan'        => $ym,
                'label'        => $this->formatIndonesianMonthLabel($ym),
                'items'        => $monthItems,
                'total_aset'   => $monthItems->count(),
                'total_unit'   => (int) $monthItems->sum(fn ($item) => (int) ($item->jumlah ?? 1)),
                'total_nilai'  => round((float) $monthItems->sum(fn ($item) => (float) ($item->getRawOriginal('nilai_perolehan') ?? $item->nilai_perolehan ?? 0)), 2),
                'baik'         => $monthItems->filter(fn ($item) => strtolower((string) ($item->kondisi ?? '')) === 'baik')->count(),
                'rusak_ringan' => $monthItems->filter(fn ($item) => strtolower((string) ($item->kondisi ?? '')) === 'rusak ringan')->count(),
                'rusak_berat'  => $monthItems->filter(fn ($item) => strtolower((string) ($item->kondisi ?? '')) === 'rusak berat')->count(),
                'keluar_bulan' => (int) ($keluarByMonth[$ym] ?? 0),
                'mutasi_bulan' => (int) ($mutasiByMonth[$ym] ?? 0),
            ];
        }

        $stats['total_bulan'] = count($monthlyRecaps);

        return array_merge($period, [
            'query'           => $query,
            'monthlyRecaps'   => $monthlyRecaps,
            'stats'           => $stats,
            'kategoriSummary' => $kategoriSummary,
            'kategoriOptions' => $kategoriOptions,
        ]);
    }

    /**
     * Halaman Laporan Data Aset Tetap (Rekap Terpisah Per Bulan)
     */
    public function laporanDataAsetTetap(Request $request)
    {
        $data = $this->buildLaporanDataAsetTetapData($request);
        $webMonthLimit = 100;

        $monthlyRecaps = array_map(function (array $recap) use ($webMonthLimit) {
            $recap['web_truncated'] = $recap['items']->count() > $webMonthLimit;
            $recap['web_items'] = $recap['items']->take($webMonthLimit);
            return $recap;
        }, $data['monthlyRecaps']);

        $stats = $data['stats'];
        $kategoriSummary = $data['kategoriSummary'];
        $kategoriOptions = $data['kategoriOptions'];
        $bulanMulai = $data['bulanMulai'];
        $bulanSelesai = $data['bulanSelesai'];
        $startDate = $data['startDate'];
        $endDate = $data['endDate'];
        $hasPeriodFilter = $data['hasPeriodFilter'];
        $periodeLabel = $data['periodeLabel'];

        return view('adminasettetap.laporan.data_aset_tetap', compact(
            'monthlyRecaps',
            'webMonthLimit',
            'stats',
            'kategoriSummary',
            'kategoriOptions',
            'bulanMulai',
            'bulanSelesai',
            'startDate',
            'endDate',
            'hasPeriodFilter',
            'periodeLabel'
        ));
    }

    /**
     * Download Laporan Data Aset Tetap PDF (Rekap Terpisah Per Bulan)
     */
    public function downloadLaporanAsetTetapPdf(Request $request)
    {
        ini_set('max_execution_time', 300);
        ini_set('memory_limit', '512M');

        $data = $this->buildLaporanDataAsetTetapData($request);
        $pdfDetailLimit = 1000;
        $remainingBudget = $pdfDetailLimit;
        $isTruncated = false;

        $monthlyRecaps = array_map(function (array $recap) use (&$remainingBudget, &$isTruncated) {
            $totalInMonth = $recap['items']->count();
            if ($remainingBudget <= 0) {
                $recap['pdf_items'] = collect();
                if ($totalInMonth > 0) {
                    $isTruncated = true;
                }
            } elseif ($totalInMonth > $remainingBudget) {
                $recap['pdf_items'] = $recap['items']->take($remainingBudget);
                $remainingBudget = 0;
                $isTruncated = true;
            } else {
                $recap['pdf_items'] = $recap['items'];
                $remainingBudget -= $totalInMonth;
            }
            return $recap;
        }, $data['monthlyRecaps']);

        $stats = $data['stats'];
        $kategoriSummary = $data['kategoriSummary'];
        $periodeLabel = $data['periodeLabel'];

        $pdf = Pdf::loadView('adminasettetap.laporan.exports.data-aset-tetap', compact(
            'monthlyRecaps',
            'stats',
            'kategoriSummary',
            'periodeLabel',
            'pdfDetailLimit',
            'isTruncated'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('Laporan_Data_Aset_Tetap_' . $data['filenameSuffix'] . '.pdf');
    }

    /**
     * Download Laporan Data Aset Tetap Excel (Multi-Sheet Per Bulan)
     */
    public function downloadLaporanAsetTetapExcel(Request $request)
    {
        $data = $this->buildLaporanDataAsetTetapData($request);
        $filename = 'Laporan_Data_Aset_Tetap_' . $data['filenameSuffix'] . '.xlsx';

        return Excel::download(new LaporanDataAsetTetapExport($data['monthlyRecaps']), $filename);
    }

    /**
     * Bangun query Data BMN Keseluruhan tanpa filter periode/rekap bulanan.
     */
    private function buildDataBmnKeseluruhanQuery(Request $request): array
    {
        $query = AssetTetap::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('kode_barang', 'like', '%' . $search . '%')
                    ->orWhere('nup', 'like', '%' . $search . '%')
                    ->orWhere('merek', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhere('lokasi', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('jenis')) {
            $jenis = strtolower(trim((string) $request->input('jenis')));
            if ($jenis === 'kendaraan') {
                $query->onlyKendaraan();
            } elseif (in_array($jenis, ['aset', 'non_kendaraan'], true)) {
                $query->excludeKendaraan();
            }
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->input('kategori'));
        }

        if ($request->filled('kondisi')) {
            $kondisi = trim((string) $request->input('kondisi'));
            $query->where(function ($sub) use ($kondisi) {
                $sub->where('kondisi', $kondisi)
                    ->orWhere('kondisi', strtolower($kondisi))
                    ->orWhere('kondisi', ucwords(strtolower($kondisi)));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $stats = [
            'total_aset'   => (clone $query)->count(),
            'total_unit'   => (int) ((clone $query)->sum(DB::raw('COALESCE(jumlah, 1)')) ?? 0),
            'total_nilai'  => (float) ((clone $query)->sum('nilai_perolehan') ?? 0),
            'baik'         => (clone $query)->whereRaw("LOWER(COALESCE(kondisi, '')) = 'baik'")->count(),
            'rusak_ringan' => (clone $query)->whereRaw("LOWER(COALESCE(kondisi, '')) = 'rusak ringan'")->count(),
            'rusak_berat'  => (clone $query)->whereRaw("LOWER(COALESCE(kondisi, '')) = 'rusak berat'")->count(),
        ];

        $kategoriSummary = (clone $query)
            ->selectRaw("COALESCE(NULLIF(TRIM(kategori), ''), 'Tanpa Kategori') as kategori_label")
            ->selectRaw('COUNT(*) as total_item')
            ->selectRaw('SUM(COALESCE(jumlah, 1)) as total_unit')
            ->selectRaw('SUM(COALESCE(nilai_perolehan, 0)) as total_nilai')
            ->selectRaw("SUM(CASE WHEN LOWER(COALESCE(kondisi, '')) = 'baik' THEN 1 ELSE 0 END) as baik")
            ->selectRaw("SUM(CASE WHEN LOWER(COALESCE(kondisi, '')) = 'rusak ringan' THEN 1 ELSE 0 END) as rusak_ringan")
            ->selectRaw("SUM(CASE WHEN LOWER(COALESCE(kondisi, '')) = 'rusak berat' THEN 1 ELSE 0 END) as rusak_berat")
            ->groupBy('kategori_label')
            ->orderByDesc('total_nilai')
            ->get();

        $kategoriOptions = AssetTetap::whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->select('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        $statusOptions = AssetTetap::whereNotNull('status')
            ->where('status', '!=', '')
            ->select('status')
            ->distinct()
            ->orderBy('status')
            ->pluck('status');

        if ($statusOptions->isEmpty()) {
            $statusOptions = collect(['Tersedia', 'Dipinjam', 'Rusak', 'Keluar']);
        }

        return compact('query', 'stats', 'kategoriSummary', 'kategoriOptions', 'statusOptions');
    }

    /**
     * Halaman Unduh Data BMN Keseluruhan (tanpa rekap per bulan/periode).
     */
    public function dataBmnKeseluruhan(Request $request)
    {
        $data = $this->buildDataBmnKeseluruhanQuery($request);
        $assets = (clone $data['query'])
            ->orderBy('kategori')
            ->orderBy('kode_barang')
            ->orderBy('nup')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return view('adminasettetap.laporan.data_bmn_keseluruhan', [
            'assets'          => $assets,
            'stats'           => $data['stats'],
            'kategoriSummary' => $data['kategoriSummary'],
            'kategoriOptions' => $data['kategoriOptions'],
            'statusOptions'   => $data['statusOptions'],
        ]);
    }

    /**
     * Download Data BMN Keseluruhan dalam format Excel 1-Sheet (tanpa rekap periode).
     */
    public function downloadDataBmnKeseluruhanExcel(Request $request)
    {
        ini_set('max_execution_time', 300);
        ini_set('memory_limit', '512M');

        $data = $this->buildDataBmnKeseluruhanQuery($request);
        $assets = (clone $data['query'])
            ->orderBy('kategori')
            ->orderBy('kode_barang')
            ->orderBy('nup')
            ->orderBy('id')
            ->get();

        $filename = 'Data_BMN_Keseluruhan_' . now()->format('Y-m-d') . '.xlsx';

        return Excel::download(new DataBmnKeseluruhanExport($assets), $filename);
    }

    /**
     * Tampilan Cetak / Simpan PDF Lengkap Data BMN Keseluruhan (mendukung ribuan baris tanpa batas DomPDF).
     */
    public function printDataBmnKeseluruhan(Request $request)
    {
        ini_set('max_execution_time', 300);
        ini_set('memory_limit', '512M');

        $data = $this->buildDataBmnKeseluruhanQuery($request);
        $assets = (clone $data['query'])
            ->orderBy('kategori')
            ->orderBy('kode_barang')
            ->orderBy('nup')
            ->orderBy('id')
            ->get();

        return view('adminasettetap.laporan.exports.data-bmn-keseluruhan', [
            'assets'          => $assets,
            'stats'           => $data['stats'],
            'kategoriSummary' => $data['kategoriSummary'],
            'isPrintMode'     => true,
            'isTruncated'     => false,
            'pdfLimit'        => null,
        ]);
    }

    private function buildTransaksiMasukReportData(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $kategori = trim((string) $request->input('kategori', ''));
        $kondisi = trim((string) $request->input('kondisi', ''));
        $dasarTanggal = $request->input('dasar_tanggal') === 'tanggal_perolehan'
            ? 'tanggal_perolehan'
            : 'tanggal_input';

        $mulaiRaw = trim((string) ($request->input('tanggal_mulai') ?: $request->input('start_date', '')));
        $selesaiRaw = trim((string) ($request->input('tanggal_selesai') ?: $request->input('end_date', '')));

        $startDate = null;
        $endDate = null;

        if ($mulaiRaw !== '') {
            try {
                $startDate = Carbon::parse($mulaiRaw)->startOfDay();
            } catch (\Throwable) {
                $mulaiRaw = '';
            }
        }

        if ($selesaiRaw !== '') {
            try {
                $endDate = Carbon::parse($selesaiRaw)->endOfDay();
            } catch (\Throwable) {
                $selesaiRaw = '';
            }
        }

        $query = TransaksiMasukAssetTetap::with('asetTetap');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode_barang', 'like', "%{$search}%")
                    ->orWhere('nup', 'like', "%{$search}%")
                    ->orWhere('nama_barang', 'like', "%{$search}%")
                    ->orWhere('merek', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }

        if ($kondisi !== '') {
            $query->where('kondisi', $kondisi);
        }

        if ($startDate !== null) {
            $startStr = $startDate->toDateString();
            if ($dasarTanggal === 'tanggal_perolehan') {
                $query->whereDate('tanggal_perolehan', '>=', $startStr);
            } else {
                $query->where(function ($q) use ($startStr) {
                    $q->whereDate('tanggal_input', '>=', $startStr)
                        ->orWhere(function ($q2) use ($startStr) {
                            $q2->whereNull('tanggal_input')
                                ->whereDate('created_at', '>=', $startStr);
                        });
                });
            }
        }

        if ($endDate !== null) {
            $endStr = $endDate->toDateString();
            if ($dasarTanggal === 'tanggal_perolehan') {
                $query->whereDate('tanggal_perolehan', '<=', $endStr);
            } else {
                $query->where(function ($q) use ($endStr) {
                    $q->whereDate('tanggal_input', '<=', $endStr)
                        ->orWhere(function ($q2) use ($endStr) {
                            $q2->whereNull('tanggal_input')
                                ->whereDate('created_at', '<=', $endStr);
                        });
                });
            }
        }

        $query->orderByRaw('COALESCE(tanggal_input, created_at) DESC')
            ->orderByDesc('id');

        if ($startDate !== null && $endDate !== null) {
            $periodeLabel = $startDate->format('d/m/Y') . ' s.d. ' . $endDate->format('d/m/Y');
        } elseif ($startDate !== null) {
            $periodeLabel = 'Mulai ' . $startDate->format('d/m/Y');
        } elseif ($endDate !== null) {
            $periodeLabel = 'Sampai ' . $endDate->format('d/m/Y');
        } else {
            $periodeLabel = 'Semua Periode';
        }

        return [
            'query' => $query,
            'periode_label' => $periodeLabel,
            'dasar_tanggal_label' => $dasarTanggal === 'tanggal_perolehan' ? 'Tanggal Perolehan' : 'Tanggal Input',
            'filters' => [
                'search' => $search,
                'kategori' => $kategori,
                'kondisi' => $kondisi,
                'dasar_tanggal' => $dasarTanggal,
                'tanggal_mulai' => $mulaiRaw,
                'tanggal_selesai' => $selesaiRaw,
            ],
        ];
    }

    private function prepareTransaksiKeluarData($request) { return []; }
    private function preparePeminjamanData($request) { return []; }
}