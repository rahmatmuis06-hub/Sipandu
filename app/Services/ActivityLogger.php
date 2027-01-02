<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AjuanMutasi;
use App\Models\AssetTetap;
use App\Models\BarangLainnya;
use App\Models\FasilitasBeranda;
use App\Models\Gedung;
use App\Models\Kerusakan;
use App\Models\MutasiBarang;
use App\Models\PeminjamanBarang;
use App\Models\PeminjamanBarangLainnya;
use App\Models\PeminjamanGedung;
use App\Models\PeminjamanKendaraan;
use App\Models\PengembalianBarang;
use App\Models\PengembalianBarangLainnya;
use App\Models\PengembalianGedung;
use App\Models\PengembalianKendaraan;
use App\Models\PerbaikanKerusakan;
use App\Models\PermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\StokOpname;
use App\Models\TransaksiKeluarAssetTetap;
use App\Models\TransaksiKeluarPersediaan;
use App\Models\TransaksiMasukAssetTetap;
use App\Models\TransaksiMasukPersediaan;
use App\Models\UnitKerja;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ActivityLogger
{
    private static int $silenceDepth = 0;

    private static ?bool $tableReady = null;

    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'password_operator',
        'remember_token',
        'access_token',
        'verify_token',
        'app_secret',
    ];

    private const IGNORED_DIFF_KEYS = [
        'updated_at',
        'created_at',
        'remember_token',
        'email_verified_at',
        'deleted_at',
    ];

    private const SNAPSHOT_PRIORITY_KEYS = [
        'kode_barang',
        'nup',
        'nama_barang',
        'nama_unit',
        'nama_gedung',
        'name',
        'username',
        'role',
        'kategori',
        'status',
        'lokasi',
        'jumlah',
        'jumlah_masuk',
        'jumlah_keluar',
        'satuan',
        'nilai_perolehan',
        'harga_total',
        'kondisi',
        'merek',
        'bulan',
        'judul',
        'tanggal_pinjam',
        'tanggal_permintaan',
        'tujuan_penggunaan',
        'keperluan',
        'jenis_kerusakan',
    ];

    /**
     * Jalankan blok kode tanpa memicu pencatatan observer model per baris.
     */
    public static function withoutLogging(callable $callback): mixed
    {
        self::$silenceDepth++;

        try {
            return $callback();
        } finally {
            self::$silenceDepth = max(0, self::$silenceDepth - 1);
        }
    }

    public static function isSilenced(): bool
    {
        return self::$silenceDepth > 0;
    }

    /**
     * Catat satu baris aktivitas sistem secara ringan dan fail-silent.
     *
     * @param  array<string, mixed>  $options
     */
    public static function record(string $action, string $module, string $description, array $options = []): ?ActivityLog
    {
        if (self::isSilenced()) {
            return null;
        }

        try {
            if (!self::ensureTableReady()) {
                return null;
            }

            $actor = $options['user'] ?? Auth::user();

            $userId = $options['user_id'] ?? ($actor instanceof User ? $actor->id : ($actor->id ?? null));
            $userName = $options['user_name'] ?? ($actor?->name ?? null);
            $userUsername = $options['user_username'] ?? ($actor?->username ?? null);
            $userRole = $options['user_role'] ?? ($actor?->role ?? null);

            $ipAddress = $options['ip_address'] ?? null;
            $method = $options['method'] ?? null;
            $url = $options['url'] ?? null;

            if (app()->bound('request')) {
                $req = request();
                $ipAddress = $ipAddress ?? $req->ip();
                $method = $method ?? $req->method();
                if ($url === null) {
                    $url = '/' . ltrim((string) $req->path(), '/');
                }
            }

            $subject = $options['subject'] ?? null;
            $subjectType = $options['subject_type']
                ?? ($subject instanceof Model ? class_basename($subject) : null);
            $subjectId = $options['subject_id']
                ?? ($subject instanceof Model ? $subject->getKey() : null);
            $subjectLabel = $options['subject_label']
                ?? ($subject instanceof Model ? self::resolveSubjectLabel($subject) : null);

            $changes = null;
            if (isset($options['changes']) && is_array($options['changes'])) {
                $sanitized = self::sanitizeChanges($options['changes']);
                if ($sanitized !== []) {
                    $changes = $sanitized;
                }
            }

            return ActivityLog::create([
                'user_id' => $userId,
                'user_name' => self::limitNullable($userName, 120),
                'user_username' => self::limitNullable($userUsername, 100),
                'user_role' => self::limitNullable($userRole, 40),
                'action' => Str::limit($action, 30, ''),
                'module' => Str::limit($module, 50, ''),
                'subject_type' => self::limitNullable($subjectType, 100),
                'subject_id' => is_numeric($subjectId) ? (int) $subjectId : null,
                'subject_label' => self::limitNullable($subjectLabel, 180),
                'description' => Str::limit($description, 255, '...'),
                'changes' => $changes,
                'ip_address' => self::limitNullable($ipAddress, 45),
                'method' => self::limitNullable($method ? strtoupper((string) $method) : null, 10),
                'url' => self::limitNullable($url, 255),
                'created_at' => $options['created_at'] ?? now(),
            ]);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function inferModuleFromModel(Model|string $model): string
    {
        $class = is_string($model) ? $model : get_class($model);

        return match ($class) {
            User::class => 'pengguna',
            UnitKerja::class => 'unit_kerja',
            AssetTetap::class,
            TransaksiMasukAssetTetap::class,
            TransaksiKeluarAssetTetap::class => 'aset_tetap',
            Persediaan::class,
            TransaksiMasukPersediaan::class,
            TransaksiKeluarPersediaan::class => 'persediaan',
            BarangLainnya::class => 'barang_lainnya',
            PermintaanPersediaan::class => 'permintaan_persediaan',
            PeminjamanBarang::class,
            PeminjamanKendaraan::class,
            PeminjamanGedung::class,
            PeminjamanBarangLainnya::class,
            PengembalianBarang::class,
            PengembalianKendaraan::class,
            PengembalianGedung::class,
            PengembalianBarangLainnya::class => 'peminjaman',
            Kerusakan::class,
            PerbaikanKerusakan::class => 'kerusakan',
            MutasiBarang::class,
            AjuanMutasi::class => 'mutasi',
            Gedung::class,
            FasilitasBeranda::class => 'gedung',
            StokOpname::class => 'stok_opname',
            default => 'sistem',
        };
    }

    public static function inferModelDisplayName(Model|string $model): string
    {
        $class = is_string($model) ? $model : get_class($model);

        return match ($class) {
            User::class => 'Pengguna',
            UnitKerja::class => 'Unit Kerja',
            AssetTetap::class => 'Aset Tetap',
            TransaksiMasukAssetTetap::class => 'Transaksi Masuk Aset Tetap',
            TransaksiKeluarAssetTetap::class => 'Transaksi Keluar Aset Tetap',
            Persediaan::class => 'Barang Persediaan',
            TransaksiMasukPersediaan::class => 'Transaksi Masuk Persediaan',
            TransaksiKeluarPersediaan::class => 'Transaksi Keluar Persediaan',
            BarangLainnya::class => 'Barang Lainnya',
            PermintaanPersediaan::class => 'Permintaan Persediaan',
            PeminjamanBarang::class => 'Peminjaman Barang',
            PeminjamanKendaraan::class => 'Peminjaman Kendaraan',
            PeminjamanGedung::class => 'Peminjaman Gedung',
            PeminjamanBarangLainnya::class => 'Peminjaman Barang Lainnya',
            PengembalianBarang::class => 'Pengembalian Barang',
            PengembalianKendaraan::class => 'Pengembalian Kendaraan',
            PengembalianGedung::class => 'Pengembalian Gedung',
            PengembalianBarangLainnya::class => 'Pengembalian Barang Lainnya',
            Kerusakan::class => 'Laporan Kerusakan',
            PerbaikanKerusakan::class => 'Perbaikan Kerusakan',
            MutasiBarang::class => 'Mutasi Barang',
            AjuanMutasi::class => 'Ajuan Mutasi',
            Gedung::class => 'Data Gedung',
            FasilitasBeranda::class => 'Fasilitas Beranda',
            StokOpname::class => 'Stok Opname',
            default => class_basename($class),
        };
    }

    public static function inferModuleFromRoute(?string $routeName, string $path): string
    {
        $target = strtolower(($routeName ?? '') . ' ' . $path);

        if (str_contains($target, 'log-aktivitas') || str_contains($target, 'kelola-data') || str_contains($target, 'arsip')) {
            return 'sistem';
        }
        if (str_contains($target, 'opname')) {
            return 'stok_opname';
        }
        if (str_contains($target, 'permintaan-persediaan') || str_contains($target, 'permintaan')) {
            return 'permintaan_persediaan';
        }
        if (str_contains($target, 'persediaan') || str_contains($target, 'kartu-persediaan')) {
            return 'persediaan';
        }
        if (str_contains($target, 'barang-lainnya')) {
            return 'barang_lainnya';
        }
        if (str_contains($target, 'kerusakan') || str_contains($target, 'perbaikan')) {
            return 'kerusakan';
        }
        if (str_contains($target, 'mutasi')) {
            return 'mutasi';
        }
        if (str_contains($target, 'peminjaman') || str_contains($target, 'pengembalian')) {
            return 'peminjaman';
        }
        if (str_contains($target, 'gedung') || str_contains($target, 'fasilitas')) {
            return 'gedung';
        }
        if (str_contains($target, 'aset') || str_contains($target, 'bmn')) {
            return 'aset_tetap';
        }

        return 'sistem';
    }

    public static function resolveSubjectLabel(Model $model): string
    {
        if ($model instanceof User) {
            $name = trim((string) ($model->name ?? 'Pengguna'));
            $username = trim((string) ($model->username ?? ''));

            return Str::limit($username !== '' ? "{$name} (@{$username})" : $name, 180);
        }

        if ($model instanceof UnitKerja) {
            return Str::limit((string) ($model->nama_unit ?? "#{$model->getKey()}"), 180);
        }

        if ($model instanceof Gedung) {
            return Str::limit((string) ($model->nama_gedung ?? "#{$model->getKey()}"), 180);
        }

        if ($model instanceof PermintaanPersediaan) {
            $kode = 'REQ-' . str_pad((string) $model->getKey(), 4, '0', STR_PAD_LEFT);
            $namaPemohon = trim((string) ($model->nama_pemohon ?? ''));

            return Str::limit($namaPemohon !== '' ? "{$kode} ({$namaPemohon})" : $kode, 180);
        }

        $namaBarang = trim((string) ($model->getAttribute('nama_barang') ?? ''));
        if ($namaBarang !== '') {
            $kodeBarang = trim((string) ($model->getAttribute('kode_barang') ?? ''));
            $nup = trim((string) ($model->getAttribute('nup') ?? ''));

            if ($kodeBarang !== '' && $nup !== '') {
                return Str::limit("{$namaBarang} ({$kodeBarang} / NUP {$nup})", 180);
            }
            if ($kodeBarang !== '') {
                return Str::limit("{$namaBarang} ({$kodeBarang})", 180);
            }

            return Str::limit($namaBarang, 180);
        }

        foreach (['kode_peminjaman', 'nomor_surat', 'nama_peminjam', 'bulan', 'judul', 'jenis_kerusakan', 'lokasi'] as $attr) {
            $val = trim((string) ($model->getAttribute($attr) ?? ''));
            if ($val !== '') {
                return Str::limit($val, 180);
            }
        }

        return '#' . (string) $model->getKey();
    }

    /**
     * Ambil hanya kolom yang berubah (old -> new) tanpa field teknis atau rahasia.
     *
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public static function buildUpdateDiff(Model $model): array
    {
        $changes = $model->getChanges();
        if (empty($changes)) {
            return [];
        }

        $diff = [];

        foreach ($changes as $key => $newRaw) {
            $keyStr = (string) $key;
            if (in_array($keyStr, self::IGNORED_DIFF_KEYS, true)) {
                continue;
            }

            if (count($diff) >= 20) {
                break;
            }

            $oldRaw = $model->getOriginal($keyStr);

            if (in_array(strtolower($keyStr), self::SENSITIVE_KEYS, true)) {
                $diff[$keyStr] = [
                    'old' => '(terenkripsi)',
                    'new' => '(diperbarui)',
                ];
                continue;
            }

            if (strtolower($keyStr) === 'signature') {
                $diff[$keyStr] = [
                    'old' => empty($oldRaw) ? '(belum ada)' : '(tanda tangan lama)',
                    'new' => empty($newRaw) ? '(dihapus)' : '(tanda tangan diperbarui)',
                ];
                continue;
            }

            $oldNorm = self::normalizeValue($oldRaw);
            $newNorm = self::normalizeValue($newRaw);

            if (self::valuesAreEquivalent($oldNorm, $newNorm)) {
                continue;
            }

            $diff[$keyStr] = [
                'old' => $oldNorm,
                'new' => $newNorm,
            ];
        }

        return $diff;
    }

    /**
     * Ringkas atribut utama model untuk konteks created/deleted/restored.
     *
     * @return array<string, mixed>
     */
    public static function buildSnapshot(Model $model, int $maxFields = 10): array
    {
        $snapshot = [];
        $attributes = $model->getAttributes();

        foreach (self::SNAPSHOT_PRIORITY_KEYS as $key) {
            if (count($snapshot) >= $maxFields) {
                break;
            }
            if (!array_key_exists($key, $attributes)) {
                continue;
            }
            $value = $attributes[$key];
            if ($value === null || $value === '') {
                continue;
            }
            $snapshot[$key] = self::normalizeValue($value);
        }

        if ($snapshot === []) {
            foreach ($attributes as $key => $value) {
                if (count($snapshot) >= $maxFields) {
                    break;
                }
                $keyLower = strtolower((string) $key);
                if (in_array($keyLower, self::SENSITIVE_KEYS, true)
                    || in_array($keyLower, self::IGNORED_DIFF_KEYS, true)
                    || $keyLower === 'signature'
                    || $value === null
                    || $value === '') {
                    continue;
                }
                $snapshot[(string) $key] = self::normalizeValue($value);
            }
        }

        return $snapshot;
    }

    /**
     * Ubah aksi update menjadi aksi domain saat kolom status berubah ke keputusan akhir.
     *
     * @param  array<string, array{old: mixed, new: mixed}>  $diff
     */
    public static function detectSemanticUpdateAction(array $diff): string
    {
        if (!isset($diff['status']) || !is_array($diff['status'])) {
            return 'updated';
        }

        $newStatus = strtolower(trim((string) ($diff['status']['new'] ?? '')));

        if (in_array($newStatus, ['disetujui', 'approved', 'selesai_disetujui'], true)) {
            return 'approved';
        }
        if (in_array($newStatus, ['ditolak', 'rejected'], true)) {
            return 'rejected';
        }
        if (in_array($newStatus, ['dibatalkan', 'cancelled', 'batal'], true)) {
            return 'cancelled';
        }

        return 'updated';
    }

    /**
     * Hapus log lama secara bertahap per 1.000 baris agar aman di shared hosting.
     */
    public static function pruneOlderThanMonths(int $months): int
    {
        if (!Schema::hasTable('activity_logs')) {
            return 0;
        }

        $months = max(1, $months);
        $cutoff = now()->subMonths($months);
        $totalDeleted = 0;

        do {
            $deleted = ActivityLog::where('created_at', '<', $cutoff)
                ->limit(1000)
                ->delete();

            $totalDeleted += $deleted;
        } while ($deleted === 1000);

        return $totalDeleted;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private static function sanitizeChanges(array $changes): array
    {
        $result = [];

        foreach ($changes as $section => $payload) {
            if (!is_array($payload)) {
                $result[(string) $section] = self::sanitizeFieldValue((string) $section, $payload);
                continue;
            }

            if ($section === 'diff') {
                $diffClean = [];
                foreach ($payload as $field => $pair) {
                    if (count($diffClean) >= 20 || !is_array($pair)) {
                        continue;
                    }
                    $diffClean[(string) $field] = [
                        'old' => self::sanitizeFieldValue((string) $field, $pair['old'] ?? null),
                        'new' => self::sanitizeFieldValue((string) $field, $pair['new'] ?? null),
                    ];
                }
                if ($diffClean !== []) {
                    $result['diff'] = $diffClean;
                }
                continue;
            }

            $sectionClean = [];
            foreach ($payload as $key => $val) {
                if (count($sectionClean) >= 20) {
                    break;
                }
                $sectionClean[(string) $key] = self::sanitizeFieldValue((string) $key, $val);
            }
            if ($sectionClean !== []) {
                $result[(string) $section] = $sectionClean;
            }
        }

        return $result;
    }

    private static function sanitizeFieldValue(string $key, mixed $value): mixed
    {
        $lowerKey = strtolower($key);
        if (in_array($lowerKey, self::SENSITIVE_KEYS, true)) {
            return in_array($value, ['(terenkripsi)', '(diperbarui)', '(disembunyikan)'], true)
                ? $value
                : '(disembunyikan)';
        }

        if ($lowerKey === 'signature') {
            return in_array($value, ['(belum ada)', '(dihapus)', '(tanda tangan lama)', '(tanda tangan diperbarui)', '(tanda tangan)'], true)
                ? $value
                : '(tanda tangan)';
        }

        if (is_string($value) && str_starts_with(strtolower(trim($value)), 'data:image/')) {
            return '(data gambar)';
        }

        return self::normalizeValue($value);
    }

    private static function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
            return $value;
        }

        if (is_array($value)) {
            $json = (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return Str::limit($json, 200, '...');
        }

        $str = (string) $value;
        if (str_starts_with(strtolower(trim($str)), 'data:image/')) {
            return '(data gambar)';
        }

        return Str::limit($str, 200, '...');
    }

    private static function valuesAreEquivalent(mixed $old, mixed $new): bool
    {
        if ($old === $new) {
            return true;
        }

        if ((is_int($old) || is_float($old) || is_string($old))
            && (is_int($new) || is_float($new) || is_string($new))
            && is_numeric($old)
            && is_numeric($new)) {
            return (float) $old == (float) $new && (string) $old === (string) $new;
        }

        return false;
    }

    private static function limitNullable(mixed $value, int $max): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        return Str::limit($trimmed, $max, '');
    }

    private static function ensureTableReady(): bool
    {
        if (!app()->runningUnitTests() && self::$tableReady === true) {
            return true;
        }

        if (!Schema::hasTable('activity_logs')) {
            return false;
        }

        if (!app()->runningUnitTests()) {
            self::$tableReady = true;
        }

        return true;
    }
}
