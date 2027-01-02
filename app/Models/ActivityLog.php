<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'user_name',
        'user_username',
        'user_role',
        'action',
        'module',
        'subject_type',
        'subject_id',
        'subject_label',
        'description',
        'changes',
        'ip_address',
        'method',
        'url',
        'created_at',
    ];

    protected $casts = [
        'changes' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Daftar label modul yang terbaca untuk filter dan tampilan.
     *
     * @return array<string, string>
     */
    public static function moduleLabels(): array
    {
        return [
            'auth' => 'Autentikasi',
            'pengguna' => 'Manajemen Pengguna',
            'unit_kerja' => 'Unit Kerja',
            'aset_tetap' => 'Aset Tetap',
            'persediaan' => 'Persediaan',
            'barang_lainnya' => 'Barang Lainnya',
            'permintaan_persediaan' => 'Permintaan Persediaan',
            'peminjaman' => 'Peminjaman & Pengembalian',
            'kerusakan' => 'Kerusakan & Perbaikan',
            'mutasi' => 'Mutasi Aset',
            'gedung' => 'Gedung & Sarpras',
            'stok_opname' => 'Stok Opname',
            'sistem' => 'Pengaturan & Kelola Data',
        ];
    }

    /**
     * Daftar label aksi yang tercatat pada sistem.
     *
     * @return array<string, string>
     */
    public static function actionLabels(): array
    {
        return [
            'login' => 'Login',
            'logout' => 'Logout',
            'login_failed' => 'Login Gagal',
            'created' => 'Tambah',
            'updated' => 'Ubah',
            'deleted' => 'Hapus',
            'restored' => 'Pulihkan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            'imported' => 'Import Massal',
            'exported' => 'Ekspor / Unduh',
            'backup' => 'Backup Data',
            'purged' => 'Pembersihan / Reset',
        ];
    }

    /**
     * Daftar label peran pengguna Sipandu.
     *
     * @return array<string, string>
     */
    public static function roleLabels(): array
    {
        return [
            'superadmin' => 'Operator / Super Admin',
            'kepalabpmp' => 'Kepala BPMP',
            'kasubag' => 'Kasubag',
            'adminpersediaan' => 'Admin Persediaan',
            'adminsarpras' => 'Admin Sarpras',
            'adminasettetap' => 'Admin Aset Tetap',
            'pegawai' => 'Pegawai',
        ];
    }

    public function getModuleLabelAttribute(): string
    {
        return self::moduleLabels()[$this->module] ?? Str::headline((string) $this->module);
    }

    public function getActionLabelAttribute(): string
    {
        return self::actionLabels()[$this->action] ?? Str::headline((string) $this->action);
    }

    public function getRoleLabelAttribute(): string
    {
        if (empty($this->user_role)) {
            return 'Tamu / Sistem';
        }

        return self::roleLabels()[$this->user_role] ?? Str::headline((string) $this->user_role);
    }

    /**
     * Ringkasan selisih/metadata untuk kolom Excel agar mudah dibaca auditor.
     */
    public function formatChangesForExport(): string
    {
        $changes = $this->changes;
        if (!is_array($changes) || empty($changes)) {
            return '-';
        }

        $parts = [];

        if (!empty($changes['diff']) && is_array($changes['diff'])) {
            foreach ($changes['diff'] as $field => $pair) {
                if (!is_array($pair)) {
                    continue;
                }
                $old = self::scalarToText($pair['old'] ?? null);
                $new = self::scalarToText($pair['new'] ?? null);
                $parts[] = "{$field}: {$old} -> {$new}";
            }
        }

        foreach (['data' => 'Data', 'deleted' => 'Dihapus', 'restored' => 'Dipulihkan', 'meta' => 'Info'] as $section => $prefix) {
            if (!empty($changes[$section]) && is_array($changes[$section])) {
                $items = [];
                foreach ($changes[$section] as $key => $val) {
                    $items[] = "{$key}: " . self::scalarToText($val);
                }
                if (!empty($items)) {
                    $parts[] = "{$prefix} (" . implode(', ', $items) . ')';
                }
            }
        }

        if (empty($parts)) {
            $encoded = json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return Str::limit((string) $encoded, 500);
        }

        return Str::limit(implode(' | ', $parts), 500);
    }

    private static function scalarToText(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '(kosong)';
        }
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }
        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return Str::limit((string) $value, 120);
    }
}
