<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Kerusakan extends Model
{
    use HasFactory;

    protected $table = 'kerusakan';

    protected $fillable = [
        'user_id', 'tanggal_input', 'nama_barang', 'kode_barang',
        'nup', 'kondisi', 'foto', 'lokasi', 'deskripsi'
    ];

    protected $casts = ['tanggal_input' => 'date'];

    /**
     * Pastikan kolom user_id tersedia di tabel kerusakan saat runtime (jangan panggil di dalam DB::transaction).
     */
    public static function ensureUserIdColumn(): void
    {
        try {
            if (Schema::hasTable('kerusakan') && !Schema::hasColumn('kerusakan', 'user_id')) {
                Schema::table('kerusakan', function (Blueprint $table) {
                    $table->unsignedBigInteger('user_id')->nullable()->after('id')->index();
                });
            }
        } catch (\Throwable $e) {
            // Abaikan jika skema belum siap atau tidak memiliki hak ALTER
        }
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function riwayatAwal(): HasOne
    {
        return $this->hasOne(RiwayatKerusakan::class)->oldestOfMany('id');
    }

    public function getPenginputUserAttribute(): ?User
    {
        return $this->pencatat ?? $this->riwayatAwal?->pencatat;
    }

    public function getNamaPenginputAttribute(): string
    {
        return $this->penginput_user?->name ?? '—';
    }

    public function getPenginputRoleLabelAttribute(): ?string
    {
        return $this->penginput_user?->role_label;
    }

    public function riwayat() {
        return $this->hasMany(RiwayatKerusakan::class)->latest('id');
    }

    protected static function booted(): void {
        static::creating(function ($item) {
            try {
                if (Schema::hasColumn('kerusakan', 'user_id')) {
                    if (empty($item->user_id) && auth()->check()) {
                        $item->user_id = auth()->id();
                    }
                } else {
                    unset($item->user_id);
                }
            } catch (\Throwable $e) {
                unset($item->user_id);
            }
        });
        static::created(function ($item) {
            $item->riwayat()->create(['data'=>$item->getAttributes(), 'aktivitas'=>'Data kerusakan ditambahkan', 'user_id'=>$item->user_id ?? auth()->id()]);
        });
        static::updated(function ($item) {
            if ($item->wasChanged($item->getFillable())) {
                $item->riwayat()->create(['data'=>$item->getAttributes(), 'aktivitas'=>'Data kerusakan diperbarui', 'user_id'=>auth()->id()]);
            }
        });
    }

    public function riwayatPerbaikan(): HasMany
    {
        return $this->hasMany(PerbaikanKerusakan::class)->latest('tanggal_perbaikan')->latest('id');
    }

    public function scopeFilterKondisi($query, $kondisi)
    {
        return $kondisi ? $query->where('kondisi', $kondisi) : $query;
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function($q) use ($search) {
            $q->where('nama_barang', 'like', "%{$search}%")
              ->orWhere('kode_barang', 'like', "%{$search}%")
              ->orWhere('nup', 'like', "%{$search}%")
              ->orWhere('lokasi', 'like', "%{$search}%");

            if (Schema::hasColumn('kerusakan', 'user_id')) {
                $q->orWhereHas('pencatat', fn($u) => $u->where('name', 'like', "%{$search}%"));
            }
        });
    }
}
