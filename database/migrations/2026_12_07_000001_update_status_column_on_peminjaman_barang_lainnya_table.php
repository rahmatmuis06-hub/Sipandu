<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('peminjaman_barang_lainnya') && Schema::hasColumn('peminjaman_barang_lainnya', 'status')) {
            Schema::table('peminjaman_barang_lainnya', function (Blueprint $table) {
                $table->string('status', 100)->default('pending')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Biarkan kolom tetap bertipe string agar nilai status seperti 'proses_pengembalian' dan 'dikembalikan' tidak terpotong saat rollback parsial.
    }
};
