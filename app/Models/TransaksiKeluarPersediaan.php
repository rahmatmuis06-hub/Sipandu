<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiKeluarPersediaan extends Model
{
    use HasFactory;

    protected $table = 'transaksi_keluar_persediaan';
    
    protected $fillable = [
        'persediaan_id',
        'tanggal_input',     // ✅ Sesuai "Tanggal Input"
        'kode_kategori',     // ✅ Sesuai "Kota Kategori"
        'kategori',          // ✅ Sesuai "Kategori"
        'kode_barang',       // ✅ Sesuai "Kode Barang"
        'nama_barang',       // ✅ Sesuai "Nama Barang"
        'jumlah_keluar',     // ✅ Sesuai "Jumlah Keluar"
        'harga',             // ✅ Sesuai "Harga"
        'total',             // ✅ Sesuai "Total"
        'batch_alokasi',
        'satuan',
        'user_id',
        'keterangan',
    ];

    public bool $preserveExplicitTotal = false;

    protected $casts = [
        'tanggal_input' => 'date',
        'harga' => 'decimal:2',
        'total' => 'decimal:2',
        'batch_alokasi' => 'array',
        'jumlah_keluar' => 'integer',
    ];

    // Relasi User (opsional)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ✅ MUTATOR: Auto hitung TOTAL = Harga × Jumlah Keluar (kecuali total FIFO eksplisit sudah dihitung)
    protected static function boot()
    {
        parent::boot();

        // Auto calculate total saat saving
        static::saving(function ($model) {
            if (!$model->preserveExplicitTotal && (!$model->isDirty('total') || $model->total === null)) {
                $model->total = ($model->harga ?? 0) * ($model->jumlah_keluar ?? 0);
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'batch_alokasi')) {
                unset($model->batch_alokasi);
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'keterangan')) {
                unset($model->keterangan);
            }
        });
    }

    // ✅ ACCESSOR: Format Rupiah untuk tampilan tabel
    public function getHargaFormatAttribute(): string
    {
        return 'Rp ' . number_format($this->harga ?? 0, 0, ',', '.');
    }

    public function getTotalFormatAttribute(): string
    {
        return 'Rp ' . number_format($this->total ?? 0, 0, ',', '.');
    }

    public function getKodeUnikBarangAttribute(): string
    {
        return trim((string) $this->kode_kategori).'-'.trim((string) $this->kode_barang);
    }

    public function getNoAttribute(): string
    {
        return $this->getKey();
    }

    // ✅ SCOPE untuk filter tabel
    public function scopeFilterTanggal($query, $tanggal)
    {
        return $query->whereDate('tanggal_input', $tanggal);
    }

    public function scopeFilterKodeKategori($query, $kodeKategori)
    {
        return $query->where('kode_kategori', 'like', "%{$kodeKategori}%");
    }

    public function scopeFilterKategori($query, $kategori)
    {
        return $query->where('kategori', 'like', "%{$kategori}%");
    }

    /**
     * Relasi ke tabel master persediaan
     */
    public function persediaan()
    {
        return $this->belongsTo(Persediaan::class);
    }
}
