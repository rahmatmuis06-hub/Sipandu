<?php

namespace App\Services;

use App\Models\Gedung;
use App\Models\PeminjamanGedung;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SuratPerjanjianSewaService
{
    /**
     * Pastikan kolom status pada peminjaman_gedung tidak dibatasi ENUM sempit di MySQL/MariaDB.
     * JANGAN dipanggil di dalam DB::transaction() atau setelah DB::beginTransaction().
     */
    public static function ensureStatusColumnFlexible(): void
    {
        try {
            if (!Schema::hasTable('peminjaman_gedung')) {
                return;
            }

            $driver = DB::connection()->getDriverName();
            if (!in_array($driver, ['mysql', 'mariadb'], true)) {
                return;
            }

            $cols = DB::select("SHOW COLUMNS FROM peminjaman_gedung LIKE 'status'");
            if (!empty($cols)) {
                $type = strtolower((string) ($cols[0]->Type ?? ''));
                if (str_starts_with($type, 'enum(')) {
                    DB::statement("ALTER TABLE peminjaman_gedung MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'pending'");
                }
            }
        } catch (\Throwable $e) {
            // Abaikan bila DB user tidak memiliki hak ALTER TABLE saat runtime
        }
    }

    /**
     * Pastikan kolom metadata Surat Perjanjian Sewa tersedia pada tabel peminjaman_gedung.
     * JANGAN dipanggil di dalam DB::transaction() atau setelah DB::beginTransaction().
     */
    public static function ensureSuratPerjanjianColumns(): void
    {
        self::ensureStatusColumnFlexible();

        try {
            if (!Schema::hasTable('peminjaman_gedung')) {
                return;
            }

            Schema::table('peminjaman_gedung', function (Blueprint $table) {
                if (!Schema::hasColumn('peminjaman_gedung', 'nomor_surat')) {
                    $table->string('nomor_surat', 120)->nullable();
                }
                if (!Schema::hasColumn('peminjaman_gedung', 'tanggal_surat')) {
                    $table->date('tanggal_surat')->nullable();
                }
                if (!Schema::hasColumn('peminjaman_gedung', 'jabatan_pihak_kedua')) {
                    $table->string('jabatan_pihak_kedua', 255)->nullable();
                }
                if (!Schema::hasColumn('peminjaman_gedung', 'perioditas_sewa')) {
                    $table->string('perioditas_sewa', 50)->nullable();
                }
                if (!Schema::hasColumn('peminjaman_gedung', 'items_sewa')) {
                    $table->json('items_sewa')->nullable();
                }
            });
        } catch (\Throwable $e) {
            // Abaikan bila skema tidak dapat dimutasi saat runtime
        }
    }

    /**
     * Konversi bilangan bulat menjadi kalimat terbilang Bahasa Indonesia.
     */
    public static function terbilang(int $number): string
    {
        if ($number < 0) {
            return 'minus ' . self::terbilang(abs($number));
        }
        if ($number === 0) {
            return 'nol';
        }

        return trim(preg_replace('/\s+/', ' ', self::terbilangPositif($number)) ?? '');
    }

    private static function terbilangPositif(int $number): string
    {
        $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        if ($number < 12) {
            return $satuan[$number];
        }
        if ($number < 20) {
            return self::terbilangPositif($number - 10) . ' belas';
        }
        if ($number < 100) {
            $puluh = intdiv($number, 10);
            $sisa = $number % 10;

            return self::terbilangPositif($puluh) . ' puluh' . ($sisa > 0 ? ' ' . self::terbilangPositif($sisa) : '');
        }
        if ($number < 200) {
            $sisa = $number - 100;

            return 'seratus' . ($sisa > 0 ? ' ' . self::terbilangPositif($sisa) : '');
        }
        if ($number < 1000) {
            $ratus = intdiv($number, 100);
            $sisa = $number % 100;

            return self::terbilangPositif($ratus) . ' ratus' . ($sisa > 0 ? ' ' . self::terbilangPositif($sisa) : '');
        }
        if ($number < 2000) {
            $sisa = $number - 1000;

            return 'seribu' . ($sisa > 0 ? ' ' . self::terbilangPositif($sisa) : '');
        }
        if ($number < 1000000) {
            $ribu = intdiv($number, 1000);
            $sisa = $number % 1000;

            return self::terbilangPositif($ribu) . ' ribu' . ($sisa > 0 ? ' ' . self::terbilangPositif($sisa) : '');
        }
        if ($number < 1000000000) {
            $juta = intdiv($number, 1000000);
            $sisa = $number % 1000000;

            return self::terbilangPositif($juta) . ' juta' . ($sisa > 0 ? ' ' . self::terbilangPositif($sisa) : '');
        }
        if ($number < 1000000000000) {
            $miliar = intdiv($number, 1000000000);
            $sisa = $number % 1000000000;

            return self::terbilangPositif($miliar) . ' miliar' . ($sisa > 0 ? ' ' . self::terbilangPositif($sisa) : '');
        }

        $triliun = intdiv($number, 1000000000000);
        $sisa = $number % 1000000000000;

        return self::terbilangPositif($triliun) . ' triliun' . ($sisa > 0 ? ' ' . self::terbilangPositif($sisa) : '');
    }

    /**
     * Format nominal biaya sewa lengkap dengan terbilang Bahasa Indonesia.
     */
    public static function formatBiayaTerbilang(float|int $nominal): string
    {
        $n = max(0, (int) round((float) $nominal));

        return 'Rp ' . number_format($n, 0, ',', '.') . ' (' . self::terbilang($n) . ' rupiah)';
    }

    /**
     * Format rentang hari (mis. "Rabu s/d Kamis" atau "Rabu").
     */
    public static function formatHariRentang(Carbon $mulai, Carbon $selesai): string
    {
        $hariMulai = $mulai->copy()->locale('id')->translatedFormat('l');
        $hariSelesai = $selesai->copy()->locale('id')->translatedFormat('l');

        if ($mulai->isSameDay($selesai) || $hariMulai === $hariSelesai) {
            return $hariMulai;
        }

        return "{$hariMulai} s/d {$hariSelesai}";
    }

    /**
     * Format rentang tanggal (mis. "9 s/d 10 Oktober 2024").
     */
    public static function formatTanggalRentang(Carbon $mulai, Carbon $selesai): string
    {
        $m = $mulai->copy()->locale('id');
        $s = $selesai->copy()->locale('id');

        if ($m->isSameDay($s)) {
            return $m->translatedFormat('j F Y');
        }
        if ($m->month === $s->month && $m->year === $s->year) {
            return $m->day . ' s/d ' . $s->translatedFormat('j F Y');
        }
        if ($m->year === $s->year) {
            return $m->translatedFormat('j F') . ' s/d ' . $s->translatedFormat('j F Y');
        }

        return $m->translatedFormat('j F Y') . ' s/d ' . $s->translatedFormat('j F Y');
    }

    /**
     * Format jangka waktu beserta terbilang dan satuan (mis. "2 (dua) hari").
     */
    public static function formatJangkaWaktu(int $lama, ?string $perioditas = null): string
    {
        $lama = max(1, $lama);
        $satuan = 'hari';
        if ($perioditas && stripos($perioditas, 'jam') !== false) {
            $satuan = 'jam';
        } elseif ($perioditas && stripos($perioditas, 'bulan') !== false) {
            $satuan = 'bulan';
        }

        return "{$lama} (" . self::terbilang($lama) . ") {$satuan}";
    }

    /**
     * Kembalikan daftar item BMN yang disewakan (mendukung multi-baris atau fallback dari gedung).
     *
     * @return array<int, array{jenis_bmn: string, jumlah_bmn: int, keterangan: string}>
     */
    public static function resolveItemsSewa(PeminjamanGedung $peminjaman): array
    {
        $rawItems = $peminjaman->items_sewa ?? null;
        if (is_string($rawItems)) {
            $decoded = json_decode($rawItems, true);
            $rawItems = is_array($decoded) ? $decoded : null;
        }

        $normalized = [];
        if (is_array($rawItems)) {
            foreach ($rawItems as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $jenis = trim((string) ($row['jenis_bmn'] ?? ''));
                $ket = trim((string) ($row['keterangan'] ?? ''));
                if ($jenis === '' && $ket === '') {
                    continue;
                }
                $normalized[] = [
                    'jenis_bmn'  => $jenis !== '' ? $jenis : 'Ruang / Gedung',
                    'jumlah_bmn' => max(1, (int) ($row['jumlah_bmn'] ?? 1)),
                    'keterangan' => $ket !== '' ? $ket : '-',
                ];
            }
        }

        if (!empty($normalized)) {
            return $normalized;
        }

        $gedung = $peminjaman->gedung;
        $kategoriOptions = Gedung::kategoriOptions();
        $rawKategori = $gedung?->kategori ?? $peminjaman->fasilitas ?? '';
        $jenisDefault = $kategoriOptions[$rawKategori]
            ?? ($rawKategori !== '' ? ucwords(str_replace('_', ' ', $rawKategori)) : 'Ruang / Gedung');

        $ketDefault = trim((string) ($gedung?->nama_gedung ?? $peminjaman->nama_fasilitas ?? $peminjaman->fasilitas ?? '-'));

        return [[
            'jenis_bmn'  => $jenisDefault,
            'jumlah_bmn' => 1,
            'keterangan' => $ketDefault !== '' ? $ketDefault : '-',
        ]];
    }

    /**
     * Ambil akun Kepala BPMP aktif sebagai penandatangan PIHAK PERTAMA.
     */
    public static function resolveKepalaBpmp(): ?User
    {
        return User::where('role', 'kepalabpmp')
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->first();
    }

    /**
     * Menentukan apakah peminjaman sudah disetujui Kasubag sehingga TTD Kepala BPMP dipasang otomatis.
     */
    public static function isApprovedForKepalaSignature(PeminjamanGedung $peminjaman): bool
    {
        return in_array($peminjaman->status, ['disetujui_kasubag', 'disetujui', 'selesai', 'dipinjam'], true);
    }

    /**
     * Muat gambar kop surat terbaru (Kemendikdasmen BPMP Gorontalo) sebagai Data URI base64 agar stabil di DomPDF.
     */
    public static function resolveKopSuratSrc(): ?string
    {
        foreach ([storage_path('app/public/kop_surat.png'), public_path('storage/kop_surat.png')] as $path) {
            if (is_file($path) && is_readable($path)) {
                $bytes = @file_get_contents($path);
                if ($bytes !== false && $bytes !== '') {
                    return 'data:image/png;base64,' . base64_encode($bytes);
                }
            }
        }

        return null;
    }

    /**
     * Susun seluruh data view untuk render PDF Surat Perjanjian Sewa.
     *
     * @return array<string, mixed>
     */
    public static function buildPdfViewData(PeminjamanGedung $peminjaman, ?Carbon $overrideTanggalSurat = null): array
    {
        $peminjaman->loadMissing(['gedung', 'user']);

        $kepala = self::resolveKepalaBpmp();
        $isApproved = self::isApprovedForKepalaSignature($peminjaman);
        $ttdKepala = $isApproved ? ($kepala?->signature_base64 ?: null) : null;

        $tglSurat = $overrideTanggalSurat
            ?? ($peminjaman->tanggal_surat
                ? Carbon::parse($peminjaman->tanggal_surat)
                : ($peminjaman->approved_by_kasubag_date
                    ? Carbon::parse($peminjaman->approved_by_kasubag_date)
                    : now()));

        $tahunSurat = $tglSurat->format('Y');
        $rawNomor = trim((string) ($peminjaman->nomor_surat ?? ''));
        $nomorSuratIsEmpty = ($rawNomor === '');
        $nomorSuratDisplay = $nomorSuratIsEmpty
            ? '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/C7.30/LK.01.02/' . e($tahunSurat)
            : e($rawNomor);

        $mulai = Carbon::parse($peminjaman->tanggal_pinjam);
        $selesai = Carbon::parse($peminjaman->tanggal_kembali ?? $peminjaman->tanggal_pinjam);
        $lama = max(1, (int) ($peminjaman->lama_peminjaman_hari ?: ($mulai->diffInDays($selesai) + 1)));
        $perioditas = trim((string) ($peminjaman->perioditas_sewa ?? '')) ?: 'Per Hari';

        $digitsId = preg_replace('/\D/', '', (string) ($peminjaman->nip_nik ?? '')) ?? '';
        $nipLabelPihakKedua = (strlen($digitsId) === 16) ? 'NIK' : 'NIP';
        $jabatanPihakKedua = trim((string) ($peminjaman->jabatan_pihak_kedua ?? ''))
            ?: (trim((string) ($peminjaman->user?->jabatan ?? '')) ?: 'Pemohon / Penyewa');

        return [
            'peminjaman'         => $peminjaman,
            'kepala'             => $kepala,
            'isApproved'         => $isApproved,
            'ttdKepala'          => $ttdKepala,
            'kopSuratSrc'        => self::resolveKopSuratSrc(),
            'nomorSuratHtml'     => $nomorSuratDisplay,
            'tanggalSurat'       => $tglSurat,
            'tanggalSuratDisplay'=> $tglSurat->copy()->locale('id')->translatedFormat('j F Y'),
            'itemsSewa'          => self::resolveItemsSewa($peminjaman),
            'biayaFormatted'     => self::formatBiayaTerbilang((float) ($peminjaman->total_pembayaran ?? 0)),
            'perioditas'         => $perioditas,
            'hariDisplay'        => self::formatHariRentang($mulai, $selesai),
            'tanggalSewaDisplay' => self::formatTanggalRentang($mulai, $selesai),
            'jangkaWaktuDisplay' => self::formatJangkaWaktu($lama, $perioditas),
            'nipLabelPihakKedua' => $nipLabelPihakKedua,
            'jabatanPihakKedua'  => $jabatanPihakKedua,
        ];
    }
}
