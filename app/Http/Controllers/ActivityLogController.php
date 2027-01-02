<?php

namespace App\Http\Controllers;

use App\Exports\ActivityLogExport;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $modules = ActivityLog::moduleLabels();
        $actions = ActivityLog::actionLabels();
        $roles = ActivityLog::roleLabels();
        $users = User::orderBy('name')->get(['id', 'name', 'username', 'role']);

        $filters = [
            'search' => trim((string) $request->input('search', '')),
            'module' => (string) $request->input('module', ''),
            'action' => (string) $request->input('action', ''),
            'role' => (string) $request->input('role', ''),
            'user_id' => (string) $request->input('user_id', ''),
            'tanggal_mulai' => (string) $request->input('tanggal_mulai', ''),
            'tanggal_selesai' => (string) $request->input('tanggal_selesai', ''),
        ];

        $hasFilters = collect($filters)->contains(fn ($val) => $val !== '');

        if (!Schema::hasTable('activity_logs')) {
            $logs = new LengthAwarePaginator([], 0, 25, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);

            $stats = [
                'total_logs' => 0,
                'today_logs' => 0,
                'failed_logins_7d' => 0,
                'filtered_total' => 0,
            ];

            return view('superadmin.log_aktivitas', compact(
                'logs',
                'stats',
                'modules',
                'actions',
                'roles',
                'users',
                'filters',
                'hasFilters'
            ))->with('tableMissing', true);
        }

        $query = $this->buildFilteredQuery($request);

        $filteredTotal = (clone $query)->count();

        $logs = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'total_logs' => ActivityLog::count(),
            'today_logs' => ActivityLog::where('created_at', '>=', now()->startOfDay())->count(),
            'failed_logins_7d' => ActivityLog::where('action', 'login_failed')
                ->where('created_at', '>=', now()->subDays(7))
                ->count(),
            'filtered_total' => $filteredTotal,
        ];

        $tableMissing = false;

        return view('superadmin.log_aktivitas', compact(
            'logs',
            'stats',
            'modules',
            'actions',
            'roles',
            'users',
            'filters',
            'hasFilters',
            'tableMissing'
        ));
    }

    public function exportExcel(Request $request)
    {
        if (!Schema::hasTable('activity_logs')) {
            return back()->with('error', 'Tabel log aktivitas belum tersedia. Jalankan migrasi terlebih dahulu.');
        }

        $logs = $this->buildFilteredQuery($request)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10000)
            ->get();

        $filename = 'Log_Aktivitas_SIPANDU_' . now()->format('Y-m-d_His') . '.xlsx';

        $request->attributes->set('activity_export_logged', true);
        ActivityLogger::record(
            'exported',
            'sistem',
            "Mengunduh ekspor Excel Log Aktivitas ({$logs->count()} baris)",
            [
                'subject_label' => $filename,
                'changes' => [
                    'meta' => [
                        'file' => $filename,
                        'jumlah_baris' => $logs->count(),
                    ],
                ],
            ]
        );

        return Excel::download(new ActivityLogExport($logs), $filename);
    }

    public function prune(Request $request)
    {
        $validated = $request->validate([
            'retention_months' => ['required', 'integer', 'in:1,3,6,12'],
            'password_operator' => ['required', 'string'],
        ], [
            'retention_months.required' => 'Rentang waktu retensi wajib dipilih.',
            'retention_months.in' => 'Rentang waktu retensi harus 1, 3, 6, atau 12 bulan.',
            'password_operator.required' => 'Password operator wajib diisi untuk verifikasi keamanan.',
        ]);

        if (!Hash::check($validated['password_operator'], (string) Auth::user()->password)) {
            return back()->with('error', 'Password operator salah! Pembersihan log dibatalkan.');
        }

        $months = (int) $validated['retention_months'];
        $deleted = ActivityLogger::pruneOlderThanMonths($months);

        ActivityLogger::record(
            'purged',
            'sistem',
            "Membersihkan {$deleted} log aktivitas yang lebih lama dari {$months} bulan",
            [
                'subject_label' => "Retensi > {$months} bulan",
                'changes' => [
                    'meta' => [
                        'retensi_bulan' => $months,
                        'baris_dihapus' => $deleted,
                    ],
                ],
            ]
        );

        return redirect()->route('superadmin.log-aktivitas')
            ->with('success', "Berhasil membersihkan {$deleted} baris log aktivitas yang lebih lama dari {$months} bulan.");
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $query = ActivityLog::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function (Builder $q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('subject_label', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%")
                    ->orWhere('user_username', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%");
            });
        }

        if ($request->filled('module')) {
            $query->where('module', (string) $request->input('module'));
        }

        if ($request->filled('action')) {
            $query->where('action', (string) $request->input('action'));
        }

        if ($request->filled('role')) {
            $query->where('user_role', (string) $request->input('role'));
        }

        if ($request->filled('user_id') && is_numeric($request->input('user_id'))) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        if ($request->filled('tanggal_mulai')) {
            try {
                $start = Carbon::parse((string) $request->input('tanggal_mulai'))->startOfDay();
                $query->where('created_at', '>=', $start);
            } catch (\Throwable) {
                // Abaikan tanggal tidak valid
            }
        }

        if ($request->filled('tanggal_selesai')) {
            try {
                $end = Carbon::parse((string) $request->input('tanggal_selesai'))->endOfDay();
                $query->where('created_at', '<=', $end);
            } catch (\Throwable) {
                // Abaikan tanggal tidak valid
            }
        }

        return $query;
    }
}
