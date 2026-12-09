<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeminjamanGedung extends Model
{
    use HasFactory;

    protected $table = 'peminjaman_gedung';
    
    protected $fillable = [
        'user_id', 'gedung_id', 'nama_lengkap', 'nip_nik', 'jabatan_pihak_kedua', 'instansi_lembaga', 'kabupaten_kota',
        'fasilitas', 'nama_fasilitas', 'tarif_per_hari',
        'tanggal_pinjam', 'tanggal_kembali', 'jam_mulai', 'jam_selesai', 
        'lama_peminjaman_hari','jumlah_peserta', 'total_pembayaran',
        'tujuan_penggunaan', 'surat_path', 'surat_perjanjian_path',
        'nomor_surat', 'tanggal_surat', 'perioditas_sewa', 'items_sewa',
        'status', 'komentar','status_pembayaran', 'cara_pembayaran',
        'created_at', 'updated_at', 'reviewed_by_admin_id', 'tanggal_approval',
        'approved_by_kasubag_id', 'approved_by_kasubag_date', 'diteruskan_ke_kasubag_date'
    ];

    protected $casts = [
    'tanggal_pinjam' => 'date',
    'tanggal_kembali' => 'date',
    'tanggal_surat' => 'date',
    'jam_mulai' => 'datetime:H:i',
    'jam_selesai' => 'datetime:H:i',
    'tarif_per_hari' => 'decimal:2',
    'total_pembayaran' => 'decimal:2',
    'tanggal_approval' => 'datetime',
    'lama_peminjaman_hari' => 'integer',
    'items_sewa' => 'array',
    'approved_by_kasubag_date' => 'datetime',
    'diteruskan_ke_kasubag_date' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            foreach (['nomor_surat', 'tanggal_surat', 'jabatan_pihak_kedua', 'perioditas_sewa', 'items_sewa'] as $col) {
                try {
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('peminjaman_gedung', $col)) {
                        unset($model->{$col});
                    }
                } catch (\Throwable $e) {
                    // Abaikan pemeriksaan skema jika koneksi tidak mengizinkan
                }
            }
        });
    }

    // Scope untuk riwayat user
    public function scopeRiwayatUser($query, $userId = null)
    {
        return $query->when($userId, function($q) use ($userId) {
            $q->where('user_id', $userId);
        })->latest()->limit(10);
    }

    public function gedung()
    {
        return $this->belongsTo(Gedung::class);
    }

    // Di model User
    public function peminjamanGedung(): HasMany
    {
        return $this->hasMany(PeminjamanGedung::class, 'user_id');
    }

    // Relationships (sama seperti sebelumnya)
    public function user() 
    { 
        return $this->belongsTo(User::class, 'user_id'); 
    }
    public function reviewer() 
    { 
        return $this->belongsTo(User::class, 'reviewed_by_admin_id'); 
    }
    public function approver() { return $this->belongsTo(User::class, 'approved_by_kasubag_id'); }

    // Scopes (sama seperti sebelumnya)
    public function scopePendingReview($query)
    {
        return $query->whereIn('status', ['pending']);
    }

    public function scopeWaitingKasubag($query)
    {
        return $query->whereIn('status', ['diteruskan_kasubag', 'dalam_review']);
    }

    public function scopeApprovedKasubag($query)
    {
        return $query->whereIn('status', ['disetujui_kasubag']);
    }

    public function getStatusBadgeAttribute()
    {
        $badgeClass = match($this->status) {
            'di setujui' => 'approved',
            'pending' => 'pending',
            'di tolak' => 'rejected',
            'di batalkan' => 'cancelled',
            'dalam_review' => 'in_review',
            'disetujui_kasubag' => 'approved_kasubag',
            default => 'pending'
        };

        return '<span class="status-badge ' . $badgeClass . '"><i class="fas fa-circle"></i> ' . ucfirst($this->status) . '</span>';
    }

    public function getStatusTextAttribute()
    {
        return ucfirst(str_replace('_', ' ', $this->status));
    }

    public function getSuratUrlAttribute()
    {
        return $this->surat_path ? asset('storage/' . $this->surat_path) : null;
    }
}