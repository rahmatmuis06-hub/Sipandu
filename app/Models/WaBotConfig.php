<?php

namespace App\Models;

use App\Services\WaBot\WaBotSchemaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaBotConfig extends Model
{
    protected $table = 'wa_bot_configs';

    protected $fillable = [
        'is_active',
        'mode',
        'phone_number_id',
        'waba_id',
        'access_token',
        'verify_token',
        'app_secret',
        'bot_display_number',
        'webhook_url',
        'feature_peminjaman',
        'feature_mutasi',
        'feature_persediaan',
        'feature_kendaraan',
        'feature_barang_lainnya',
        'feature_approval_wa',
        'auto_approval_notif',
        'session_timeout_min',
        'updated_by',
    ];

    protected $hidden = [
        'access_token',
        'app_secret',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'feature_peminjaman' => 'boolean',
        'feature_mutasi' => 'boolean',
        'feature_persediaan' => 'boolean',
        'feature_kendaraan' => 'boolean',
        'feature_barang_lainnya' => 'boolean',
        'feature_approval_wa' => 'boolean',
        'auto_approval_notif' => 'boolean',
        'session_timeout_min' => 'integer',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Ambil konfigurasi tunggal WA Bot (buat otomatis jika belum ada).
     */
    public static function current(): self
    {
        WaBotSchemaService::ensureTables();

        $config = static::query()->orderBy('id')->first();
        if ($config) {
            return $config;
        }

        return static::create([
            'is_active' => true,
            'mode' => 'hybrid',
            'verify_token' => 'sipandu-wa-verify-2026',
            'bot_display_number' => '+62 811-4320-900',
            'feature_peminjaman' => true,
            'feature_mutasi' => true,
            'feature_persediaan' => true,
            'feature_kendaraan' => true,
            'feature_barang_lainnya' => true,
            'feature_approval_wa' => true,
            'auto_approval_notif' => true,
            'session_timeout_min' => 30,
        ]);
    }
}
