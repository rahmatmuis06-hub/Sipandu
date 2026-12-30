<?php

namespace App\Http\Controllers\WaBot;

use App\Http\Controllers\Controller;
use App\Models\WaBotConfig;
use App\Models\WaMessageLog;
use App\Models\WaSession;
use App\Services\WaBot\WaBotEngineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WaBotAdminController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $config = WaBotConfig::current();
        $sessions = WaSession::with('user')->latest('last_interaction_at')->limit(20)->get();
        $logs = WaMessageLog::with('user')->latest('id')->limit(30)->get();

        $stats = [
            'total_logs' => WaMessageLog::count(),
            'inbound_count' => WaMessageLog::where('direction', 'in')->count(),
            'outbound_count' => WaMessageLog::where('direction', 'out')->count(),
            'active_sessions' => WaSession::whereNotNull('active_flow')->count(),
        ];

        $webhookEndpoint = $request->getSchemeAndHttpHost() . '/api/whatsapp/webhook';

        return view('wabot.admin', compact('user', 'config', 'sessions', 'logs', 'stats', 'webhookEndpoint'));
    }

    public function saveConfig(Request $request)
    {
        $validated = $request->validate([
            'mode' => 'required|in:simulator,hybrid,cloud_api',
            'phone_number_id' => 'nullable|string|max:100',
            'waba_id' => 'nullable|string|max:100',
            'access_token' => 'nullable|string|max:1000',
            'verify_token' => 'required|string|max:120',
            'app_secret' => 'nullable|string|max:150',
            'bot_display_number' => 'required|string|max:40',
            'webhook_url' => 'nullable|string|max:255',
            'session_timeout_min' => 'required|integer|min:5|max:240',
        ]);

        $config = WaBotConfig::current();
        $data = [
            'is_active' => $request->boolean('is_active'),
            'mode' => $validated['mode'],
            'phone_number_id' => $validated['phone_number_id'] ?? null,
            'waba_id' => $validated['waba_id'] ?? null,
            'verify_token' => $validated['verify_token'],
            'bot_display_number' => $validated['bot_display_number'],
            'webhook_url' => ($validated['webhook_url'] ?? null) ?: ($request->getSchemeAndHttpHost() . '/api/whatsapp/webhook'),
            'feature_peminjaman' => $request->boolean('feature_peminjaman'),
            'feature_mutasi' => $request->boolean('feature_mutasi'),
            'feature_persediaan' => $request->boolean('feature_persediaan'),
            'feature_kendaraan' => $request->boolean('feature_kendaraan'),
            'feature_barang_lainnya' => $request->boolean('feature_barang_lainnya'),
            'feature_approval_wa' => $request->boolean('feature_approval_wa'),
            'auto_approval_notif' => $request->boolean('auto_approval_notif'),
            'session_timeout_min' => $validated['session_timeout_min'],
            'updated_by' => Auth::id(),
        ];

        if (!empty($validated['access_token'])) {
            $data['access_token'] = $validated['access_token'];
        }
        if (!empty($validated['app_secret'])) {
            $data['app_secret'] = $validated['app_secret'];
        }

        $config->update($data);

        return back()->with('success', 'Konfigurasi WhatsApp Cloud API dan saklar fitur berhasil disimpan.');
    }

    public function testWebhook(Request $request, WaBotEngineService $engine)
    {
        $user = Auth::user();
        $phone = $user->nomor_telepon ?: '628114320900';
        $res = $engine->handleIncoming($phone, 'Menu', 'main_menu', 'simulator', 'ping-' . time(), $user);

        return back()->with('success', 'Uji loopback Webhook & Bot Engine berhasil! Intent: ' . $res['intent']);
    }

    public function clearSession(Request $request)
    {
        $sessionId = (int) $request->route('session');
        WaSession::whereKey($sessionId)->delete();
        return back()->with('success', 'Sesi percakapan WhatsApp berhasil dibersihkan.');
    }
}
