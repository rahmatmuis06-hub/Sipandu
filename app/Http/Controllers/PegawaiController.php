<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\PeminjamanBarang;
use App\Models\DetailPeminjamanBarang;
use App\Models\PengembalianBarang;
use App\Models\PeminjamanKendaraan;
use App\Models\PengembalianKendaraan;
use App\Models\AssetTetap;
use App\Models\PermintaanPersediaan;
use App\Models\DetailPermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\BarangLainnya;
use App\Models\BarangLainnyaUnit;
use App\Models\PeminjamanBarangLainnya;
use App\Models\PengembalianBarangLainnya;
use App\Models\User;
use App\Services\BarangLainnyaUnitService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;

class PegawaiController extends Controller
{
    public function __construct()
    {
        // $this->middleware('auth');
    }

    /**
     * Dashboard Pegawai
     */
    public function dashboard()
    {
        // ... (Kode dashboard Anda tetap sama, tidak ada error di sini) ...
        $userId = Auth::id();

        $statBarang = PeminjamanBarang::where('user_id', $userId)->count();
        $barangPending = PeminjamanBarang::where('user_id', $userId)
            ->whereIn('status', ['pending', 'diteruskan_kasubag'])->count();
        $barangSetuju = PeminjamanBarang::where('user_id', $userId)->where('status', 'disetujui')->count();

        $statKendaraan = PeminjamanKendaraan::where('user_id', $userId)->count();
        $kendaraanPending = PeminjamanKendaraan::where('user_id', $userId)->where('status', 'pending')->count();
        $kendaraanSetuju = PeminjamanKendaraan::where('user_id', $userId)->where('status', 'disetujui')->count();

        $statGedung = 0; $gedungPending = 0; $gedungSetuju = 0;
        $statPersediaan = 0; $persediaanPending = 0; $persediaanSetuju = 0;
        if (Schema::hasTable('permintaan_persediaan')) {
            $statPersediaan = PermintaanPersediaan::where('user_id', $userId)->count();
            $persediaanPending = PermintaanPersediaan::where('user_id', $userId)->whereIn('status', ['pending', 'dalam_review'])->count();
            $persediaanSetuju = PermintaanPersediaan::where('user_id', $userId)->whereIn('status', ['disetujui', 'disetujui_kasubag'])->count();
        }

        // ⚡ Peminjaman Barang Lainnya (Kabel Roll, Stopkontak, Steker, Colokan, dll)
        $this->ensureBarangLainnyaTable();
        $statBarangLainnya = 0;
        $barangLainnyaPending = 0;
        $barangLainnyaSetuju = 0;
        $riwayatLainnya = collect([]);

        if (Schema::hasTable('peminjaman_barang_lainnya')) {
            $statBarangLainnya = PeminjamanBarangLainnya::where('user_id', $userId)->count();
            $barangLainnyaPending = PeminjamanBarangLainnya::where('user_id', $userId)->where('status', 'pending')->count();
            $barangLainnyaSetuju = PeminjamanBarangLainnya::where('user_id', $userId)->where('status', 'disetujui')->count();

            $riwayatLainnya = PeminjamanBarangLainnya::where('user_id', $userId)
                ->latest()->take(5)->get()->map(function ($item) {
                    return [
                        'tipe' => 'Barang Lainnya',
                        'nama_item' => $item->nama_barang,
                        'status' => $item->status,
                        'tanggal' => $item->created_at
                    ];
                });
        }

        $riwayatBarang = PeminjamanBarang::where('user_id', $userId)
            ->latest()->take(5)->get()->map(function ($item) {
                return [
                    'tipe' => 'Barang',
                    'nama_item' => $item->nama_barang,
                    'status' => $item->status,
                    'tanggal' => $item->created_at
                ];
            });

        $riwayatKendaraan = PeminjamanKendaraan::where('user_id', $userId)
            ->latest()->take(5)->get()->map(function ($item) {
                return [
                    'tipe' => 'Kendaraan',
                    'nama_item' => $item->merek ?? $item->nama_barang ?? 'Kendaraan Dinas',
                    'status' => $item->status,
                    'tanggal' => $item->created_at
                ];
            });

        $riwayatTerbaru = collect($riwayatBarang)
            ->merge($riwayatKendaraan)
            ->merge($riwayatLainnya)
            ->sortByDesc('tanggal')
            ->take(5);

        return view('pegawai.dashbord', compact(
            'statBarang', 'barangPending', 'barangSetuju', 'statKendaraan', 'kendaraanPending', 'kendaraanSetuju',
            'statGedung', 'gedungPending', 'gedungSetuju', 'statPersediaan', 'persediaanPending', 'persediaanSetuju',
            'statBarangLainnya', 'barangLainnyaPending', 'barangLainnyaSetuju', 'riwayatTerbaru'
        ));
    }

    /**
     * Peminjaman Barang
     */
    public function peminjamanBarang(Request $request)
    {
        $asetTetap = AssetTetap::excludeKendaraan()
            ->where('status', 'Tersedia')
            ->whereRaw("LOWER(COALESCE(kondisi, '')) != ?", ['rusak berat'])
            ->orderBy('nama_barang', 'asc')
            ->orderBy('kode_barang', 'asc')
            ->orderByRaw('CASE WHEN nup IS NULL OR nup = "" THEN 1 ELSE 0 END, CAST(nup AS UNSIGNED) ASC, nup ASC')
            ->get();

        $groupedAsetTetap = $asetTetap
            ->groupBy('kode_barang')
            ->map(function ($group, $kodeBarang) {
                $first = $group->first();
                $units = $group->map(fn ($item) => [
                    'id'          => $item->id,
                    'kode_barang' => $item->kode_barang,
                    'nup'         => (string) ($item->nup ?? ''),
                    'nama_barang' => $item->nama_barang,
                    'merek'       => $item->merek ?: '-',
                    'kategori'    => $item->kategori ?: 'Umum',
                    'lokasi'      => $item->lokasi ?: '-',
                    'kondisi'     => $item->kondisi ?: 'baik',
                    'jumlah'      => max(1, (int) ($item->jumlah ?? 1)),
                ])->values()->all();

                return [
                    'kode_barang' => (string) $kodeBarang,
                    'nama_barang' => $first->nama_barang,
                    'kategori'    => $first->kategori ?: 'Umum',
                    'merek_list'  => $group->pluck('merek')->filter()->unique()->values()->implode(', ') ?: '-',
                    'total_nup'   => count($units),
                    'total_unit'  => array_sum(array_column($units, 'jumlah')),
                    'units'       => $units,
                ];
            })
            ->values()
            ->all();

        $riwayat = PeminjamanBarang::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pegawai.peminjaman_barang', compact('asetTetap', 'groupedAsetTetap', 'riwayat'));
    }

    public function storePeminjamanBarang(Request $request)
    {
        $statusAktifBarang = ['pending', 'diteruskan_kasubag', 'disetujui', 'disetujui_admin', 'proses_pengembalian'];

        // Skenario 1: Multi-Item
        if ($request->has('items') && is_array($request->items)) {
            $request->validate([
                'items' => 'required|array|min:1',
                'items.*.kode_barang' => 'required|string',
                'items.*.nup' => 'nullable|string',
                'items.*.jumlah' => 'required|integer|min:1',
                'tanggal_peminjaman' => 'required|date|after_or_equal:today',
                'tanggal_pengembalian' => 'required|date|after_or_equal:tanggal_peminjaman',
                'deskripsi_peruntukan' => 'required|string',
            ], [
                'items.required' => 'Daftar barang pinjaman tidak boleh kosong. Silakan tambahkan minimal 1 barang.',
                'items.min' => 'Silakan tambahkan minimal 1 barang ke dalam daftar pinjaman.',
                'tanggal_peminjaman.required' => 'Tanggal peminjaman wajib diisi.',
                'tanggal_peminjaman.after_or_equal' => 'Tanggal peminjaman boleh hari ini atau setelahnya.',
                'tanggal_pengembalian.required' => 'Tanggal pengembalian wajib diisi.',
                'tanggal_pengembalian.after_or_equal' => 'Tanggal pengembalian harus sama dengan atau setelah tanggal pinjam.',
                'deskripsi_peruntukan.required' => 'Tujuan penggunaan barang wajib diisi.',
            ]);

            // Validasi kendaraan, duplikasi NUP, stok, bentrok & ambil detail setiap item
            $collectedItems = [];
            $seenKeys = [];
            foreach ($request->items as $item) {
                $kodeBarang = $item['kode_barang'];
                $nup = $item['nup'] ?? null;
                $jumlah = (int)$item['jumlah'];

                $aset = AssetTetap::where('kode_barang', $kodeBarang)
                    ->when($nup !== null && $nup !== '', fn($q) => $q->where('nup', $nup))
                    ->first();

                if (!$aset) {
                    return back()->withErrors(['items' => "Aset {$kodeBarang} tidak ditemukan dalam sistem."])->withInput();
                }

                if ($aset->isKendaraan()) {
                    return back()->withErrors([
                        'items' => "Aset {$aset->nama_barang} ({$aset->kode_barang}) termasuk kategori kendaraan dan tidak dapat dipinjam melalui Peminjaman Barang. Silakan ajukan melalui menu Peminjaman Kendaraan."
                    ])->withInput();
                }

                $resolvedNup = (string) ($nup !== null && $nup !== '' ? $nup : ($aset->nup ?? ''));
                $pairKey = $kodeBarang . '|' . $resolvedNup;
                if (isset($seenKeys[$pairKey])) {
                    $labelNup = $resolvedNup !== '' ? $resolvedNup : '-';
                    return back()->withErrors([
                        'items' => "NUP {$labelNup} untuk barang {$aset->nama_barang} ({$kodeBarang}) dipilih lebih dari sekali dalam daftar pinjaman."
                    ])->withInput();
                }
                $seenKeys[$pairKey] = true;

                $stokAset = (int) ($aset->jumlah ?? 0);
                if ($stokAset > 0 && $jumlah > $stokAset) {
                    $labelNup = $aset->nup ?: '-';
                    return back()->withErrors([
                        'items' => "Jumlah pinjam untuk {$aset->nama_barang} (NUP: {$labelNup}) melebihi stok unit NUP tersebut ({$stokAset} unit). Untuk meminjam lebih dari 1 unit barang yang sama, silakan pilih NUP lainnya."
                    ])->withInput();
                }

                // Cek bentrok di detail_peminjaman_barang
                $bentrokDetail = DetailPeminjamanBarang::where('kode_barang', $kodeBarang)
                    ->when($nup, fn($q) => $q->where('nup', $nup))
                    ->whereHas('peminjamanBarang', function($q) use ($statusAktifBarang, $request) {
                        $q->whereIn('status', $statusAktifBarang)
                          ->whereDate('tanggal_peminjaman', '<=', $request->tanggal_pengembalian)
                          ->whereDate('tanggal_pengembalian', '>=', $request->tanggal_peminjaman);
                    })->exists();

                // Cek bentrok di peminjaman_barang legacy
                $bentrokLegacy = PeminjamanBarang::where('kode_barang', $kodeBarang)
                    ->when($nup, fn($q) => $q->where('nup', $nup))
                    ->whereIn('status', $statusAktifBarang)
                    ->where(function ($query) use ($request) {
                        $query->whereDate('tanggal_peminjaman', '<=', $request->tanggal_pengembalian)
                              ->whereDate('tanggal_pengembalian', '>=', $request->tanggal_peminjaman);
                    })->exists();

                if ($bentrokDetail || $bentrokLegacy) {
                    $labelNup = $nup ? " (NUP: {$nup})" : "";
                    return back()->withErrors([
                        'items' => "Barang {$kodeBarang}{$labelNup} sudah memiliki jadwal peminjaman pada rentang tanggal tersebut. Silakan pilih NUP lain atau hapus dari daftar."
                    ])->withInput();
                }

                // Cek belum dikembalikan
                $belumKembali = DetailPeminjamanBarang::where('kode_barang', $kodeBarang)
                    ->when($nup, fn($q) => $q->where('nup', $nup))
                    ->whereHas('peminjamanBarang', function($q) use ($statusAktifBarang, $request) {
                        $q->whereIn('status', $statusAktifBarang)
                          ->whereDate('tanggal_pengembalian', '<', $request->tanggal_peminjaman);
                    })->exists();

                if (!$belumKembali) {
                    $belumKembali = PeminjamanBarang::where('kode_barang', $kodeBarang)
                        ->when($nup, fn($q) => $q->where('nup', $nup))
                        ->whereIn('status', $statusAktifBarang)
                        ->whereDate('tanggal_pengembalian', '<', $request->tanggal_peminjaman)
                        ->exists();
                }

                if ($belumKembali) {
                    $labelNup = $nup ? " (NUP: {$nup})" : "";
                    return back()->withErrors([
                        'items' => "Barang {$kodeBarang}{$labelNup} belum dikembalikan oleh peminjam sebelumnya."
                    ])->withInput();
                }

                $collectedItems[] = [
                    'aset' => $aset,
                    'jumlah' => $jumlah,
                    'nup' => $nup ?? $aset->nup,
                ];
            }

            // Simpan Parent & Detail dalam Transaction
            $peminjaman = DB::transaction(function () use ($request, $collectedItems) {
                $first = $collectedItems[0]['aset'];
                $totalJumlah = array_sum(array_column($collectedItems, 'jumlah'));
                $totalItemCount = count($collectedItems);
                $uniqueKodes = count(array_unique(array_map(fn ($c) => $c['aset']->kode_barang, $collectedItems)));

                if ($totalItemCount > 1 && $uniqueKodes === 1) {
                    $nupList = array_map(fn ($c) => (string) ($c['nup'] ?: '-'), $collectedItems);
                    $namaBarangHeader = "{$first->nama_barang} ({$totalItemCount} Unit)";
                    $parentNup = count($nupList) <= 5
                        ? implode(', ', $nupList)
                        : implode(', ', array_slice($nupList, 0, 4)) . ' (+' . (count($nupList) - 4) . ' NUP)';
                    $parentKategori = $first->kategori ?? '-';
                    $parentMerek = $first->merek ?? '-';
                } else {
                    $namaBarangHeader = $totalItemCount > 1
                        ? "{$first->nama_barang} (+ " . ($totalItemCount - 1) . " barang lainnya)"
                        : $first->nama_barang;
                    $parentNup = $totalItemCount > 1 ? 'Multi-NUP' : ($collectedItems[0]['nup'] ?? '-');
                    $parentKategori = $totalItemCount > 1 ? 'Multi-Item' : ($first->kategori ?? '-');
                    $parentMerek = $totalItemCount > 1 ? 'Beragam' : ($first->merek ?? '-');
                }

                $parent = PeminjamanBarang::create([
                    'user_id' => Auth::id(),
                    'nama_barang' => $namaBarangHeader,
                    'kode_barang' => $first->kode_barang,
                    'nup' => $parentNup,
                    'kategori' => $parentKategori,
                    'merek' => $parentMerek,
                    'jumlah' => $totalJumlah,
                    'request_date' => now(),
                    'tanggal_peminjaman' => $request->tanggal_peminjaman,
                    'tanggal_pengembalian' => $request->tanggal_pengembalian,
                    'deskripsi_peruntukan' => $request->deskripsi_peruntukan,
                    'status' => 'pending',
                ]);

                foreach ($collectedItems as $item) {
                    $aset = $item['aset'];
                    DetailPeminjamanBarang::create([
                        'peminjaman_barang_id' => $parent->id,
                        'aset_tetap_id' => $aset->id,
                        'kode_barang' => $aset->kode_barang,
                        'nup' => $item['nup'] ?? $aset->nup,
                        'nama_barang' => $aset->nama_barang,
                        'merek' => $aset->merek,
                        'kategori' => $aset->kategori,
                        'jumlah' => $item['jumlah'],
                        'kondisi' => $aset->kondisi,
                    ]);
                }

                return $parent;
            });

            return back()->with('success', 'Permintaan peminjaman ' . count($collectedItems) . ' aset berhasil diajukan dan sedang menunggu persetujuan Admin.');
        }

        // Skenario 2: Single-Item Legacy Fallback
        if ($request->has('kode_barang') && str_contains($request->kode_barang, '|')) {
            [$kodeBarang, $nupParsed] = explode('|', $request->kode_barang, 2);
            $request->merge([
                'kode_barang' => $kodeBarang,
                'nup' => $request->filled('nup') ? $request->nup : $nupParsed
            ]);
        }

        $request->validate([
            'kode_barang' => 'required|exists:aset_tetap,kode_barang',
            'nup' => 'nullable',
            'jumlah' => 'required|integer|min:1',
            'tanggal_peminjaman' => 'required|date|after_or_equal:today',
            'tanggal_pengembalian' => 'required|date|after_or_equal:tanggal_peminjaman',
            'deskripsi_peruntukan' => 'required|string',
        ], [
            'kode_barang.required' => 'Silakan pilih aset yang ingin dipinjam.',
            'kode_barang.exists' => 'Aset yang dipilih tidak ditemukan dalam sistem.',
            'jumlah.required' => 'Jumlah barang yang diminta wajib diisi.',
            'jumlah.min' => 'Jumlah barang minimal 1 unit.',
            'tanggal_peminjaman.required' => 'Tanggal peminjaman wajib diisi.',
            'tanggal_peminjaman.after_or_equal' => 'Tanggal peminjaman boleh hari ini atau setelahnya.',
            'tanggal_pengembalian.required' => 'Tanggal pengembalian wajib diisi.',
            'tanggal_pengembalian.after_or_equal' => 'Tanggal pengembalian harus sama dengan atau setelah tanggal peminjaman (tidak boleh mundur/lebih awal dari tanggal pinjam).',
            'deskripsi_peruntukan.required' => 'Tujuan penggunaan barang wajib diisi.',
        ]);

        $aset = AssetTetap::where('kode_barang', $request->kode_barang)
            ->when($request->filled('nup'), fn($q) => $q->where('nup', $request->nup))
            ->first();

        if (!$aset) {
            return back()->withErrors(['kode_barang' => 'Aset yang dipilih tidak ditemukan dalam sistem.'])->withInput();
        }

        if ($aset->isKendaraan()) {
            return back()->withErrors([
                'kode_barang' => "Aset {$aset->nama_barang} ({$aset->kode_barang}) termasuk kategori kendaraan dan tidak dapat dipinjam melalui Peminjaman Barang. Silakan ajukan melalui menu Peminjaman Kendaraan."
            ])->withInput();
        }

        $stokAset = (int) ($aset->jumlah ?? 0);
        if ($stokAset > 0 && (int) $request->jumlah > $stokAset) {
            $labelNup = $aset->nup ?: '-';
            return back()->withErrors([
                'jumlah' => "Jumlah pinjam untuk {$aset->nama_barang} (NUP: {$labelNup}) melebihi stok unit NUP tersebut ({$stokAset} unit). Untuk meminjam lebih dari 1 unit barang yang sama, silakan pilih NUP lainnya."
            ])->withInput();
        }

        // Cek bentrok
        $bentrokTanggal = DetailPeminjamanBarang::where('kode_barang', $request->kode_barang)
            ->when($request->filled('nup'), fn($q) => $q->where('nup', $request->nup))
            ->whereHas('peminjamanBarang', function($q) use ($statusAktifBarang, $request) {
                $q->whereIn('status', $statusAktifBarang)
                  ->whereDate('tanggal_peminjaman', '<=', $request->tanggal_pengembalian)
                  ->whereDate('tanggal_pengembalian', '>=', $request->tanggal_peminjaman);
            })->exists();

        if (!$bentrokTanggal) {
            $bentrokTanggal = PeminjamanBarang::where('kode_barang', $request->kode_barang)
                ->when($request->filled('nup'), fn($q) => $q->where('nup', $request->nup))
                ->whereIn('status', $statusAktifBarang)
                ->where(function ($query) use ($request) {
                    $query->whereDate('tanggal_peminjaman', '<=', $request->tanggal_pengembalian)
                          ->whereDate('tanggal_pengembalian', '>=', $request->tanggal_peminjaman);
                })->exists();
        }

        if ($bentrokTanggal) {
            $labelNup = $request->filled('nup') ? ' (NUP: ' . $request->nup . ')' : '';
            return back()->withErrors([
                'kode_barang' => 'Barang ini' . $labelNup . ' sudah memiliki jadwal peminjaman/booking pada rentang tanggal tersebut. Silakan pilih NUP lain atau cek Riwayat Peminjaman Anda di sebelah kanan.'
            ])->withInput();
        }

        $peminjaman = DB::transaction(function() use ($request, $aset) {
            $parent = PeminjamanBarang::create([
                'user_id' => Auth::id(),
                'nama_barang' => $aset->nama_barang,
                'kode_barang' => $aset->kode_barang,
                'nup' => $aset->nup,
                'kategori' => $aset->kategori,
                'merek' => $aset->merek,
                'jumlah' => $request->jumlah,
                'request_date' => now(),
                'tanggal_peminjaman' => $request->tanggal_peminjaman,
                'tanggal_pengembalian' => $request->tanggal_pengembalian,
                'deskripsi_peruntukan' => $request->deskripsi_peruntukan,
                'status' => 'pending',
            ]);

            DetailPeminjamanBarang::create([
                'peminjaman_barang_id' => $parent->id,
                'aset_tetap_id' => $aset->id,
                'kode_barang' => $aset->kode_barang,
                'nup' => $aset->nup,
                'nama_barang' => $aset->nama_barang,
                'merek' => $aset->merek,
                'kategori' => $aset->kategori,
                'jumlah' => $request->jumlah,
                'kondisi' => $aset->kondisi,
            ]);

            return $parent;
        });

        return back()->with('success', 'Permintaan peminjaman aset berhasil dikirim dan sedang menunggu persetujuan Admin.');
    }

    public function detailPeminjaman($id)
    {
        $peminjaman = PeminjamanBarang::with(['user', 'items'])->findOrFail($id);
        if ($peminjaman->user_id !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        return response()->json(['success' => true, 'data' => $peminjaman]);
    }

    public function cancelPeminjaman($id)
    {
        $result = DB::transaction(function () use ($id) {
            $peminjaman = \App\Models\PeminjamanBarang::where('id', $id)
                ->where('user_id', \Illuminate\Support\Facades\Auth::id())
                ->lockForUpdate()
                ->first();

            if (!$peminjaman) {
                return ['status' => 404, 'payload' => ['success' => false, 'message' => 'Data tidak ditemukan.']];
            }

            if ($peminjaman->status !== 'pending') {
                return [
                    'status' => 422,
                    'payload' => [
                        'success' => false,
                        'message' => 'Peminjaman yang sudah diproses atau disetujui tidak dapat dibatalkan (status saat ini: ' . $peminjaman->status . ').',
                    ],
                ];
            }

            $peminjaman->status = 'dibatalkan';
            $peminjaman->save();

            return ['status' => 200, 'payload' => ['success' => true, 'message' => 'Peminjaman berhasil dibatalkan.']];
        });

        return response()->json($result['payload'], $result['status']);
    }

    /**
     * Pengembalian Barang
     */
    public function pengembalianBarang()
    {
        $peminjamanAktif = PeminjamanBarang::where('user_id', auth()->id())
            ->whereIn('status', ['disetujui', 'disetujui_admin', 'disetujui_kasubag'])
            ->get();

        $riwayat = PengembalianBarang::with('peminjamanBarang')
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        $view = view()->exists('pegawai.pengembalian_barang')
            ? 'pegawai.pengembalian_barang'
            : (view()->exists('pegawai.Pengembalian_barang') ? 'pegawai.Pengembalian_barang' : 'pegawai.pengembalian_barang');

        return view($view, compact('peminjamanAktif', 'riwayat'));
    }

    public function getPeminjamanJson($id)
    {
        $peminjaman = PeminjamanBarang::where('user_id', Auth::id())->findOrFail($id);
        return response()->json($peminjaman);
    }

    public function storePengembalianBarang(Request $request)
    {
        $request->validate([
            'peminjaman_barang_id' => 'required|exists:peminjaman_barang,id',
            'tanggal_pengembalian_aktual' => 'required|date',
            'jumlah_dikembalikan' => 'required|integer|min:1',
            'kondisi_barang' => 'required|string',
            'foto_sesudah' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $peminjaman = PeminjamanBarang::where('user_id', Auth::id())
            ->whereIn('status', ['disetujui', 'disetujui_admin', 'disetujui_kasubag'])
            ->findOrFail($request->peminjaman_barang_id);

        $fotoPath = null;
        if ($request->hasFile('foto_sesudah')) {
            $fotoPath = $request->file('foto_sesudah')->store('foto_pengembalian', 'public');
        }

        $statusMap = [
            'baik' => 'lengkap',
            'rusak-ringan' => 'rusak_ringan',
            'rusak-berat' => 'rusak_berat',
            'hilang' => 'hilang'
        ];

        PengembalianBarang::create([
            'peminjaman_barang_id' => $request->peminjaman_barang_id,
            'user_id' => auth()->id(),
            'tanggal_pengembalian_aktual' => $request->tanggal_pengembalian_aktual . ' ' . ($request->jam_pengembalian ?? '00:00:00'),
            'jumlah_dikembalikan' => $request->jumlah_dikembalikan,
            'kondisi_barang' => $request->kondisi_barang,
            'status_pengembalian' => $statusMap[$request->kondisi_barang] ?? 'lengkap',
            'catatan' => $request->catatan,
            'foto_sesudah' => $fotoPath,
            'status_verifikasi' => 'pending',
        ]);

        if ($request->jumlah_dikembalikan >= $peminjaman->jumlah) {
            $peminjaman->update(['status' => 'proses_pengembalian']);
        }

        return back()->with('success', 'Laporan pengembalian berhasil dikirim dan menunggu verifikasi Admin!');
    }

    public function showPengembalianJson($id)
    {
        $data = PengembalianBarang::with('peminjamanBarang')
            ->where('user_id', Auth::id())
            ->findOrFail($id);
        return response()->json(['success' => true, 'data' => $data]);
    }

    public function cancelPengembalian($id)
    {
        $pengembalian = PengembalianBarang::where('user_id', Auth::id())->findOrFail($id);
        if ($pengembalian->status_verifikasi === 'pending') {
            $pengembalian->peminjamanBarang?->update(['status' => 'disetujui']);
            $pengembalian->update([
                'status_verifikasi' => 'dibatalkan',
                'updated_at' => now()
            ]);
            return back()->with('success', 'Laporan pengembalian berhasil dibatalkan.');
        }
        return back()->with('error', 'Laporan yang sudah diverifikasi tidak dapat dibatalkan.');
    }

    /**
     * Permintaan Persediaan
     */
    public function permintaanPersediaan(Request $request)
    {
        $persediaan = Persediaan::select('id', 'kode_barang', 'nama_barang', 'jumlah', 'satuan', 'kategori')
            ->where('kode_kategori', '!=', 'BLN')
            ->where('kategori', '!=', 'Barang Lainnya')
            ->where('jumlah', '>', 0)
            ->orderBy('nama_barang')
            ->get();

        $riwayat = PermintaanPersediaan::where('user_id', Auth::id())
            ->with(['persediaan', 'items.persediaan'])
            ->latest()
            ->limit(10)
            ->get();

        return view('pegawai.permintaan_persediaan', compact('persediaan', 'riwayat'));
    }

    public function storePermintaanPersediaan(Request $request)
    {
        // 1. Skenario Multi-Item
        if ($request->has('items') && is_array($request->items)) {
            $request->validate([
                'items' => 'required|array|min:1',
                'items.*.persediaan_id' => 'required|exists:persediaan,id',
                'items.*.jumlah_diminta' => 'required|integer|min:1',
                'tanggal_permintaan' => 'required|date',
                'tujuan_penggunaan' => 'required|string|max:1000',
            ], [
                'items.required' => 'Daftar barang persediaan tidak boleh kosong.',
                'items.min' => 'Silakan pilih minimal 1 barang persediaan.',
                'tanggal_permintaan.required' => 'Tanggal permintaan wajib diisi.',
                'tujuan_penggunaan.required' => 'Tujuan penggunaan wajib diisi.',
            ]);

            $verifiedItems = [];
            $requestedPerPersediaan = [];
            foreach ($request->items as $it) {
                $persediaan = Persediaan::find($it['persediaan_id']);
                if (!$persediaan) {
                    return back()->withErrors(['items' => 'Barang tidak ditemukan!'])->withInput();
                }

                $jumlahSedangDiproses = (int) PermintaanPersediaan::where('persediaan_id', $persediaan->id)
                    ->whereDoesntHave('items')
                    ->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag'])
                    ->sum(DB::raw('COALESCE(jumlah_disetujui, jumlah_diminta)'));

                $detailSedangDiproses = (int) DetailPermintaanPersediaan::where('persediaan_id', $persediaan->id)
                    ->whereHas('permintaanPersediaan', function($q) {
                        $q->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag']);
                    })->sum(DB::raw('COALESCE(jumlah_disetujui, jumlah_diminta)'));

                $totalAntrean = $jumlahSedangDiproses + $detailSedangDiproses;
                $sisaStokRiil = $persediaan->jumlah - $totalAntrean;
                $akumulasiDiminta = ($requestedPerPersediaan[$persediaan->id] ?? 0) + (int) $it['jumlah_diminta'];
                $requestedPerPersediaan[$persediaan->id] = $akumulasiDiminta;

                if ($akumulasiDiminta > $sisaStokRiil) {
                    return back()->withErrors([
                        'items' => "Stok barang '{$persediaan->nama_barang}' yang bisa diminta saat ini hanya {$sisaStokRiil} {$persediaan->satuan}. (Terdapat {$totalAntrean} {$persediaan->satuan} dalam antrean pengajuan pegawai lain)."
                    ])->withInput();
                }

                $verifiedItems[] = [
                    'persediaan' => $persediaan,
                    'jumlah_diminta' => (int)$it['jumlah_diminta'],
                ];
            }

            $permintaan = DB::transaction(function () use ($request, $verifiedItems) {
                $first = $verifiedItems[0]['persediaan'];
                $totalDiminta = array_sum(array_column($verifiedItems, 'jumlah_diminta'));
                $itemCount = count($verifiedItems);

                $namaHeader = $itemCount > 1 
                    ? "{$first->nama_barang} (+ " . ($itemCount - 1) . " barang lainnya)" 
                    : $first->nama_barang;

                $parent = PermintaanPersediaan::create([
                    'kode_barang' => $first->kode_barang,
                    'nama_barang' => $namaHeader,
                    'persediaan_id' => $first->id,
                    'user_id' => Auth::id(),
                    'jumlah_diminta' => $totalDiminta,
                    'satuan' => $itemCount > 1 ? 'Beragam' : $first->satuan,
                    'tanggal_permintaan' => $request->tanggal_permintaan,
                    'tujuan_penggunaan' => $request->tujuan_penggunaan,
                    'status' => 'pending',
                ]);

                foreach ($verifiedItems as $v) {
                    $p = $v['persediaan'];
                    DetailPermintaanPersediaan::create([
                        'permintaan_persediaan_id' => $parent->id,
                        'persediaan_id' => $p->id,
                        'kode_barang' => $p->kode_barang,
                        'nama_barang' => $p->nama_barang,
                        'satuan' => $p->satuan,
                        'jumlah_diminta' => $v['jumlah_diminta'],
                    ]);
                }

                return $parent;
            });

            return redirect()->route('pegawai.permintaan-persediaan')
                ->with('success', 'Permintaan ' . count($verifiedItems) . ' item persediaan berhasil dikirim! Menunggu persetujuan Admin Persediaan.');
        }

        // 2. Skenario Single-Item Fallback
        $request->validate([
            'persediaan_id' => 'required|exists:persediaan,id',
            'jumlah_diminta' => 'required|integer|min:1',
            'tanggal_permintaan' => 'required|date',
            'tujuan_penggunaan' => 'required|string|max:1000',
        ]);

        $persediaan = Persediaan::find($request->persediaan_id);

        if (!$persediaan) {
            return back()->withErrors(['persediaan_id' => 'Barang tidak ditemukan!'])->withInput();
        }

        $jumlahSedangDiproses = (int) PermintaanPersediaan::where('persediaan_id', $persediaan->id)
            ->whereDoesntHave('items')
            ->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag'])
            ->sum(DB::raw('COALESCE(jumlah_disetujui, jumlah_diminta)'));

        $detailSedangDiproses = (int) DetailPermintaanPersediaan::where('persediaan_id', $persediaan->id)
            ->whereHas('permintaanPersediaan', function($q) {
                $q->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag']);
            })->sum(DB::raw('COALESCE(jumlah_disetujui, jumlah_diminta)'));

        $sisaStokRiil = $persediaan->jumlah - ($jumlahSedangDiproses + $detailSedangDiproses);

        if ($request->jumlah_diminta > $sisaStokRiil) {
            return back()->withErrors([
                'persediaan_id' => "Maaf, sisa stok yang bisa diminta saat ini hanya {$sisaStokRiil} unit. (Terdapat " . ($jumlahSedangDiproses + $detailSedangDiproses) . " unit yang sedang dalam antrean pengajuan oleh pegawai lain)."
            ])->withInput();
        }

        $permintaan = DB::transaction(function() use ($request, $persediaan) {
            $parent = PermintaanPersediaan::create([
                'kode_barang' => $persediaan->kode_barang,           
                'nama_barang' => $persediaan->nama_barang,
                'persediaan_id' => $persediaan->id,               
                'user_id' => Auth::id(),
                'jumlah_diminta' => $request->jumlah_diminta,
                'satuan'=> $request->satuan ?? $persediaan->satuan,
                'tanggal_permintaan' => $request->tanggal_permintaan,
                'tujuan_penggunaan' => $request->tujuan_penggunaan,
                'status' => 'pending',
            ]);

            DetailPermintaanPersediaan::create([
                'permintaan_persediaan_id' => $parent->id,
                'persediaan_id' => $persediaan->id,
                'kode_barang' => $persediaan->kode_barang,
                'nama_barang' => $persediaan->nama_barang,
                'satuan' => $request->satuan ?? $persediaan->satuan,
                'jumlah_diminta' => $request->jumlah_diminta,
            ]);

            return $parent;
        });

        return redirect()->route('pegawai.permintaan-persediaan')
            ->with('success', 'Permintaan berhasil dikirim! Menunggu persetujuan Admin Persediaan.');
    }

    public function updatePermintaanPersediaan(Request $request, $id)
    {
        $request->validate([
            'items'                  => 'required|array|min:1',
            'items.*.persediaan_id'  => 'required|integer|exists:persediaan,id',
            'items.*.jumlah_diminta' => 'required|integer|min:1',
            'tanggal_permintaan'     => 'required|date',
            'tujuan_penggunaan'      => 'required|string|max:1000',
        ], [
            'items.required'              => 'Daftar barang persediaan tidak boleh kosong.',
            'items.min'                   => 'Silakan pilih minimal 1 barang persediaan.',
            'items.*.jumlah_diminta.min'  => 'Jumlah diminta minimal 1.',
            'tanggal_permintaan.required' => 'Tanggal permintaan wajib diisi.',
            'tujuan_penggunaan.required'  => 'Tujuan penggunaan wajib diisi.',
        ]);

        // Gabungkan item dengan persediaan_id yang sama sambil mempertahankan urutan input
        $aggregatedQty = [];
        foreach ($request->items as $it) {
            $pid = (int) $it['persediaan_id'];
            $qty = (int) $it['jumlah_diminta'];
            $aggregatedQty[$pid] = ($aggregatedQty[$pid] ?? 0) + $qty;
        }

        $result = DB::transaction(function () use ($request, $id, $aggregatedQty) {
            $permintaan = PermintaanPersediaan::where('user_id', Auth::id())
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($permintaan->status !== 'pending') {
                return ['error' => 'Permintaan yang sudah diproses admin tidak dapat diubah lagi.'];
            }

            $verifiedItems = [];
            foreach ($aggregatedQty as $persId => $qty) {
                $persediaan = Persediaan::whereKey($persId)->lockForUpdate()->first();
                if (!$persediaan || $persediaan->kode_kategori === 'BLN' || $persediaan->kategori === 'Barang Lainnya') {
                    return ['error' => 'Barang persediaan yang dipilih tidak ditemukan atau tidak valid.'];
                }

                $jumlahSedangDiproses = (int) PermintaanPersediaan::where('persediaan_id', $persediaan->id)
                    ->where('id', '!=', $permintaan->id)
                    ->whereDoesntHave('items')
                    ->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag'])
                    ->sum(DB::raw('COALESCE(jumlah_disetujui, jumlah_diminta)'));

                $detailSedangDiproses = (int) DetailPermintaanPersediaan::where('persediaan_id', $persediaan->id)
                    ->where('permintaan_persediaan_id', '!=', $permintaan->id)
                    ->whereHas('permintaanPersediaan', function ($q) {
                        $q->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag']);
                    })->sum(DB::raw('COALESCE(jumlah_disetujui, jumlah_diminta)'));

                $totalAntrean = $jumlahSedangDiproses + $detailSedangDiproses;
                $sisaStokRiil = (int) $persediaan->jumlah - $totalAntrean;

                if ($qty > $sisaStokRiil) {
                    return [
                        'error' => "Stok barang '{$persediaan->nama_barang}' yang bisa diminta saat ini hanya {$sisaStokRiil} {$persediaan->satuan}. (Terdapat {$totalAntrean} {$persediaan->satuan} dalam antrean pengajuan pegawai lain)."
                    ];
                }

                $verifiedItems[] = [
                    'persediaan'     => $persediaan,
                    'jumlah_diminta' => $qty,
                ];
            }

            $first = $verifiedItems[0]['persediaan'];
            $totalDiminta = array_sum(array_column($verifiedItems, 'jumlah_diminta'));
            $itemCount = count($verifiedItems);
            $namaHeader = $itemCount > 1
                ? "{$first->nama_barang} (+ " . ($itemCount - 1) . " barang lainnya)"
                : $first->nama_barang;

            $permintaan->update([
                'kode_barang'        => $first->kode_barang,
                'nama_barang'        => $namaHeader,
                'persediaan_id'      => $first->id,
                'jumlah_diminta'     => $totalDiminta,
                'satuan'             => $itemCount > 1 ? 'Beragam' : $first->satuan,
                'tanggal_permintaan' => $request->tanggal_permintaan,
                'tujuan_penggunaan'  => $request->tujuan_penggunaan,
            ]);

            $permintaan->items()->delete();

            foreach ($verifiedItems as $v) {
                $p = $v['persediaan'];
                DetailPermintaanPersediaan::create([
                    'permintaan_persediaan_id' => $permintaan->id,
                    'persediaan_id'            => $p->id,
                    'kode_barang'              => $p->kode_barang,
                    'nama_barang'              => $p->nama_barang,
                    'satuan'                   => $p->satuan,
                    'jumlah_diminta'           => $v['jumlah_diminta'],
                ]);
            }

            return ['permintaan' => $permintaan, 'count' => $itemCount];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error'])->withInput();
        }

        $reqCode = 'REQ-' . str_pad((string) $result['permintaan']->id, 4, '0', STR_PAD_LEFT);

        return redirect()->route('pegawai.permintaan-persediaan')
            ->with('success', "Permintaan {$reqCode} ({$result['count']} item) berhasil diperbarui! Menunggu persetujuan Admin Persediaan.");
    }

    public function detailPermintaanPersediaan($id)
    {
        $permintaan = PermintaanPersediaan::with(['persediaan', 'items', 'user', 'reviewedBy', 'approvedByKasubag'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        $permintaan->admin_approved_by = $permintaan->reviewedBy?->name;
        $permintaan->kasubag_approved_by = $permintaan->approvedByKasubag?->name;
        $permintaan->komentar_admin = $permintaan->komentar;

        return response()->json([
            'success' => true,
            'data' => $permintaan
        ]);
    }

    public function cancelPermintaanPersediaan($id)
    {
        $permintaan = PermintaanPersediaan::where('user_id', Auth::id())
            ->whereIn('status', ['pending'])
            ->findOrFail($id);

        $permintaan->update([
            'status' => 'dibatalkan',
            'updated_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Permintaan persediaan berhasil dibatalkan!'
        ]);
    }

    public function showPermintaanPersediaanJson($id)
    {
        $permintaan = PermintaanPersediaan::with(['persediaan', 'items.persediaan', 'user', 'reviewedBy', 'approvedByKasubag'])
            ->where('user_id', Auth::id())
            ->find($id);

        if (!$permintaan) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan']);
        }

        return response()->json(['success' => true, 'data' => $permintaan]);
    }


    /**
     * Peminjaman Kendaraan
     */
    public function peminjamanKendaraan()
    {
        $kendaraanQuery = AssetTetap::onlyKendaraan()
            ->where('status', 'Tersedia')
            ->whereRaw("LOWER(COALESCE(kondisi, '')) != ?", ['rusak berat']);

        if (Schema::hasTable('detail_kendaraan')) {
            $kendaraanQuery->with('detailKendaraan');
        }

        $kendaraan = $kendaraanQuery->orderBy('nama_barang', 'asc')->get();

        $riwayat = PeminjamanKendaraan::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pegawai.peminjaman_kendaraan', compact('kendaraan', 'riwayat'));
    }

    public function storePeminjamanKendaraan(Request $request)
    {
        $request->validate([
            'kode_barang' => 'required',
            'nup' => 'nullable', // Menambahkan NUP untuk kendaraan jika ada
            'jumlah' => 'required|integer|min:1',
            'tanggal_peminjaman' => 'required|date|after_or_equal:today',
            'tanggal_pengembalian' => 'required|date|after_or_equal:tanggal_peminjaman',
            'deskripsi_peruntukan' => 'required|string',
        ], [
            'tanggal_peminjaman.after_or_equal' => 'Tanggal peminjaman minimal hari ini.',
            'tanggal_pengembalian.after_or_equal' => 'Tanggal pengembalian harus sama atau setelah tanggal peminjaman.',
        ]);

        try {
            $statusAktifKendaraan = [
                'pending',
                'dalam_review',
                'diteruskan_kasubag',
                'disetujui',
                'proses_pengembalian',
            ];

            $hasDetailTable = Schema::hasTable('detail_kendaraan');
            $hasSnapshotColumns = Schema::hasColumn('peminjaman_kendaraan', 'nomor_polisi_saat_pinjam');

            $bookingError = DB::transaction(function () use ($request, $statusAktifKendaraan, $hasDetailTable, $hasSnapshotColumns) {
                // Kunci baris aset kendaraan agar pengajuan bersamaan pada kendaraan yang sama tidak lolos double-booking
                $asetQuery = AssetTetap::where('kode_barang', $request->kode_barang)
                    ->when($request->filled('nup'), function ($query) use ($request) {
                        return $query->where('nup', $request->nup);
                    })
                    ->lockForUpdate();

                if ($hasDetailTable) {
                    $asetQuery->with('detailKendaraan');
                }

                $aset = $asetQuery->first();

                if (!$aset) {
                    return 'Data aset kendaraan tidak ditemukan.';
                }

                if (!$aset->isKendaraan()) {
                    return 'Aset yang dipilih bukan kategori kendaraan dan tidak dapat dipinjam melalui menu ini. Silakan ajukan melalui menu Peminjaman Barang.';
                }

                $targetNup = $request->filled('nup') ? $request->nup : $aset->nup;

                // LAPIS 1: Cek Bentrok Tanggal (Menggunakan Kode Barang + NUP + Date termasuk status diteruskan_kasubag)
                $bentrokTanggal = PeminjamanKendaraan::where('kode_barang', $aset->kode_barang)
                    ->when($targetNup !== null && $targetNup !== '', function ($query) use ($targetNup) {
                        return $query->where('nup', $targetNup);
                    })
                    ->whereIn('status', $statusAktifKendaraan)
                    ->where(function ($query) use ($request) {
                        $query->whereDate('tanggal_peminjaman', '<=', $request->tanggal_pengembalian)
                              ->whereDate('tanggal_pengembalian', '>=', $request->tanggal_peminjaman);
                    })
                    ->exists();

                if ($bentrokTanggal) {
                    return 'Maaf, kendaraan ini sudah dibooking/dipinjam pada rentang tanggal tersebut.';
                }

                // LAPIS 2: Cek Kendaraan Belum Dikembalikan (termasuk status diteruskan_kasubag)
                $belumDikembalikan = PeminjamanKendaraan::where('kode_barang', $aset->kode_barang)
                    ->when($targetNup !== null && $targetNup !== '', function ($query) use ($targetNup) {
                        return $query->where('nup', $targetNup);
                    })
                    ->whereIn('status', $statusAktifKendaraan)
                    ->whereDate('tanggal_pengembalian', '<', $request->tanggal_peminjaman)
                    ->exists();

                if ($belumDikembalikan) {
                    return 'Tidak bisa dipinjam. Peminjam sebelumnya belum mengembalikan kendaraan ini.';
                }

                $peminjamanData = [
                    'user_id' => auth()->id(),
                    'nama_barang' => $aset->nama_barang,
                    'kode_barang' => $aset->kode_barang,
                    'nup' => $aset->nup,
                    'merek' => $aset->merek,
                    'jumlah' => $request->jumlah,
                    'tanggal_peminjaman' => $request->tanggal_peminjaman,
                    'tanggal_pengembalian' => $request->tanggal_pengembalian,
                    'deskripsi_peruntukan' => $request->deskripsi_peruntukan,
                    'status' => 'pending',
                ];

                // Cek apakah kolom snapshot kendaraan ada di tabel database sebelum menyimpan
                if ($hasSnapshotColumns) {
                    $peminjamanData['nomor_polisi_saat_pinjam'] = $aset->detailKendaraan->nomor_polisi ?? '-';
                    $peminjamanData['no_bpkb_saat_pinjam']      = $aset->detailKendaraan->no_bpkb ?? '-';
                    $peminjamanData['nomor_rangka_saat_pinjam'] = $aset->detailKendaraan->nomor_rangka ?? '-';
                    $peminjamanData['nomor_mesin_saat_pinjam']  = $aset->detailKendaraan->nomor_mesin ?? '-';
                }

                PeminjamanKendaraan::create($peminjamanData);

                return null;
            });

            if ($bookingError !== null) {
                return back()->withErrors(['kode_barang' => $bookingError])->withInput();
            }

            return back()->with('success', 'Permintaan peminjaman berhasil dikirim.');

        } catch (\Throwable $e) {
            Log::error('Error storePeminjamanKendaraan: ' . $e->getMessage(), [
                'exception' => $e
            ]);
            return back()->withErrors(['error' => 'Gagal memproses peminjaman: ' . $e->getMessage()])->withInput();
        }
    }

    public function showPeminjamanKendaraan($id)
    {
        $data = PeminjamanKendaraan::with('user')
            ->where('user_id', Auth::id())
            ->findOrFail($id);
        return response()->json(['success' => true, 'data' => $data]);
    }

    public function cancelPeminjamanKendaraan($id)
    {
        $data = PeminjamanKendaraan::where('id', $id)
            ->where('user_id', auth()->id())
            ->where('status', 'pending')
            ->firstOrFail();

        $data->update([
            'status' => 'dibatalkan',
            'updated_at' => now()
        ]);

        return response()->json(['success' => true, 'message' => 'Peminjaman kendaraan berhasil dibatalkan.']);
    }

    /**
     * Pengembalian Kendaraan
     */
    public function pengembalianKendaraan()
    {
        $peminjamanKendaraan = \App\Models\PeminjamanKendaraan::where('user_id', auth()->id())
            ->whereIn('status', ['disetujui']) 
            ->get();

        $pengembalianKendaraan = \App\Models\PengembalianKendaraan::with('peminjamanKendaraan')
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pegawai.pengembalian_kendaraan', compact('peminjamanKendaraan', 'pengembalianKendaraan'));
    }

    public function getPeminjamanKendaraanJson($id)
    {
        $peminjaman = PeminjamanKendaraan::where('user_id', Auth::id())->findOrFail($id);
        return response()->json($peminjaman);
    }

    public function storePengembalianKendaraan(Request $request)
    {
        $request->validate([
            'peminjaman_kendaraan_id' => 'required|exists:peminjaman_kendaraan,id',
            'tanggal_pengembalian_aktual' => 'required|date',
            'kondisi_kendaraan' => 'required|string',
            'foto_sebelum' => 'required|image|max:2048',
            'foto_sesudah' => 'required|image|max:2048',
        ]);

        $peminjaman = PeminjamanKendaraan::where('user_id', Auth::id())
            ->where('status', 'disetujui')
            ->findOrFail($request->peminjaman_kendaraan_id);

        if (in_array($peminjaman->status, ['proses_pengembalian', 'selesai', 'diterima'])) {
            return back()->withErrors(['Kendaraan ini sudah dilaporkan untuk dikembalikan.']);
        }

        $fotoSebelum = $request->file('foto_sebelum')->store('pengembalian_kendaraan/sebelum', 'public');
        $fotoSesudah = $request->file('foto_sesudah')->store('pengembalian_kendaraan/sesudah', 'public');

        $statusMap = [
            'baik' => 'lengkap',
            'rusak-ringan' => 'rusak_ringan',
            'rusak-berat' => 'rusak_berat',
            'hilang' => 'hilang'
        ];

        PengembalianKendaraan::create([
            'peminjaman_kendaraan_id' => $request->peminjaman_kendaraan_id,
            'user_id' => auth()->id(),
            'tanggal_pengembalian_aktual' => $request->tanggal_pengembalian_aktual,
            'kondisi_kendaraan' => $request->kondisi_kendaraan,
            'catatan' => $request->catatan,
            'foto_sebelum' => $fotoSebelum,
            'foto_sesudah' => $fotoSesudah,
            // 🐛 PERBAIKAN TYPO DI SINI: sebelumnya $request->kondisi_barang
            'status_pengembalian' => $statusMap[$request->kondisi_kendaraan] ?? 'lengkap', 
            'biaya_denda' => 0,
            'status_verifikasi' => 'pending',
        ]);

        $peminjaman->update(['status' => 'proses_pengembalian']);

        return back()->with('success', 'Laporan pengembalian kendaraan berhasil dikirim!');
    }

    public function showPengembalianKendaraanJson($id)
    {
        $data = PengembalianKendaraan::with('peminjamanKendaraan')
            ->where('user_id', Auth::id())
            ->findOrFail($id);
        return response()->json(['success' => true, 'data' => $data]);
    }

    public function cancelPengembalianKendaraan($id)
    {
        $pengembalian = PengembalianKendaraan::where('user_id', Auth::id())->findOrFail($id);
        
        // 🐛 PERBAIKAN DI SINI: sebelumnya 'diproses', seharusnya 'pending' sesuai saat create
        if ($pengembalian->status_verifikasi === 'pending') { 
            $pengembalian->peminjamanKendaraan?->update(['status' => 'disetujui']);
            $pengembalian->update([
                'status_verifikasi' => 'dibatalkan',
                'updated_at' => now()
            ]);
            return back()->with('success', 'Laporan pengembalian berhasil dibatalkan.');
        }
        return back()->with('error', 'Laporan yang sudah diverifikasi tidak dapat dibatalkan.');
    }

    /**
     * Pengaturan Akun
     */
    public function pengaturanAkun()
    {
        $pegawai = Auth::user();
        return view('pegawai.pengaturan_akun', compact('pegawai'));
    }

    /**
     * ⚡ Peminjaman Barang Lainnya (Khusus Colokan, Steker, Kabel Roll, Adaptor, dll)
     */
    public function peminjamanBarangLainnya(Request $request)
    {
        $this->ensureBarangLainnyaTable();
        BarangLainnyaUnitService::syncAllUnindexed();

        $barangLainnya = collect([]);
        $unitsByBarangId = [];

        if (Schema::hasTable('barang_lainnya')) {
            $barangLainnya = BarangLainnya::with('units')
                ->where('jumlah', '>', 0)
                ->orderBy('nama_barang', 'asc')
                ->get();

            $pendingCountByUnitId = [];
            if (Schema::hasTable('peminjaman_barang_lainnya')) {
                $pendingRows = PeminjamanBarangLainnya::where('status', 'pending')->get(['id', 'unit_ids']);
                foreach ($pendingRows as $row) {
                    if (is_array($row->unit_ids)) {
                        foreach ($row->unit_ids as $uid) {
                            $pendingCountByUnitId[(int) $uid] = ($pendingCountByUnitId[(int) $uid] ?? 0) + 1;
                        }
                    }
                }
            }

            foreach ($barangLainnya as $b) {
                $mapped = $b->units->map(function ($u) use ($pendingCountByUnitId) {
                    return [
                        'id'            => $u->id,
                        'kode_unit'     => $u->kode_unit,
                        'status'        => $u->status,
                        'keterangan'    => $u->keterangan,
                        'pending_count' => $pendingCountByUnitId[$u->id] ?? 0,
                    ];
                });

                // Urutkan unit sesuai kode_unit secara natural sort (1, 2, 3 ... 9, 10 / A, B, C)
                $unitsByBarangId[$b->id] = $mapped->sort(function ($a, $b) {
                    return strnatcasecmp((string) ($a['kode_unit'] ?? ''), (string) ($b['kode_unit'] ?? ''));
                })->values()->all();
            }
        }

        $riwayat = collect([]);
        if (Schema::hasTable('peminjaman_barang_lainnya')) {
            $riwayat = PeminjamanBarangLainnya::where('user_id', Auth::id())
                ->with('barangLainnya')
                ->orderBy('created_at', 'desc')
                ->get();
        }

        if (Schema::hasTable('barang_lainnya') && $riwayat->isNotEmpty()) {
            $missingBarangIds = $riwayat->pluck('barang_lainnya_id')
                ->filter()
                ->unique()
                ->diff(array_keys($unitsByBarangId))
                ->values()
                ->all();

            if (!empty($missingBarangIds)) {
                $extraBarangs = BarangLainnya::with('units')->whereIn('id', $missingBarangIds)->get();
                foreach ($extraBarangs as $eb) {
                    $mapped = $eb->units->map(function ($u) use ($pendingCountByUnitId) {
                        return [
                            'id'            => $u->id,
                            'kode_unit'     => $u->kode_unit,
                            'status'        => $u->status,
                            'keterangan'    => $u->keterangan,
                            'pending_count' => $pendingCountByUnitId[$u->id] ?? 0,
                        ];
                    });
                    $unitsByBarangId[$eb->id] = $mapped->sort(function ($a, $b) {
                        return strnatcasecmp((string) ($a['kode_unit'] ?? ''), (string) ($b['kode_unit'] ?? ''));
                    })->values()->all();
                }
            }
        }

        return view('pegawai.peminjaman_barang_lainnya', compact('barangLainnya', 'riwayat', 'unitsByBarangId'));
    }

    public function updatePeminjamanBarangLainnya(Request $request, $id)
    {
        $this->ensureBarangLainnyaTable();
        BarangLainnyaUnitService::syncAllUnindexed();

        $pinjam = PeminjamanBarangLainnya::where('user_id', Auth::id())->findOrFail($id);

        if ($pinjam->status !== 'pending') {
            return back()->with('error', 'Peminjaman yang sudah diproses admin tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'unit_ids'        => 'required|array|min:1',
            'unit_ids.*'      => 'integer',
            'tanggal_pinjam'  => 'nullable|date',
            'tanggal_kembali' => 'nullable|date|after_or_equal:tanggal_pinjam',
            'keperluan'       => 'nullable|string|max:1000',
        ], [
            'unit_ids.required'              => 'Silakan pilih minimal 1 Kode Unit barang.',
            'unit_ids.min'                   => 'Silakan pilih minimal 1 Kode Unit barang.',
            'tanggal_kembali.after_or_equal' => 'Tanggal pengembalian harus sama atau setelah tanggal pinjam.',
        ]);

        $extraFields = [];
        if (!empty($validated['tanggal_pinjam'])) {
            $extraFields['tanggal_pinjam'] = $validated['tanggal_pinjam'];
        }
        if ($request->has('tanggal_kembali')) {
            $extraFields['tanggal_kembali'] = $validated['tanggal_kembali'] ?: null;
        }
        if (!empty($validated['keperluan'])) {
            $extraFields['keperluan'] = $validated['keperluan'];
        }

        try {
            $updated = BarangLainnyaUnitService::updatePendingLoanUnits(
                $pinjam,
                (array) $validated['unit_ids'],
                null,
                $extraFields
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('pegawai.peminjaman-barang-lainnya')
            ->with('success', "Kode unit pengajuan '{$updated->nama_barang}' berhasil diubah menjadi Kode Unit: {$updated->kode_unit} (menunggu persetujuan Admin Persediaan).");
    }

    public function storePeminjamanBarangLainnya(Request $request)
    {
        $this->ensureBarangLainnyaTable();
        BarangLainnyaUnitService::syncAllUnindexed();

        $validated = $request->validate([
            'barang_lainnya_id'   => 'required|exists:barang_lainnya,id',
            'unit_ids'            => 'required|array|min:1',
            'unit_ids.*'          => 'integer',
            'tanggal_pinjam'      => 'required|date|after_or_equal:today',
            'tanggal_kembali'     => 'nullable|date|after_or_equal:tanggal_pinjam',
            'keperluan'           => 'required|string|max:1000',
        ], [
            'barang_lainnya_id.required'     => 'Silakan pilih barang yang ingin dipinjam.',
            'barang_lainnya_id.exists'       => 'Barang yang dipilih tidak valid atau sudah dihapus.',
            'unit_ids.required'              => 'Silakan pilih minimal 1 Kode Unit barang yang ingin dipinjam.',
            'unit_ids.min'                   => 'Silakan pilih minimal 1 Kode Unit barang yang ingin dipinjam.',
            'tanggal_pinjam.required'        => 'Tanggal peminjaman wajib diisi.',
            'tanggal_pinjam.after_or_equal'  => 'Tanggal peminjaman minimal hari ini.',
            'tanggal_kembali.after_or_equal' => 'Tanggal pengembalian harus sama atau setelah tanggal pinjam.',
            'keperluan.required'             => 'Tujuan penggunaan / keperluan wajib diisi.',
        ]);

        $barang = BarangLainnya::findOrFail($validated['barang_lainnya_id']);
        $selectedUnitIds = array_values(array_unique(array_map('intval', $validated['unit_ids'])));

        $selectedUnits = BarangLainnyaUnit::where('barang_lainnya_id', $barang->id)
            ->whereIn('id', $selectedUnitIds)
            ->orderBy('id', 'asc')
            ->get();

        if ($selectedUnits->count() !== count($selectedUnitIds)) {
            return back()->withErrors(['unit_ids' => 'Kode unit yang dipilih tidak valid untuk barang ini.'])->withInput();
        }

        $notAvailable = $selectedUnits->filter(fn($u) => $u->status !== 'tersedia');
        if ($notAvailable->isNotEmpty()) {
            $badCodes = $notAvailable->pluck('kode_unit')->implode(', ');
            return back()->withErrors(['unit_ids' => "Kode unit [{$badCodes}] sedang dipinjam / tidak tersedia. Silakan pilih kode unit lain."])->withInput();
        }

        $jumlahPinjam = $selectedUnits->count();
        $kodeUnitString = $selectedUnits->pluck('kode_unit')->implode(', ');

        if ($barang->jumlah < $jumlahPinjam) {
            return back()->withErrors(['unit_ids' => "Stok barang '{$barang->nama_barang}' tidak mencukupi (Tersisa: {$barang->jumlah} {$barang->satuan})."])->withInput();
        }

        PeminjamanBarangLainnya::create([
            'user_id'           => Auth::id(),
            'barang_lainnya_id' => $barang->id,
            'nama_barang'       => $barang->nama_barang,
            'kode_barang'       => $barang->kode_barang,
            'jumlah'            => $jumlahPinjam,
            'unit_ids'          => $selectedUnits->pluck('id')->all(),
            'kode_unit'         => $kodeUnitString,
            'satuan'            => $barang->satuan,
            'tanggal_pinjam'    => $validated['tanggal_pinjam'],
            'tanggal_kembali'   => $validated['tanggal_kembali'] ?? null,
            'keperluan'         => $validated['keperluan'],
            'status'            => 'pending',
        ]);

        return redirect()->route('pegawai.peminjaman-barang-lainnya')
            ->with('success', "Pengajuan peminjaman '{$barang->nama_barang}' (Kode Unit: {$kodeUnitString}) berhasil dikirim dan menunggu persetujuan Admin Persediaan!");
    }

    public function cancelPeminjamanBarangLainnya($id)
    {
        $this->ensureBarangLainnyaTable();

        $pinjam = PeminjamanBarangLainnya::where('user_id', Auth::id())->findOrFail($id);

        if ($pinjam->status !== 'pending') {
            return back()->with('error', 'Peminjaman yang sudah diproses tidak dapat dibatalkan.');
        }

        $pinjam->update(['status' => 'dibatalkan']);

        return back()->with('success', 'Pengajuan peminjaman barang berhasil dibatalkan.');
    }

    /**
     * Pengembalian Barang Lainnya (Pegawai)
     */
    public function pengembalianBarangLainnya()
    {
        $this->ensureBarangLainnyaTable();

        $peminjamanAktif = PeminjamanBarangLainnya::where('user_id', Auth::id())
            ->where('status', 'disetujui')
            ->latest()
            ->get();

        $riwayat = PengembalianBarangLainnya::with('peminjamanBarangLainnya')
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pegawai.pengembalian_barang_lainnya', compact('peminjamanAktif', 'riwayat'));
    }

    public function storePengembalianBarangLainnya(Request $request)
    {
        $this->ensureBarangLainnyaTable();

        $request->validate([
            'peminjaman_barang_lainnya_id' => 'required|exists:peminjaman_barang_lainnya,id',
            'tanggal_pengembalian_aktual'  => 'required|date',
            'jam_pengembalian'             => 'nullable|string|max:10',
            'jumlah_dikembalikan'          => 'required|integer|min:1',
            'kondisi_barang'               => 'required|in:baik,rusak-ringan,rusak-berat,hilang',
            'foto_sesudah'                 => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'catatan'                      => 'nullable|string|max:1000',
        ]);

        $jamInput = trim((string) ($request->jam_pengembalian ?? '00:00:00'));
        $tanggalAktual = \Carbon\Carbon::parse($request->tanggal_pengembalian_aktual)
            ->setTimeFromTimeString(preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $jamInput) ? $jamInput : '00:00:00')
            ->format('Y-m-d H:i:s');

        $statusMap = [
            'baik'         => 'lengkap',
            'rusak-ringan' => 'rusak_ringan',
            'rusak-berat'  => 'rusak_berat',
            'hilang'       => 'hilang',
        ];

        $fotoPath = null;

        try {
            $error = DB::transaction(function () use ($request, $tanggalAktual, $statusMap, &$fotoPath) {
                $peminjaman = PeminjamanBarangLainnya::where('user_id', Auth::id())
                    ->whereKey($request->peminjaman_barang_lainnya_id)
                    ->lockForUpdate()
                    ->first();

                if (!$peminjaman) {
                    return 'Data peminjaman barang lainnya tidak ditemukan.';
                }

                if ($peminjaman->status !== 'disetujui') {
                    return 'Peminjaman ini sudah dalam proses pengembalian atau tidak dapat dikembalikan lagi (status saat ini: ' . $peminjaman->status . ').';
                }

                if ((int) $request->jumlah_dikembalikan > (int) $peminjaman->jumlah) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'jumlah_dikembalikan' => "Jumlah yang dikembalikan tidak boleh melebihi jumlah dipinjam ({$peminjaman->jumlah}).",
                    ]);
                }

                if ($request->hasFile('foto_sesudah')) {
                    $fotoPath = $request->file('foto_sesudah')->store('foto_pengembalian_lainnya', 'public');
                }

                PengembalianBarangLainnya::create([
                    'peminjaman_barang_lainnya_id' => $peminjaman->id,
                    'user_id'                      => Auth::id(),
                    'tanggal_pengembalian_aktual'  => $tanggalAktual,
                    'jumlah_dikembalikan'          => (int) $request->jumlah_dikembalikan,
                    'kondisi_barang'               => $request->kondisi_barang,
                    'status_pengembalian'          => $statusMap[$request->kondisi_barang] ?? 'lengkap',
                    'catatan'                      => $request->catatan,
                    'foto_sesudah'                 => $fotoPath,
                    'status_verifikasi'            => 'pending',
                ]);

                $peminjaman->update(['status' => 'proses_pengembalian']);

                return null;
            });
        } catch (\Throwable $e) {
            if ($fotoPath) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($fotoPath);
            }
            throw $e;
        }

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Laporan pengembalian barang lainnya berhasil dikirim dan menunggu verifikasi Admin!');
    }

    public function showPengembalianBarangLainnyaJson($id)
    {
        $this->ensureBarangLainnyaTable();

        $data = PengembalianBarangLainnya::with('peminjamanBarangLainnya')
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function cancelPengembalianBarangLainnya($id)
    {
        $this->ensureBarangLainnyaTable();

        $error = DB::transaction(function () use ($id) {
            $pengembalian = PengembalianBarangLainnya::where('user_id', Auth::id())
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pengembalian->status_verifikasi !== 'pending') {
                return 'Laporan yang sudah diverifikasi tidak dapat dibatalkan.';
            }

            $pengembalian->peminjamanBarangLainnya()
                ->lockForUpdate()
                ->first()
                ?->update(['status' => 'disetujui']);

            $pengembalian->update([
                'status_verifikasi' => 'dibatalkan',
                'updated_at'        => now(),
            ]);

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Laporan pengembalian berhasil dibatalkan.');
    }

    /**
     * Pastikan tabel barang_lainnya dan peminjaman_barang_lainnya ada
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
                    $table->string('status', 100)->default('pending');
                    $table->text('catatan_admin')->nullable();
                    $table->unsignedBigInteger('approved_by')->nullable();
                    $table->timestamps();

                    $table->index('user_id');
                    $table->index('barang_lainnya_id');
                    $table->index('status');
                });
            } elseif (DB::connection()->getDriverName() === 'mysql' && Schema::hasColumn('peminjaman_barang_lainnya', 'status')) {
                $statusColumn = DB::selectOne("SHOW COLUMNS FROM peminjaman_barang_lainnya LIKE 'status'");
                if ($statusColumn && str_starts_with(strtolower((string) ($statusColumn->Type ?? '')), 'enum(')) {
                    DB::statement("ALTER TABLE peminjaman_barang_lainnya MODIFY COLUMN status VARCHAR(100) NOT NULL DEFAULT 'pending'");
                }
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
}
