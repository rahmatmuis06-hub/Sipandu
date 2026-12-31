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
        'permintaan_persediaan_id',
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
            if (!\Illuminate\Support\Facades\Schema::hasColumn('transaksi_keluar_persediaan', 'permintaan_persediaan_id')) {
                unset($model->permintaan_persediaan_id);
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

    public function getTanggalInputFormatAttribute(): string
    {
        return $this->tanggal_input ? $this->tanggal_input->format('d/m/Y') : '-';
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
     * Kelompokkan rincian batch_alokasi berdasarkan harga satuan dalam urutan FIFO.
     * Hanya mengembalikan data jika total dan kuantitas konsisten dengan metode FIFO.
     *
     * @return array<int, array{harga_satuan: float, qty: int, subtotal: float, tanggal_masuk: ?string}>
     */
    public function getFifoPriceGroups(): array
    {
        $alokasi = $this->batch_alokasi;
        if (!is_array($alokasi) || empty($alokasi)) {
            return [];
        }

        $groups = [];
        $sumQty = 0;
        $sumSubtotal = 0.0;

        foreach ($alokasi as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $qty = (int) ($entry['qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }

            $harga = (float) ($entry['harga_satuan'] ?? 0);
            $subtotal = isset($entry['subtotal'])
                ? (float) $entry['subtotal']
                : ($qty * $harga);

            $sumQty += $qty;
            $sumSubtotal += $subtotal;

            $key = number_format($harga, 2, '.', '');
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'harga_satuan'  => $harga,
                    'qty'           => 0,
                    'subtotal'      => 0.0,
                    'tanggal_masuk' => $entry['tanggal_masuk'] ?? null,
                ];
            }

            $groups[$key]['qty'] += $qty;
            $groups[$key]['subtotal'] += $subtotal;
            if (empty($groups[$key]['tanggal_masuk']) && !empty($entry['tanggal_masuk'])) {
                $groups[$key]['tanggal_masuk'] = $entry['tanggal_masuk'];
            }
        }

        if (empty($groups)) {
            return [];
        }

        $jumlahKeluar = (int) ($this->jumlah_keluar ?? 0);
        if ($jumlahKeluar > 0 && $sumQty !== $jumlahKeluar) {
            return [];
        }

        if (abs($sumSubtotal - (float) ($this->total ?? 0)) > 1.0) {
            return [];
        }

        return array_values($groups);
    }

    /**
     * Menandakan apakah transaksi keluar ini mengambil stok dari >= 2 tingkat harga FIFO.
     */
    public function hasMultipleFifoPrices(): bool
    {
        return count($this->getFifoPriceGroups()) > 1;
    }

    /**
     * Relasi ke tabel master persediaan
     */
    public function persediaan()
    {
        return $this->belongsTo(Persediaan::class);
    }

    /**
     * Relasi ke permintaan persediaan asal (bila berasal dari permintaan pegawai)
     */
    public function permintaanPersediaan(): BelongsTo
    {
        return $this->belongsTo(PermintaanPersediaan::class, 'permintaan_persediaan_id');
    }
}
