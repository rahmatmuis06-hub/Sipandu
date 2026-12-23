<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('kerusakan')) {
            return;
        }

        if (!Schema::hasColumn('kerusakan', 'user_id')) {
            Schema::table('kerusakan', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            });
        }

        if (Schema::hasTable('riwayat_kerusakan')) {
            DB::table('kerusakan')
                ->whereNull('user_id')
                ->select('id')
                ->orderBy('id')
                ->chunkById(100, function ($rows) {
                    foreach ($rows as $row) {
                        $creatorId = DB::table('riwayat_kerusakan')
                            ->where('kerusakan_id', $row->id)
                            ->whereNotNull('user_id')
                            ->orderBy('id', 'asc')
                            ->value('user_id');

                        if ($creatorId) {
                            DB::table('kerusakan')
                                ->where('id', $row->id)
                                ->update(['user_id' => $creatorId]);
                        }
                    }
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('kerusakan') && Schema::hasColumn('kerusakan', 'user_id')) {
            Schema::table('kerusakan', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }
    }
};
