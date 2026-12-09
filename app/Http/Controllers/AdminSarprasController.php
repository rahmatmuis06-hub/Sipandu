<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf; // Tambahkan ini di atas
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Validation\Rule;
use App\Services\SuratPerjanjianSewaService;
use Carbon\Carbon;
use App\Models\{
    AdminSarpras,
    AssetTetap,
    Gedung,
    FotoGedung,
    FasilitasBeranda,
    PeminjamanGedung,
    Kerusakan,
    PerbaikanKerusakan,
    User
};

class AdminSarprasController extends Controller
{
    public function dashboard()
    {
        $user = auth()->user();

        // ── Statistik Gedung ──
        $totalGedung = Gedung::count();
        $gedungTersedia = Gedung::where('ketersediaan', 'Tersedia')->count();
        $gedungDigunakan = Gedung::where('ketersediaan', 'Sedang Dipakai')->count();

        // ── Statistik Peminjaman ──
        $totalPeminjaman = PeminjamanGedung::count();
        $peminjamanPending = PeminjamanGedung::where('status', 'pending')->count();
        $peminjamanDalamReview = PeminjamanGedung::where('status', 'dalam_review')->count();
        $peminjamanDisetujui = PeminjamanGedung::whereIn('status', ['disetujui', 'disetujui_kasubag'])->count();
        $peminjamanDitolak = PeminjamanGedung::where('status', 'ditolak')->count();
        $peminjamanAktif = $peminjamanPending + $peminjamanDalamReview;

        // ── Statistik Kerusakan ──
        $totalKerusakan = Kerusakan::count();
        $rusakBerat = Kerusakan::where('kondisi', 'Rusak Berat')->count();
        $rusakRingan = Kerusakan::where('kondisi', 'Rusak Ringan')->count();
        $perluPerbaikan = $rusakBerat + $rusakRingan;

        // ── Statistik Pembayaran ──
        $totalPendapatan = PeminjamanGedung::whereIn('status', ['disetujui', 'disetujui_kasubag'])
            ->sum('total_pembayaran');

        // ── Chart: Peminjaman per bulan (tahun ini) ──
        $chartData = [];
        $bulanLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $maxMonthly = 1;

        for ($m = 1; $m <= 12; $m++) {
            $count = PeminjamanGedung::whereYear('created_at', now()->year)
                ->whereMonth('created_at', $m)
                ->count();
            $chartData[] = $count;
            if ($count > $maxMonthly) $maxMonthly = $count;
        }

        // Hitung persentase height untuk chart bars
        $chartBars = [];
        foreach ($chartData as $i => $count) {
            $chartBars[] = [
                'label' => $bulanLabels[$i],
                'count' => $count,
                'height' => $maxMonthly > 0 ? round(($count / $maxMonthly) * 100) : 0,
            ];
        }

        // ── Peminjaman Terbaru (5 terakhir) ──
        $peminjamanTerbaru = PeminjamanGedung::with('gedung')
            ->latest()
            ->limit(5)
            ->get();

        // ── Aktivitas Terbaru ──
        $aktivitasTerbaru = PeminjamanGedung::with('gedung')
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                $iconMap = [
                    'pending' => ['icon' => 'fa-clock', 'bg' => '#f3e8fd', 'color' => '#9333ea'],
                    'dalam_review' => ['icon' => 'fa-paper-plane', 'bg' => '#eef0fd', 'color' => '#4361ee'],
                    'disetujui_kasubag' => ['icon' => 'fa-check-circle', 'bg' => '#e8faf9', 'color' => '#2ec4b6'],
                    'disetujui' => ['icon' => 'fa-check-double', 'bg' => '#e8faf9', 'color' => '#2ec4b6'],
                    'ditolak' => ['icon' => 'fa-times-circle', 'bg' => '#fdecea', 'color' => '#e63946'],
                ];
                $statusInfo = $iconMap[$item->status] ?? $iconMap['pending'];
                $labelMap = [
                    'pending' => 'Peminjaman baru',
                    'dalam_review' => 'Diteruskan ke Kasubag',
                    'disetujui_kasubag' => 'Disetujui Kasubag',
                    'disetujui' => 'Peminjaman disetujui',
                    'ditolak' => 'Peminjaman ditolak',
                ];

                return [
                    'text' => ($labelMap[$item->status] ?? 'Peminjaman') . ' - ' . ($item->nama_fasilitas ?? $item->gedung?->nama_gedung ?? 'Gedung'),
                    'by' => $item->nama_lengkap,
                    'time' => $item->updated_at->locale('id')->diffForHumans(),
                    'icon' => $statusInfo['icon'],
                    'bg' => $statusInfo['bg'],
                    'color' => $statusInfo['color'],
                ];
            });

        // ── Gedung baru ditambahkan bulan ini ──
        $gedungBaruBulanIni = Gedung::whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();

        // ── Peminjaman bulan ini ──
        $peminjamanBulanIni = PeminjamanGedung::whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();

        return view('adminsarpras.dashbord', compact(
            'user',
            'totalGedung',
            'gedungTersedia',
            'gedungDigunakan',
            'totalPeminjaman',
            'peminjamanPending',
            'peminjamanDalamReview',
            'peminjamanDisetujui',
            'peminjamanDitolak',
            'peminjamanAktif',
            'totalKerusakan',
            'perluPerbaikan',
            'rusakBerat',
            'rusakRingan',
            'totalPendapatan',
            'chartBars',
            'peminjamanTerbaru',
            'aktivitasTerbaru',
            'gedungBaruBulanIni',
            'peminjamanBulanIni'
        ));
    }

    // DATA GEDUNG
    public function dataGedung(Request $request)
    {
        $this->ensureFotoGedungTableExists();

        // Auto-sinkronisasi awal jika tabel gedung masih kosong tetapi fasilitas beranda ada
        if (Gedung::count() === 0 && class_exists(FasilitasBeranda::class) && FasilitasBeranda::count() > 0) {
            $this->performSyncFromFasilitas();
        }

        $query = Gedung::query();
        try {
            if (Schema::hasTable('foto_gedung')) {
                $query->with('fotos');
            }
        } catch (\Throwable $e) {}

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_gedung', 'like', '%' . $request->search . '%')
                    ->orWhere('lokasi', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('ketersediaan')) {
            $query->where('ketersediaan', $request->ketersediaan);
        }

        $gedung = $query->latest()->paginate(10);

        $stats = [
            'total' => Gedung::count(),
            'tersedia' => Gedung::where('ketersediaan', 'Tersedia')->count(),
            'dipakai' => Gedung::where('ketersediaan', 'Sedang Dipakai')->count(),
            'renovasi' => Gedung::whereIn('ketersediaan', ['Renovasi', 'Perlu Perbaikan'])->count(),
        ];

        return view('adminsarpras.data_gedung', compact('gedung', 'stats'));
    }

    // Sinkronisasi data gedung dari fasilitas beranda
    public function syncGedungFromFasilitas()
    {
        $count = $this->performSyncFromFasilitas();
        return redirect()->route('adminsarpras.data-gedung')
            ->with('success', "Berhasil menyinkronkan {$count} data gedung dari Fasilitas Beranda!");
    }

    private function performSyncFromFasilitas(): int
    {
        $fasilitasItems = FasilitasBeranda::orderBy('urutan')->orderBy('id')->get();
        if ($fasilitasItems->isEmpty()) {
            return 0;
        }

        $count = 0;
        foreach ($fasilitasItems as $item) {
            $k = $item->konten;
            if (empty($k['name'])) continue;

            $kapasitas = 50;
            if (!empty($k['capacity'])) {
                if (preg_match('/(\d+)\s*-\s*(\d+)/', $k['capacity'], $m)) {
                    $kapasitas = (int)$m[2];
                } elseif (preg_match('/(\d+)/', $k['capacity'], $m)) {
                    $kapasitas = (int)$m[1];
                }
            }

            $luas = '100';
            if (!empty($k['luas'])) {
                $cleaned = trim(str_replace(['m²', 'm2', 'M²', 'M2'], '', $k['luas']));
                if (!empty($cleaned)) {
                    $luas = $cleaned;
                }
            }

            $fotoUrl = null;
            if (!empty($k['images']) && is_array($k['images']) && !empty($k['images'][0])) {
                $fotoUrl = ltrim(preg_replace('#^/?storage/#', '', $k['images'][0]), '/');
            }

            $fasilitasText = null;
            if (!empty($k['features']) && is_array($k['features'])) {
                $fasilitasText = implode(', ', array_filter($k['features']));
            }

            $kategori = $k['category'] ?? 'ruang';

            $tarifMap = [
                'ruang' => 1500000,
                'kelas' => 500000,
                'penginapan' => 500000,
                'ruang_makan' => 300000,
                'outdoor' => 100000,
                'lapangan_Upacara' => 200000,
                'kantor' => 0,
                'sarana_ibadah' => 0,
                'kesehatan' => 0,
                'gedung' => 0,
            ];
            $tarif = $tarifMap[$kategori] ?? 0;

            $gedung = Gedung::where('nama_gedung', $k['name'])->first();
            if ($gedung) {
                $gedung->update([
                    'lokasi' => $k['location'] ?? $gedung->lokasi,
                    'luas_bangunan' => $luas,
                    'kapasitas' => $kapasitas,
                    'kategori' => $kategori,
                    'fasilitas' => $fasilitasText,
                    'foto_url' => $fotoUrl ?? $gedung->foto_url,
                ]);
            } else {
                $gedung = Gedung::create([
                    'nama_gedung' => $k['name'],
                    'foto_url' => $fotoUrl,
                    'lokasi' => $k['location'] ?? 'BPMP Gorontalo',
                    'luas_bangunan' => $luas,
                    'tarif_sewa' => $tarif,
                    'kapasitas' => $kapasitas,
                    'ketersediaan' => 'Tersedia',
                    'fasilitas' => $fasilitasText,
                    'kategori' => $kategori,
                ]);
            }

            // Sinkronisasi seluruh foto dari Fasilitas Beranda ke FotoGedung
            if ($gedung && !empty($k['images']) && is_array($k['images'])) {
                $this->ensureFotoGedungTableExists();
                $urutan = 0;
                foreach ($k['images'] as $img) {
                    $cleanImg = ltrim(preg_replace('#^/?storage/#', '', $img), '/');
                    if ($cleanImg) {
                        try {
                            FotoGedung::firstOrCreate([
                                'gedung_id' => $gedung->id,
                                'foto_path' => $cleanImg,
                            ], [
                                'urutan' => $urutan++,
                            ]);
                        } catch (\Throwable $e) {}
                    }
                }
            }
            $count++;
        }

        return $count;
    }

    /**
     * Memastikan tabel foto_gedung selalu ada (self-healing migration)
     */
    private function ensureFotoGedungTableExists()
    {
        try {
            if (!Schema::hasTable('foto_gedung')) {
                Schema::create('foto_gedung', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('gedung_id')->index();
                    $table->string('foto_path');
                    $table->integer('urutan')->default(0);
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            \Log::warning('ensureFotoGedungTableExists notice: ' . $e->getMessage());
        }
    }

    // Tambah gedung (mendukung upload banyak foto)
    public function storeGedung(Request $request)
    {
        $this->ensureFotoGedungTableExists();

        $validated = $request->validate([
            'nama_gedung' => 'required|string|max:255',
            'lokasi' => 'required|string|max:255',
            'luas_bangunan' => 'required|string|max:100',
            'tarif_sewa' => 'required|integer|min:0',
            'kapasitas' => 'required|integer|min:1',
            'ketersediaan' => 'required|in:Tersedia,Sedang Dipakai,Renovasi,Perlu Perbaikan',
            'kategori' => 'required|string|max:100',
            'kategori_custom' => 'nullable|string|max:100',
            'fasilitas' => 'nullable|string|max:1000',
            'foto_url' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'fotos' => 'nullable|array',
            'fotos.*' => 'image|mimes:jpeg,png,jpg,webp|max:3072'
        ]);

        $finalKategori = ($request->kategori === '__lainnya__' && $request->filled('kategori_custom'))
            ? trim($request->kategori_custom)
            : ($request->filled('kategori_custom') && $request->kategori === '__lainnya__' ? trim($request->kategori_custom) : trim($request->kategori));

        $data = [
            'nama_gedung' => $validated['nama_gedung'],
            'lokasi' => $validated['lokasi'],
            'luas_bangunan' => $validated['luas_bangunan'],
            'tarif_sewa' => $validated['tarif_sewa'],
            'kapasitas' => $validated['kapasitas'],
            'ketersediaan' => $validated['ketersediaan'],
            'kategori' => $finalKategori,
            'fasilitas' => $validated['fasilitas'] ?? null,
            'foto_url' => null,
        ];

        $gedung = Gedung::create($data);

        // Kumpulkan semua file foto (baik dari fotos[] maupun foto_url tunggal)
        $uploadedFiles = [];
        if ($request->hasFile('fotos')) {
            foreach ($request->file('fotos') as $file) {
                if ($file && $file->isValid()) {
                    $uploadedFiles[] = $file;
                }
            }
        }
        if ($request->hasFile('foto_url') && empty($uploadedFiles)) {
            $uploadedFiles[] = $request->file('foto_url');
        }

        $urutan = 0;
        $firstFotoPath = null;
        foreach ($uploadedFiles as $file) {
            $path = $file->store('gedung_photos', 'public');
            if (!$firstFotoPath) {
                $firstFotoPath = $path;
            }

            try {
                FotoGedung::create([
                    'gedung_id' => $gedung->id,
                    'foto_path' => $path,
                    'urutan' => $urutan++,
                ]);
            } catch (\Throwable $e) {}
        }

        if ($firstFotoPath) {
            $gedung->update(['foto_url' => $firstFotoPath]);
        }

        // Sinkronkan ke Fasilitas Beranda agar otomatis tampil di Beranda
        $this->syncGedungToFasilitasBeranda($gedung);

        return redirect()->route('adminsarpras.data-gedung')
            ->with('success', 'Gedung dan foto berhasil ditambahkan!');
    }

    // Edit gedung (mendukung upload foto tambahan)
    public function updateGedung(Request $request, Gedung $gedung)
    {
        $this->ensureFotoGedungTableExists();

        $validated = $request->validate([
            'nama_gedung' => 'required|string|max:255',
            'lokasi' => 'required|string|max:255',
            'luas_bangunan' => 'required|string|max:100',
            'tarif_sewa' => 'required|integer|min:0',
            'kapasitas' => 'required|integer|min:1',
            'ketersediaan' => 'required|in:Tersedia,Sedang Dipakai,Renovasi,Perlu Perbaikan',
            'kategori' => 'nullable|string|max:100',
            'kategori_custom' => 'nullable|string|max:100',
            'fasilitas' => 'nullable|string',
            'foto_url' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'fotos' => 'nullable|array',
            'fotos.*' => 'image|mimes:jpeg,png,jpg,webp|max:3072'
        ]);

        $finalKategori = ($request->kategori === '__lainnya__' && $request->filled('kategori_custom'))
            ? trim($request->kategori_custom)
            : ($request->filled('kategori_custom') ? trim($request->kategori_custom) : trim($request->kategori ?? $gedung->kategori));

        $data = $request->except(['kategori_custom', 'fotos', 'foto_url']);
        $data['kategori'] = $finalKategori;

        // Kumpulkan file upload baru
        $uploadedFiles = [];
        if ($request->hasFile('fotos')) {
            foreach ($request->file('fotos') as $file) {
                if ($file && $file->isValid()) {
                    $uploadedFiles[] = $file;
                }
            }
        }
        if ($request->hasFile('foto_url')) {
            $uploadedFiles[] = $request->file('foto_url');
        }

        if (!empty($uploadedFiles)) {
            $maxUrutan = 0;
            try {
                $maxUrutan = FotoGedung::where('gedung_id', $gedung->id)->max('urutan') ?? 0;
            } catch (\Throwable $e) {}

            foreach ($uploadedFiles as $file) {
                $maxUrutan++;
                $path = $file->store('gedung_photos', 'public');
                try {
                    FotoGedung::create([
                        'gedung_id' => $gedung->id,
                        'foto_path' => $path,
                        'urutan' => $maxUrutan,
                    ]);
                } catch (\Throwable $e) {}
            }
        }

        // Pastikan foto_url sinkron dengan foto pertama
        try {
            $firstFoto = FotoGedung::where('gedung_id', $gedung->id)->orderBy('urutan')->orderBy('id')->first();
            if ($firstFoto) {
                $data['foto_url'] = $firstFoto->foto_path;
            }
        } catch (\Throwable $e) {}

        $gedung->update($data);

        // Sinkronkan ke Fasilitas Beranda agar otomatis tampil di Beranda
        $this->syncGedungToFasilitasBeranda($gedung->fresh());

        return redirect()->route('adminsarpras.data-gedung')->with('success', 'Gedung dan foto berhasil diperbarui!');
    }

    // Hapus satu foto gedung via AJAX
    public function destroyFotoGedung($id)
    {
        $this->ensureFotoGedungTableExists();

        try {
            $foto = FotoGedung::findOrFail($id);
            $gedungId = $foto->gedung_id;

            // Hapus file fisik dari storage
            if ($foto->foto_path && Storage::disk('public')->exists($foto->foto_path)) {
                Storage::disk('public')->delete($foto->foto_path);
            }

            $foto->delete();

            // Perbarui foto_url di gedung
            $nextFoto = FotoGedung::where('gedung_id', $gedungId)->orderBy('urutan')->orderBy('id')->first();
            $gedung = Gedung::find($gedungId);
            if ($gedung) {
                $gedung->update(['foto_url' => $nextFoto ? $nextFoto->foto_path : null]);
                // Sinkronkan ke Fasilitas Beranda
                $this->syncGedungToFasilitasBeranda($gedung->fresh());
            }

            return response()->json([
                'success' => true,
                'message' => 'Foto berhasil dihapus.',
                'new_foto_url' => $nextFoto ? $nextFoto->foto_url : null
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus foto: ' . $e->getMessage()
            ], 500);
        }
    }

    // Hapus gedung beserta semua fotonya
    public function destroyGedung(Gedung $gedung)
    {
        $this->ensureFotoGedungTableExists();

        // Hapus dari FasilitasBeranda
        $this->removeGedungFromFasilitasBeranda($gedung);

        // Hapus semua file foto dari storage
        try {
            $fotos = FotoGedung::where('gedung_id', $gedung->id)->get();
            foreach ($fotos as $f) {
                if ($f->foto_path && Storage::disk('public')->exists($f->foto_path)) {
                    Storage::disk('public')->delete($f->foto_path);
                }
            }
        } catch (\Throwable $e) {}

        if ($gedung->foto_url && Storage::disk('public')->exists($gedung->foto_url)) {
            Storage::disk('public')->delete($gedung->foto_url);
        }

        $gedung->delete();

        return redirect()->back()->with('success', 'Gedung dan seluruh fotonya berhasil dihapus!');
    }

    // API untuk detail JSON (mendukung route model binding maupun passing ID langsung)
    public function showGedungJson($gedung)
    {
        try {
            $gedungModel = ($gedung instanceof Gedung) ? $gedung : Gedung::find($gedung);
            if (!$gedungModel) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data gedung tidak ditemukan'
                ], 404);
            }

            $this->ensureFotoGedungTableExists();

            $fotos = [];
            try {
                $fotos = $gedungModel->all_fotos;
            } catch (\Throwable $e) {
                if ($gedungModel->foto_url) {
                    $fotos = [[
                        'id' => null,
                        'url' => $gedungModel->foto_path,
                        'raw_path' => $gedungModel->foto_url,
                    ]];
                }
            }

            return response()->json([
                'id' => $gedungModel->id,
                'nama_gedung' => $gedungModel->nama_gedung,
                'foto_url' => $gedungModel->foto_path,
                'fotos' => $fotos,
                'lokasi' => $gedungModel->lokasi,
                'luas_bangunan' => $gedungModel->luas_bangunan,
                'tarif_sewa' => $gedungModel->tarif_sewa,
                'kapasitas' => $gedungModel->kapasitas,
                'ketersediaan' => $gedungModel->ketersediaan,
                'kategori' => $gedungModel->kategori,
                'fasilitas' => $gedungModel->fasilitas,
            ]);
        } catch (\Throwable $e) {
            \Log::error('Gagal showGedungJson: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data gedung: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Sinkronisasi data Gedung ke FasilitasBeranda
     */
    private function syncGedungToFasilitasBeranda(Gedung $gedung)
    {
        try {
            if (!class_exists(FasilitasBeranda::class) || !Schema::hasTable('fasilitas_beranda')) {
                return;
            }

            // Cari item fasilitas_beranda yang memiliki name sama
            $fbItem = null;
            $items = FasilitasBeranda::all();
            foreach ($items as $item) {
                $konten = $item->konten;
                if (!empty($konten['name']) && strcasecmp(trim($konten['name']), trim($gedung->nama_gedung)) === 0) {
                    $fbItem = $item;
                    break;
                }
            }

            $konten = $fbItem ? $fbItem->konten : [];

            // Peta normalisasi kategori agar cocok dengan filter chips
            $categoryMap = [
                'ruang_sidang' => 'ruang',
                'aula' => 'ruang',
                'mess' => 'penginapan',
                'asrama' => 'penginapan',
                'ruang_kelas' => 'kelas',
            ];

            $cat = $gedung->kategori ?: ($konten['category'] ?? 'ruang');
            $normCat = $categoryMap[$cat] ?? $cat;

            $konten['name'] = $gedung->nama_gedung;
            $konten['category'] = $normCat;
            $konten['location'] = $gedung->lokasi ?: ($konten['location'] ?? 'BPMP Provinsi Gorontalo');
            $konten['capacity'] = $gedung->kapasitas ? ($gedung->kapasitas . ' Orang') : ($konten['capacity'] ?? '50 Orang');
            $konten['luas'] = $gedung->luas_bangunan ? (str_contains($gedung->luas_bangunan, 'm') ? $gedung->luas_bangunan : $gedung->luas_bangunan . ' m²') : ($konten['luas'] ?? '100 m²');
            $konten['operasional'] = $konten['operasional'] ?? 'Senin–Jumat 07.30–16.00 WITA';
            $konten['kontak'] = $konten['kontak'] ?? '(0435) 821-555';
            $konten['description'] = !empty($konten['description'])
                ? $konten['description']
                : ("Fasilitas " . $gedung->nama_gedung . " BPMP Gorontalo siap digunakan untuk berbagai kegiatan kedinasan maupun acara umum.");

            // Fitur / Fasilitas
            if (!empty($gedung->fasilitas)) {
                $features = array_values(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', $gedung->fasilitas))));
                if (!empty($features)) {
                    $konten['features'] = $features;
                }
            }
            if (empty($konten['features'])) {
                $konten['features'] = ['Standar Fasilitas Gedung', 'AC', 'Penerangan Memadai'];
            }

            if (empty($konten['rules'])) {
                $konten['rules'] = [
                    'Tamu wajib melapor ke petugas keamanan',
                    'Berpakaian rapi dan sopan',
                    'Dilarang merokok di area gedung',
                    'Menjaga ketertiban selama penggunaan fasilitas'
                ];
            }

            $konten['price'] = $gedung->tarif_sewa > 0 ? ('Rp ' . number_format($gedung->tarif_sewa, 0, ',', '.') . ' / hari') : 'Khusus Kedinasan / Gratis';

            // Susun Gambar: ambil seluruh foto dari all_fotos
            $images = [];
            $allFotos = $gedung->all_fotos;
            if ($allFotos && $allFotos->isNotEmpty()) {
                foreach ($allFotos as $af) {
                    if (!empty($af['raw_path'])) {
                        $clean = ltrim(preg_replace('#^/?storage/#', '', $af['raw_path']), '/');
                        $images[] = '/storage/' . $clean;
                    } elseif (!empty($af['url'])) {
                        $images[] = $af['url'];
                    }
                }
            }
            if (empty($images) && !empty($konten['images'])) {
                $images = $konten['images'];
            }
            if (empty($images)) {
                $images = ['/storage/fasilitas/gedung_aula.jpeg'];
            }

            $konten['images'] = array_values(array_unique($images));

            if ($fbItem) {
                $fbItem->update([
                    'konten' => $konten,
                    'tampil' => $gedung->ketersediaan !== 'Perlu Perbaikan',
                ]);
            } else {
                FasilitasBeranda::create([
                    'konten' => $konten,
                    'urutan' => (FasilitasBeranda::max('urutan') ?? 0) + 1,
                    'tampil' => $gedung->ketersediaan !== 'Perlu Perbaikan',
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('syncGedungToFasilitasBeranda notice: ' . $e->getMessage());
        }
    }

    /**
     * Hapus gedung dari FasilitasBeranda
     */
    private function removeGedungFromFasilitasBeranda(Gedung $gedung)
    {
        try {
            if (class_exists(FasilitasBeranda::class) && Schema::hasTable('fasilitas_beranda')) {
                $items = FasilitasBeranda::all();
                foreach ($items as $item) {
                    $konten = $item->konten;
                    if (!empty($konten['name']) && strcasecmp(trim($konten['name']), trim($gedung->nama_gedung)) === 0) {
                        $item->delete();
                        break;
                    }
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('removeGedungFromFasilitasBeranda notice: ' . $e->getMessage());
        }
    }


    public function daftarPengembalian(Request $request)
    {
        return redirect()->route('adminsarpras.daftar-peminjaman');
    }

    //====DAFTAR PEMINJAMAN=========
    public function daftarPeminjaman(Request $request)
    {
        $query = PeminjamanGedung::with(['user', 'gedung', 'reviewer', 'approver'])
            ->orderBy('created_at', 'desc');

        // Filter status berdasarkan tab
        if ($request->filled('status')) {
            if ($request->status === 'menunggu' || $request->status === 'pending') {
                $query->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag']);
            } elseif ($request->status === 'disetujui') {
                $query->whereIn('status', ['disetujui_kasubag', 'disetujui', 'selesai', 'dipinjam']);
            } elseif ($request->status === 'ditolak') {
                $query->where('status', 'ditolak');
            } else {
                $query->where('status', $request->status);
            }
        }

        // Search
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_lengkap', 'like', '%' . $request->search . '%')
                    ->orWhere('instansi_lembaga', 'like', '%' . $request->search . '%')
                    ->orWhere('fasilitas', 'like', '%' . $request->search . '%')
                    ->orWhere('nama_fasilitas', 'like', '%' . $request->search . '%');
            });
        }

        $peminjaman = $query->paginate(15);
        $gedungList = Gedung::orderBy('nama_gedung')->get();
        $kategoriOptions = Gedung::kategoriOptions();

        return view('adminsarpras.daftar_peminjaman', compact('peminjaman', 'gedungList', 'kategoriOptions'));
    }

    /**
     * Buat peminjaman gedung & draft Surat Perjanjian Sewa secara manual oleh Admin Sarpras.
     */
    public function storePeminjamanGedung(Request $request)
    {
        SuratPerjanjianSewaService::ensureSuratPerjanjianColumns();

        $validated = $request->validate([
            'gedung_id'           => 'nullable|integer|exists:gedung,id',
            'nama_lengkap'        => 'required|string|max:255',
            'nip_nik'             => 'required|string|max:50',
            'jabatan_pihak_kedua' => 'required|string|max:255',
            'instansi_lembaga'    => 'required|string|max:255',
            'kabupaten_kota'      => 'nullable|string|max:120',
            'nomor_surat'         => 'nullable|string|max:120',
            'tanggal_surat'       => 'nullable|date',
            'perioditas_sewa'     => 'nullable|string|max:50',
            'tanggal_pinjam'      => 'required|date',
            'tanggal_kembali'     => 'required|date|after_or_equal:tanggal_pinjam',
            'jam_mulai'           => 'nullable|string|max:10',
            'jam_selesai'         => 'nullable|string|max:10',
            'total_pembayaran'    => 'required|numeric|min:0',
            'status_pembayaran'   => 'nullable|in:belum_lunas,lunas',
            'tujuan_penggunaan'   => 'required|string|max:1000',
            'items_sewa'          => 'required|array|min:1',
            'items_sewa.*.jenis_bmn'  => 'required|string|max:255',
            'items_sewa.*.jumlah_bmn' => 'required|integer|min:1',
            'items_sewa.*.keterangan' => 'required|string|max:255',
            'teruskan_kasubag'    => 'nullable|boolean',
        ]);

        $itemsSewa = array_values(array_map(fn(array $row) => [
            'jenis_bmn'  => trim((string) $row['jenis_bmn']),
            'jumlah_bmn' => max(1, (int) $row['jumlah_bmn']),
            'keterangan' => trim((string) $row['keterangan']),
        ], $validated['items_sewa']));

        $gedung = !empty($validated['gedung_id']) ? Gedung::find($validated['gedung_id']) : null;
        $mulai = Carbon::parse($validated['tanggal_pinjam']);
        $selesai = Carbon::parse($validated['tanggal_kembali']);
        $lamaHari = max(1, (int) ($mulai->diffInDays($selesai) + 1));

        $totalBayar = (float) $validated['total_pembayaran'];
        $tarifPerHari = $gedung
            ? (float) $gedung->tarif_sewa
            : ($lamaHari > 0 ? round($totalBayar / $lamaHari, 2) : 0.0);

        $firstItem = $itemsSewa[0];
        $forwardNow = $request->boolean('teruskan_kasubag');

        $payload = [
            'user_id'                   => Auth::id(),
            'gedung_id'                 => $gedung?->id,
            'nama_lengkap'              => trim($validated['nama_lengkap']),
            'nip_nik'                   => trim($validated['nip_nik']),
            'jabatan_pihak_kedua'       => trim($validated['jabatan_pihak_kedua']),
            'instansi_lembaga'          => trim($validated['instansi_lembaga']),
            'kabupaten_kota'            => trim((string) ($validated['kabupaten_kota'] ?? '')) ?: 'Gorontalo',
            'fasilitas'                 => $gedung?->kategori ?: $firstItem['jenis_bmn'],
            'nama_fasilitas'            => $gedung?->nama_gedung ?: $firstItem['keterangan'],
            'tarif_per_hari'            => $tarifPerHari,
            'tanggal_pinjam'            => $mulai->toDateString(),
            'tanggal_kembali'           => $selesai->toDateString(),
            'jam_mulai'                 => trim((string) ($validated['jam_mulai'] ?? '')) ?: '08:00',
            'jam_selesai'               => trim((string) ($validated['jam_selesai'] ?? '')) ?: '17:00',
            'lama_peminjaman_hari'      => $lamaHari,
            'total_pembayaran'          => $totalBayar,
            'status_pembayaran'         => $validated['status_pembayaran'] ?? 'belum_lunas',
            'cara_pembayaran'           => 'e-billing',
            'tujuan_penggunaan'         => trim($validated['tujuan_penggunaan']),
            'nomor_surat'               => trim((string) ($validated['nomor_surat'] ?? '')) ?: null,
            'tanggal_surat'             => !empty($validated['tanggal_surat']) ? Carbon::parse($validated['tanggal_surat'])->toDateString() : now()->toDateString(),
            'perioditas_sewa'           => trim((string) ($validated['perioditas_sewa'] ?? '')) ?: 'Per Hari',
            'items_sewa'                => $itemsSewa,
            'status'                    => $forwardNow ? 'diteruskan_kasubag' : 'pending',
            'reviewed_by_admin_id'      => $forwardNow ? Auth::id() : null,
            'diteruskan_ke_kasubag_date'=> $forwardNow ? now() : null,
        ];

        PeminjamanGedung::create($payload);

        return redirect()->route('adminsarpras.daftar-peminjaman')
            ->with('success', $forwardNow
                ? 'Surat Perjanjian Sewa berhasil dibuat dan diteruskan ke Kasubag untuk persetujuan!'
                : 'Draft Surat Perjanjian Sewa berhasil disimpan!');
    }

    // Action: Teruskan ke Kasubag
    public function forwardToKasubag(Request $request, PeminjamanGedung $peminjaman)
    {
        try {
            // ✅ CEK AUTH DULU
            if (!auth()->check()) {
                return response()->json(['success' => false, 'message' => 'Belum login'], 401);
            }

            $adminId = auth()->id();

            $request->validate([
                'komentar' => 'nullable|string|max:1000'
            ]);

            $result = DB::transaction(function () use ($request, $peminjaman, $adminId) {
                $locked = PeminjamanGedung::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

                if (!in_array($locked->status, ['pending', 'dalam_review'], true)) {
                    return [
                        'ok' => false,
                        'message' => 'Peminjaman sudah diproses sebelumnya (status saat ini: ' . $locked->status . ').',
                    ];
                }

                $locked->update([
                    'status' => 'diteruskan_kasubag',
                    'reviewed_by_admin_id' => $adminId,
                    'diteruskan_ke_kasubag_date' => now(),
                    'komentar' => $request->komentar
                ]);

                return [
                    'ok' => true,
                    'message' => 'Peminjaman berhasil diteruskan ke Kasubag!',
                ];
            });

            return response()->json([
                'success' => $result['ok'],
                'message' => $result['message']
            ], $result['ok'] ? 200 : 400);
        } catch (\Exception $e) {
            \Log::error('Forward Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    // Action: Tolak oleh Admin
    public function rejectByAdmin(Request $request, PeminjamanGedung $peminjaman)
    {
        try {
            if (!auth()->check()) {
                return response()->json(['success' => false, 'message' => 'Belum login'], 401);
            }

            $request->validate([
                'komentar' => 'required|string|max:1000'
            ]);

            $adminId = auth()->id();

            $result = DB::transaction(function () use ($request, $peminjaman, $adminId) {
                $locked = PeminjamanGedung::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

                if (!in_array($locked->status, ['pending', 'dalam_review'], true)) {
                    return [
                        'ok' => false,
                        'message' => 'Peminjaman sudah diproses sebelumnya (status saat ini: ' . $locked->status . ').',
                    ];
                }

                $locked->update([
                    'status' => 'ditolak',
                    'reviewed_by_admin_id' => $adminId,
                    'komentar' => $request->komentar
                ]);

                return [
                    'ok' => true,
                    'message' => 'Peminjaman berhasil ditolak!',
                ];
            });

            return response()->json([
                'success' => $result['ok'],
                'message' => $result['message']
            ], $result['ok'] ? 200 : 400);
        } catch (\Exception $e) {
            \Log::error('Reject Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    // Action: Update Peminjaman (Edit Modal)
    public function updatePeminjaman(Request $request, $id)
    {
        try {
            if (!auth()->check()) {
                return response()->json(['success' => false, 'message' => 'Belum login'], 401);
            }

            $peminjaman = PeminjamanGedung::findOrFail($id);

            $validated = $request->validate([
                'total_pembayaran' => 'required|numeric|min:0',
                'status_pembayaran' => 'required|in:belum_lunas,lunas',
                'status' => 'required|in:pending,dalam_review,disetujui_kasubag,disetujui,ditolak',
            ]);

            $peminjaman->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Data peminjaman berhasil diperbarui!'
            ]);
        } catch (\Exception $e) {
            \Log::error('Update Peminjaman Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    // Download surat
    public function downloadSurat(PeminjamanGedung $peminjaman)
    {
        // Cek apakah file surat ada
        if (!$peminjaman->surat_path || !Storage::disk('public')->exists($peminjaman->surat_path)) {
            return back()->with('error', 'Surat peminjaman tidak ditemukan!');
        }

        // Ambil path lengkap file
        $filePath = storage_path('app/public/' . $peminjaman->surat_path);

        // Nama file download (dengan timestamp dan nama peminjam)
        $originalName = pathinfo($peminjaman->surat_path, PATHINFO_BASENAME);
        $downloadName = "Surat_Peminjaman_{$peminjaman->nama_lengkap}_{$peminjaman->id}." .
            pathinfo($originalName, PATHINFO_EXTENSION);

        return response()->download($filePath, $downloadName);
    }

    public function laporanPeminjamanGedung(Request $request)
    {
        // Query utama
        $query = PeminjamanGedung::with(['user', 'gedung', 'reviewer', 'approver'])
            ->select(
                'id',
                'user_id',
                'gedung_id',
                'nama_lengkap',
                'instansi_lembaga',
                'tanggal_pinjam',
                'tanggal_kembali',
                'jam_mulai',
                'jam_selesai',
                'status',
                'komentar',
                'total_pembayaran',
                'surat_path',
                'lama_peminjaman_hari',
                'created_at'
            );

        // Filters
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_lengkap', 'like', '%' . $request->search . '%')
                    ->orWhere('instansi_lembaga', 'like', '%' . $request->search . '%')
                    ->orWhere('tujuan_penggunaan', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $peminjaman = $query->latest('tanggal_pinjam')->paginate(10);

        // ✅ SEMUA STATS DIHITUNG DI SINI
        $stats = [
            'total_peminjaman' => PeminjamanGedung::count(),
            'sedang_dipinjam' => PeminjamanGedung::whereIn('status', ['disetujui', 'dipinjam'])->count(),
            'terlambat' => PeminjamanGedung::where('status', 'terlambat')->count(),
            'disetujui' => PeminjamanGedung::where('status', 'disetujui')->count(),
            'pending' => PeminjamanGedung::whereIn('status', ['pending', 'dalam_review'])->count(),
            'ditolak' => PeminjamanGedung::where('status', 'ditolak')->count(),
            'total_pembayaran' => (float) PeminjamanGedung::sum('total_pembayaran'),
            'rata_rata_hari' => (int) PeminjamanGedung::avg('lama_peminjaman_hari'),
        ];

        $donutData = [
            'total' => $stats['total_peminjaman'],
            'disetujui' => $stats['disetujui'],
            'pending' => $stats['pending'],
            'ditolak' => $stats['ditolak'],
            'disetujui_pct' => $stats['total_peminjaman'] > 0 ? round(($stats['disetujui'] / $stats['total_peminjaman']) * 100) : 0,
            'pending_pct' => $stats['total_peminjaman'] > 0 ? round(($stats['pending'] / $stats['total_peminjaman']) * 100) : 0,
            'ditolak_pct' => $stats['total_peminjaman'] > 0 ? round(($stats['ditolak'] / $stats['total_peminjaman']) * 100) : 0,
        ];

        // Status bulan ini
        $bulanIniQuery = PeminjamanGedung::whereYear('tanggal_pinjam', now()->year)
            ->whereMonth('tanggal_pinjam', now()->month);
        $statusBulanIni = [
            'disetujui' => $bulanIniQuery->where('status', 'disetujui')->count(),
            'pending' => $bulanIniQuery->clone()->whereIn('status', ['pending', 'dalam_review'])->count(),
            'ditolak' => $bulanIniQuery->clone()->where('status', 'ditolak')->count(),
            'total' => $bulanIniQuery->count()
        ];

        // Persentase approval
        $total = $stats['total_peminjaman'] ?: 1;
        $stats['persentase_approval'] = round(($stats['disetujui'] / $total) * 100);

        // Trend data 6 bulan terakhir
        $trendData = [];
        for ($i = 5; $i >= 0; $i--) {
            $bulan = now()->subMonths($i);
            $count = PeminjamanGedung::whereYear('tanggal_pinjam', $bulan->year)
                ->whereMonth('tanggal_pinjam', $bulan->month)
                ->count();
            $maxCount = PeminjamanGedung::whereYear('tanggal_pinjam', '>=', now()->subMonths(6)->year)
                ->whereMonth('tanggal_pinjam', '>=', now()->subMonths(6)->month)
                ->count();
            $height = $maxCount > 0 ? ($count / $maxCount) * 100 : 0;

            $trendData[] = [
                'val' => $count,
                'height' => $height,
                'label' => $bulan->locale('id')->isoFormat('MMM'),
                'isGreen' => false
            ];
        }

        return view('adminsarpras.laporan_peminjaman_gedung', compact(
            'peminjaman',
            'stats',
            'statusBulanIni',
            'trendData',
            'donutData'
        ));
    }

    /**
     * Simpan kelengkapan data Surat Perjanjian Sewa (untuk data ULT atau edit draft surat).
     */
    public function saveSuratPerjanjianData(Request $request, PeminjamanGedung $peminjaman)
    {
        SuratPerjanjianSewaService::ensureSuratPerjanjianColumns();

        $validated = $request->validate([
            'nomor_surat'         => 'nullable|string|max:120',
            'tanggal_surat'       => 'nullable|date',
            'jabatan_pihak_kedua' => 'required|string|max:255',
            'perioditas_sewa'     => 'nullable|string|max:50',
            'tanggal_pinjam'      => 'required|date',
            'tanggal_kembali'     => 'required|date|after_or_equal:tanggal_pinjam',
            'total_pembayaran'    => 'required|numeric|min:0',
            'tujuan_penggunaan'   => 'required|string|max:1000',
            'items_sewa'          => 'required|array|min:1',
            'items_sewa.*.jenis_bmn'  => 'required|string|max:255',
            'items_sewa.*.jumlah_bmn' => 'required|integer|min:1',
            'items_sewa.*.keterangan' => 'required|string|max:255',
        ]);

        $itemsSewa = array_values(array_map(fn(array $row) => [
            'jenis_bmn'  => trim((string) $row['jenis_bmn']),
            'jumlah_bmn' => max(1, (int) $row['jumlah_bmn']),
            'keterangan' => trim((string) $row['keterangan']),
        ], $validated['items_sewa']));

        $mulai = Carbon::parse($validated['tanggal_pinjam']);
        $selesai = Carbon::parse($validated['tanggal_kembali']);
        $lamaHari = max(1, (int) ($mulai->diffInDays($selesai) + 1));

        $peminjaman->update([
            'nomor_surat'         => trim((string) ($validated['nomor_surat'] ?? '')) ?: null,
            'tanggal_surat'       => !empty($validated['tanggal_surat']) ? Carbon::parse($validated['tanggal_surat'])->toDateString() : $peminjaman->tanggal_surat,
            'jabatan_pihak_kedua' => trim($validated['jabatan_pihak_kedua']),
            'perioditas_sewa'     => trim((string) ($validated['perioditas_sewa'] ?? '')) ?: 'Per Hari',
            'tanggal_pinjam'      => $mulai->toDateString(),
            'tanggal_kembali'     => $selesai->toDateString(),
            'lama_peminjaman_hari'=> $lamaHari,
            'total_pembayaran'    => (float) $validated['total_pembayaran'],
            'tujuan_penggunaan'   => trim($validated['tujuan_penggunaan']),
            'items_sewa'          => $itemsSewa,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success'      => true,
                'message'      => 'Data Surat Perjanjian Sewa berhasil disimpan!',
                'generate_url' => route('adminsarpras.peminjaman.generate-surat', $peminjaman->id),
            ]);
        }

        if ($request->input('action') === 'download') {
            return redirect()->route('adminsarpras.peminjaman.generate-surat', $peminjaman->id);
        }

        return back()->with('success', 'Data Surat Perjanjian Sewa berhasil disimpan!');
    }

    /**
     * Generate Surat Perjanjian Sewa Peminjaman Gedung (PDF A4 Portrait)
     */
    public function generateSuratPerjanjianSewa(Request $request, PeminjamanGedung $peminjaman)
    {
        $request->validate([
            'tanggal_surat' => 'nullable|date',
            'mode'          => 'nullable|in:preview,download',
        ]);

        $viewData = SuratPerjanjianSewaService::buildPdfViewData($peminjaman, $request->date('tanggal_surat'));
        $pdf = Pdf::loadView('surat.peminjaman_gedung', $viewData)->setPaper('a4', 'portrait');
        $filename = 'Surat_Perjanjian_Sewa_' . str_pad($peminjaman->id, 3, '0', STR_PAD_LEFT) . '.pdf';

        if ($request->query('mode') === 'preview') {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * Upload Surat Perjanjian BAST Final oleh Admin
     */
    public function uploadSuratPerjanjianSewa(Request $request, PeminjamanGedung $peminjaman)
    {
        $request->validate([
            'surat_bast' => 'required|mimes:pdf|max:5120' // Wajib PDF, max 5MB
        ]);

        if ($request->hasFile('surat_bast')) {
            // Hapus file surat perjanjian lama jika admin mengunggah ulang (jangan hapus surat_path pengajuan peminjam)
            if ($peminjaman->surat_perjanjian_path && Storage::disk('public')->exists($peminjaman->surat_perjanjian_path)) {
                Storage::disk('public')->delete($peminjaman->surat_perjanjian_path);
            }

            $filename = 'SP_Sewa_Gedung_' . str_pad($peminjaman->id, 3, '0', STR_PAD_LEFT) . '_' . time() . '.pdf';

            // Simpan file ke storage
            $path = $request->file('surat_bast')->storeAs('peminjaman_surat', $filename, 'public');

            // Update record
            $peminjaman->update([
                'surat_perjanjian_path' => $path,
            ]);

            return back()->with('success', 'Surat Perjanjian BAST Final berhasil diunggah!');
        }

        return back()->with('error', 'Gagal mengunggah surat perjanjian.');
    }

    //====DATA KERUSAKAN=========
    public function dataKerusakan(Request $request)
    {
        $query = Kerusakan::query()
            ->orderBy('tanggal_input', 'desc')
            ->orderBy('id', 'desc');

        // Search
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_barang', 'like', '%' . $request->search . '%')
                    ->orWhere('kode_barang', 'like', '%' . $request->search . '%')
                    ->orWhere('nup', 'like', '%' . $request->search . '%')
                    ->orWhere('lokasi', 'like', '%' . $request->search . '%');
            });
        }

        // Filter kondisi
        if ($request->filled('kondisi')) {
            $query->where('kondisi', $request->kondisi);
        }

        // ✅ VARIABEL YANG BENAR: $kerusakans (plural)
        $kerusakans = $query->paginate(15);

        // ✅ STATS LENGKAP untuk dashboard laporan
        $stats = $this->getKerusakanStats();

        return view('adminsarpras.data_kerusakan', compact('kerusakans', 'stats'));
    }

    /**
     * Hitung semua statistik kerusakan
     */
    private function getKerusakanStats()
    {
        $total = Kerusakan::count();

        // Stats kondisi
        $stats = [
            'baik' => Kerusakan::where('kondisi', 'Baik')->count(),
            'rusak_ringan' => Kerusakan::where('kondisi', 'Rusak Ringan')->count(),
            'rusak_berat' => Kerusakan::where('kondisi', 'Rusak Berat')->count(),
            'total' => $total,
        ];

        // Stats per lokasi (top 10)
        $lokasiStats = Kerusakan::select('lokasi')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN kondisi = 'Baik' THEN 1 ELSE 0 END) as baik")
            ->selectRaw("SUM(CASE WHEN kondisi = 'Rusak Ringan' THEN 1 ELSE 0 END) as rusak_ringan")
            ->selectRaw("SUM(CASE WHEN kondisi = 'Rusak Berat' THEN 1 ELSE 0 END) as rusak_berat")
            ->groupBy('lokasi')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $stats['lokasi'] = [];
        foreach ($lokasiStats as $item) {
            $stats['lokasi'][$item->lokasi] = [
                'total' => (int) $item->total,
                'baik' => (int) $item->baik,
                'rusak_ringan' => (int) $item->rusak_ringan,
                'rusak_berat' => (int) $item->rusak_berat,
            ];
        }

        // Lokasi terbanyak
        $lokasiTerbanyak = $lokasiStats->first();
        $stats['lokasi_terbanyak'] = $lokasiTerbanyak ? [
            'lokasi' => $lokasiTerbanyak->lokasi,
            'count' => (int) $lokasiTerbanyak->total
        ] : ['lokasi' => '—', 'count' => 0];

        return $stats;
    }

    /**
     * Simpan data kerusakan baru (via form/modal)
     */
    public function storeKerusakan(Request $request)
    {
        $validated = $request->validate([
            'tanggal_input' => 'required|date',
            'nama_barang' => 'required|string|max:255',
            'kode_barang' => 'required|string|max:50',
            'nup' => 'nullable|string|max:100',
            'kondisi' => 'required|in:Baik,Rusak Ringan,Rusak Berat',
            'lokasi' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        // Upload foto
        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('kerusakan_photos', 'public');
        }

        Kerusakan::create($validated);

        return redirect()->route('adminsarpras.data-kerusakan')
            ->with('success', 'Data kerusakan berhasil ditambahkan!');
    }

    /**
     * Update data kerusakan (Sekarang menggunakan redirect normal, bukan AJAX JSON)
     */
    public function updateKerusakanAjax(Request $request, $id)
    {
        $kerusakan = Kerusakan::findOrFail($id);

        $validated = $request->validate([
            'tanggal_input' => 'required|date',
            'nama_barang' => 'required|string|max:255',
            'kode_barang' => 'required|string|max:50',
            'nup' => 'nullable|string|max:100',
            'kondisi' => 'required|in:Baik,Rusak Ringan,Rusak Berat',
            'lokasi' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        // Upload foto baru
        if ($request->hasFile('foto')) {
            // Hapus foto lama
            if ($kerusakan->foto && Storage::disk('public')->exists($kerusakan->foto)) {
                Storage::disk('public')->delete($kerusakan->foto);
            }
            $validated['foto'] = $request->file('foto')->store('kerusakan_photos', 'public');
        }

        $kerusakan->update($validated);

        // ✅ PERUBAHAN DI SINI: Mengubah JSON menjadi Redirect
        return redirect()->route('adminsarpras.data-kerusakan')
            ->with('success', 'Data kerusakan berhasil diupdate!');
    }

    /**
     * Hapus data kerusakan
     */
    public function destroyKerusakan($id)
    {
        $kerusakan = Kerusakan::findOrFail($id);
        if ($kerusakan->riwayat()->exists() || $kerusakan->riwayatPerbaikan()->exists()) {
            return back()->with('error', 'Data ini memiliki riwayat. Gunakan edit kondisi agar riwayat tetap tersimpan.');
        }

        // Hapus foto
        if ($kerusakan->foto && Storage::disk('public')->exists($kerusakan->foto)) {
            Storage::disk('public')->delete($kerusakan->foto);
        }

        $kerusakan->delete();

        return redirect()->route('adminsarpras.data-kerusakan')
            ->with('success', 'Data kerusakan berhasil dihapus!');
    }

    /**
     * API pencarian barang / aset tetap untuk popup pemilihan pada form data kerusakan
     */
    public function getBarangPilihan(Request $request)
    {
        $search = trim($request->get('q', ''));
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 10;

        $query = AssetTetap::query()
            ->select('id', 'kode_barang', 'nup', 'nama_barang', 'merek', 'kategori', 'lokasi', 'kondisi');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%")
                    ->orWhere('nup', 'like', "%{$search}%")
                    ->orWhere('merek', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        $total = $query->count();
        $items = $query->orderBy('nama_barang', 'asc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        // Cek apakah barang sudah pernah dicatat di data kerusakan
        $existingKodes = Kerusakan::pluck('kode_barang')->toArray();
        $items->transform(function ($item) use ($existingKodes) {
            $item->sudah_ada = in_array($item->kode_barang, $existingKodes);
            return $item;
        });

        return response()->json([
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => (int) ceil($total / $perPage),
        ]);
    }

    /**
     * API untuk modal EDIT (JSON) - Tetap dibiarkan karena dipakai untuk mengambil data ke dalam form modal
     */
    public function editKerusakanJson($id)
    {
        $kerusakan = Kerusakan::findOrFail($id);
        $kerusakan->foto_url = $kerusakan->foto ? asset('storage/' . $kerusakan->foto) : null;
        return response()->json($kerusakan);
    }

    /**
     * API untuk modal DETAIL (JSON) - Tetap dibiarkan karena dipakai untuk menampilkan detail
     */
    public function showKerusakanJson($id)
    {
        $kerusakan = Kerusakan::with(['riwayatPerbaikan.dicatatOleh'])->findOrFail($id);
        $kerusakan->foto_url = $kerusakan->foto ? asset('storage/' . $kerusakan->foto) : null;
        $kerusakan->tanggal_input_formatted = $kerusakan->tanggal_input->locale('id')->isoFormat('D MMMM Y');
        return response()->json($kerusakan);
    }

    public function storePerbaikanKerusakan(Request $request, Kerusakan $kerusakan)
    {
        $validated = $request->validate([
            'tanggal_perbaikan' => 'required|date',
            'tindakan' => 'required|string|max:2000',
            'biaya' => 'nullable|numeric|min:0|max:9999999999999.99',
            'pelaksana' => 'nullable|string|max:255',
            'status' => 'required|in:Proses,Selesai,Tidak Dapat Diperbaiki',
            'catatan' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($validated, $kerusakan) {
            $kerusakan->riwayatPerbaikan()->create([
                ...$validated,
                'biaya' => $validated['biaya'] ?? 0,
                'user_id' => Auth::id(),
            ]);

            if ($validated['status'] === 'Selesai') {
                $kerusakan->update(['kondisi' => 'Baik']);
            }
        });

        return redirect()->route('adminsarpras.data-kerusakan')
            ->with('success', 'Riwayat perbaikan berhasil ditambahkan.');
    }

    public function riwayatKerusakan(Kerusakan $kerusakan)
    {
        $kerusakan->load(['riwayat.pencatat', 'riwayatPerbaikan.dicatatOleh']);
        return view('adminsarpras.riwayat_kerusakan', compact('kerusakan'));
    }

    /**
     * Laporan kerusakan (statistik bulanan/tahunan)
     */
    public function laporanKerusakan(Request $request)
    {
        $query = Kerusakan::query();

        // Filter bulan/tahun
        if ($request->filled('bulan') && $request->filled('tahun')) {
            $query->whereYear('tanggal_input', $request->tahun)
                ->whereMonth('tanggal_input', $request->bulan);
        }

        // Filter kondisi
        if ($request->filled('kondisi')) {
            $query->where('kondisi', $request->kondisi);
        }

        $laporan = $query->latest()->paginate(20);

        $stats = [
            'total' => Kerusakan::count(),
            'per_kondisi' => Kerusakan::selectRaw('kondisi, count(*) as total')
                ->groupBy('kondisi')
                ->pluck('total', 'kondisi'),
            'per_lokasi' => Kerusakan::selectRaw('lokasi, count(*) as total')
                ->groupBy('lokasi')
                ->orderByDesc('total')
                ->limit(5)
                ->pluck('total', 'lokasi')
        ];

        $kerusakans = $query->latest()->paginate(20); // ✅ Plural
        $stats = $this->getKerusakanStats();

        return view('adminsarpras.laporan_kerusakan', compact('kerusakans', 'stats'));
    }

    /**
     * Download Laporan Peminjaman Gedung (PDF)
     */
    public function downloadLaporanPeminjaman(Request $request)
    {
        $query = PeminjamanGedung::with(['gedung']);

        // Terapkan filter yang sama dengan tampilan web
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_lengkap', 'like', '%' . $request->search . '%')
                    ->orWhere('instansi_lembaga', 'like', '%' . $request->search . '%')
                    ->orWhere('tujuan_penggunaan', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Ambil semua data tanpa pagination untuk di-print
        $peminjaman = $query->latest('tanggal_pinjam')->get();

        // Hitung total pendapatan dari laporan yang diunduh
        $totalPendapatan = $peminjaman->whereIn('status', ['disetujui', 'disetujui_kasubag', 'dipinjam'])->sum('total_pembayaran');

        // Buat PDF
        $pdf = Pdf::loadView('adminsarpras.pdf_laporan_peminjaman', compact('peminjaman', 'totalPendapatan'))
            ->setPaper('A4', 'landscape');

        // Kembalikan file untuk di-download
        return $pdf->download('Laporan_Peminjaman_Gedung_' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Download Laporan Kerusakan (PDF)
     */
    public function downloadLaporanKerusakan(Request $request)
    {
        $query = Kerusakan::query();

        // Terapkan filter yang sama dengan tampilan web
        if ($request->filled('bulan') && $request->filled('tahun')) {
            $query->whereYear('tanggal_input', $request->tahun)
                ->whereMonth('tanggal_input', $request->bulan);
        }

        if ($request->filled('kondisi')) {
            $query->where('kondisi', $request->kondisi);
        }

        // Search (jika ada input search)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_barang', 'like', '%' . $request->search . '%')
                    ->orWhere('kode_barang', 'like', '%' . $request->search . '%')
                    ->orWhere('lokasi', 'like', '%' . $request->search . '%');
            });
        }

        // Ambil semua data tanpa pagination
        $kerusakans = $query->orderBy('tanggal_input', 'desc')->get();

        // Buat PDF
        $pdf = Pdf::loadView('adminsarpras.pdf_laporan_kerusakan', compact('kerusakans'))
            ->setPaper('A4', 'landscape');

        // Kembalikan file untuk di-download
        return $pdf->download('Laporan_Kerusakan_Sarpras_' . now()->format('Y-m-d') . '.pdf');
    }
}
