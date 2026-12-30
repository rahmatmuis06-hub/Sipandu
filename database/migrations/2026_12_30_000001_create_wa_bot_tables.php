<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('wa_bot_configs')) {
            Schema::create('wa_bot_configs', function (Blueprint $table) {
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
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('wa_sessions')) {
            Schema::create('wa_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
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
            Schema::create('wa_message_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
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
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_message_logs');
        Schema::dropIfExists('wa_sessions');
        Schema::dropIfExists('wa_bot_configs');
    }
};
