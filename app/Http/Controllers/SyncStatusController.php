<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyediakan signature ringan perubahan status transaksi sesuai role user
 * agar halaman Pegawai, Admin, dan Kasubag otomatis sinkron tanpa input berulang.
 */
class SyncStatusController extends Controller
{
    public function signature(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['signature' => null], 401);
        }

        $role = (string) $user->role;
        $userId = (int) $user->id;
        $parts = [$role, (string) $userId];

        $tablesByRole = match ($role) {
            'pegawai' => [
                ['table' => 'permintaan_persediaan',      'status_col' => 'status',            'user_scoped' => true],
                ['table' => 'peminjaman_barang',          'status_col' => 'status',            'user_scoped' => true],
                ['table' => 'pengembalian_barang',        'status_col' => 'status_verifikasi', 'user_scoped' => true],
                ['table' => 'peminjaman_kendaraan',       'status_col' => 'status',            'user_scoped' => true],
                ['table' => 'pengembalian_kendaraan',     'status_col' => 'status_verifikasi', 'user_scoped' => true],
                ['table' => 'peminjaman_barang_lainnya',  'status_col' => 'status',            'user_scoped' => true],
                ['table' => 'pengembalian_barang_lainnya','status_col' => 'status_verifikasi', 'user_scoped' => true],
                ['table' => 'ajuan_mutasi',               'status_col' => 'status',            'user_scoped' => true],
            ],
            'adminpersediaan' => [
                ['table' => 'permintaan_persediaan',      'status_col' => 'status',            'user_scoped' => false],
                ['table' => 'peminjaman_barang_lainnya',  'status_col' => 'status',            'user_scoped' => false],
                ['table' => 'pengembalian_barang_lainnya','status_col' => 'status_verifikasi', 'user_scoped' => false],
                ['table' => 'barang_lainnya_units',       'status_col' => 'status',            'user_scoped' => false],
            ],
            'adminasettetap' => [
                ['table' => 'peminjaman_barang',          'status_col' => 'status',            'user_scoped' => false],
                ['table' => 'pengembalian_barang',        'status_col' => 'status_verifikasi', 'user_scoped' => false],
                ['table' => 'peminjaman_kendaraan',       'status_col' => 'status',            'user_scoped' => false],
                ['table' => 'pengembalian_kendaraan',     'status_col' => 'status_verifikasi', 'user_scoped' => false],
                ['table' => 'ajuan_mutasi',               'status_col' => 'status',            'user_scoped' => false],
            ],
            'adminsarpras' => [
                ['table' => 'peminjaman_gedung',          'status_col' => 'status',            'user_scoped' => false],
                ['table' => 'pengembalian_gedung',        'status_col' => 'status_verifikasi', 'user_scoped' => false],
            ],
            default => [
                ['table' => 'permintaan_persediaan',      'status_col' => 'status',            'user_scoped' => false],
                ['table' => 'peminjaman_barang',          'status_col' => 'status',            'user_scoped' => false],
                ['table' => 'peminjaman_kendaraan',       'status_col' => 'status',            'user_scoped' => false],
                ['table' => 'peminjaman_barang_lainnya',  'status_col' => 'status',            'user_scoped' => false],
                ['table' => 'peminjaman_gedung',          'status_col' => 'status',            'user_scoped' => false],
                ['table' => 'pengembalian_barang',        'status_col' => 'status_verifikasi', 'user_scoped' => false],
                ['table' => 'pengembalian_kendaraan',     'status_col' => 'status_verifikasi', 'user_scoped' => false],
                ['table' => 'pengembalian_barang_lainnya','status_col' => 'status_verifikasi', 'user_scoped' => false],
            ],
        };

        foreach ($tablesByRole as $spec) {
            $table = $spec['table'];
            if (!Schema::hasTable($table)) {
                continue;
            }

            try {
                $base = DB::table($table);
                if ($spec['user_scoped'] && Schema::hasColumn($table, 'user_id')) {
                    $base->where('user_id', $userId);
                }

                $hasDeletedAt = Schema::hasColumn($table, 'deleted_at');
                if ($hasDeletedAt) {
                    $base->whereNull('deleted_at');
                }

                $summary = (clone $base)
                    ->selectRaw('COUNT(*) as cnt, MAX(updated_at) as max_upd')
                    ->first();

                $statusPart = '';
                $statusCol = $spec['status_col'];
                if (Schema::hasColumn($table, $statusCol)) {
                    $grouped = (clone $base)
                        ->selectRaw("{$statusCol} as st, COUNT(*) as c")
                        ->groupBy($statusCol)
                        ->orderBy($statusCol)
                        ->get();

                    $statusPart = $grouped->map(fn($r) => ($r->st ?? 'null') . ':' . $r->c)->implode(',');
                }

                $parts[] = $table . '=' . ($summary->cnt ?? 0) . '@' . ($summary->max_upd ?? '') . '[' . $statusPart . ']';
            } catch (\Throwable $e) {
                continue;
            }
        }

        return response()
            ->json([
                'signature'   => sha1(implode('|', $parts)),
                'server_time' => now()->toIso8601String(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
