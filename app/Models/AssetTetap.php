<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AssetTetap extends Model
{
    protected $table = 'aset_tetap';
    protected $fillable = [
        'tanggal_input',
        'kode_barang',
        'nup',
        'nama_barang',
        'merek',
        'kategori',
        'tanggal_perolehan',
        'nilai_perolehan',
        'kondisi',
        'lokasi',
        'jumlah',
        'status'

    ];

    protected $casts = [
        'tanggal_input' => 'date',
        'tanggal_perolehan' => 'date',
        'nilai_perolehan' => 'decimal:2',
        'jumlah' => 'integer'
    ];


    public function transaksiMasuk()
    {
        return $this->hasMany(TransaksiMasukAssetTetap::class, 'aset_tetap_id');
    }

    public function transaksiKeluar()
    {
        return $this->hasMany(TransaksiKeluarAssetTetap::class, 'aset_tetap_id');
    }

    public function peminjamanKendaraan()
    {
        return $this->hasMany(PeminjamanKendaraan::class, 'aset_tetap_id');
    }
    public function pengembalianKendaraan()
    {
        return $this->hasMany(PengembalianKendaraan::class, 'aset_tetap_id');
    }

    public function peminjamanBarang()
    {
        return $this->hasMany(PeminjamanBarang::class, 'aset_tetap_id');
    }

    public function pengembalianBarang()
    {
        return $this->hasMany(PengembalianBarang::class, 'aset_tetap_id');
    }


    public function mutasiBarang()
    {
        return $this->hasMany(MutasiBarang::class, 'aset_tetap_id');
    }

    public function pengaduan()
    {
        return $this->hasMany(Pengaduan::class, 'aset_tetap_id');
    }

    public function surveyKepuasan()
    {     
        return $this->hasMany(SurveyKepuasan::class, 'aset_tetap_id');
    }

    // Tambahkan fungsi ini di dalam class AssetTetap
    public function detailKendaraan()
    {
        return $this->hasOne(DetailKendaraan::class, 'aset_tetap_id', 'id');
    }

    /**
     * Tentukan apakah string kategori termasuk klasifikasi kendaraan bermotor.
     */
    public static function isKendaraanCategory(?string $kategori): bool
    {
        $kat = strtolower(trim((string) $kategori));
        if ($kat === '') {
            return false;
        }

        return str_contains($kat, 'kendaraan')
            || str_contains($kat, 'angkutan')
            || in_array($kat, ['mobil', 'motor'], true);
    }

    /**
     * Periksa apakah aset tetap ini termasuk kendaraan (dari kategori maupun detail_kendaraan).
     */
    public function isKendaraan(): bool
    {
        if (self::isKendaraanCategory($this->kategori)) {
            return true;
        }

        if (Schema::hasTable('detail_kendaraan')) {
            return $this->relationLoaded('detailKendaraan')
                ? $this->detailKendaraan !== null
                : $this->detailKendaraan()->exists();
        }

        return false;
    }

    /**
     * Scope query untuk hanya menampilkan aset tetap kategori kendaraan.
     */
    public function scopeOnlyKendaraan(Builder $query): Builder
    {
        $hasDetailTable = Schema::hasTable('detail_kendaraan');

        return $query->where(function (Builder $q) use ($hasDetailTable) {
            $q->whereRaw("LOWER(COALESCE(kategori, '')) LIKE ?", ['%kendaraan%'])
                ->orWhereRaw("LOWER(COALESCE(kategori, '')) LIKE ?", ['%angkutan%'])
                ->orWhereRaw("LOWER(TRIM(COALESCE(kategori, ''))) IN ('mobil', 'motor')");

            if ($hasDetailTable) {
                $q->orWhereHas('detailKendaraan');
            }
        });
    }

    /**
     * Scope query untuk mengecualikan seluruh aset kategori kendaraan.
     */
    public function scopeExcludeKendaraan(Builder $query): Builder
    {
        $hasDetailTable = Schema::hasTable('detail_kendaraan');

        return $query->where(function (Builder $q) use ($hasDetailTable) {
            $q->whereRaw("LOWER(COALESCE(kategori, '')) NOT LIKE ?", ['%kendaraan%'])
                ->whereRaw("LOWER(COALESCE(kategori, '')) NOT LIKE ?", ['%angkutan%'])
                ->whereRaw("LOWER(TRIM(COALESCE(kategori, ''))) NOT IN ('mobil', 'motor')");

            if ($hasDetailTable) {
                $q->whereDoesntHave('detailKendaraan');
            }
        });
    }

    protected static function boot()
    {
        parent::boot();

        // Event listener saat aset tetap akan dihapus
        static::deleting(function ($aset) {
            // Hapus detail kendaraan jika ada
            if ($aset->detailKendaraan) {
                $aset->detailKendaraan->delete();
            }
        });
    }


}
