<?php

namespace App\Services\WaBot;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Memastikan tabel WhatsApp Bot tersedia otomatis saat rute /wa-bot diakses di hosting
 * meskipun belum menjalankan php artisan migrate secara manual.
 */
class WaBotSchemaService
{
    /**
     * Cache per koneksi PDO agar aman di production maupun RefreshDatabase saat testing.
     *
     * @var array<string, bool>
     */
    protected static array $verifiedPdos = [];

    public static function resetCache(): void
    {
        self::$verifiedPdos = [];
    }

    public static function ensureTables(): void
    {
        try {
            $connection = DB::connection();
            $pdo = $connection->getPdo();
            $cacheKey = spl_object_id($pdo) . ':' . ($connection->getDatabaseName() ?? 'default');

            if (isset(self::$verifiedPdos[$cacheKey])) {
                return;
            }

            $isMysql = $connection->getDriverName() === 'mysql';

            if (!Schema::hasTable('wa_bot_configs')) {
                Schema::create('wa_bot_configs', function (Blueprint $table) use ($isMysql) {
                    if ($isMysql) {
                        $table->charset = 'utf8mb4';
                        $table->collation = 'utf8mb4_unicode_ci';
                    }
                    $table->id();
                    $table->boolean('is_active')->default(true);
                    $table->string('mode', 20)->default('hybrid');
                    $table->string('phone_number_id', 100)->nullable();
                    $table->string('waba_id', 100)->nullable();
                    $table->text('access_token')->nullable();
                    $table->string('verify_token', 120)->default('sipandu-wa-verify-2026');
                    $table->string('app_secret', 150)->nullable();
                    $table->string('bot_display_number', 40)->default('+62 811-4320-900');
                    $table->string('webhook_url', 255)->nullable();
                    $table->boolean('feature_peminjaman')->default(true);
                    $table->boolean('feature_mutasi')->default(true);
                    $table->boolean('feature_persediaan')->default(true);
                    $table->boolean('feature_kendaraan')->default(true);
                    $table->boolean('feature_barang_lainnya')->default(true);
                    $table->boolean('feature_approval_wa')->default(true);
                    $table->boolean('auto_approval_notif')->default(true);
                    $table->unsignedInteger('session_timeout_min')->default(30);
                    $table->unsignedBigInteger('updated_by')->nullable()->index();
                    $table->timestamps();
                });
            }

            if (!Schema::hasTable('wa_sessions')) {
                Schema::create('wa_sessions', function (Blueprint $table) use ($isMysql) {
                    if ($isMysql) {
                        $table->charset = 'utf8mb4';
                        $table->collation = 'utf8mb4_unicode_ci';
                    }
                    $table->id();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->string('wa_phone', 30)->index();
                    $table->string('active_flow', 60)->nullable();
                    $table->string('current_step', 60)->nullable();
                    $table->json('payload_json')->nullable();
                    $table->timestamp('last_interaction_at')->nullable();
                    $table->timestamp('expires_at')->nullable();
                    $table->timestamps();
                });
            }

            if (!Schema::hasTable('wa_message_logs')) {
                Schema::create('wa_message_logs', function (Blueprint $table) use ($isMysql) {
                    if ($isMysql) {
                        $table->charset = 'utf8mb4';
                        $table->collation = 'utf8mb4_unicode_ci';
                    }
                    $table->id();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->string('wa_phone', 30)->index();
                    $table->string('wa_message_id', 120)->nullable()->index();
                    $table->string('direction', 10);
                    $table->string('channel', 20)->default('cloud_api');
                    $table->string('intent', 80)->nullable();
                    $table->text('message_text');
                    $table->json('interactive_payload')->nullable();
                    $table->string('reference_type', 60)->nullable();
                    $table->unsignedBigInteger('reference_id')->nullable();
                    $table->string('status_delivery', 30)->default('delivered');
                    $table->unsignedSmallInteger('http_status')->nullable();
                    $table->timestamps();
                });
            }

            self::$verifiedPdos[$cacheKey] = true;
        } catch (\Throwable $e) {
            Log::warning('WaBotSchemaService::ensureTables failed: ' . $e->getMessage());
        }
    }
}
