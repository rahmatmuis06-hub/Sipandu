<?php

namespace App\Http\Controllers\WaBot;

use App\Http\Controllers\Controller;
use App\Models\AjuanMutasi;
use App\Models\MutasiBarang;
use App\Models\PeminjamanBarang;
use App\Models\PermintaanPersediaan;
use App\Models\User;
use App\Models\WaBotConfig;
use App\Models\WaMessageLog;
use App\Models\WaSession;
use App\Services\WaBot\PhoneNormalizer;
use App\Services\WaBot\WaBotEngineService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class WaBotPortalController extends Controller
{
    public function __construct(
        protected WaBotEngineService $engine
    ) {
    }

    public function index(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('wabot.console');
        }

        $config = WaBotConfig::current();
        return view('wabot.login', compact('config'));
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginField = filter_var($request->username, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($loginField, $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withErrors(['username' => 'Username atau kata sandi salah.'])->withInput();
        }

        if (isset($user->is_active) && !$user->is_active) {
            return back()->withErrors(['username' => 'Akun Anda sedang nonaktif. Hubungi Super Admin.'])->withInput();
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route('wabot.console');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('wabot.index')
            ->with('success', 'Anda telah keluar dari WhatsApp Bot SIPANDU.');
    }

    public function console(Request $request)
    {
        $user = Auth::user();
        $config = WaBotConfig::current();

        $activeUser = $user;
        $simulateUsers = collect();
        if ($user->isSuperAdmin()) {
            $simulateUsers = User::where('is_active', true)->orderBy('role')->orderBy('name')->get();
            if ($request->filled('as_user')) {
                $candidate = User::where('is_active', true)->find($request->integer('as_user'));
                if ($candidate) {
                    $activeUser = $candidate;
                }
            }
        }

        $phone = PhoneNormalizer::normalize($activeUser->nomor_telepon) ?: ('user-' . $activeUser->id);
        $messages = collect();
        try {
            $messages = WaMessageLog::query()
                ->where(function ($q) use ($activeUser, $phone) {
                    $q->where('user_id', $activeUser->id)->orWhere('wa_phone', $phone);
                })
                ->latest('id')
                ->limit(40)
                ->get()
                ->reverse()
                ->values();

            // Kirim sapaan otomatis jika belum ada riwayat percakapan
            if ($messages->isEmpty()) {
                $this->engine->handleIncoming($phone, 'Menu', 'main_menu', 'simulator', null, $activeUser);
                $messages = WaMessageLog::query()
                    ->where(function ($q) use ($activeUser, $phone) {
                        $q->where('user_id', $activeUser->id)->orWhere('wa_phone', $phone);
                    })
                    ->latest('id')
                    ->limit(40)
                    ->get()
                    ->reverse()
                    ->values();
            }
        } catch (\Throwable $e) {
            Log::warning('WaBot console message load error: ' . $e->getMessage());
        }

        $session = null;
        try {
            $session = WaSession::where('user_id', $activeUser->id)->latest('id')->first();
        } catch (\Throwable $e) {
            Log::warning('WaBot console session load error: ' . $e->getMessage());
        }
        $syncData = $this->buildLiveSyncPayload($activeUser, $phone);

        return view('wabot.console', compact(
            'user',
            'activeUser',
            'simulateUsers',
            'config',
            'messages',
            'session',
            'syncData'
        ));
    }

    public function sendMessage(Request $request)
    {
        $request->validate([
            'message' => 'nullable|string|max:2000',
            'action_id' => 'nullable|string|max:256',
            'simulate_user_id' => 'nullable|integer',
        ]);

        $authUser = Auth::user();
        $targetUser = $authUser;

        if ($authUser->isSuperAdmin() && $request->filled('simulate_user_id')) {
            $candidate = User::where('is_active', true)->find($request->integer('simulate_user_id'));
            if ($candidate) {
                $targetUser = $candidate;
            }
        }

        $phone = PhoneNormalizer::normalize($targetUser->nomor_telepon) ?: ('user-' . $targetUser->id);
        $text = trim((string) $request->input('message', ''));
        $actionId = $request->filled('action_id') ? (string) $request->input('action_id') : null;

        if ($text === '' && $actionId === null) {
            return response()->json(['success' => false, 'message' => 'Pesan tidak boleh kosong.'], 422);
        }

        $res = $this->engine->handleIncoming(
            $phone,
            $text !== '' ? $text : $actionId,
            $actionId,
            'simulator',
            null,
            $targetUser
        );

        $messages = WaMessageLog::query()
            ->where(function ($q) use ($targetUser, $phone) {
                $q->where('user_id', $targetUser->id)->orWhere('wa_phone', $phone);
            })
            ->latest('id')
            ->limit(40)
            ->get()
            ->reverse()
            ->values();

        return response()->json([
            'success' => true,
            'result' => $res,
            'messages' => $messages,
            'session' => $res['session'] ?? WaSession::where('user_id', $targetUser->id)->latest('id')->first(),
            'sync' => $this->buildLiveSyncPayload($targetUser, $phone),
        ]);
    }

    public function resetSession(Request $request)
    {
        $authUser = Auth::user();
        $targetUser = $authUser;
        if ($authUser->isSuperAdmin() && $request->filled('simulate_user_id')) {
            $targetUser = User::find($request->integer('simulate_user_id')) ?: $authUser;
        }

        $phone = PhoneNormalizer::normalize($targetUser->nomor_telepon) ?: ('user-' . $targetUser->id);
        WaSession::where('user_id', $targetUser->id)->orWhere('wa_phone', $phone)->delete();
        $res = $this->engine->handleIncoming($phone, 'Menu', 'main_menu', 'simulator', null, $targetUser);

        $messages = WaMessageLog::query()
            ->where(function ($q) use ($targetUser, $phone) {
                $q->where('user_id', $targetUser->id)->orWhere('wa_phone', $phone);
            })
            ->latest('id')
            ->limit(40)
            ->get()
            ->reverse()
            ->values();

        return response()->json([
            'success' => true,
            'result' => $res,
            'messages' => $messages,
            'session' => $res['session'] ?? WaSession::where('user_id', $targetUser->id)->latest('id')->first(),
            'sync' => $this->buildLiveSyncPayload($targetUser, $phone),
        ]);
    }

    public function feed(Request $request)
    {
        $authUser = Auth::user();
        $targetUser = $authUser;
        if ($authUser->isSuperAdmin() && $request->filled('as_user')) {
            $targetUser = User::where('is_active', true)->find($request->integer('as_user')) ?: $authUser;
        }

        $phone = PhoneNormalizer::normalize($targetUser->nomor_telepon) ?: ('user-' . $targetUser->id);
        $messages = WaMessageLog::query()
            ->where(function ($q) use ($targetUser, $phone) {
                $q->where('user_id', $targetUser->id)->orWhere('wa_phone', $phone);
            })
            ->latest('id')
            ->limit(40)
            ->get()
            ->reverse()
            ->values();

        $session = null;
        try {
            $session = WaSession::where('user_id', $targetUser->id)->latest('id')->first();
        } catch (\Throwable $e) {
            Log::warning('WaBot feed session load error: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'messages' => $messages,
            'session' => $session,
            'sync' => $this->buildLiveSyncPayload($targetUser, $phone),
        ]);
    }

    public function downloadBast(Request $request)
    {
        $peminjamanId = (int) $request->route('peminjaman');
        $user = Auth::user();
        $peminjaman = PeminjamanBarang::with(['user.unitKerja', 'items', 'approvedByKasubag', 'reviewedBy'])
            ->findOrFail($peminjamanId);

        $allowedRoles = ['superadmin', 'kasubag', 'adminasettetap', 'kepalabpmp'];
        if ($peminjaman->user_id !== $user->id && !$user->hasRole($allowedRoles)) {
            abort(403, 'Anda tidak berwenang mengunduh BAST peminjaman ini.');
        }

        if (!in_array($peminjaman->status, ['disetujui', 'selesai', 'proses_pengembalian'], true)) {
            abort(403, 'Surat BAST hanya dapat diunduh setelah peminjaman disetujui.');
        }

        $pdf = Pdf::loadView('wabot.bast_pdf', compact('peminjaman'))->setPaper('a4', 'portrait');
        return $pdf->download("BAST_Peminjaman_PJM-{$peminjaman->id}.pdf");
    }

    public function fallback(Request $request)
    {
        return redirect()->route('wabot.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildLiveSyncPayload(User $activeUser, ?string $phone = null): array
    {
        $isPrivileged = $activeUser->hasRole(['superadmin', 'kasubag', 'adminasettetap', 'adminpersediaan', 'kepalabpmp']);
        $normalizedPhone = $phone ?: (PhoneNormalizer::normalize($activeUser->nomor_telepon) ?: ('user-' . $activeUser->id));

        $pinjams = collect();
        $pinjamTotal = 0;
        $pinjamDisetujui = 0;
        try {
            if (Schema::hasTable('peminjaman_barang')) {
                $basePinjam = PeminjamanBarang::query()
                    ->when(!$isPrivileged, fn ($q) => $q->where('user_id', $activeUser->id));
                $pinjamTotal = (clone $basePinjam)->count();
                $pinjamDisetujui = (clone $basePinjam)->whereIn('status', ['disetujui', 'selesai', 'proses_pengembalian'])->count();

                $with = ['user'];
                if (Schema::hasTable('detail_peminjaman_barang')) {
                    $with[] = 'items';
                }
                $pinjams = PeminjamanBarang::with($with)
                    ->when(!$isPrivileged, fn ($q) => $q->where('user_id', $activeUser->id))
                    ->latest('id')
                    ->limit(8)
                    ->get();
            }
        } catch (\Throwable $e) {
            Log::warning('WaBot buildLiveSyncPayload peminjaman: ' . $e->getMessage());
        }

        $mutasis = collect();
        $mutasiTotal = 0;
        $mutasiSelesai = 0;
        try {
            if (Schema::hasTable('ajuan_mutasi')) {
                $hasMutasiTable = Schema::hasTable('mutasi_barang');
                $mutasiTotal = AjuanMutasi::query()
                    ->when(!$isPrivileged, fn ($q) => $q->where('user_id', $activeUser->id))
                    ->count();
                $mutasis = AjuanMutasi::with('user')
                    ->when(!$isPrivileged, fn ($q) => $q->where('user_id', $activeUser->id))
                    ->latest('id')
                    ->limit(8)
                    ->get()
                    ->map(function (AjuanMutasi $m) use ($hasMutasiTable, &$mutasiSelesai) {
                        $done = $hasMutasiTable && MutasiBarang::where('aset_tetap_id', $m->aset_tetap_id)
                            ->where('lokasi_akhir', $m->lokasi_akhir)
                            ->whereDate('tanggal_mutasi', $m->tanggal_mutasi?->toDateString() ?? now()->toDateString())
                            ->exists();
                        if ($done) {
                            $mutasiSelesai++;
                        }
                        $m->status_label = $done ? 'Mutasi Selesai' : 'Menunggu Acc';
                        return $m;
                    });
            }
        } catch (\Throwable $e) {
            Log::warning('WaBot buildLiveSyncPayload mutasi: ' . $e->getMessage());
        }

        $permintaans = collect();
        $persediaanTotal = 0;
        try {
            if (Schema::hasTable('permintaan_persediaan')) {
                $basePers = PermintaanPersediaan::query()
                    ->when(!$isPrivileged, fn ($q) => $q->where('user_id', $activeUser->id));
                $persediaanTotal = (clone $basePers)->count();
                $permintaans = $basePers->with('user')
                    ->latest('id')
                    ->limit(8)
                    ->get();
            }
        } catch (\Throwable $e) {
            Log::warning('WaBot buildLiveSyncPayload persediaan: ' . $e->getMessage());
        }

        $logsTotal = 0;
        try {
            if (Schema::hasTable('wa_message_logs')) {
                $logsTotal = WaMessageLog::query()
                    ->when(!$isPrivileged, function ($q) use ($activeUser, $normalizedPhone) {
                        $q->where('user_id', $activeUser->id)->orWhere('wa_phone', $normalizedPhone);
                    })
                    ->count();
            }
        } catch (\Throwable $e) {
            Log::warning('WaBot buildLiveSyncPayload logs: ' . $e->getMessage());
        }

        return [
            'peminjaman' => $pinjams,
            'ajuan_mutasi' => $mutasis,
            'permintaan_persediaan' => $permintaans,
            'stats' => [
                'peminjaman_total' => $pinjamTotal,
                'peminjaman_disetujui' => $pinjamDisetujui,
                'mutasi_total' => $mutasiTotal,
                'mutasi_selesai' => $mutasiSelesai,
                'persediaan_total' => $persediaanTotal,
                'logs_total' => $logsTotal,
            ],
        ];
    }
}
