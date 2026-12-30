<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Admin &amp; Konfigurasi WhatsApp Bot — SIPANDU</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Segoe UI', system-ui, sans-serif; background: #f1f5f9; color: #0f172a; }
    .topbar {
      background: #0f172a; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;
    }
    .btn-top {
      text-decoration: none; background: rgba(255,255,255,0.14); color: #fff; padding: 7px 13px;
      border-radius: 8px; font-size: 12.5px; font-weight: 700; border: 1px solid rgba(255,255,255,0.2); cursor: pointer;
    }
    .wrap { max-width: 1280px; margin: 20px auto; padding: 0 20px; display: flex; flex-direction: column; gap: 18px; }
    .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
    .kpi { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; }
    .kpi-v { font-size: 24px; font-weight: 800; color: #0f1f6e; margin-top: 4px; }
    .grid2 { display: grid; grid-template-columns: 1fr 1.3fr; gap: 18px; align-items: start; }
    .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; }
    .card h3 { font-size: 15px; color: #0f1f6e; margin-bottom: 12px; }
    .fg { margin-bottom: 11px; }
    label { display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 4px; }
    input[type="text"], input[type="number"], select {
      width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px;
    }
    .chk-list { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin: 10px 0 14px 0; font-size: 12.5px; }
    .btn-primary { background: #1a2f9b; color: #fff; border: 0; padding: 10px 16px; border-radius: 8px; font-weight: 700; cursor: pointer; }
    .btn-green { background: #059669; color: #fff; border: 0; padding: 10px 14px; border-radius: 8px; font-weight: 700; cursor: pointer; }
    table { width: 100%; border-collapse: collapse; font-size: 12px; }
    th { text-align: left; padding: 8px; background: #f8fafc; border-bottom: 1.5px solid #e2e8f0; }
    td { padding: 8px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
    .alert-ok { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; padding: 10px 14px; border-radius: 10px; font-size: 13px; }
    @media (max-width: 900px) { .kpis, .grid2 { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="topbar">
    <div>
      <div style="font-weight:800;font-size:16px;">Panel Konfigurasi &amp; Monitoring WhatsApp Bot SIPANDU</div>
      <div style="font-size:12px;color:#94a3b8;">Link Khusus: /{{ config('wabot.prefix', 'wa-bot') }} • Peran: {{ $user->role_label }}</div>
    </div>
    <div style="display:flex;gap:10px;">
      <a href="{{ route('wabot.console') }}" class="btn-top">💬 Kembali ke Live Console</a>
      <form method="POST" action="{{ route('wabot.logout') }}">@csrf <button type="submit" class="btn-top">Keluar</button></form>
    </div>
  </div>

  <div class="wrap">
    @if(session('success'))
      <div class="alert-ok">{{ session('success') }}</div>
    @endif

    <div class="kpis">
      <div class="kpi"><div style="font-size:12px;color:#64748b;">Total Log Pesan</div><div class="kpi-v">{{ $stats['total_logs'] }}</div></div>
      <div class="kpi"><div style="font-size:12px;color:#64748b;">Pesan Masuk (IN)</div><div class="kpi-v">{{ $stats['inbound_count'] }}</div></div>
      <div class="kpi"><div style="font-size:12px;color:#64748b;">Balasan Bot (OUT)</div><div class="kpi-v">{{ $stats['outbound_count'] }}</div></div>
      <div class="kpi"><div style="font-size:12px;color:#64748b;">Sesi Flow Aktif</div><div class="kpi-v">{{ $stats['active_sessions'] }}</div></div>
    </div>

    <div class="grid2">
      <div class="card">
        <h3>Konfigurasi WhatsApp Cloud API (wa_bot_configs)</h3>
        <div style="background:#f8fafc;border:1px solid #e2e8f0;padding:10px;border-radius:8px;font-size:12px;margin-bottom:12px;">
          <b>Link Portal WA Bot:</b> <code>{{ url(config('wabot.prefix', 'wa-bot')) }}</code><br>
          <b>Callback Webhook URL:</b> <code>{{ $webhookEndpoint }}</code>
        </div>
        @if($user->isSuperAdmin())
          <form method="POST" action="{{ route('wabot.admin.config') }}">
            @csrf
            <div class="fg">
              <label>Mode Operasi Bot</label>
              <select name="mode">
                <option value="hybrid" @selected($config->mode === 'hybrid')>Hybrid (Cloud API + Console Subdomain)</option>
                <option value="cloud_api" @selected($config->mode === 'cloud_api')>Cloud API Only (Meta Graph)</option>
                <option value="simulator" @selected($config->mode === 'simulator')>Simulator Lokal</option>
              </select>
            </div>
            <div class="fg"><label>Nomor Tampilan Bot</label><input type="text" name="bot_display_number" value="{{ $config->bot_display_number }}" required></div>
            <div class="fg"><label>Phone Number ID (Meta)</label><input type="text" name="phone_number_id" value="{{ $config->phone_number_id }}"></div>
            <div class="fg"><label>WABA ID (Meta)</label><input type="text" name="waba_id" value="{{ $config->waba_id }}"></div>
            <div class="fg"><label>Verify Token Webhook</label><input type="text" name="verify_token" value="{{ $config->verify_token }}" required></div>
            <div class="fg"><label>Access Token (kosongkan jika tidak mengubah)</label><input type="text" name="access_token" placeholder="EAA..."></div>
            <div class="fg"><label>App Secret HMAC-SHA256 (opsional)</label><input type="text" name="app_secret" placeholder="Meta App Secret"></div>
            <div class="fg"><label>Timeout Sesi (Menit)</label><input type="number" name="session_timeout_min" value="{{ $config->session_timeout_min }}" min="5" max="240"></div>

            <div class="chk-list">
              <label><input type="checkbox" name="is_active" value="1" @checked($config->is_active)> Bot Aktif</label>
              <label><input type="checkbox" name="feature_peminjaman" value="1" @checked($config->feature_peminjaman)> Pinjam Barang</label>
              <label><input type="checkbox" name="feature_mutasi" value="1" @checked($config->feature_mutasi)> Mutasi / Pindah</label>
              <label><input type="checkbox" name="feature_persediaan" value="1" @checked($config->feature_persediaan)> Persediaan</label>
              <label><input type="checkbox" name="feature_approval_wa" value="1" @checked($config->feature_approval_wa)> Approval via WA</label>
              <label><input type="checkbox" name="auto_approval_notif" value="1" @checked($config->auto_approval_notif)> Push Notif Otomatis</label>
            </div>
            <div style="display:flex;gap:10px;">
              <button type="submit" class="btn-primary">Simpan Konfigurasi</button>
            </div>
          </form>
          <form method="POST" action="{{ route('wabot.admin.test-webhook') }}" style="margin-top:10px;">
            @csrf
            <button type="submit" class="btn-green">Uji Loopback Webhook</button>
          </form>
        @else
          <p style="font-size:13px;color:#475569;">Hanya <b>Super Admin</b> yang dapat mengubah kredensial Meta Cloud API. Anda dapat memantau log pesan dan sesi aktif di sebelah kanan.</p>
        @endif
      </div>

      <div class="card">
        <h3>Log Pesan Terbaru (wa_message_logs)</h3>
        <table>
          <thead><tr><th>Waktu</th><th>Pengguna / WA</th><th>Arah</th><th>Intent</th><th>Cuplikan Pesan</th></tr></thead>
          <tbody>
            @forelse($logs as $log)
              <tr>
                <td>{{ $log->created_at?->format('H:i:s') }}</td>
                <td><b>{{ $log->user?->name ?? 'Tamu/Unreg' }}</b><br><span style="color:#64748b;">{{ $log->wa_phone }}</span></td>
                <td><b>{{ strtoupper($log->direction) }}</b></td>
                <td><code>{{ $log->intent }}</code></td>
                <td>{{ \Illuminate\Support\Str::limit($log->message_text, 90) }}</td>
              </tr>
            @empty
              <tr><td colspan="5">Belum ada log pesan WhatsApp Bot.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
