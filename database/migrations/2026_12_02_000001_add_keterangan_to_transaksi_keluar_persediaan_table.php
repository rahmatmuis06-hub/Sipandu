<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('transaksi_keluar_persediaan')) {
            return;
        }

        if (!Schema::hasColumn('transaksi_keluar_persediaan', 'keterangan')) {
            Schema::table('transaksi_keluar_persediaan', function (Blueprint $table) {
                $table->string('keterangan', 500)->nullable()->after('user_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transaksi_keluar_persediaan') && Schema::hasColumn('transaksi_keluar_persediaan', 'keterangan')) {
            Schema::table('transaksi_keluar_persediaan', function (Blueprint $table) {
                $table->dropColumn('keterangan');
            });
        }
    }
};
