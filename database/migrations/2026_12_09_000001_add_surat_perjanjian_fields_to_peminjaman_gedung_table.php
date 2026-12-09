<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('peminjaman_gedung')) {
            return;
        }

        Schema::table('peminjaman_gedung', function (Blueprint $table) {
            if (!Schema::hasColumn('peminjaman_gedung', 'nomor_surat')) {
                $table->string('nomor_surat', 120)->nullable();
            }
            if (!Schema::hasColumn('peminjaman_gedung', 'tanggal_surat')) {
                $table->date('tanggal_surat')->nullable();
            }
            if (!Schema::hasColumn('peminjaman_gedung', 'jabatan_pihak_kedua')) {
                $table->string('jabatan_pihak_kedua', 255)->nullable();
            }
            if (!Schema::hasColumn('peminjaman_gedung', 'perioditas_sewa')) {
                $table->string('perioditas_sewa', 50)->nullable();
            }
            if (!Schema::hasColumn('peminjaman_gedung', 'items_sewa')) {
                $table->json('items_sewa')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('peminjaman_gedung')) {
            return;
        }

        $columns = ['nomor_surat', 'tanggal_surat', 'jabatan_pihak_kedua', 'perioditas_sewa', 'items_sewa'];
        foreach ($columns as $col) {
            if (Schema::hasColumn('peminjaman_gedung', $col)) {
                Schema::table('peminjaman_gedung', function (Blueprint $table) use ($col) {
                    $table->dropColumn($col);
                });
            }
        }
    }
};
