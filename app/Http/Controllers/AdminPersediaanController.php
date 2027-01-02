<?php

namespace App\Http\Controllers;

use App\Exports\KartuPersediaanExport;
use App\Exports\LaporanDataPersediaanExport;
use App\Exports\PersediaanTemplateExport;
use App\Imports\PersediaanImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\{
    User,
    Persediaan,
    PermintaanPersediaan,
    TransaksiKeluarPersediaan,
    TransaksiMasukPersediaan,
    BarangLainnya,
    BarangLainnyaUnit,
    PeminjamanBarangLainnya,
    PengembalianBarangLainnya,
};
use App\Services\BarangLainnyaUnitService;
use App\Services\CancelledArchiveService;
use App\Services\KartuPersediaanService;
use App\Services\PersediaanBatchService;
use Maatwebsite\Excel\Facades\Excel;

class AdminPersediaanController extends Controller
{
    public function dashboard()
    {
        PersediaanBatchService::syncAllUnbatched();

        $bulanIni = now()->month;
        $tahunIni = now()->year;

        // 1. Hitung Total & Nilai Persediaan
        $totalPersediaan = \App\Models\Persediaan::count();
        $totalNilaiPersediaan = \App\Models\Persediaan::sum('harga_total') ?? 0;

        // 2. Transaksi Bulan Ini
        $masukBulanIni = \App\Models\TransaksiMasukPersediaan::whereMonth('tanggal_input', $bulanIni)
            ->whereYear('tanggal_input', $tahunIni)->count();
        $keluarBulanIni = \App\Models\TransaksiKeluarPersediaan::whereMonth('tanggal_input', $bulanIni)
            ->whereYear('tanggal_input', $tahunIni)->count();

        // 3. Status Permintaan Persediaan
        $permintaanPending = \App\Models\PermintaanPersediaan::whereIn('status', ['pending', 'dalam_review'])->count();
        $permintaanDisetujui = \App\Models\PermintaanPersediaan::whereIn('status', ['disetujui', 'disetujui_kasubag'])->count();
        $permintaanDitolak = \App\Models\PermintaanPersediaan::whereIn('status', ['ditolak', 'ditolak_kasubag'])->count();
        $totalPermintaan = \App\Models\PermintaanPersediaan::count();

        // 4. Total Unit Stok Tersedia Data Persediaan
        $totalUnitPersediaan = (int) (\App\Models\Persediaan::where('kode_kategori', '!=', 'BLN')->sum('jumlah') ?? 0);

        // 5. Data Grafik: Tren Transaksi Keluar Bulanan (Tahun ini)
        $chartData = [];
        $maxChart = 1; // Mencegah division by zero
        for ($i = 1; $i <= 12; $i++) {
            $count = \App\Models\TransaksiKeluarPersediaan::whereMonth('tanggal_input', $i)
                ->whereYear('tanggal_input', $tahunIni)->count();
            $chartData[$i] = $count;
            if ($count > $maxChart) {
                $maxChart = $count;
            }
        }

        return view('adminpersediian.dashbord', compact(
            'totalPersediaan',
            'totalUnitPersediaan',
            'totalNilaiPersediaan',
            'masukBulanIni',
            'keluarBulanIni',
            'permintaanPending',
            'permintaanDisetujui',
            'permintaanDitolak',
            'totalPermintaan',
            'chartData',
            'maxChart',
            'tahunIni'
        ));
    }

    // 📋 DATA PERSEDIAAN (ATK & PERSEDIAAN UTAMA)
    public function dataPersediaan(Request $request)
    {
        PersediaanBatchService::syncAllUnbatched();

        // Hanya kecualikan kode_kategori BLN (jika ada), kategori BMN seperti "Alat/bahan Untuk Kegiatan Kantor Lainnya" TETAP MASUK
        $query = Persediaan::with('batches')->where('kode_kategori', '!=', 'BLN');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_barang', 'like', '%' . $request->search . '%')
                    ->orWhere('kode_unik_barang', 'like', '%' . $request->search . '%')
                    ->orWhere('kode_barang', 'like', '%' . $request->search . '%')
                    ->orWhere('kategori', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kode_kategori', $request->kategori);
        }

        $totals = [
            'total_jenis'  => (clone $query)->count(),
            'total_jumlah' => (int) ((clone $query)->sum('jumlah') ?? 0),
            'total_nilai'  => (float) ((clone $query)->sum('harga_total') ?? 0),
        ];

        $persediaan = $query->latest()->paginate(10)->withQueryString();
        $fifoEnabled = PersediaanBatchService::isFifoEnabled();

        return view('adminpersediian.data_persediaan', compact('persediaan', 'fifoEnabled', 'totals'));
    }

    /**
     * ⚡ MENU DEDIKASI BARANG LAINNYA (Terpisah mandiri dari Persediaan)
     */
    public function barangLainnya(Request $request)
    {
        $this->ensureBarangLainnyaTable();
        BarangLainnyaUnitService::syncAllUnindexed();

        $query = BarangLainnya::with(['units.peminjamanAktif.user']);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_barang', 'like', '%' . $request->search . '%')
                    ->orWhere('kode_barang', 'like', '%' . $request->search . '%')
                    ->orWhere('satuan', 'like', '%' . $request->search . '%');
            });
        }

        $barangLainnya = $query->latest()->paginate(10)->withQueryString();

        $peminjamanList = collect([]);
        $pendingPeminjamanCount = 0;
        $activePeminjamanCount = 0;
        $cancelledPeminjamanCount = 0;
        $pendingByUnitId = [];

        if (Schema::hasTable('peminjaman_barang_lainnya')) {
            $peminjamanQuery = PeminjamanBarangLainnya::with('user');

            if ($request->filled('peminjaman_status') && $request->peminjaman_status !== 'semua') {
                $statusFilter = $request->peminjaman_status === 'dipinjam' ? 'disetujui' : $request->peminjaman_status;
                $peminjamanQuery->where('status', $statusFilter);
            }

            if ($request->filled('peminjaman_search')) {
                $term = '%' . trim((string) $request->peminjaman_search) . '%';
                $peminjamanQuery->where(function ($q) use ($term) {
                    $q->where('nama_barang', 'like', $term)
                        ->orWhere('kode_barang', 'like', $term)
                        ->orWhere('kode_unit', 'like', $term)
                        ->orWhere('keperluan', 'like', $term)
                        ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', $term));
                });
            }

            // Prioritaskan pengajuan pending & sedang dipinjam aktif di bagian atas daftar
            $peminjamanList = $peminjamanQuery
                ->orderByRaw("CASE WHEN status IN ('pending', 'disetujui', 'proses_pengembalian') THEN 0 ELSE 1 END ASC")
                ->latest()
                ->paginate(10, ['*'], 'peminjaman_page')
                ->withQueryString();

            $pendingPeminjamanCount = PeminjamanBarangLainnya::where('status', 'pending')->count();
            $activePeminjamanCount = PeminjamanBarangLainnya::whereIn('status', ['disetujui', 'proses_pengembalian'])->count();
            $cancelledPeminjamanCount = PeminjamanBarangLainnya::whereIn('status', CancelledArchiveService::CANCELLED_STATUSES)->count();

            $pendingRequests = PeminjamanBarangLainnya::with('user')
                ->where('status', 'pending')
                ->get();

            foreach ($pendingRequests as $req) {
                if (is_array($req->unit_ids)) {
                    foreach ($req->unit_ids as $uid) {
                        $pendingByUnitId[(int) $uid][] = [
                            'peminjaman_id' => $req->id,
                            'nama'          => $req->user?->name ?? 'Pegawai',
                        ];
                    }
                }
            }
        }

        $unitsByBarangId = [];
        if (Schema::hasTable('barang_lainnya_units')) {
            $allUnits = BarangLainnyaUnit::with('peminjamanAktif.user')->get();

            foreach ($allUnits as $u) {
                $unitsByBarangId[$u->barang_lainnya_id][] = [
                    'id'                => $u->id,
                    'kode_unit'         => $u->kode_unit,
                    'status'            => $u->status,
                    'keterangan'        => $u->keterangan,
                    'peminjam_nama'     => $u->peminjamanAktif?->user?->name,
                    'peminjaman_id'     => $u->peminjamanAktif?->id,
                    'peminjaman_status' => $u->peminjamanAktif?->status,
                    'pending_list'      => $pendingByUnitId[$u->id] ?? [],
                ];
            }

            // Urutkan setiap daftar unit sesuai kode_unit secara alami (Natural Sort: 1, 2, 3 ... 9, 10 / A, B, C)
            foreach ($unitsByBarangId as $bId => $uList) {
                usort($unitsByBarangId[$bId], function ($a, $b) {
                    return strnatcasecmp((string) ($a['kode_unit'] ?? ''), (string) ($b['kode_unit'] ?? ''));
                });
            }
        }

        return view('adminpersediian.barang_lainnya', compact(
            'barangLainnya',
            'peminjamanList',
            'pendingPeminjamanCount',
            'activePeminjamanCount',
            'cancelledPeminjamanCount',
            'unitsByBarangId'
        ));
    }

    /**
     * Tambah Barang Khusus Menu Barang Lainnya
     */
    public function storeBarangLainnya(Request $request)
    {
        $this->ensureBarangLainnyaTable();

        $cleanHarga = $request->filled('harga_satuan') ? $this->cleanRupiah($request->harga_satuan) : 0;

        $validated = $request->validate([
            'nama_barang'   => 'required|string|max:200',
            'satuan'        => 'required|string|max:50',
            'jumlah'        => 'required|integer|min:1',
            'harga_satuan'  => 'nullable',
            'tanggal_masuk' => 'required|date',
            'kode_barang'   => 'nullable|string|max:50',
        ]);

        $kodeBarang = $validated['kode_barang'] ?? null;
        if (!$kodeBarang) {
            $lastItem = BarangLainnya::orderBy('id', 'desc')->first();
            $nextNum = $lastItem ? ($lastItem->id + 1) : 1;
            $kodeBarang = 'BLN-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
        }

        $item = BarangLainnya::create([
            'kode_barang'   => $kodeBarang,
            'nama_barang'   => strtoupper($validated['nama_barang']),
            'satuan'        => strtolower($validated['satuan']),
            'jumlah'        => $validated['jumlah'],
            'harga_satuan'  => $cleanHarga,
            'harga_total'   => $cleanHarga * $validated['jumlah'],
            'tanggal_masuk' => $validated['tanggal_masuk'],
        ]);

        BarangLainnyaUnitService::createInitialUnits($item, (int) $validated['jumlah']);

        return redirect()->route('adminpersediaan.barang-lainnya')
            ->with('success', "Barang '{$validated['nama_barang']}' beserta {$validated['jumlah']} kode unit otomatis (A, B, ...) berhasil ditambahkan!");
    }

    /**
     * ⚡ UPDATE BARANG LAINNYA
     */
    public function updateBarangLainnya(Request $request, $id)
    {
        $this->ensureBarangLainnyaTable();

        $cleanHarga = $request->filled('harga_satuan') ? (int) preg_replace('/[^\d]/', '', (string) $request->harga_satuan) : 0;

        $validated = $request->validate([
            'nama_barang'   => 'required|string|max:200',
            'satuan'        => 'required|string|max:50',
            'jumlah'        => 'required|integer|min:0',
            'harga_satuan'  => 'nullable',
            'tanggal_masuk' => 'required|date',
        ]);

        $item = BarangLainnya::findOrFail($id);
        $item->update([
            'nama_barang'   => strtoupper($validated['nama_barang']),
            'satuan'        => strtolower($validated['satuan']),
            'jumlah'        => $validated['jumlah'],
            'harga_satuan'  => $cleanHarga,
            'harga_total'   => $cleanHarga * $validated['jumlah'],
            'tanggal_masuk' => $validated['tanggal_masuk'],
        ]);

        BarangLainnyaUnitService::syncUnitsFromAdminEdit($item, (int) $validated['jumlah']);

        return redirect()->route('adminpersediaan.barang-lainnya')
            ->with('success', "Barang '{$validated['nama_barang']}' dan kode unitnya berhasil diperbarui!");
    }

    /**
     * ⚡ HAPUS BARANG LAINNYA
     */
    public function destroyBarangLainnya($id)
    {
        $this->ensureBarangLainnyaTable();

        $item = BarangLainnya::findOrFail($id);

        if (Schema::hasTable('barang_lainnya_units')) {
            $borrowedCount = BarangLainnyaUnit::where('barang_lainnya_id', $item->id)
                ->where('status', 'dipinjam')
                ->count();
            if ($borrowedCount > 0) {
                return redirect()->route('adminpersediaan.barang-lainnya')
                    ->with('error', "Barang '{$item->nama_barang}' tidak dapat dihapus karena masih ada {$borrowedCount} kode unit yang sedang dipinjam.");
            }
            BarangLainnyaUnit::where('barang_lainnya_id', $item->id)->delete();
        }

        $item->delete();

        return redirect()->route('adminpersediaan.barang-lainnya')
            ->with('success', 'Barang berhasil dihapus dari Barang Lainnya!');
    }

    /**
     * ⚡ TAMBAH 1 KODE UNIT MANUAL PADA BARANG LAINNYA
     */
    public function storeUnitBarangLainnya(Request $request, $id)
    {
        $this->ensureBarangLainnyaTable();

        $validated = $request->validate([
            'kode_unit'  => 'nullable|string|max:50',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $barang = BarangLainnya::findOrFail($id);

        try {
            $unit = BarangLainnyaUnitService::addSingleUnit(
                $barang,
                $validated['kode_unit'] ?? null,
                $validated['keterangan'] ?? null
            );
            return back()->with('success', "Kode Unit '{$unit->kode_unit}' berhasil ditambahkan ke '{$barang->nama_barang}'.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * ⚡ EDIT MANUAL KODE UNIT / STATUS UNIT BARANG LAINNYA
     */
    public function updateUnitBarangLainnya(Request $request, $unitId)
    {
        $this->ensureBarangLainnyaTable();

        $validated = $request->validate([
            'kode_unit'  => 'required|string|max:50',
            'status'     => 'nullable|in:tersedia,rusak,hilang',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $unit = BarangLainnyaUnit::findOrFail($unitId);

        try {
            $updated = BarangLainnyaUnitService::updateSingleUnit(
                $unit,
                $validated['kode_unit'],
                $validated['status'] ?? null,
                $validated['keterangan'] ?? null
            );
            return back()->with('success', "Kode Unit berhasil diperbarui menjadi '{$updated->kode_unit}'.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * ⚡ HAPUS 1 KODE UNIT BARANG LAINNYA
     */
    public function destroyUnitBarangLainnya($unitId)
    {
        $this->ensureBarangLainnyaTable();

        $unit = BarangLainnyaUnit::findOrFail($unitId);

        try {
            $kode = $unit->kode_unit;
            BarangLainnyaUnitService::deleteSingleUnit($unit);
            return back()->with('success', "Kode Unit '{$kode}' berhasil dihapus.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Kembalikan / bebaskan 1 unit yang sedang berstatus dipinjam langsung dari Daftar Unit Fisik
     */
    public function releaseUnitBarangLainnya($unitId)
    {
        $this->ensureBarangLainnyaTable();

        $unit = BarangLainnyaUnit::findOrFail($unitId);

        if ($unit->status !== 'dipinjam') {
            return back()->with('error', "Unit dengan kode '{$unit->kode_unit}' tidak sedang berstatus dipinjam.");
        }

        try {
            $kode = $unit->kode_unit;
            BarangLainnyaUnitService::releaseSingleBorrowedUnit($unit);
            return back()->with('success', "Kode Unit '{$kode}' berhasil dikembalikan ke stok tersedia.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membebaskan unit: ' . $e->getMessage());
        }
    }

    /**
     * ⚡ EDIT KODE UNIT PENGAJUAN PEMINJAMAN SEBELUM DISETUJUI (STATUS PENDING)
     */
    public function updatePeminjamanBarangLainnyaUnits(Request $request, $id)
    {
        $this->ensureBarangLainnyaTable();
        BarangLainnyaUnitService::syncAllUnindexed();

        $pinjam = PeminjamanBarangLainnya::findOrFail($id);

        if ($pinjam->status !== 'pending') {
            return back()->with('error', 'Kode unit pengajuan hanya dapat diedit sebelum disetujui (status masih Pending).');
        }

        $validated = $request->validate([
            'unit_ids'      => 'nullable|array',
            'unit_ids.*'    => 'integer',
            'unit_codes'    => 'nullable|array',
            'unit_codes.*'  => 'nullable|string|max:50',
            'new_kode_unit' => 'nullable|string|max:50',
            'catatan_admin' => 'nullable|string|max:500',
        ]);

        try {
            $updated = BarangLainnyaUnitService::updatePendingLoanUnits(
                $pinjam,
                (array) ($validated['unit_ids'] ?? []),
                $request->has('catatan_admin') ? ($validated['catatan_admin'] ?? null) : null,
                [],
                (array) ($validated['unit_codes'] ?? []),
                $validated['new_kode_unit'] ?? null
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $unitInfo = $updated->kode_unit ? " menjadi Kode Unit: {$updated->kode_unit}" : '';
        return redirect()->route('adminpersediaan.barang-lainnya', ['tab' => 'pinjam'])
            ->with('success', "Kode unit pengajuan '{$updated->nama_barang}' oleh {$updated->user?->name} berhasil diperbarui{$unitInfo}!");
    }

    /**
     * ⚡ SETUJUI PEMINJAMAN BARANG LAINNYA (OPSI 3: KONFIRMASI / PENYESUAIAN KODE UNIT OLEH ADMIN)
     */
    public function approvePeminjamanBarangLainnya(Request $request, $id)
    {
        $this->ensureBarangLainnyaTable();
        BarangLainnyaUnitService::syncAllUnindexed();

        $request->validate([
            'unit_ids'      => 'nullable|array',
            'unit_ids.*'    => 'integer',
            'unit_codes'    => 'nullable|array',
            'unit_codes.*'  => 'nullable|string|max:50',
            'new_kode_unit' => 'nullable|string|max:50',
            'catatan_admin' => 'nullable|string|max:500',
        ]);

        try {
            $pinjam = DB::transaction(function () use ($request, $id) {
                $locked = PeminjamanBarangLainnya::whereKey($id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'pending') {
                    throw new \RuntimeException('Status peminjaman sudah diproses sebelumnya (' . $locked->status . ').');
                }

                $requestedUnitIds = (array) $request->input('unit_ids', []);
                BarangLainnyaUnitService::assignUnitsOnApproval(
                    $locked,
                    $requestedUnitIds,
                    Auth::id(),
                    $request->input('catatan_admin'),
                    (array) $request->input('unit_codes', []),
                    $request->input('new_kode_unit')
                );

                return $locked->fresh(['user']);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $unitInfo = $pinjam->kode_unit ? " (Kode Unit: {$pinjam->kode_unit})" : '';
        return back()->with('success', "Peminjaman barang '{$pinjam->nama_barang}'{$unitInfo} oleh {$pinjam->user?->name} berhasil disetujui!");
    }

    /**
     * ⚡ TOLAK PEMINJAMAN BARANG LAINNYA
     */
    public function rejectPeminjamanBarangLainnya(Request $request, $id)
    {
        $this->ensureBarangLainnyaTable();

        $result = DB::transaction(function () use ($request, $id) {
            $pinjam = PeminjamanBarangLainnya::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($pinjam->status !== 'pending') {
                return ['error' => 'Status peminjaman sudah diproses sebelumnya (' . $pinjam->status . ').'];
            }

            $pinjam->update([
                'status'        => 'ditolak',
                'catatan_admin' => $request->input('catatan_admin', 'Permintaan peminjaman ditolak oleh admin.'),
                'approved_by'   => Auth::id(),
            ]);

            return ['pinjam' => $pinjam];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', "Peminjaman barang '{$result['pinjam']->nama_barang}' berhasil ditolak.");
    }

    /**
     * ⚡ SELESAIKAN / TANDAI PENGEMBALIAN BARANG LAINNYA
     */
    public function returnPeminjamanBarangLainnya($id)
    {
        $this->ensureBarangLainnyaTable();
        BarangLainnyaUnitService::syncAllUnindexed();

        $result = DB::transaction(function () use ($id) {
            $pinjam = PeminjamanBarangLainnya::whereKey($id)->lockForUpdate()->firstOrFail();

            if (!in_array($pinjam->status, ['disetujui', 'proses_pengembalian'], true)) {
                return ['error' => 'Status peminjaman belum disetujui atau sudah selesai (' . $pinjam->status . ').'];
            }

            BarangLainnyaUnitService::releaseUnitsOnReturn($pinjam, 'lengkap');

            $pinjam->update([
                'status' => 'dikembalikan',
            ]);

            return ['pinjam' => $pinjam];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $pinjam = $result['pinjam'];
        $unitInfo = $pinjam->kode_unit ? " (Kode Unit: {$pinjam->kode_unit})" : '';
        return back()->with('success', "Barang '{$pinjam->nama_barang}'{$unitInfo} telah dikembalikan dan status unit diperbarui!");
    }

    /**
     * Hapus 1 peminjaman barang lainnya yang berstatus dibatalkan (SoftDelete: terbackup di Super Admin)
     */
    public function destroyCancelledBarangLainnya($id)
    {
        $this->ensureBarangLainnyaTable();
        $pinjam = PeminjamanBarangLainnya::findOrFail($id);

        try {
            CancelledArchiveService::deleteCancelledRecord($pinjam, Auth::id());
            return redirect()->route('adminpersediaan.barang-lainnya', ['tab' => 'pinjam'])
                ->with('success', "Data peminjaman '{$pinjam->nama_barang}' yang dibatalkan berhasil dihapus (cadangan tetap tersimpan di Super Admin).");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Hapus massal seluruh peminjaman barang lainnya yang dibatalkan (SoftDelete)
     */
    public function destroyAllCancelledBarangLainnya()
    {
        $this->ensureBarangLainnyaTable();
        $deleted = CancelledArchiveService::deleteAllCancelled('barang_lainnya', Auth::id());

        return redirect()->route('adminpersediaan.barang-lainnya', ['tab' => 'pinjam'])
            ->with('success', $deleted > 0
                ? "Berhasil menghapus {$deleted} permintaan barang lainnya yang dibatalkan (cadangan tetap tersimpan di Super Admin)."
                : 'Tidak ada data permintaan barang lainnya berstatus dibatalkan untuk dihapus.');
    }

    /**
     * ⚡ MANAJEMEN PENGEMBALIAN BARANG LAINNYA (ADMIN PERSEDIAAN)
     */
    public function pengembalianBarangLainnya(Request $request)
    {
        $this->ensureBarangLainnyaTable();
        BarangLainnyaUnitService::syncAllUnindexed();

        $query = PengembalianBarangLainnya::with([
            'peminjamanBarangLainnya',
            'user',
            'adminVerifier'
        ])
            ->when($request->kondisi, fn($q, $k) => $q->kondisi($k))
            ->when($request->status_verifikasi, fn($q, $s) => $q->where('status_verifikasi', $s))
            ->when($request->search, fn($q, $s) => $q->search($s))
            ->orderBy('tanggal_pengembalian_aktual', 'desc');

        $pengembalianList = $query->paginate(10)->withQueryString();

        return view('adminpersediian.pengembalian_barang_lainnya', compact('pengembalianList'));
    }

    public function verifikasiPengembalianBarangLainnya(Request $request, $id)
    {
        $this->ensureBarangLainnyaTable();
        BarangLainnyaUnitService::syncAllUnindexed();

        $request->validate([
            'status_verifikasi' => 'required|in:diterima,ditolak',
            'komentar_admin'    => 'nullable|string'
        ]);

        $error = DB::transaction(function () use ($request, $id) {
            $pengembalian = PengembalianBarangLainnya::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($pengembalian->status_verifikasi !== 'pending') {
                return 'Pengembalian barang lainnya ini sudah diverifikasi sebelumnya (' . $pengembalian->status_verifikasi . ').';
            }

            $pengembalian->update([
                'status_verifikasi'    => $request->status_verifikasi,
                'komentar_admin'       => $request->komentar_admin,
                'verified_by_admin_id' => Auth::id(),
                'verified_at'          => now()
            ]);

            if ($request->status_verifikasi === 'diterima') {
                $pinjam = $pengembalian->peminjamanBarangLainnya()->lockForUpdate()->first();
                if ($pinjam) {
                    $pinjam->update(['status' => 'dikembalikan']);
                    BarangLainnyaUnitService::releaseUnitsOnReturn(
                        $pinjam,
                        $pengembalian->status_pengembalian ?? 'lengkap'
                    );
                }
            } else {
                // Jika ditolak, kembalikan status ke disetujui agar pegawai bisa merevisi
                $pengembalian->peminjamanBarangLainnya()->lockForUpdate()->first()?->update(['status' => 'disetujui']);
            }

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Verifikasi pengembalian barang lainnya berhasil disimpan!');
    }

    public function showPengembalianBarangLainnyaJsonAdmin($id)
    {
        $this->ensureBarangLainnyaTable();

        $data = PengembalianBarangLainnya::with(['peminjamanBarangLainnya', 'user'])->find($id);
        return response()->json(['success' => true, 'data' => $data]);
    }

    public function cetakSuratPengembalianBarangLainnya(Request $request, $id)
    {
        $request->validate(['tanggal_surat' => 'nullable|date']);
        $tanggalSurat = $request->date('tanggal_surat');
        $pengembalian = PengembalianBarangLainnya::with(['peminjamanBarangLainnya', 'user', 'adminVerifier'])->findOrFail($id);

        if ($pengembalian->status_verifikasi !== 'diterima') {
            abort(403, 'Hanya pengembalian yang disetujui yang dapat dicetak.');
        }

        $pdf = PDF::loadView('surat.pengembalian_barang_lainnya', compact('pengembalian', 'tanggalSurat'))->setPaper('a4', 'portrait');

        $fileName = 'Surat_Pengembalian_' . ($pengembalian->peminjamanBarangLainnya->kode_barang ?? 'BLN') . '.pdf';
        return $pdf->stream($fileName);
    }

    /**
     * Pastikan tabel barang_lainnya dan peminjaman_barang_lainnya ada di database secara otomatis
     */
    private function ensureBarangLainnyaTable(): void
    {
        try {
            if (!Schema::hasTable('barang_lainnya')) {
                Schema::create('barang_lainnya', function (Blueprint $table) {
                    $table->id();
                    $table->string('kode_barang', 50)->nullable();
                    $table->string('nama_barang', 200);
                    $table->string('kategori', 100)->default('Barang Lainnya');
                    $table->string('satuan', 50)->default('buah');
                    $table->integer('jumlah')->default(0);
                    $table->decimal('harga_satuan', 15, 2)->default(0);
                    $table->decimal('harga_total', 15, 2)->default(0);
                    $table->date('tanggal_masuk')->nullable();
                    $table->text('keterangan')->nullable();
                    $table->timestamps();
                });
            }

            if (!Schema::hasTable('peminjaman_barang_lainnya')) {
                Schema::create('peminjaman_barang_lainnya', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id');
                    $table->unsignedBigInteger('barang_lainnya_id')->nullable();
                    $table->string('nama_barang', 200);
                    $table->string('kode_barang', 50)->nullable();
                    $table->integer('jumlah')->default(1);
                    $table->string('satuan', 50)->default('buah');
                    $table->date('tanggal_pinjam');
                    $table->date('tanggal_kembali')->nullable();
                    $table->text('keperluan')->nullable();
                    $table->string('status', 50)->default('pending');
                    $table->text('catatan_admin')->nullable();
                    $table->unsignedBigInteger('approved_by')->nullable();
                    $table->timestamps();

                    $table->index('user_id');
                    $table->index('barang_lainnya_id');
                    $table->index('status');
                });
            }

            if (!Schema::hasTable('pengembalian_barang_lainnya')) {
                Schema::create('pengembalian_barang_lainnya', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('peminjaman_barang_lainnya_id');
                    $table->unsignedBigInteger('user_id');
                    $table->unsignedBigInteger('verified_by_admin_id')->nullable();
                    $table->timestamp('verified_at')->nullable();
                    $table->text('komentar_admin')->nullable();
                    $table->datetime('tanggal_pengembalian_aktual');
                    $table->integer('jumlah_dikembalikan')->default(1);
                    $table->text('kondisi_barang');
                    $table->text('catatan')->nullable();
                    $table->string('foto_sebelum')->nullable();
                    $table->string('foto_sesudah')->nullable();
                    $table->enum('status_pengembalian', [
                        'lengkap',
                        'rusak_ringan',
                        'rusak_berat',
                        'hilang'
                    ])->default('lengkap');
                    $table->enum('status_verifikasi', [
                        'pending',
                        'diterima',
                        'ditolak',
                        'dibatalkan'
                    ])->default('pending');
                    $table->timestamps();

                    $table->index('peminjaman_barang_lainnya_id', 'idx_pbl_id');
                    $table->index('user_id', 'idx_pbl_user');
                    $table->index('status_verifikasi', 'idx_pbl_verif');
                    $table->index('status_pengembalian', 'idx_pbl_status');
                });
            }

            BarangLainnyaUnitService::ensureSchema();
        } catch (\Throwable $e) {
            Log::warning('ensureBarangLainnyaTable: ' . $e->getMessage());
        }
    }

    public function create()
    {
        return redirect()->route('adminpersediaan.data-persediaan');
    }

    public function store(Request $request)
    {
        // 1. Dukungan Multi-Item
        if ($request->has('items') && is_array($request->items)) {
            $items = $request->items;
            foreach ($items as $idx => $item) {
                $clean_harga = $this->cleanRupiah($item['harga_satuan'] ?? '0');
                $kodeKategori = trim($item['kode_kategori'] ?? '');
                $kodeBarang = trim($item['kode_barang'] ?? '');
                $items[$idx]['harga_satuan'] = $clean_harga;
                $items[$idx]['kode_unik_barang'] = $kodeKategori . '-' . $kodeBarang;
            }
            $request->merge(['items' => $items]);

            $request->validate([
                'items' => 'required|array|min:1',
                'items.*.kode_unik_barang' => 'required|string|max:100|regex:/^.+-[^-]+$/|unique:persediaan,kode_unik_barang',
                'items.*.kode_kategori' => 'required|string|max:20',
                'items.*.kategori' => 'required|string|max:100',
                'items.*.kode_barang' => 'required|string|max:50',
                'items.*.nama_barang' => 'required|string|max:200',
                'items.*.satuan' => 'required|string|max:50',
                'items.*.tanggal_masuk' => 'required|date',
                'items.*.harga_satuan' => 'required|numeric|min:0',
                'items.*.jumlah' => 'required|integer|min:1',
            ], [
                'items.*.kode_unik_barang.unique' => 'Ada kode barang (kode kategori - kode barang) yang sudah terdaftar dalam sistem.',
                'items.*.kode_unik_barang.regex' => 'Format kode unik tidak sesuai (harus: KodeKategori-KodeBarang).',
            ]);

            DB::transaction(function () use ($request) {
                foreach ($request->items as $row) {
                    $row['harga_total'] = $row['harga_satuan'] * $row['jumlah'];
                    $created = Persediaan::create($row);
                    PersediaanBatchService::recordInitialBatch($created, 'stok_awal', 'Stok Awal Persediaan');
                }
            });

            $count = count($request->items);
            return redirect()->route('adminpersediaan.data-persediaan')
                ->with('success', "Berhasil menambahkan {$count} data persediaan!");
        }

        // 2. Single-Item Fallback
        $this->pisahkanKodeUnikBarang($request);

        $request->merge([
            'harga_satuan' => $this->cleanRupiah($request->harga_satuan)
        ]);

        $validated = $request->validate([
            'kode_unik_barang' => 'required|string|max:100|regex:/^.+-[^-]+$/|unique:persediaan,kode_unik_barang',
            'kode_kategori' => 'required|string|max:20',
            'kategori' => 'required|string|max:100',
            'kode_barang' => 'required|string|max:50',
            'nama_barang' => 'required|string|max:200',
            'satuan' => 'required|string|max:50', // VALIDASI SATUAN
            'tanggal_masuk' => 'required|date',
            'harga_satuan' => 'required|numeric|min:0',
            'jumlah' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($validated) {
            $created = Persediaan::create($validated + [
                'harga_total' => $validated['harga_satuan'] * $validated['jumlah'],
            ]);
            PersediaanBatchService::recordInitialBatch($created, 'stok_awal', 'Stok Awal Persediaan');
        });

        return redirect()->route('adminpersediaan.data-persediaan')
            ->with('success', 'Data persediaan berhasil ditambahkan!');
    }

    public function show(Request $request, Persediaan $persediaan)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($persediaan);
        }

        return redirect()->route('adminpersediaan.data-persediaan', ['search' => $persediaan->kode_barang]);
    }

    public function edit(Persediaan $persediaan)
    {
        return redirect()->route('adminpersediaan.data-persediaan', ['search' => $persediaan->kode_barang]);
    }

    public function update(Request $request, Persediaan $persediaan)
    {
        $this->pisahkanKodeUnikBarang($request);

        $request->merge([
            'harga_satuan' => $this->cleanRupiah($request->harga_satuan)
        ]);

        $validated = $request->validate([
            'kode_unik_barang' => [
                'required', 'string', 'max:100', 'regex:/^.+-[^-]+$/',
                Rule::unique('persediaan', 'kode_unik_barang')->ignore($persediaan),
            ],
            'kode_kategori' => 'required|string|max:20',
            'kategori' => 'required|string|max:100',
            'kode_barang' => ['required', 'string', 'max:50'],
            'nama_barang' => 'required|string|max:200',
            'satuan' => 'required|string|max:50', // VALIDASI SATUAN
            'tanggal_masuk' => 'required|date',
            'harga_satuan' => 'required|numeric|min:0',
            'jumlah' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($persediaan, $validated) {
            $oldJumlah = (int) $persediaan->jumlah;
            $oldHarga = (float) ($persediaan->getRawOriginal('harga_satuan') ?? $persediaan->harga_satuan ?? 0);

            $persediaan->update($validated + [
                'harga_total' => $validated['harga_satuan'] * $validated['jumlah'],
            ]);

            PersediaanBatchService::syncManualEdit(
                $persediaan,
                $oldJumlah,
                $oldHarga,
                (int) $validated['jumlah'],
                (float) $validated['harga_satuan'],
                (string) $validated['tanggal_masuk'],
                'penyesuaian'
            );
        });

        return redirect()->route('adminpersediaan.data-persediaan')
            ->with('success', 'Data persediaan berhasil diupdate!');
    }

    public function destroy(Persediaan $persediaan)
    {
        $persediaan->delete();
        return back()->with('success', 'Data persediaan berhasil dihapus!');
    }

    /** Pecah kode unik pada tanda hubung pertama untuk menjaga kompatibilitas laporan lama. */
    private function pisahkanKodeUnikBarang(Request $request): void
    {
        $kodeUnik = trim((string) $request->input('kode_unik_barang'));

        if ($kodeUnik === '' && $request->filled('kode_kategori') && $request->filled('kode_barang')) {
            $kodeUnik = trim((string) $request->input('kode_kategori'))
                .'-'.trim((string) $request->input('kode_barang'));
        }

        $posisiPemisah = strpos($kodeUnik, '-');

        if ($posisiPemisah === false) {
            return;
        }

        $request->merge([
            'kode_unik_barang' => $kodeUnik,
            'kode_kategori' => trim(substr($kodeUnik, 0, $posisiPemisah)),
            'kode_barang' => trim(substr($kodeUnik, $posisiPemisah + 1)),
        ]);
    }

    /**
     * Membersihkan input mata uang rupiah, mendukung pemisah ribuan berupa titik maupun koma.
     */
    private function cleanRupiah($value): float
    {
        $val = trim((string) $value);
        if ($val === '') return 0.0;
        
        $val = preg_replace('/[^\d.,]/', '', $val);
        
        if (strpos($val, '.') !== false && strpos($val, ',') !== false) {
            if (strrpos($val, ',') > strrpos($val, '.')) {
                $val = str_replace('.', '', $val);
                $val = str_replace(',', '.', $val);
            } else {
                $val = str_replace(',', '', $val);
            }
        } elseif (strpos($val, ',') !== false) {
            if (preg_match('/,\d{3}$/', $val)) {
                $val = str_replace(',', '', $val);
            } else {
                $val = str_replace(',', '.', $val);
            }
        } elseif (strpos($val, '.') !== false) {
            if (substr_count($val, '.') > 1 || preg_match('/\.\d{3}$/', $val) || !preg_match('/\.\d{1,2}$/', $val)) {
                $val = str_replace('.', '', $val);
            }
        }

        return (float) $val;
    }

    // 📤 Transaksi Keluar
    //=========TRANSAKSI KELUAR PERSEDIAAN========//

    /** INDEX - Tampilkan daftar transaksi keluar */
    public function transaksiKeluar(Request $request)
    {
        $hasPermintaanIdCol = \Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'permintaan_persediaan_id');
        $relations = ['persediaan', 'user'];
        if ($hasPermintaanIdCol) {
            $relations[] = 'permintaanPersediaan.user';
            $relations[] = 'permintaanPersediaan.items';
        }
        $query = TransaksiKeluarPersediaan::with($relations);

        // Search
        if ($request->filled('search')) {
            $hasKeteranganCol = \Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'keterangan');
            $query->where(function ($q) use ($request, $hasKeteranganCol) {
                $q->where('kode_barang', 'like', '%' . $request->search . '%')
                    ->orWhere('nama_barang', 'like', '%' . $request->search . '%')
                    ->orWhere('kode_kategori', 'like', '%' . $request->search . '%')
                    ->orWhere('kategori', 'like', '%' . $request->search . '%');
                if ($hasKeteranganCol) {
                    $q->orWhere('keterangan', 'like', '%' . $request->search . '%');
                }
            });
        }

        // Filter tanggal
        if ($request->filled('tanggal_input')) {
            $query->whereDate('tanggal_input', $request->tanggal_input);
        }

        // Filter kode kategori
        if ($request->filled('kode_kategori')) {
            $query->where('kode_kategori', $request->kode_kategori);
        }

        $transaksi = $query->latest('tanggal_input')->paginate(10);

        PersediaanBatchService::syncAllUnbatched();
        $fifoEnabled = PersediaanBatchService::isFifoEnabled();

        // 🔥 AMBIL DATA MASTER PERSEDIAAN UNTUK DROPDOWN DI MODAL INDEX
        // Menggunakan getRawOriginal() agar harga_satuan murni berupa nominal numerik asli database (tanpa embel-embel string "Rp")
        $masterPersediaan = Persediaan::with('batches')->orderBy('nama_barang')->get()->map(function($item) use ($fifoEnabled) {
            $activeBatches = $item->batches
                ->where('jumlah_sisa', '>', 0)
                ->values()
                ->map(fn($b) => [
                    'id'            => $b->id,
                    'tanggal_masuk' => $b->tanggal_masuk ? $b->tanggal_masuk->format('d/m/Y') : '-',
                    'harga_satuan'  => (float) ($b->getRawOriginal('harga_satuan') ?? $b->harga_satuan ?? 0),
                    'jumlah_sisa'   => (int) $b->jumlah_sisa,
                ])->all();

            $stokItem = (int) $item->jumlah;
            $rawHargaSatuan = (float) ($item->getRawOriginal('harga_satuan') ?? $item->harga_satuan ?? 0);
            $rawHargaTotal = (float) ($item->getRawOriginal('harga_total') ?? $item->harga_total ?? ($rawHargaSatuan * $stokItem));
            $distinctPrices = $item->batches
                ->pluck('harga_satuan')
                ->map(fn($p) => (string) round((float) $p, 2))
                ->unique()
                ->count();

            $hargaRataCampuran = ($stokItem > 0 && $rawHargaTotal > 0)
                ? round($rawHargaTotal / $stokItem, 2)
                : $rawHargaSatuan;

            $hargaDefault = ($fifoEnabled && !empty($activeBatches))
                ? (float) $activeBatches[0]['harga_satuan']
                : $hargaRataCampuran;

            return [
                'id'               => $item->id,
                'kode_unik_barang' => $item->kode_unik_barang,
                'kode_barang'      => $item->kode_barang,
                'nama_barang'      => $item->nama_barang,
                'kode_kategori'    => $item->kode_kategori,
                'kategori'         => $item->kategori,
                'satuan'           => $item->satuan, // MAP DATA SATUAN KE FRONTEND
                'harga_satuan'     => $hargaDefault,
                'harga_total'      => $rawHargaTotal,
                'multi_harga'      => $distinctPrices > 1,
                'stok_tersedia'    => $stokItem,
                'batches'          => $fifoEnabled ? $activeBatches : [],
            ];
        });
        
        $keluarMetaMap = \App\Services\KartuPersediaanService::resolveKeluarDisplayMap($transaksi);

        return view('adminpersediian.transaksi_keluar', compact('transaksi', 'masterPersediaan', 'fifoEnabled', 'keluarMetaMap'));

    }

    /** CREATE - Tampilkan form tambah */
    public function createTransaksiKeluar()
    {
        return redirect()->route('adminpersediaan.transaksi-keluar');
    }

    /** STORE - Simpan transaksi keluar */
    public function storeTransaksiKeluar(Request $request)
    {
        $validated = $request->validate([
            'tanggal_input' => 'required|date',
            'persediaan_id' => 'nullable|integer|exists:persediaan,id',
            'kode_kategori' => 'nullable|string|max:20',
            'kode_barang' => 'nullable|string|max:50',
            'jumlah_keluar' => 'required|integer|min:1',
            'keterangan' => 'nullable|string|max:500',
        ]);

        \App\Services\KartuPersediaanService::ensureKeteranganColumn();

        $keterangan = isset($validated['keterangan']) ? trim((string) $validated['keterangan']) : null;
        $keterangan = $keterangan !== '' ? $keterangan : null;

        try {
            DB::transaction(function () use ($validated, $keterangan) {
                $persediaan = isset($validated['persediaan_id'])
                    ? Persediaan::lockForUpdate()->find($validated['persediaan_id'])
                    : Persediaan::where('kode_kategori', $validated['kode_kategori'] ?? '')
                        ->where('kode_barang', $validated['kode_barang'] ?? '')
                        ->lockForUpdate()->first();

                if (!$persediaan || $persediaan->jumlah < $validated['jumlah_keluar']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'jumlah_keluar' => 'Stok persediaan tidak mencukupi!',
                    ]);
                }

                $fifo = PersediaanBatchService::deductFifo($persediaan, (int) $validated['jumlah_keluar']);

                $trxKeluar = new TransaksiKeluarPersediaan([
                    'persediaan_id' => $persediaan->id,
                    'tanggal_input' => $validated['tanggal_input'],
                    'kode_kategori' => $persediaan->kode_kategori,
                    'kategori'      => $persediaan->kategori,
                    'kode_barang'   => $persediaan->kode_barang,
                    'nama_barang'   => $persediaan->nama_barang,
                    'satuan'        => $persediaan->satuan,
                    'jumlah_keluar' => $validated['jumlah_keluar'],
                    'harga'         => $fifo['harga_satuan'],
                    'total'         => $fifo['total_nilai'],
                    'batch_alokasi' => $fifo['alokasi'],
                    'user_id'       => auth()->id(),
                    'keterangan'    => $keterangan,
                ]);
                $trxKeluar->preserveExplicitTotal = true;
                $trxKeluar->save();
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('adminpersediaan.transaksi-keluar')
            ->with('success', 'Transaksi keluar berhasil disimpan dan stok telah dikurangi!');
    }

    // ========== DOWNLOAD TEMPLATE EXCEL PERSEDIAAN ==========
    public function downloadTemplate()
    {
        return Excel::download(new PersediaanTemplateExport, 'Template_Import_Persediaan.xlsx');
    }

    // ========== PROSES IMPORT EXCEL PERSEDIAAN ==========
    public function importPersediaan(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file_excel.required' => 'Silakan pilih file Excel terlebih dahulu.',
            'file_excel.mimes'    => 'Format file harus .xlsx, .xls, atau .csv.',
            'file_excel.max'      => 'Ukuran file maksimal 5MB.'
        ]);

        try {
            $import = new PersediaanImport();
            \App\Services\ActivityLogger::withoutLogging(function () use ($import, $request) {
                Excel::import($import, $request->file('file_excel'));
            });

            $total = $import->insertedCount + $import->updatedCount;
            if ($total === 0) {
                if (!empty($import->lastError)) {
                    return back()->with('error', 'Gagal menyimpan baris data ke database: ' . $import->lastError);
                } elseif ($import->rowsCount === 0) {
                    return back()->with('error', 'File Excel terbaca kosong (0 baris data). Pastikan data berada di Sheet pertama (Sheet 1) dan bukan di Sheet 2.');
                } else {
                    $keys = !empty($import->debugKeys) ? implode(', ', $import->debugKeys) : 'tidak ada';
                    return back()->with('error', "Terbaca {$import->rowsCount} baris di Excel, tetapi tidak ada nama barang yang valid. Kolom terbaca: [{$keys}].");
                }
            }

            $fileName = $request->file('file_excel')?->getClientOriginalName() ?? 'file-excel';
            \App\Services\ActivityLogger::record(
                'imported',
                'persediaan',
                "Import massal Persediaan: {$total} data ({$import->insertedCount} baru, {$import->updatedCount} diperbarui)",
                [
                    'subject_label' => $fileName,
                    'changes' => [
                        'meta' => [
                            'file' => $fileName,
                            'total_diproses' => $total,
                            'baru' => $import->insertedCount,
                            'diperbarui' => $import->updatedCount,
                            'dilewati' => $import->skippedCount,
                        ],
                    ],
                ]
            );

            $pesan = "Berhasil memproses {$total} data persediaan ({$import->insertedCount} baru ditambahkan, {$import->updatedCount} diperbarui)";
            if ($import->skippedCount > 0) {
                $pesan .= ", {$import->skippedCount} baris kosong/tidak valid dilewati";
            }
            $pesan .= "!";

            return redirect()->route('adminpersediaan.data-persediaan')->with('success', $pesan);
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            return back()->with('error', 'Gagal mengimpor file! Pastikan format tabel sesuai dengan template.');
        } catch (\Exception $e) {
            return back()->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }

    /** SHOW - Detail transaksi */
    public function showTransaksiKeluar(TransaksiKeluarPersediaan $transaksiKeluar)
    {
        $fifoEnabled = PersediaanBatchService::isFifoEnabled();

        return response()->json(array_merge($transaksiKeluar->toArray(), [
            'fifo_enabled'      => $fifoEnabled,
            'fifo_price_groups' => $fifoEnabled ? $transaksiKeluar->getFifoPriceGroups() : [],
        ]));
    }

    /** EDIT - Form edit */
    public function editTransaksiKeluar(TransaksiKeluarPersediaan $transaksiKeluar)
    {
        return redirect()->route('adminpersediaan.transaksi-keluar', ['search' => $transaksiKeluar->kode_barang]);
    }

    /** UPDATE - Update transaksi */    
    public function updateTransaksiKeluar(Request $request, 
    TransaksiKeluarPersediaan $transaksiKeluar)
    {
        $validated = $request->validate([
            'tanggal_input' => 'nullable|date',
            'persediaan_id' => 'nullable|integer|exists:persediaan,id',
            'kode_kategori' => 'nullable|string|max:20',
            'kode_barang' => 'nullable|string|max:50',
            'jumlah_keluar' => 'required|integer|min:1',
            'keterangan' => 'nullable|string|max:500',
        ]);

        \App\Services\KartuPersediaanService::ensureKeteranganColumn();

        $keteranganUpdate = $transaksiKeluar->keterangan;
        if (array_key_exists('keterangan', $validated)) {
            $trimmedKeterangan = trim((string) ($validated['keterangan'] ?? ''));
            $keteranganUpdate = $trimmedKeterangan !== '' ? $trimmedKeterangan : null;
        }

        try {
            DB::transaction(function () use ($validated, $transaksiKeluar, $keteranganUpdate) {
                $persediaanLama = $transaksiKeluar->persediaan_id
                    ? Persediaan::lockForUpdate()->find($transaksiKeluar->persediaan_id)
                    : Persediaan::where('kode_kategori', $transaksiKeluar->kode_kategori)
                        ->where('kode_barang', $transaksiKeluar->kode_barang)
                        ->lockForUpdate()->first();

                $persediaanBaru = isset($validated['persediaan_id'])
                    ? Persediaan::lockForUpdate()->find($validated['persediaan_id'])
                    : Persediaan::where('kode_kategori', $validated['kode_kategori'] ?? '')
                        ->where('kode_barang', $validated['kode_barang'] ?? '')
                        ->lockForUpdate()->first();

                if (!$persediaanBaru) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'persediaan_id' => 'Data persediaan tidak ditemukan.',
                    ]);
                }

                if ($persediaanLama) {
                    PersediaanBatchService::restoreFifo(
                        $persediaanLama,
                        (int) $transaksiKeluar->jumlah_keluar,
                        is_array($transaksiKeluar->batch_alokasi) ? $transaksiKeluar->batch_alokasi : null
                    );
                }

                $persediaanBaru = Persediaan::lockForUpdate()->findOrFail($persediaanBaru->id);
                if ($persediaanBaru->jumlah < $validated['jumlah_keluar']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'jumlah_keluar' => 'Stok persediaan tidak mencukupi!',
                    ]);
                }

                $fifo = PersediaanBatchService::deductFifo($persediaanBaru, (int) $validated['jumlah_keluar']);

                $transaksiKeluar->fill([
                    'persediaan_id' => $persediaanBaru->id,
                    'tanggal_input' => $validated['tanggal_input'] ?? $transaksiKeluar->tanggal_input,
                    'kode_kategori' => $persediaanBaru->kode_kategori,
                    'kategori'      => $persediaanBaru->kategori,
                    'kode_barang'   => $persediaanBaru->kode_barang,
                    'nama_barang'   => $persediaanBaru->nama_barang,
                    'satuan'        => $persediaanBaru->satuan,
                    'jumlah_keluar' => $validated['jumlah_keluar'],
                    'harga'         => $fifo['harga_satuan'],
                    'total'         => $fifo['total_nilai'],
                    'batch_alokasi' => $fifo['alokasi'],
                    'keterangan'    => $keteranganUpdate,
                ]);
                $transaksiKeluar->preserveExplicitTotal = true;
                $transaksiKeluar->save();
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('adminpersediaan.transaksi-keluar')
            ->with('success', 'Transaksi keluar dan stok berhasil diperbarui!');
    }

    /** DESTROY - Hapus transaksi keluar */
    public function destroyTransaksiKeluar(TransaksiKeluarPersediaan $transaksiKeluar)
    {
        DB::transaction(function () use ($transaksiKeluar) {
            $persediaan = $transaksiKeluar->persediaan_id
                ? Persediaan::lockForUpdate()->find($transaksiKeluar->persediaan_id)
                : Persediaan::where('kode_kategori', $transaksiKeluar->kode_kategori)
                    ->where('kode_barang', $transaksiKeluar->kode_barang)
                    ->lockForUpdate()->first();

            if ($persediaan) {
                PersediaanBatchService::restoreFifo(
                    $persediaan,
                    (int) $transaksiKeluar->jumlah_keluar,
                    is_array($transaksiKeluar->batch_alokasi) ? $transaksiKeluar->batch_alokasi : null
                );
            }

            $transaksiKeluar->delete();
        });

        return redirect()->route('adminpersediaan.transaksi-keluar')
            ->with('success', 'Transaksi keluar berhasil dihapus!');
    }

    // 📥 Transaksi Masuk Persediaan
    /** INDEX - Tampilkan daftar transaksi masuk */
    public function transaksiMasuk(Request $request)
    {
        $query = TransaksiMasukPersediaan::query();

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $isSqlite = DB::connection()->getDriverName() === 'sqlite';
            $concatSql = $isSqlite 
                ? "(kode_kategori || '-' || kode_barang) like ?"
                : "CONCAT(kode_kategori, '-', kode_barang) like ?";

            $query->where(function ($q) use ($search, $concatSql) {
                $q->where('kode_barang', 'like', '%' . $search . '%')
                    ->orWhere('nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('kode_kategori', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhereRaw($concatSql, ['%' . $search . '%']);
            });
        }

        // Filter tanggal
        if ($request->filled('tanggal_input')) {
            $query->whereDate('tanggal_input', $request->tanggal_input);
        }

        // Filter kategori
        if ($request->filled('kode_kategori')) {
            $query->where('kode_kategori', $request->kode_kategori);
        }

        $transaksi = $query->latest('tanggal_input')->paginate(10);
        $daftarPersediaan = Persediaan::orderBy('nama_barang')
            ->orderBy('kode_barang')
            ->get([
                'id',
                'kode_kategori',
                'kategori',
                'kode_barang',
                'kode_unik_barang',
                'nama_barang',
                'satuan',
                'harga_satuan',
                'jumlah',
            ]);

        return view('adminpersediian.transaksi_masuk', compact('transaksi', 'daftarPersediaan'));
    }

    /** CREATE - Tampilkan form tambah */
    public function createTransaksiMasuk()
    {
        return redirect()->route('adminpersediaan.transaksi-masuk');
    }

    public function storeTransaksiMasuk(Request $request)
    {
        // 1. Ambil input harga satuan mentah
        $raw_harga = $request->harga_satuan;

        // 2. Jika input mengandung koma desimal (seperti 75.000,00), buang bagian setelah koma
        if (strpos($raw_harga, ',') !== false) {
            $raw_harga = explode(',', $raw_harga)[0];
        }

        // 3. Bersihkan titik ribuan agar murni menjadi angka numerik (contoh: 75.000 menjadi 75000)
        $clean_harga = str_replace('.', '', $raw_harga);

        // 4. Masukkan kembali ke dalam request sebelum validasi dijalankan
        $request->merge([
            'harga_satuan' => $clean_harga
        ]);

        // 5. Validasi data transaksi
        $validated = $request->validate([
            'tanggal_input' => 'required|date',
            'kode_kategori' => 'required|string|max:20',
            'kategori'      => 'required|string|max:100',
            'kode_barang'   => 'required|string|max:50',
            'nama_barang'   => 'required|string|max:200',
            'satuan'        => 'required|string|max:50', // VALIDASI SATUAN
            'jumlah_masuk'  => 'required|integer|min:1',
            'harga_satuan'  => 'required|numeric|min:0',
            
        ]);

        // 6. Simpan transaksi (Pastikan field total dihitung murni secara otomatis)
        $validated['total'] = $validated['harga_satuan'] * $validated['jumlah_masuk'];
        $validated['user_id'] = auth()->id();

        // Riwayat transaksi dan stok master harus berhasil atau gagal bersama-sama.
        DB::transaction(function () use ($validated) {
            $trx = TransaksiMasukPersediaan::create($validated);
            PersediaanBatchService::recordTransaksiMasuk($trx);
        });

        return redirect()->route('adminpersediaan.transaksi-masuk')
            ->with('success', 'Transaksi masuk berhasil disimpan dan stok Data Persediaan telah ditambahkan!');
    }

    /** SHOW - Detail transaksi */
    public function showTransaksiMasuk(Request $request, TransaksiMasukPersediaan $transaksiMasuk)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($transaksiMasuk);
        }

        return redirect()->route('adminpersediaan.transaksi-masuk', ['search' => $transaksiMasuk->kode_barang]);
    }

    /** EDIT - Form edit */
    public function editTransaksiMasuk(TransaksiMasukPersediaan $transaksiMasuk)
    {
        return redirect()->route('adminpersediaan.transaksi-masuk', ['search' => $transaksiMasuk->kode_barang]);
    }

    /** UPDATE - Update transaksi masuk */
    public function updateTransaksiMasuk(Request $request, $id)
    {
        // 1. Temukan data transaksi masuk yang akan diubah
        $transaksiMasuk = \App\Models\TransaksiMasukPersediaan::findOrFail($id);

        // 2. Ambil input harga satuan mentah dari form edit
        $raw_harga = $request->harga_satuan;

        // 3. Jika input mengandung koma desimal, buang bagian setelah koma
        if (strpos($raw_harga, ',') !== false) {
            $raw_harga = explode(',', $raw_harga)[0];
        }

        // 4. Bersihkan titik ribuan agar kembali menjadi angka clean (75.000 -> 75000)
        $clean_harga = str_replace('.', '', $raw_harga);

        // 5. Masukkan kembali ke request
        $request->merge([
            'harga_satuan' => $clean_harga
        ]);

        // 6. Jalankan validasi
        $validated = $request->validate([
            'tanggal_input' => 'required|date',
            'kode_kategori' => 'required|string|max:20',
            'kategori'      => 'required|string|max:100',
            'kode_barang'   => 'required|string|max:50',
            'nama_barang'   => 'required|string|max:200',
            'satuan'        => 'required|string|max:50', // VALIDASI SATUAN
            'jumlah_masuk'  => 'required|integer|min:1',
            'harga_satuan'  => 'required|numeric|min:0',
        ]);

        // 7. Hitung ulang total
        $validated['total'] = $validated['harga_satuan'] * $validated['jumlah_masuk'];

        DB::transaction(function () use ($transaksiMasuk, $validated) {
            PersediaanBatchService::updateTransaksiMasuk($transaksiMasuk, $validated);
        });

        return redirect()->route('adminpersediaan.transaksi-masuk')
            ->with('success', 'Transaksi masuk dan stok Data Persediaan berhasil diperbarui!');
    }

    /** DESTROY - Hapus transaksi */
    public function destroyTransaksiMasuk(TransaksiMasukPersediaan $transaksiMasuk)
    {
        DB::transaction(function () use ($transaksiMasuk) {
            PersediaanBatchService::revertTransaksiMasuk($transaksiMasuk);
            $transaksiMasuk->delete();
        });

        return redirect()->route('adminpersediaan.transaksi-masuk')
            ->with('success', 'Transaksi masuk dihapus dan stok Data Persediaan telah disesuaikan!');
    }

    /** Tambahkan dampak transaksi masuk ke master Data Persediaan. */
    private function tambahkanKePersediaan(array $data): void
    {
        $persediaan = Persediaan::where('kode_kategori', $data['kode_kategori'])
            ->where('kode_barang', $data['kode_barang'])
            ->lockForUpdate()
            ->first();

        if (!$persediaan) {
            Persediaan::create([
                'kode_kategori' => $data['kode_kategori'],
                'kategori'      => $data['kategori'],
                'kode_barang'   => $data['kode_barang'],
                'nama_barang'   => $data['nama_barang'],
                'satuan'        => $data['satuan'],
                'tanggal_masuk' => $data['tanggal_input'],
                'harga_satuan'  => $data['harga_satuan'],
                'jumlah'        => $data['jumlah_masuk'],
                'harga_total'   => $data['total'],
            ]);

            return;
        }

        $jumlahBaru = $persediaan->jumlah + $data['jumlah_masuk'];
        $persediaan->update([
            'kode_kategori' => $data['kode_kategori'],
            'kategori'      => $data['kategori'],
            'nama_barang'   => $data['nama_barang'],
            'satuan'        => $data['satuan'],
            'tanggal_masuk' => $data['tanggal_input'],
            'harga_satuan'  => $data['harga_satuan'],
            'jumlah'        => $jumlahBaru,
            'harga_total'   => $jumlahBaru * $data['harga_satuan'],
        ]);
    }

    /** Batalkan dampak transaksi masuk dari master Data Persediaan. */
    private function kurangiDariPersediaan(TransaksiMasukPersediaan $transaksi): void
    {
        $persediaan = Persediaan::where('kode_kategori', $transaksi->kode_kategori)
            ->where('kode_barang', $transaksi->kode_barang)
            ->lockForUpdate()
            ->first();

        if (!$persediaan) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'jumlah_masuk' => 'Data persediaan untuk transaksi ini tidak ditemukan.',
            ]);
        }

        if ($persediaan->jumlah < $transaksi->jumlah_masuk) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'jumlah_masuk' => 'Transaksi tidak dapat diubah atau dihapus karena sebagian stok sudah digunakan.',
            ]);
        }

        $jumlahBaru = $persediaan->jumlah - $transaksi->jumlah_masuk;

        if ($jumlahBaru === 0) {
            $persediaan->delete();
            return;
        }

        $persediaan->update([
            'jumlah' => $jumlahBaru,
            'harga_total' => $jumlahBaru * $persediaan->harga_satuan,
        ]);
    }

    //PERMINTAAN PERSEDIAAN
    public function permintaanPersediaan(Request $request)
    {
        $query = PermintaanPersediaan::with(['user', 'persediaan', 'items.persediaan', 'reviewedBy'])
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('nama_lengkap', 'like', '%' . $search . '%')
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', '%' . $search . '%'))
                    ->orWhereHas('persediaan', fn($x) => $x->where('nama_barang', 'like', '%' . $search . '%'))
                    ->orWhereHas('items', fn($it) => $it->where('nama_barang', 'like', '%' . $search . '%'));
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'dibatalkan') {
                $query->whereIn('status', CancelledArchiveService::CANCELLED_STATUSES);
            } else {
                $query->where('status', $request->status);
            }
        }

        $cancelledCount = PermintaanPersediaan::whereIn('status', CancelledArchiveService::CANCELLED_STATUSES)->count();
        $permintaan = $query->paginate(10)->appends($request->query());
        return view('adminpersediian.permintaan_persediaan', compact('permintaan', 'cancelledCount'));
    }

    /**
     * Hapus 1 permintaan persediaan yang berstatus dibatalkan (SoftDelete: terbackup di Super Admin)
     */
    public function destroyCancelledPermintaan($id)
    {
        $permintaan = PermintaanPersediaan::findOrFail($id);

        try {
            CancelledArchiveService::deleteCancelledRecord($permintaan, Auth::id());
            return back()->with('success', 'Permintaan persediaan yang dibatalkan berhasil dihapus dari daftar admin (cadangan tetap tersimpan di Super Admin).');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Hapus massal seluruh permintaan persediaan yang berstatus dibatalkan (SoftDelete)
     */
    public function destroyAllCancelledPermintaan()
    {
        $deleted = CancelledArchiveService::deleteAllCancelled('persediaan', Auth::id());

        return back()->with('success', $deleted > 0
            ? "Berhasil menghapus {$deleted} permintaan persediaan yang dibatalkan (cadangan tetap tersimpan di Super Admin)."
            : 'Tidak ada data permintaan persediaan berstatus dibatalkan untuk dihapus.');
    }

    public function showPermintaan($id)
    {
        $permintaan = PermintaanPersediaan::with(['persediaan', 'items.persediaan', 'user', 'reviewedBy', 'approvedByKasubag'])
            ->findOrFail($id);

        return view('adminpersediian.detail_permintaan', compact('permintaan'));
    }

    public function reviewPermintaan(Request $request, $id)
    {
        \App\Services\KartuPersediaanService::ensureKeteranganColumn();

        try {
            DB::beginTransaction();

            $permintaan = PermintaanPersediaan::with(['items.persediaan', 'persediaan', 'user'])
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            // Pastikan hanya permintaan berstatus pending yang bisa direview admin (dicek di dalam lock atomik)
            if (!in_array($permintaan->status, ['pending'], true)) {
                DB::rollBack();
                return redirect()->route('adminpersediaan.permintaan-persediaan')
                    ->with('error', 'Permintaan sudah diproses sebelumnya (status saat ini: ' . $permintaan->status . ')!');
            }

            if ($request->action === 'teruskan' || $request->action === 'setuju') {
                if ($permintaan->items && $permintaan->items->count() > 0) {
                    $itemsDisetujui = $request->input('items_disetujui', []);

                    // Fallback kompatibilitas jika hanya 1 item dan form mengirim jumlah_disetujui tunggal
                    if (empty($itemsDisetujui) && $permintaan->items->count() === 1 && $request->filled('jumlah_disetujui')) {
                        $onlyItem = $permintaan->items->first();
                        $itemsDisetujui = [$onlyItem->id => (int)$request->jumlah_disetujui];
                    }

                    $approvedPlan = [];
                    $totalDisetujui = 0;

                    foreach ($permintaan->items as $detail) {
                        $qty = isset($itemsDisetujui[$detail->id])
                            ? (int)$itemsDisetujui[$detail->id]
                            : (int)$detail->jumlah_diminta;

                        if ($qty < 0) {
                            DB::rollBack();
                            return back()->withInput()
                                ->with('error', "Jumlah disetujui untuk '{$detail->nama_barang}' tidak boleh kurang dari 0.");
                        }

                        $pers = $detail->persediaan_id
                            ? Persediaan::whereKey($detail->persediaan_id)->lockForUpdate()->first()
                            : null;
                        if (!$pers && $detail->kode_barang) {
                            $pers = Persediaan::where('kode_barang', $detail->kode_barang)->lockForUpdate()->first();
                        }

                        if ($qty > 0 && $pers && $pers->jumlah < $qty) {
                            DB::rollBack();
                            return back()->withInput()
                                ->with('error', "Gagal! Sisa stok barang '{$pers->nama_barang}' ({$pers->jumlah}) tidak mencukupi untuk disetujui ({$qty}).");
                        }

                        $totalDisetujui += $qty;
                        $approvedPlan[] = [
                            'detail' => $detail,
                            'persediaan' => $pers,
                            'qty' => $qty,
                        ];
                    }

                    if ($totalDisetujui < 1) {
                        DB::rollBack();
                        return back()->withInput()
                            ->with('error', 'Gagal! Total jumlah barang yang disetujui minimal 1 unit.');
                    }

                    $updateData = [
                        'status' => 'disetujui',
                        'reviewed_by_adminpersediaan_id' => Auth::id(),
                        'approved_by_kasubag_id' => Auth::id(),
                        'jumlah_disetujui' => $totalDisetujui,
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn('permintaan_persediaan', 'tanggal_penerimaan')) {
                        $updateData['tanggal_penerimaan'] = now()->toDateString();
                    }
                    $permintaan->update($updateData);

                    $hasPersediaanIdCol = \Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'persediaan_id');
                    $hasPermintaanIdCol = \Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'permintaan_persediaan_id');
                    $hasBatchAlokasiCol = \Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'batch_alokasi');
                    $hasKeteranganCol = \Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'keterangan');

                    foreach ($approvedPlan as $plan) {
                        $detail = $plan['detail'];
                        $pers = $plan['persediaan'];
                        $qty = $plan['qty'];

                        $detail->update(['jumlah_disetujui' => $qty]);

                        if ($qty > 0 && $pers) {
                            $fifo = PersediaanBatchService::deductFifo($pers, $qty);

                            $transaksiData = [
                                'tanggal_input' => now()->toDateString(),
                                'kode_kategori' => $pers->kode_kategori ?? '-',
                                'kategori'      => $pers->kategori ?? '-',
                                'kode_barang'   => $pers->kode_barang ?? ($detail->kode_barang ?? '-'),
                                'nama_barang'   => $pers->nama_barang ?? ($detail->nama_barang ?? '-'),
                                'jumlah_keluar' => $qty,
                                'harga'         => $fifo['harga_satuan'],
                                'total'         => $fifo['total_nilai'],
                                'satuan'        => $pers->satuan ?? ($detail->satuan ?? 'Unit'),
                                'user_id'       => Auth::id() ?? $permintaan->user_id,
                                'created_at'    => now(),
                                'updated_at'    => now(),
                            ];

                            if ($hasPersediaanIdCol) {
                                $transaksiData['persediaan_id'] = $pers->id;
                            }
                            if ($hasPermintaanIdCol) {
                                $transaksiData['permintaan_persediaan_id'] = $permintaan->id;
                            }
                            if ($hasBatchAlokasiCol) {
                                $transaksiData['batch_alokasi'] = json_encode($fifo['alokasi']);
                            }
                            if ($hasKeteranganCol) {
                                $transaksiData['keterangan'] = \App\Services\KartuPersediaanService::buildPermintaanKeterangan($permintaan);
                            }

                            DB::table('transaksi_keluar_persediaan')->insert($transaksiData);
                        }
                    }

                    DB::commit();
                    return redirect()->route('adminpersediaan.permintaan-persediaan')
                        ->with('success', 'Permintaan (' . count($approvedPlan) . ' item) berhasil disetujui dan stok masing-masing barang telah diperbarui!');
                }

                // Fallback data lama tanpa detail_permintaan_persediaan
                $persediaan = $permintaan->persediaan_id
                    ? Persediaan::whereKey($permintaan->persediaan_id)->lockForUpdate()->first()
                    : null;
                if (!$persediaan && $permintaan->kode_barang) {
                    $persediaan = Persediaan::where('kode_barang', $permintaan->kode_barang)->lockForUpdate()->first();
                }

                $maxStok = $persediaan ? (int)$persediaan->jumlah : 999999;

                $request->validate([
                    'jumlah_disetujui' => 'required|integer|min:1|max:' . $maxStok
                ], [
                    'jumlah_disetujui.required' => 'Jumlah yang disetujui wajib diisi.',
                    'jumlah_disetujui.integer' => 'Jumlah yang disetujui harus berupa angka.',
                    'jumlah_disetujui.min' => 'Jumlah yang disetujui minimal 1.',
                    'jumlah_disetujui.max' => 'Gagal menyetujui! Jumlah disetujui melebihi sisa stok fisik (' . $maxStok . ').'
                ]);

                $jumlahDisetujui = (int)$request->jumlah_disetujui;

                if ($persediaan && $persediaan->jumlah < $jumlahDisetujui) {
                    DB::rollBack();
                    return redirect()->route('adminpersediaan.permintaan-persediaan')
                        ->with('error', "Gagal! Sisa stok barang '{$persediaan->nama_barang}' ({$persediaan->jumlah}) tidak mencukupi untuk disetujui ({$jumlahDisetujui}).");
                }

                $updateData = [
                    'status' => 'disetujui',
                    'reviewed_by_adminpersediaan_id' => Auth::id(),
                    'approved_by_kasubag_id' => Auth::id(),
                    'jumlah_disetujui' => $jumlahDisetujui,
                ];

                if (\Illuminate\Support\Facades\Schema::hasColumn('permintaan_persediaan', 'tanggal_penerimaan')) {
                    $updateData['tanggal_penerimaan'] = now()->toDateString();
                }

                $permintaan->update($updateData);

                if ($persediaan) {
                    $fifo = PersediaanBatchService::deductFifo($persediaan, $jumlahDisetujui);

                    $transaksiData = [
                        'tanggal_input' => now()->toDateString(),
                        'kode_kategori' => $persediaan->kode_kategori ?? '-',
                        'kategori'      => $persediaan->kategori ?? '-',
                        'kode_barang'   => $persediaan->kode_barang ?? ($permintaan->kode_barang ?? '-'),
                        'nama_barang'   => $persediaan->nama_barang ?? ($permintaan->nama_barang ?? '-'),
                        'jumlah_keluar' => $jumlahDisetujui,
                        'harga'         => $fifo['harga_satuan'],
                        'total'         => $fifo['total_nilai'],
                        'satuan'        => $persediaan->satuan ?? ($permintaan->satuan ?? 'Unit'),
                        'user_id'       => Auth::id() ?? $permintaan->user_id,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ];

                    if (\Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'persediaan_id')) {
                        $transaksiData['persediaan_id'] = $persediaan->id;
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'permintaan_persediaan_id')) {
                        $transaksiData['permintaan_persediaan_id'] = $permintaan->id;
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'batch_alokasi')) {
                        $transaksiData['batch_alokasi'] = json_encode($fifo['alokasi']);
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'keterangan')) {
                        $transaksiData['keterangan'] = \App\Services\KartuPersediaanService::buildPermintaanKeterangan($permintaan);
                    }

                    DB::table('transaksi_keluar_persediaan')->insert($transaksiData);
                }

                DB::commit();
                return redirect()->route('adminpersediaan.permintaan-persediaan')
                    ->with('success', 'Permintaan persediaan berhasil disetujui dan stok gudang telah diperbarui!');

            } elseif ($request->action === 'tolak') {
                $updateData = [
                    'status' => 'ditolak',
                    'reviewed_by_adminpersediaan_id' => Auth::id(),
                ];

                if (\Illuminate\Support\Facades\Schema::hasColumn('permintaan_persediaan', 'komentar')) {
                    $updateData['komentar'] = $request->komentar;
                }

                $permintaan->update($updateData);
                DB::commit();
                return redirect()->route('adminpersediaan.permintaan-persediaan')
                    ->with('success', 'Permintaan persediaan berhasil ditolak!');
            }

            DB::rollBack();
            return redirect()->route('adminpersediaan.permintaan-persediaan')
                ->with('error', 'Aksi tidak valid.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            return redirect()->route('adminpersediaan.permintaan-persediaan')
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            try {
                \Illuminate\Support\Facades\Log::error('Error saat review permintaan persediaan: ' . $e->getMessage());
            } catch (\Throwable $logEx) {}

            return redirect()->route('adminpersediaan.permintaan-persediaan')
                ->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }

    // 1. FUNGSI GENERATE SURAT (Dilengkapi TTD Base64)
    public function generateSuratPermintaan(Request $request, PermintaanPersediaan $permintaan)
    {
        $request->validate(['tanggal_surat' => 'nullable|date']);
        $tanggalSurat = $request->date('tanggal_surat');
        $permintaan->loadMissing(['items', 'user', 'persediaan']);
        // Ambil data user terkait
        $peminjam = $permintaan->user;
        $admin = Auth::user();
        $kasubag = User::where('role', 'kasubag')->first(); // Ambil akun kasubag
        $kepala = User::where('role', 'kepalabpmp')->first(); // Ambil akun kepala

        // Siapkan TTD Base64 dengan deteksi MIME yang aman untuk DomPDF
        $ttdPeminjam = $peminjam?->signature_base64;
        $ttdAdmin = $admin?->signature_base64;
        $ttdKasubag = $kasubag?->signature_base64;
        $ttdKepala = $kepala?->signature_base64;

        // Load View PDF
        $pdf = PDF::loadView('surat.permintaan_persediaan', compact(
            'permintaan',
            'peminjam',
            'admin',
            'kasubag',
            'kepala',
            'ttdPeminjam',
            'ttdAdmin',
            'ttdKasubag',
            'ttdKepala',
            'tanggalSurat'
        ));

        return $pdf->download('Berita_Acara_Permintaan_' . $permintaan->id . '.pdf');
    }

    // 2. FUNGSI UPLOAD SURAT BAST FINAL OLEH ADMIN
    public function uploadSuratBast(Request $request, PermintaanPersediaan $permintaan)
    {
        $request->validate([
            'surat_bast' => 'required|mimes:pdf|max:2048' // Wajib PDF, max 2MB
        ]);

        if ($request->hasFile('surat_bast')) {
            // Hapus file lama jika admin mengupload ulang
            if ($permintaan->surat_bast_path && Storage::disk('public')->exists($permintaan->surat_bast_path)) {
                Storage::disk('public')->delete($permintaan->surat_bast_path);
            }

            $filename = 'BAST_Persediaan_' . $permintaan->id . '_' . time() . '.pdf';
            $path = $request->file('surat_bast')->storeAs('surat_bast', $filename, 'public');

            $permintaan->update([
                'surat_bast_path' => $path,
                // 'status' => 'selesai' // Opsional, update status menjadi selesai
            ]);

            return back()->with('success', 'Surat Persetujuan Final berhasil diunggah!');
        }

        return back()->with('error', 'Gagal mengunggah surat.');
    }

    /**
     * Parse & normalisasi parameter rentang tanggal laporan (tanggal_mulai, tanggal_selesai, tanggal_input).
     */
    private function parseDateRangeFilter(Request $request): array
    {
        $parseDate = static function ($value): ?string {
            if (blank($value)) {
                return null;
            }
            try {
                return \Carbon\Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        };

        $tanggalMulai = $parseDate($request->input('tanggal_mulai') ?? $request->input('start_date'));
        $tanggalSelesai = $parseDate($request->input('tanggal_selesai') ?? $request->input('end_date'));
        $tanggalInput = $parseDate($request->input('tanggal_input'));

        if ($tanggalMulai && $tanggalSelesai && $tanggalMulai > $tanggalSelesai) {
            [$tanggalMulai, $tanggalSelesai] = [$tanggalSelesai, $tanggalMulai];
        }

        return [
            'tanggalMulai'   => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'tanggalInput'   => $tanggalInput,
        ];
    }

    /**
     * Terapkan filter rentang tanggal inklusif pada query builder.
     */
    private function applyDateRangeToQuery($query, string $column, array $dates): void
    {
        if ($dates['tanggalMulai'] || $dates['tanggalSelesai']) {
            if ($dates['tanggalMulai']) {
                $query->whereDate($column, '>=', $dates['tanggalMulai']);
            }
            if ($dates['tanggalSelesai']) {
                $query->whereDate($column, '<=', $dates['tanggalSelesai']);
            }
        } elseif ($dates['tanggalInput']) {
            $query->whereDate($column, $dates['tanggalInput']);
        }
    }

    /**
     * Buat suffix nama file PDF berdasarkan rentang tanggal aktif.
     */
    private function buildDateRangeFilenameSuffix(array $dates): string
    {
        if ($dates['tanggalMulai'] && $dates['tanggalSelesai']) {
            return \Carbon\Carbon::parse($dates['tanggalMulai'])->format('d-m-Y')
                . '_sd_'
                . \Carbon\Carbon::parse($dates['tanggalSelesai'])->format('d-m-Y');
        }
        if ($dates['tanggalMulai']) {
            return 'mulai_' . \Carbon\Carbon::parse($dates['tanggalMulai'])->format('d-m-Y');
        }
        if ($dates['tanggalSelesai']) {
            return 'sampai_' . \Carbon\Carbon::parse($dates['tanggalSelesai'])->format('d-m-Y');
        }
        if ($dates['tanggalInput']) {
            return \Carbon\Carbon::parse($dates['tanggalInput'])->format('d-m-Y');
        }

        return now()->format('d-m-Y_His');
    }

    /**
     * Bangun query filter Laporan Permintaan Persediaan (web & PDF agar selalu sinkron).
     */
    private function buildLaporanPermintaanQuery(Request $request): array
    {
        $query = PermintaanPersediaan::with(['user', 'persediaan', 'items.persediaan']);
        $dates = $this->parseDateRangeFilter($request);

        $hasTglPenerimaanCol = \Illuminate\Support\Facades\Schema::hasColumn('permintaan_persediaan', 'tanggal_penerimaan');
        $jenisTanggal = ($request->input('jenis_tanggal') === 'tanggal_penerimaan' && $hasTglPenerimaanCol)
            ? 'tanggal_penerimaan'
            : 'tanggal_permintaan';

        $this->applyDateRangeToQuery($query, $jenisTanggal, $dates);

        if ($request->filled('status') && $request->status !== 'semua') {
            $status = $request->status;
            if ($status === 'disetujui') {
                $query->whereIn('status', ['disetujui', 'disetujui_kasubag']);
            } elseif ($status === 'ditolak') {
                $query->whereIn('status', ['ditolak', 'ditolak_kasubag']);
            } elseif ($status === 'pending') {
                $query->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $reqIdMatch = preg_match('/^REQ-?0*(\d+)$/i', trim($search), $m) ? (int) $m[1] : null;
            $query->where(function ($q) use ($search, $reqIdMatch) {
                $q->where('nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('kode_barang', 'like', '%' . $search . '%')
                    ->orWhere('tujuan_penggunaan', 'like', '%' . $search . '%')
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', '%' . $search . '%'))
                    ->orWhereHas('persediaan', fn($p) => $p->where('nama_barang', 'like', '%' . $search . '%'))
                    ->orWhereHas('items', fn($i) => $i->where('nama_barang', 'like', '%' . $search . '%'));
                if ($reqIdMatch !== null) {
                    $q->orWhere('id', $reqIdMatch);
                }
            });
        }

        return array_merge(['query' => $query, 'jenisTanggal' => $jenisTanggal], $dates);
    }

    public function laporanPermintaanPersediaan(Request $request)
    {
        $filtered = $this->buildLaporanPermintaanQuery($request);
        $query = $filtered['query'];
        $tanggalMulai = $filtered['tanggalMulai'];
        $tanggalSelesai = $filtered['tanggalSelesai'];
        $tanggalInput = $filtered['tanggalInput'];
        $jenisTanggal = $filtered['jenisTanggal'];

        // 1. Ambil SEMUA data permintaan sesuai filter beserta rincian items
        $permintaan = $query->orderBy($jenisTanggal, 'desc')->orderBy('id', 'desc')->get();

        // 2. Statistik Keseluruhan (sesuai filter)
        $stats = [
            'total' => $permintaan->count(),
            'diproses' => $permintaan->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag'])->count(),
            'ditolak' => $permintaan->whereIn('status', ['ditolak', 'ditolak_kasubag'])->count(),
            'disetujui' => $permintaan->whereIn('status', ['disetujui', 'disetujui_kasubag'])->count(),
        ];

        // 3. Statistik Periode Terpilih (atau Bulan Ini bila tidak ada filter tanggal)
        $hasDateFilter = (bool) ($tanggalMulai || $tanggalSelesai || $tanggalInput);
        $periodeScope = $hasDateFilter
            ? $permintaan
            : $permintaan->filter(fn($item) => $item->tanggal_permintaan
                ? \Carbon\Carbon::parse($item->tanggal_permintaan)->isCurrentMonth()
                : ($item->created_at?->isCurrentMonth() ?? false));

        $statsBulanIni = [
            'total' => $periodeScope->count(),
            'disetujui' => $periodeScope->whereIn('status', ['disetujui', 'disetujui_kasubag'])->count(),
            'pending' => $periodeScope->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag'])->count(),
            'ditolak' => $periodeScope->whereIn('status', ['ditolak', 'ditolak_kasubag'])->count(),
        ];

        // 4. Perhitungan Lanjutan (Rata-rata & Persentase)
        $approvalRate = $stats['total'] > 0 ? round(($stats['disetujui'] / $stats['total']) * 100) : 0;
        $avgItems = $stats['total'] > 0 ? round($permintaan->sum('jumlah_diminta') / $stats['total']) : 0;

        // 5. Data Grafik Bulanan (Januari - Desember Tahun Ini)
        $monthlyData = [];
        $maxMonth = 1;
        for ($i = 1; $i <= 12; $i++) {
            $count = $permintaan->filter(function ($item) use ($i) {
                $tgl = $item->tanggal_permintaan ? \Carbon\Carbon::parse($item->tanggal_permintaan) : $item->created_at;
                return $tgl && $tgl->month == $i && $tgl->year == date('Y');
            })->count();
            $monthlyData[$i] = $count;
            if ($count > $maxMonth) $maxMonth = $count;
        }

        // 6. Data Tab Gabungan (Dikelompokkan berdasarkan Pemohon)
        $summaryData = $permintaan->groupBy(fn($item) => $item->user->name ?? ($item->nama_lengkap ?: '-'))->map(function ($group) {
            return [
                'total' => $group->count(),
                'disetujui' => $group->whereIn('status', ['disetujui', 'disetujui_kasubag'])->count(),
                'pending' => $group->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag'])->count(),
                'ditolak' => $group->whereIn('status', ['ditolak', 'ditolak_kasubag'])->count(),
            ];
        });

        return view('adminpersediian.laporan_permintaan_persediaan', compact(
            'permintaan',
            'stats',
            'statsBulanIni',
            'approvalRate',
            'avgItems',
            'monthlyData',
            'maxMonth',
            'summaryData',
            'tanggalMulai',
            'tanggalSelesai',
            'tanggalInput',
            'hasDateFilter',
            'jenisTanggal'
        ));
    }

    // LAPORAN DATA PERSEDIAAN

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
     * Hasilkan daftar bulan inklusif dari $startYm s.d. $endYm (dibatasi maksimal $maxMonths).
     */
    private function generateMonthSequence(string $startYm, string $endYm, int $maxMonths = 36): array
    {
        $months = [];
        $cursor = \Carbon\Carbon::createFromFormat('Y-m', $startYm)->startOfMonth();
        $limit = \Carbon\Carbon::createFromFormat('Y-m', $endYm)->startOfMonth();

        while ($cursor <= $limit && count($months) < $maxMonths) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonthNoOverflow();
        }

        return $months;
    }

    /**
     * Parse filter rentang bulan (YYYY-MM) dengan auto-swap jika bulan mulai > bulan selesai.
     */
    private function parseMonthRangeFilter(Request $request): array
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
                return \Carbon\Carbon::createFromFormat('Y-m', $value)->format('Y-m');
            } catch (\Throwable $e) {
                return null;
            }
        };

        $bulanMulai = $parseMonth($request->input('bulan_mulai'));
        $bulanSelesai = $parseMonth($request->input('bulan_selesai'));

        if ($bulanMulai && $bulanSelesai && $bulanMulai > $bulanSelesai) {
            [$bulanMulai, $bulanSelesai] = [$bulanSelesai, $bulanMulai];
        }

        $startDate = $bulanMulai
            ? \Carbon\Carbon::createFromFormat('Y-m', $bulanMulai)->startOfMonth()->format('Y-m-d')
            : null;
        $endDate = $bulanSelesai
            ? \Carbon\Carbon::createFromFormat('Y-m', $bulanSelesai)->endOfMonth()->format('Y-m-d')
            : null;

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
        } elseif ($bulanSelesai) {
            $periodeLabel = 'Sampai ' . $this->formatIndonesianMonthLabel($bulanSelesai);
            $filenameSuffix = 'sampai_' . $bulanSelesai;
        } else {
            $periodeLabel = 'Semua Periode';
            $filenameSuffix = now()->format('d-m-Y_His');
        }

        return [
            'bulanMulai'     => $bulanMulai,
            'bulanSelesai'   => $bulanSelesai,
            'startDate'      => $startDate,
            'endDate'        => $endDate,
            'hasMonthFilter' => (bool) ($startDate || $endDate),
            'periodeLabel'   => $periodeLabel,
            'filenameSuffix' => $filenameSuffix,
        ];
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
                : \Carbon\Carbon::parse($dateValue)->format('Y-m');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Bangun rekap terpisah per bulan dengan cut-off stok historis Laporan Data Persediaan (web, PDF & Excel).
     */
    private function buildLaporanDataPersediaanData(Request $request): array
    {
        PersediaanBatchService::syncAllUnbatched();

        $monthFilter = $this->parseMonthRangeFilter($request);
        $bulanMulai = $monthFilter['bulanMulai'];
        $bulanSelesai = $monthFilter['bulanSelesai'];

        $masterQuery = Persediaan::with('batches')->where('kode_kategori', '!=', 'BLN');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $masterQuery->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('kode_unik_barang', 'like', '%' . $search . '%')
                    ->orWhere('kode_barang', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%');
            });
        }

        $kodeKategori = $request->filled('kode_kategori')
            ? $request->input('kode_kategori')
            : ($request->filled('kategori') ? $request->input('kategori') : null);
        if ($kodeKategori) {
            $masterQuery->where('kode_kategori', $kodeKategori);
        }

        $items = $masterQuery->orderBy('nama_barang', 'asc')->orderBy('id', 'asc')->get();
        $stokStatus = $request->input('stok_status');

        $masukRecords = TransaksiMasukPersediaan::select('id', 'kode_kategori', 'kode_barang', 'tanggal_input', 'jumlah_masuk', 'harga_satuan')->get();
        $keluarRecords = TransaksiKeluarPersediaan::select('id', 'persediaan_id', 'kode_kategori', 'kode_barang', 'tanggal_input', 'jumlah_keluar')->get();

        $masukByKeyMonth = [];
        $masukPricesByKey = [];
        foreach ($masukRecords as $row) {
            $ym = $this->extractMonthKey($row->tanggal_input);
            if (!$ym) {
                continue;
            }
            $key = trim((string) $row->kode_kategori) . '|' . trim((string) $row->kode_barang);
            $masukByKeyMonth[$key][$ym] = ($masukByKeyMonth[$key][$ym] ?? 0) + (int) $row->jumlah_masuk;
            $hargaRaw = (float) ($row->getRawOriginal('harga_satuan') ?? $row->harga_satuan ?? 0);
            $masukPricesByKey[$key][] = [
                'ym'    => $ym,
                'id'    => (int) $row->id,
                'harga' => $hargaRaw,
            ];
        }

        $keluarByIdMonth = [];
        $keluarByKeyNoIdMonth = [];
        foreach ($keluarRecords as $row) {
            $ym = $this->extractMonthKey($row->tanggal_input);
            if (!$ym) {
                continue;
            }
            $qty = (int) $row->jumlah_keluar;
            if (!empty($row->persediaan_id)) {
                $pid = (int) $row->persediaan_id;
                $keluarByIdMonth[$pid][$ym] = ($keluarByIdMonth[$pid][$ym] ?? 0) + $qty;
            } else {
                $key = trim((string) $row->kode_kategori) . '|' . trim((string) $row->kode_barang);
                $keluarByKeyNoIdMonth[$key][$ym] = ($keluarByKeyNoIdMonth[$key][$ym] ?? 0) + $qty;
            }
        }

        $itemMeta = [];
        $availableMonthsMap = [];

        foreach ($items as $item) {
            $key = trim((string) $item->kode_kategori) . '|' . trim((string) $item->kode_barang);
            $candidateMonths = [];
            $manualBatchByMonth = [];
            $priceHistory = $masukPricesByKey[$key] ?? [];

            $masterYm = $this->extractMonthKey($item->tanggal_masuk);
            if ($masterYm) {
                $candidateMonths[] = $masterYm;
            }

            foreach ($item->batches as $batch) {
                $bYm = $this->extractMonthKey($batch->tanggal_masuk);
                if (!$bYm) {
                    continue;
                }
                $candidateMonths[] = $bYm;
                if (empty($batch->transaksi_masuk_id)) {
                    $manualBatchByMonth[$bYm] = ($manualBatchByMonth[$bYm] ?? 0) + (int) ($batch->jumlah_awal ?? 0);
                }
                $priceHistory[] = [
                    'ym'    => $bYm,
                    'id'    => (int) $batch->id,
                    'harga' => (float) ($batch->getRawOriginal('harga_satuan') ?? $batch->harga_satuan ?? 0),
                ];
            }

            $itemMasukMap = $masukByKeyMonth[$key] ?? [];
            foreach (array_keys($itemMasukMap) as $mYm) {
                $candidateMonths[] = $mYm;
            }

            $itemKeluarMap = $keluarByIdMonth[$item->id] ?? [];
            foreach (($keluarByKeyNoIdMonth[$key] ?? []) as $kYm => $kQty) {
                $itemKeluarMap[$kYm] = ($itemKeluarMap[$kYm] ?? 0) + $kQty;
            }
            foreach (array_keys($itemKeluarMap) as $kYm) {
                $candidateMonths[] = $kYm;
            }

            if (empty($candidateMonths)) {
                $candidateMonths[] = now()->format('Y-m');
            }
            sort($candidateMonths);
            $firstMonth = $candidateMonths[0];

            foreach ($candidateMonths as $cm) {
                $availableMonthsMap[$cm] = true;
            }

            usort($priceHistory, function (array $a, array $b): int {
                if ($a['ym'] === $b['ym']) {
                    return $a['id'] <=> $b['id'];
                }
                return $a['ym'] <=> $b['ym'];
            });

            $itemMeta[$item->id] = [
                'item'               => $item,
                'firstMonth'         => $firstMonth,
                'masukByMonth'       => $itemMasukMap,
                'keluarByMonth'      => $itemKeluarMap,
                'manualBatchByMonth' => $manualBatchByMonth,
                'priceHistory'       => $priceHistory,
                'liveJumlah'         => (int) ($item->jumlah ?? 0),
                'rawHargaSatuan'     => (float) ($item->getRawOriginal('harga_satuan') ?? $item->harga_satuan ?? 0),
                'rawHargaTotal'      => (float) ($item->getRawOriginal('harga_total') ?? $item->harga_total ?? 0),
            ];
        }

        $availableMonths = array_keys($availableMonthsMap);
        sort($availableMonths);

        if ($bulanMulai && $bulanSelesai) {
            $months = $this->generateMonthSequence($bulanMulai, $bulanSelesai);
        } elseif ($bulanMulai) {
            $endBound = !empty($availableMonths) ? max($bulanMulai, end($availableMonths)) : $bulanMulai;
            $months = $this->generateMonthSequence($bulanMulai, $endBound);
        } elseif ($bulanSelesai) {
            $filtered = array_values(array_filter($availableMonths, fn ($ym) => $ym <= $bulanSelesai));
            $months = !empty($filtered) ? $filtered : [$bulanSelesai];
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
        $uniqueItemIds = [];
        $totalMasukAll = 0;
        $totalKeluarAll = 0;

        foreach ($months as $ym) {
            $monthItems = collect();
            $sumSaldoAwal = 0;
            $sumMasuk = 0;
            $sumKeluar = 0;
            $sumStokAkhir = 0;
            $sumNilaiAkhir = 0.0;
            $countMenipis = 0;
            $countHabis = 0;

            foreach ($items as $item) {
                $meta = $itemMeta[$item->id];

                // Barang yang baru masuk/dibuat pada bulan berikutnya tidak boleh tercampur ke bulan $ym
                if ($meta['firstMonth'] > $ym) {
                    continue;
                }

                $masukBulan = (int) ($meta['masukByMonth'][$ym] ?? 0);
                $keluarBulan = (int) ($meta['keluarByMonth'][$ym] ?? 0);

                $masukSetelah = 0;
                foreach ($meta['masukByMonth'] as $mYm => $qty) {
                    if ($mYm > $ym) {
                        $masukSetelah += $qty;
                    }
                }

                $manualBatchSetelah = 0;
                foreach ($meta['manualBatchByMonth'] as $bYm => $qty) {
                    if ($bYm > $ym) {
                        $manualBatchSetelah += $qty;
                    }
                }

                $keluarSetelah = 0;
                foreach ($meta['keluarByMonth'] as $kYm => $qty) {
                    if ($kYm > $ym) {
                        $keluarSetelah += $qty;
                    }
                }

                $stokAkhir = max(0, $meta['liveJumlah'] - ($masukSetelah + $manualBatchSetelah) + $keluarSetelah);
                $saldoAwal = max(0, $stokAkhir - $masukBulan + $keluarBulan);

                if ($stokStatus === 'tersedia' && $stokAkhir <= 5) {
                    continue;
                }
                if ($stokStatus === 'menipis' && ($stokAkhir < 1 || $stokAkhir > 5)) {
                    continue;
                }
                if ($stokStatus === 'habis' && $stokAkhir > 0) {
                    continue;
                }
                if (!$stokStatus && $saldoAwal === 0 && $masukBulan === 0 && $keluarBulan === 0 && $stokAkhir === 0 && $meta['firstMonth'] !== $ym) {
                    continue;
                }

                $hasLaterActivity = ($masukSetelah > 0 || $keluarSetelah > 0 || $manualBatchSetelah > 0);
                $hargaSatuanBulan = $meta['rawHargaSatuan'];

                if ($hasLaterActivity) {
                    foreach ($meta['priceHistory'] as $pRow) {
                        if ($pRow['ym'] <= $ym) {
                            $hargaSatuanBulan = $pRow['harga'];
                        }
                    }
                    $nilaiAkhir = round($stokAkhir * $hargaSatuanBulan, 2);
                } else {
                    $nilaiAkhir = $meta['rawHargaTotal'];
                }

                $statusLabel = $stokAkhir <= 0 ? 'Habis' : ($stokAkhir <= 5 ? 'Menipis' : 'Tersedia');

                $rowObj = (object) [
                    'id'               => $item->id,
                    'kode_unik_barang' => $item->kode_unik_barang,
                    'kode_kategori'    => $item->kode_kategori,
                    'kode_barang'      => $item->kode_barang,
                    'nama_barang'      => $item->nama_barang,
                    'kategori'         => $item->kategori,
                    'satuan'           => $item->satuan,
                    'saldo_awal'       => $saldoAwal,
                    'masuk_periode'    => $masukBulan,
                    'keluar_periode'   => $keluarBulan,
                    'stok_akhir'       => $stokAkhir,
                    'jumlah'           => $stokAkhir,
                    'harga_satuan'     => $hargaSatuanBulan,
                    'nilai_akhir'      => $nilaiAkhir,
                    'harga_total'      => $nilaiAkhir,
                    'status_stok'      => $statusLabel,
                ];

                $monthItems->push($rowObj);
                $uniqueItemIds[$item->id] = true;

                $sumSaldoAwal += $saldoAwal;
                $sumMasuk += $masukBulan;
                $sumKeluar += $keluarBulan;
                $sumStokAkhir += $stokAkhir;
                $sumNilaiAkhir += $nilaiAkhir;

                if ($stokAkhir <= 0) {
                    $countHabis++;
                } elseif ($stokAkhir <= 5) {
                    $countMenipis++;
                }
            }

            $totalMasukAll += $sumMasuk;
            $totalKeluarAll += $sumKeluar;

            $monthlyRecaps[] = [
                'bulan'             => $ym,
                'label'             => $this->formatIndonesianMonthLabel($ym),
                'items'             => $monthItems,
                'total_jenis'       => $monthItems->count(),
                'total_saldo_awal'  => $sumSaldoAwal,
                'total_masuk'       => $sumMasuk,
                'total_keluar'      => $sumKeluar,
                'total_stok_akhir'  => $sumStokAkhir,
                'total_nilai_akhir' => round($sumNilaiAkhir, 2),
                'stok_menipis'      => $countMenipis,
                'stok_habis'        => $countHabis,
            ];
        }

        $lastRecap = !empty($monthlyRecaps) ? end($monthlyRecaps) : null;

        $stats = [
            'total_bulan'          => count($monthlyRecaps),
            'total_jenis'          => count($uniqueItemIds),
            'total_stok'           => (int) ($lastRecap['total_stok_akhir'] ?? 0),
            'total_nilai'          => (float) ($lastRecap['total_nilai_akhir'] ?? 0),
            'total_masuk_periode'  => $totalMasukAll,
            'total_keluar_periode' => $totalKeluarAll,
            'stok_menipis'         => (int) ($lastRecap['stok_menipis'] ?? 0),
            'stok_habis'           => (int) ($lastRecap['stok_habis'] ?? 0),
        ];

        $kategoriOptions = Persediaan::where('kode_kategori', '!=', 'BLN')
            ->whereNotNull('kode_kategori')
            ->select('kode_kategori', 'kategori')
            ->distinct()
            ->orderBy('kode_kategori')
            ->get()
            ->unique('kode_kategori')
            ->values();

        return array_merge($monthFilter, [
            'monthlyRecaps'   => $monthlyRecaps,
            'stats'           => $stats,
            'kategoriOptions' => $kategoriOptions,
        ]);
    }

    /**
     * Halaman Laporan Data Persediaan (Rekap Terpisah Per Bulan)
     */
    public function laporanDataPersediaan(Request $request)
    {
        $data = $this->buildLaporanDataPersediaanData($request);

        $monthlyRecaps = $data['monthlyRecaps'];
        $stats = $data['stats'];
        $kategoriOptions = $data['kategoriOptions'];
        $bulanMulai = $data['bulanMulai'];
        $bulanSelesai = $data['bulanSelesai'];
        $hasMonthFilter = $data['hasMonthFilter'];
        $periodeLabel = $data['periodeLabel'];
        $tahunOptions = KartuPersediaanService::getAvailableYears();
        $kartuBarangOptions = collect($monthlyRecaps)
            ->flatMap(fn ($recap) => $recap['items'] ?? collect())
            ->unique('id')
            ->sortBy('nama_barang', SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn ($row) => [
                'id'               => (int) $row->id,
                'kode_kategori'    => $row->kode_kategori,
                'kode_barang'      => $row->kode_barang,
                'kode_unik_barang' => $row->kode_unik_barang,
                'nama_barang'      => $row->nama_barang,
                'satuan'           => $row->satuan,
                'kategori'         => $row->kategori,
            ])
            ->values()
            ->all();

        return view('adminpersediian.laporan_data_persediaan', compact(
            'monthlyRecaps',
            'stats',
            'kategoriOptions',
            'bulanMulai',
            'bulanSelesai',
            'hasMonthFilter',
            'periodeLabel',
            'tahunOptions',
            'kartuBarangOptions'
        ));
    }

    /**
     * Download Laporan Data Persediaan PDF (Rekap Terpisah Per Bulan)
     */
    public function downloadLaporanDataPersediaan(Request $request)
    {
        $data = $this->buildLaporanDataPersediaanData($request);

        $monthlyRecaps = $data['monthlyRecaps'];
        $stats = $data['stats'];
        $bulanMulai = $data['bulanMulai'];
        $bulanSelesai = $data['bulanSelesai'];
        $hasMonthFilter = $data['hasMonthFilter'];
        $periodeLabel = $data['periodeLabel'];

        $pdf = PDF::loadView('adminpersediian.pdf_laporan_data_persediaan', compact(
            'monthlyRecaps',
            'stats',
            'bulanMulai',
            'bulanSelesai',
            'hasMonthFilter',
            'periodeLabel'
        ))->setPaper('a4', 'landscape');

        $filename = 'Laporan_Data_Persediaan_' . $data['filenameSuffix'] . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Download Laporan Data Persediaan Excel (Multi-Sheet Per Bulan)
     */
    public function downloadLaporanDataPersediaanExcel(Request $request)
    {
        $data = $this->buildLaporanDataPersediaanData($request);
        $filename = 'Laporan_Data_Persediaan_' . $data['filenameSuffix'] . '.xlsx';

        return Excel::download(
            new LaporanDataPersediaanExport($data['monthlyRecaps'], $data['periodeLabel']),
            $filename
        );
    }

    /**
     * Siapkan payload Kartu Persediaan (per barang atau semua barang) untuk PDF & Excel.
     *
     * @return array{cards: array<int, array<string, mixed>>, signers: array<string, mixed>, tahun: ?int, baseName: string}
     */
    private function resolveKartuPersediaanPayload(Request $request): array
    {
        $tahunParam = trim((string) $request->input('tahun', ''));
        $tahun = null;
        if ($tahunParam !== '' && strtolower($tahunParam) !== 'all') {
            if (!ctype_digit($tahunParam) || (int) $tahunParam < 2000 || (int) $tahunParam > 2100) {
                abort(422, 'Parameter tahun tidak valid.');
            }
            $tahun = (int) $tahunParam;
        }

        if ($request->filled('persediaan_id') && $request->input('persediaan_id') !== 'all') {
            $item = Persediaan::findOrFail($request->input('persediaan_id'));
            $items = collect([$item]);
            $slug = Str::slug($item->nama_barang ?: $item->kode_barang, '_');
            $baseName = 'Kartu_Persediaan_' . ($slug !== '' ? $slug : 'Barang_' . $item->id) . '_' . ($tahun ?: 'Semua_Tahun');
        } else {
            $query = Persediaan::where(function ($w) {
                $w->where('kode_kategori', '!=', 'BLN')->orWhereNull('kode_kategori');
            });

            $kodeKategori = $request->filled('kode_kategori')
                ? $request->input('kode_kategori')
                : ($request->filled('kategori') ? $request->input('kategori') : null);
            if ($kodeKategori) {
                $query->where('kode_kategori', $kodeKategori);
            }

            if ($request->filled('search')) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('nama_barang', 'like', "%{$search}%")
                        ->orWhere('kode_unik_barang', 'like', "%{$search}%")
                        ->orWhere('kode_barang', 'like', "%{$search}%")
                        ->orWhere('kategori', 'like', "%{$search}%");
                });
            }

            $items = $query->orderBy('nama_barang', 'asc')->orderBy('kode_barang', 'asc')->orderBy('id', 'asc')->get();
            $baseName = 'Kartu_Persediaan_Semua_Barang_' . ($tahun ?: 'Semua_Tahun');
        }

        $cards = KartuPersediaanService::buildCardsForItems($items, $tahun);
        $signers = KartuPersediaanService::resolveSigners(auth()->user());

        return compact('cards', 'signers', 'tahun', 'baseName');
    }

    /**
     * Download Kartu Persediaan PDF (per barang atau seluruh barang 1 halaman per barang).
     */
    public function downloadKartuPersediaanPdf(Request $request)
    {
        $payload = $this->resolveKartuPersediaanPayload($request);
        if (empty($payload['cards'])) {
            return back()->with('error', 'Tidak ada data barang persediaan untuk mencetak Kartu Persediaan.');
        }

        $pdf = PDF::loadView('adminpersediian.pdf_kartu_persediaan', [
            'cards'   => $payload['cards'],
            'signers' => $payload['signers'],
        ])->setPaper('a4', 'portrait');

        return $pdf->download($payload['baseName'] . '.pdf');
    }

    /**
     * Download Kartu Persediaan Excel (.xlsx) per barang / multi-sheet semua barang.
     */
    public function downloadKartuPersediaanExcel(Request $request)
    {
        $payload = $this->resolveKartuPersediaanPayload($request);
        if (empty($payload['cards'])) {
            return back()->with('error', 'Tidak ada data barang persediaan untuk mengunduh Kartu Persediaan.');
        }

        return Excel::download(
            new KartuPersediaanExport($payload['cards'], $payload['signers']),
            $payload['baseName'] . '.xlsx'
        );
    }

    // LAPORAN TRANSAKSI MASUK

    /**
     * Bangun query filter Laporan Transaksi Masuk (web & PDF agar selalu sinkron).
     */
    private function buildLaporanTransaksiMasukQuery(Request $request): array
    {
        $query = TransaksiMasukPersediaan::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $isSqlite = DB::connection()->getDriverName() === 'sqlite';
            $concatSql = $isSqlite
                ? "(kode_kategori || '-' || kode_barang) like ?"
                : "CONCAT(kode_kategori, '-', kode_barang) like ?";

            $query->where(function ($q) use ($search, $concatSql) {
                $q->where('kode_barang', 'like', '%' . $search . '%')
                    ->orWhere('nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('kode_kategori', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhereRaw($concatSql, ['%' . $search . '%']);
            });
        }

        $dates = $this->parseDateRangeFilter($request);
        $this->applyDateRangeToQuery($query, 'tanggal_input', $dates);

        if ($request->filled('kode_kategori')) {
            $query->where('kode_kategori', $request->kode_kategori);
        }

        return array_merge(['query' => $query], $dates);
    }

    public function laporanTransaksiMasuk(Request $request)
    {
        $filtered = $this->buildLaporanTransaksiMasukQuery($request);
        $query = $filtered['query'];
        $tanggalMulai = $filtered['tanggalMulai'];
        $tanggalSelesai = $filtered['tanggalSelesai'];
        $tanggalInput = $filtered['tanggalInput'];

        // Hitung Summary (TOTAL) BERDASARKAN FILTER SEBELUM PAGINATION
        $stats = [
            'total_transaksi' => (clone $query)->count(),
            'total_nilai'     => (float) (clone $query)->sum('total'),
            'total_item'      => (int) (clone $query)->sum('jumlah_masuk'),
        ];

        $transaksi = $query->latest('tanggal_input')->latest('id')->paginate(10)->withQueryString();

        return view('adminpersediian.laporan_transaksimasuk', compact(
            'transaksi',
            'stats',
            'tanggalMulai',
            'tanggalSelesai',
            'tanggalInput'
        ));
    }

    /**
     * Download Laporan Transaksi Masuk PDF
     */
    public function downloadLaporanTransaksiMasuk(Request $request)
    {
        $filtered = $this->buildLaporanTransaksiMasukQuery($request);
        $query = $filtered['query'];
        $tanggalMulai = $filtered['tanggalMulai'];
        $tanggalSelesai = $filtered['tanggalSelesai'];
        $tanggalInput = $filtered['tanggalInput'];

        $transaksi = $query->latest('tanggal_input')->latest('id')->get(); // Semua data untuk PDF

        $stats = [
            'total_transaksi' => $transaksi->count(),
            'total_nilai'     => (float) $transaksi->sum('total'),
            'total_item'      => (int) $transaksi->sum('jumlah_masuk'),
        ];

        $pdf = PDF::loadView('adminpersediian.laporan_transaksimasuk_pdf', compact(
            'transaksi',
            'stats',
            'tanggalMulai',
            'tanggalSelesai',
            'tanggalInput'
        ));

        $periodeSuffix = $this->buildDateRangeFilenameSuffix($filtered);

        $filename = 'Laporan_Transaksi_Masuk_' . $periodeSuffix . '.pdf';

        return $pdf->download($filename);
    }
    /**
     * Bangun query filter Laporan Transaksi Keluar (web & PDF agar selalu sinkron).
     */
    private function buildLaporanTransaksiKeluarQuery(Request $request): array
    {
        $hasPermintaanIdCol = \Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'permintaan_persediaan_id');
        $hasNomorTransaksiCol = \Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'nomor_transaksi');
        $hasKeteranganCol = \Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'keterangan');

        $relations = ['persediaan', 'user'];
        if ($hasPermintaanIdCol) {
            $relations[] = 'permintaanPersediaan.user';
            $relations[] = 'permintaanPersediaan.items';
        }

        $query = TransaksiKeluarPersediaan::with($relations);

        if ($request->filled('search')) {
            $search = $request->search;
            $reqIdMatch = preg_match('/^REQ-?0*(\d+)$/i', trim($search), $m) ? (int) $m[1] : null;
            $query->where(function ($q) use ($search, $hasNomorTransaksiCol, $hasKeteranganCol, $hasPermintaanIdCol, $reqIdMatch) {
                $q->where('kode_barang', 'like', '%' . $search . '%')
                    ->orWhere('nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('kode_kategori', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', '%' . $search . '%'));
                if ($hasNomorTransaksiCol) {
                    $q->orWhere('nomor_transaksi', 'like', '%' . $search . '%');
                }
                if ($hasKeteranganCol) {
                    $q->orWhere('keterangan', 'like', '%' . $search . '%');
                }
                if ($hasPermintaanIdCol) {
                    $q->orWhereHas('permintaanPersediaan', function ($p) use ($search) {
                        $p->where('tujuan_penggunaan', 'like', '%' . $search . '%')
                            ->orWhereHas('user', fn($u) => $u->where('name', 'like', '%' . $search . '%'));
                    });
                    if ($reqIdMatch !== null) {
                        $q->orWhere('permintaan_persediaan_id', $reqIdMatch);
                    }
                }
            });
        }

        $dates = $this->parseDateRangeFilter($request);
        $this->applyDateRangeToQuery($query, 'tanggal_input', $dates);

        if ($request->filled('kode_kategori')) {
            $query->where('kode_kategori', $request->kode_kategori);
        }

        return array_merge(['query' => $query], $dates);
    }

    /**
     * LAPORAN TRANSAKSI KELUAR - Index dengan chart & stats
     */
    public function laporanTransaksiKeluar(Request $request)
    {
        $filtered = $this->buildLaporanTransaksiKeluarQuery($request);
        $query = $filtered['query'];
        $tanggalMulai = $filtered['tanggalMulai'];
        $tanggalSelesai = $filtered['tanggalSelesai'];
        $tanggalInput = $filtered['tanggalInput'];

        // 2. Hitung Summary (TOTAL) BERDASARKAN FILTER SEBELUM PAGINATION
        $totalTransaksi = (clone $query)->count();
        $totalItem      = (int) (clone $query)->sum('jumlah_keluar');
        $totalNilai     = (int) (clone $query)->sum('total');

        // 3. Eksekusi Pagination
        $transaksi = $query->latest('tanggal_input')->latest('id')->paginate(10)->withQueryString();

        // 📊 CHART & STATS DATA
        $chartData = [];

        // 1. Chart: Total Keluar per Bulan (12 bulan terakhir)
        $startDate = now()->subMonths(11)->startOfMonth();
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $dateFormatRaw = $isSqlite 
            ? "strftime('%Y-%m', tanggal_input) as bulan"
            : 'DATE_FORMAT(tanggal_input, "%Y-%m") as bulan';

        $monthlyData = TransaksiKeluarPersediaan::selectRaw("
                {$dateFormatRaw},
                SUM(jumlah_keluar) as total_jumlah,
                SUM(total) as total_nilai
            ")
            ->where('tanggal_input', '>=', $startDate)
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->get()
            ->keyBy('bulan');

        $chartData['monthly'] = [
            'labels' => [],
            'jumlah_data' => [],
            'nilai_data' => []
        ];

        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i)->format('Y-m');
            $monthName = now()->subMonths($i)->translatedFormat('M Y');

            $chartData['monthly']['labels'][] = $monthName;
            $chartData['monthly']['jumlah_data'][] = (int)($monthlyData[$date]->total_jumlah ?? 0);
            $chartData['monthly']['nilai_data'][] = (int)($monthlyData[$date]->total_nilai ?? 0);
        }

        // 2. Top 5 Kategori (berdasarkan jumlah keluar)
        $chartData['top_kategori'] = TransaksiKeluarPersediaan::selectRaw('
                kode_kategori, kategori,
                COUNT(*) as total_transaksi,
                SUM(jumlah_keluar) as total_jumlah,
                SUM(total) as total_nilai
            ')
            ->where('tanggal_input', '>=', now()->subMonths(3))
            ->groupBy('kode_kategori', 'kategori')
            ->orderByDesc('total_jumlah')
            ->limit(5)
            ->get();

        // 3. Summary Stats (Dimasukkan ke chartData jika Anda memakainya di view)
        $chartData['summary'] = [
            'total_transaksi'     => $totalTransaksi,
            'total_jumlah'        => $totalItem,
            'total_nilai'         => $totalNilai,
            'rata_rata_transaksi' => $totalTransaksi > 0 ? $totalNilai / $totalTransaksi : 0,
        ];

        $fifoEnabled = PersediaanBatchService::isFifoEnabled();
        $keluarMetaMap = \App\Services\KartuPersediaanService::resolveKeluarDisplayMap($transaksi);

        // Pastikan variabel total & rentang tanggal juga di-passing sebagai variabel terpisah
        return view('adminpersediian.laporan_transaksikeluar', compact(
            'transaksi',
            'chartData',
            'totalTransaksi',
            'totalItem',
            'totalNilai',
            'tanggalMulai',
            'tanggalSelesai',
            'tanggalInput',
            'fifoEnabled',
            'keluarMetaMap'
        ));
    }

    /**
     * Download Laporan Transaksi Keluar PDF
     */
    public function downloadLaporanTransaksiKeluarPdf(Request $request)
    {
        $filtered = $this->buildLaporanTransaksiKeluarQuery($request);
        $query = $filtered['query'];
        $tanggalMulai = $filtered['tanggalMulai'];
        $tanggalSelesai = $filtered['tanggalSelesai'];
        $tanggalInput = $filtered['tanggalInput'];

        // Ambil semua data tanpa pagination
        $transaksi = $query->orderBy('tanggal_input', 'desc')->orderBy('id', 'desc')->get();
        $fifoEnabled = PersediaanBatchService::isFifoEnabled();
        $keluarMetaMap = \App\Services\KartuPersediaanService::resolveKeluarDisplayMap($transaksi);

        // Generate PDF
        $pdf = Pdf::loadView('adminpersediian.pdf_laporan_transaksi_keluar', compact(
            'transaksi',
            'tanggalMulai',
            'tanggalSelesai',
            'tanggalInput',
            'fifoEnabled',
            'keluarMetaMap'
        ))->setPaper('A4', 'landscape');

        $periodeSuffix = $this->buildDateRangeFilenameSuffix($filtered);

        return $pdf->download('Laporan_Transaksi_Keluar_' . $periodeSuffix . '.pdf');
    }

    /**
     * Download Laporan Permintaan Persediaan (PDF)
     */
    public function downloadLaporanPermintaan(Request $request)
    {
        $filtered = $this->buildLaporanPermintaanQuery($request);
        $query = $filtered['query'];
        $tanggalMulai = $filtered['tanggalMulai'];
        $tanggalSelesai = $filtered['tanggalSelesai'];
        $tanggalInput = $filtered['tanggalInput'];
        $jenisTanggal = $filtered['jenisTanggal'];

        // Ambil semua data sesuai filter tanpa pagination
        $permintaan = $query->orderBy($jenisTanggal, 'desc')->orderBy('id', 'desc')->get();

        // Hitung total item yang disetujui untuk laporan
        $totalItemDisetujui = $permintaan->whereIn('status', ['disetujui', 'disetujui_kasubag'])->sum(function ($item) {
            $dItems = $item->items ?? collect();
            return $dItems->count() > 0
                ? $dItems->sum(fn($d) => $d->jumlah_disetujui ?? $d->jumlah_diminta)
                : ($item->jumlah_disetujui ?? $item->jumlah_diminta);
        });
        $totalTransaksiDisetujui = $permintaan->whereIn('status', ['disetujui', 'disetujui_kasubag'])->count();

        // Generate PDF
        $pdf = Pdf::loadView('adminpersediian.pdf_laporan_permintaan', compact(
            'permintaan',
            'totalItemDisetujui',
            'totalTransaksiDisetujui',
            'tanggalMulai',
            'tanggalSelesai',
            'tanggalInput',
            'jenisTanggal'
        ))->setPaper('A4', 'landscape');

        $periodeSuffix = $this->buildDateRangeFilenameSuffix($filtered);

        return $pdf->download('Laporan_Permintaan_Persediaan_' . $periodeSuffix . '.pdf');
    }
}
