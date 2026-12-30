<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Konfigurasi &amp; Monitoring WhatsApp Bot — SIPANDU</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; min-height: 100vh; display: flex; }

    .sidebar {
      width: 248px; flex-shrink: 0; background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%); color: #ffffff;
      display: flex; flex-direction: column; padding: 16px 12px;
      position: sticky; top: 0; height: 100vh; box-shadow: 4px 0 18px rgba(15,23,42,0.14);
    }
    .sb-brand { display: flex; align-items: center; gap: 10px; padding: 4px 6px 14px 6px; border-bottom: 1px solid rgba(255,255,255,0.14); margin-bottom: 10px; }
    .sb-logo { width: 36px; height: 36px; border-radius: 10px; background: #fff; padding: 3px; display: flex; align-items: center; justify-content: center; }
    .sb-logo img { width: 100%; height: 100%; object-fit: contain; }
    .sb-t1 { font-size: 15px; font-weight: 800; }
    .sb-t2 { font-size: 10.5px; color: #94a3b8; }
    .role-chip { align-self: flex-start; background: rgba(255,255,255,0.15); color: #fff; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 999px; margin: 0 6px 10px 6px; }
    .nav-sec { font-size: 10px; text-transform: uppercase; letter-spacing: 0.7px; color: #94a3b8; font-weight: 700; margin: 12px 8px 5px 8px; }
    .nav-item {
      display: flex; align-items: center; gap: 9px; padding: 9px 10px; border-radius: 9px;
      font-size: 12.5px; font-weight: 600; color: rgba(255,255,255,0.86); text-decoration: none; margin-bottom: 2px;
    }
    .nav-item:hover { background: rgba(255,255,255,0.1); }
    .nav-item.active { background: rgba(255,255,255,0.18); color: #ffffff; font-weight: 700; box-shadow: inset 3px 0 0 #38bdf8; }
    .dot { width: 6px; height: 6px; border-radius: 50%; background: rgba(255,255,255,0.6); }
    .nav-item.active .dot { background: #38bdf8; }
    .nav-pill { background: #25D366; color: #052e16; font-size: 10px; font-weight: 800; padding: 1px 7px; border-radius: 999px; margin-left: auto; }
    .sb-foot { margin-top: auto; background: rgba(0,0,0,0.28); border-radius: 10px; padding: 10px 11px; font-size: 11px; color: #d1fae5; line-height: 1.5; }

    .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .topbar {
      min-height: 60px; background: #ffffff; border-bottom: 1px solid #e2e8f0;
      padding: 10px 24px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;
    }
    .tb-title { font-size: 16px; font-weight: 800; color: #0f172a; }
    .tb-sub { font-size: 11.5px; color: #64748b; }
    .tb-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .wa-live {
      display: inline-flex; align-items: center; gap: 6px; background: #ecfdf5; color: #065f46;
      border: 1px solid #6ee7b7; padding: 5px 11px; border-radius: 999px; font-size: 11.5px; font-weight: 700;
    }
    .wa-live i { width: 8px; height: 8px; border-radius: 50%; background: #10b981; display: inline-block; }
    .btn-top {
      text-decoration: none; background: #1a2f9b; color: #ffffff; padding: 7px 13px;
      border-radius: 8px; font-size: 12px; font-weight: 700; border: 0; cursor: pointer;
    }
    .btn-logout { background: #ffffff; color: #b91c1c; border: 1px solid #e2e8f0; padding: 7px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; }

    .wrap { padding: 18px 24px; display: flex; flex-direction: column; gap: 16px; }
    .alert-ok { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; padding: 10px 14px; border-radius: 10px; font-size: 13px; font-weight: 600; }
    .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
    .kpi { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 13px; padding: 14px 16px; box-shadow: 0 2px 6px rgba(15,23,42,0.04); }
    .kpi-l { font-size: 11.5px; font-weight: 600; color: #64748b; }
    .kpi-v { font-size: 24px; font-weight: 800; color: #0f1f6e; margin-top: 4px; }
    .kpi-s { font-size: 11px; color: #059669; font-weight: 600; margin-top: 2px; }

    .grid2 { display: grid; grid-template-columns: 1fr 1.35fr; gap: 16px; align-items: start; }
    .card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; box-shadow: 0 2px 8px rgba(15,23,42,0.04); }
    .card-hdr { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 12px; flex-wrap: wrap; }
    .card-hdr h3 { font-size: 14.5px; font-weight: 800; color: #0f172a; }
    .badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; }
    .b-wa { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
    .b-blue { background: #dbeafe; color: #1e40af; }
    .b-indigo { background: #e0e7ff; color: #3730a3; }
    .b-green { background: #dcfce7; color: #166534; }

    .url-box {
      background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9px;
      padding: 10px 12px; font-size: 11.5px; line-height: 1.6; margin-bottom: 12px;
    }
    .url-box code { font-family: Consolas, monospace; color: #0f1f6e; font-weight: 700; word-break: break-all; }
    .grid-inputs { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .fg { margin-bottom: 10px; }
    label.lbl { display: block; font-size: 11.5px; font-weight: 700; color: #334155; margin-bottom: 4px; }
    input[type="text"], input[type="number"], select {
      width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12.5px; background: #ffffff;
    }
    .toggle-list { display: flex; flex-direction: column; gap: 6px; margin: 12px 0 14px 0; }
    .toggle-row {
      display: flex; justify-content: space-between; align-items: center;
      background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 9px;
      padding: 8px 11px; font-size: 12px; font-weight: 600; color: #0f172a; cursor: pointer;
    }
    .toggle-row input { accent-color: #059669; width: 15px; height: 15px; }
    .btn-row { display: flex; gap: 10px; flex-wrap: wrap; }
    .btn-navy { background: #1a2f9b; color: #fff; border: 0; padding: 10px 16px; border-radius: 9px; font-weight: 800; font-size: 12.5px; cursor: pointer; flex: 1; }
    .btn-outline { background: #ffffff; color: #047857; border: 1.5px solid #6ee7b7; padding: 10px 14px; border-radius: 9px; font-weight: 800; font-size: 12.5px; cursor: pointer; }

    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 12px; }
    th { text-align: left; padding: 8px 10px; background: #f8fafc; color: #475569; border-bottom: 1.5px solid #e2e8f0; white-space: nowrap; }
    td { padding: 8.5px 10px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
    .btn-del { border: 1px solid #fecaca; background: #fef2f2; color: #b91c1c; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; cursor: pointer; }

    @media (max-width: 1080px) { .grid2, .kpis { grid-template-columns: 1fr; } }
    @media (max-width: 820px) { .sidebar { display: none; } }
  </style>
</head>
<body>
  <aside class="sidebar">
    <div class="sb-brand">
      <div class="sb-logo">
        <img src="{{ asset('storage/logo_kemendikdasmen.png') }}" alt="Logo" onerror="this.style.display='none';this.parentElement.innerHTML='<b style=&quot;color:#0f1f6e;font-size:13px;&quot;>SP</b>'">
      </div>
      <div>
        <div class="sb-t1">SIPANDU</div>
        <div class="sb-t2">BPMP Prov. Gorontalo</div>
      </div>
    </div>
    <div class="role-chip">{{ $user->role_label }}</div>

    <div class="nav-sec">Integrasi WhatsApp Bot</div>
    <a href="{{ route('wabot.admin') }}" class="nav-item active"><span class="dot"></span>Konfigurasi &amp; Log WA Bot<span class="nav-pill">{{ $config->is_active ? 'ON' : 'OFF' }}</span></a>
    <a href="{{ route('wabot.console') }}" class="nav-item"><span class="dot"></span>Live Console Chat WA</a>

    <div class="sb-foot">
      <b>Bot WA Aktif:</b> {{ $config->bot_display_number }}<br>
      Mode: <b>{{ strtoupper($config->mode) }}</b>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <div>
        <div class="tb-title">Panel Konfigurasi &amp; Monitoring WhatsApp Bot</div>
        <div class="tb-sub">Pengaturan kredensial WhatsApp Business Cloud API, aktivasi fitur bot, dan audit log webhook real-time (/{{ config('wabot.prefix', 'wa-bot') }})</div>
      </div>
      <div class="tb-right">
        <div class="wa-live"><i></i>WA Cloud API Sync: Real-Time</div>
        <a href="{{ route('wabot.console') }}" class="btn-top">💬 Buka Live Console</a>
        <form method="POST" action="{{ route('wabot.logout') }}">@csrf <button type="submit" class="btn-logout">Keluar</button></form>
      </div>
    </header>

    <div class="wrap">
      @if(session('success'))
        <div class="alert-ok">{{ session('success') }}</div>
      @endif

      <div class="kpis">
        <div class="kpi"><div class="kpi-l">Total Log Pesan WA</div><div class="kpi-v">{{ $stats['total_logs'] }}</div><div class="kpi-s">Audit Tabel wa_message_logs</div></div>
        <div class="kpi"><div class="kpi-l">Pesan Masuk (IN)</div><div class="kpi-v">{{ $stats['inbound_count'] }}</div><div class="kpi-s">Webhook / Live Console</div></div>
        <div class="kpi"><div class="kpi-l">Balasan Bot (OUT)</div><div class="kpi-v">{{ $stats['outbound_count'] }}</div><div class="kpi-s">Interactive List &amp; Buttons</div></div>
        <div class="kpi"><div class="kpi-l">Sesi Percakapan Aktif</div><div class="kpi-v">{{ $stats['active_sessions'] }}</div><div class="kpi-s">Tabel wa_sessions</div></div>
      </div>

      <div class="grid2">
        <div class="card">
          <div class="card-hdr">
            <h3>Konfigurasi WhatsApp Cloud API</h3>
            <span class="badge b-wa">● {{ $config->is_active ? 'Connected' : 'Nonaktif' }} ({{ strtoupper($config->mode) }})</span>
          </div>

          <div class="url-box">
            <div><b>Link Portal WA Bot:</b> <code>{{ url(config('wabot.prefix', 'wa-bot')) }}</code></div>
            <div><b>Endpoint Webhook:</b> <code>{{ $webhookEndpoint }}</code></div>
          </div>

          @if($user->isSuperAdmin())
            <form method="POST" action="{{ route('wabot.admin.config') }}">
              @csrf
              <div class="grid-inputs">
                <div class="fg">
                  <label class="lbl">Mode Operasi Bot</label>
                  <select name="mode">
                    <option value="hybrid" @selected($config->mode === 'hybrid')>Hybrid (Cloud API + Console)</option>
                    <option value="cloud_api" @selected($config->mode === 'cloud_api')>Cloud API Only (Meta)</option>
                    <option value="simulator" @selected($config->mode === 'simulator')>Simulator Lokal</option>
                  </select>
                </div>
                <div class="fg"><label class="lbl">Nomor Tampilan Bot</label><input type="text" name="bot_display_number" value="{{ $config->bot_display_number }}" required></div>
              </div>

              <div class="grid-inputs">
                <div class="fg"><label class="lbl">Phone Number ID (Meta)</label><input type="text" name="phone_number_id" value="{{ $config->phone_number_id }}" placeholder="482910448271052"></div>
                <div class="fg"><label class="lbl">WABA ID (Meta)</label><input type="text" name="waba_id" value="{{ $config->waba_id }}" placeholder="109284716253440"></div>
              </div>

              <div class="grid-inputs">
                <div class="fg"><label class="lbl">Verify Token Webhook</label><input type="text" name="verify_token" value="{{ $config->verify_token }}" required></div>
                <div class="fg"><label class="lbl">Timeout Sesi (Menit)</label><input type="number" name="session_timeout_min" value="{{ $config->session_timeout_min }}" min="5" max="240"></div>
              </div>

              <div class="fg"><label class="lbl">Access Token Cloud API (kosongkan jika tidak mengubah)</label><input type="text" name="access_token" placeholder="EAAG..."></div>
              <div class="fg"><label class="lbl">App Secret HMAC-SHA256 (opsional)</label><input type="text" name="app_secret" placeholder="Meta App Secret"></div>

              <div style="font-size:12px;font-weight:800;color:#0f172a;margin-top:8px;">Saklar Layanan Bot Aktif (wa_bot_configs):</div>
              <div class="toggle-list">
                <label class="toggle-row"><span>Aktifkan Layanan WhatsApp Bot Global</span><input type="checkbox" name="is_active" value="1" @checked($config->is_active)></label>
                <label class="toggle-row"><span>Peminjaman Barang (Multi-NUP) via WA</span><input type="checkbox" name="feature_peminjaman" value="1" @checked($config->feature_peminjaman)></label>
                <label class="toggle-row"><span>Pemindahan / Mutasi Barang via WA</span><input type="checkbox" name="feature_mutasi" value="1" @checked($config->feature_mutasi)></label>
                <label class="toggle-row"><span>Permintaan Persediaan Multi-Item via WA</span><input type="checkbox" name="feature_persediaan" value="1" @checked($config->feature_persediaan)></label>
                <label class="toggle-row"><span>Persetujuan Interaktif Admin &amp; Kasubag</span><input type="checkbox" name="feature_approval_wa" value="1" @checked($config->feature_approval_wa)></label>
                <label class="toggle-row"><span>Push Notifikasi Otomatis Lintas Peran</span><input type="checkbox" name="auto_approval_notif" value="1" @checked($config->auto_approval_notif)></label>
              </div>

              <div class="btn-row">
                <button type="submit" class="btn-navy">Simpan Konfigurasi</button>
              </div>
            </form>
            <form method="POST" action="{{ route('wabot.admin.test-webhook') }}" style="margin-top:10px;">
              @csrf
              <button type="submit" class="btn-outline" style="width:100%;">Uji Ping Loopback Webhook</button>
            </form>
          @else
            <p style="font-size:13px;color:#475569;line-height:1.6;">Hanya peran <b>Super Admin</b> yang dapat mengubah kredensial Meta Cloud API dan saklar layanan bot. Anda tetap dapat memantau lalu lintas pesan real-time di panel sebelah kanan.</p>
          @endif
        </div>

        <div style="display:flex;flex-direction:column;gap:16px;">
          <div class="card">
            <div class="card-hdr">
              <h3>Live Webhook &amp; Message Logs (wa_message_logs)</h3>
              <span class="badge b-blue">HMAC-SHA256 Verified</span>
            </div>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Waktu</th><th>Pengguna (WA)</th><th>Arah</th><th>Intent &amp; Referensi</th><th>Status</th></tr></thead>
                <tbody>
                  @forelse($logs as $log)
                    <tr>
                      <td>{{ $log->created_at?->format('H:i:s') }}</td>
                      <td><b>{{ $log->user?->name ?? 'Tamu/Unreg' }}</b><br><span style="font-size:10.5px;color:#64748b;">{{ $log->wa_phone }}</span></td>
                      <td><span class="badge {{ $log->direction === 'in' ? 'b-indigo' : 'b-wa' }}">{{ strtoupper($log->direction) }}</span></td>
                      <td><code>{{ $log->intent }}</code><br><span style="font-size:10.5px;color:#64748b;">{{ \Illuminate\Support\Str::limit($log->message_text, 64) }}</span></td>
                      <td><span class="badge b-green">{{ $log->status_delivery }}</span></td>
                    </tr>
                  @empty
                    <tr><td colspan="5" style="color:#64748b;">Belum ada log pesan WhatsApp Bot.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>

          <div class="card">
            <div class="card-hdr">
              <h3>Sesi Chat Aktif (wa_sessions)</h3>
              <span class="badge b-indigo">{{ $sessions->count() }} Sesi</span>
            </div>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Pengguna</th><th>Flow &amp; Step</th><th>Interaksi Terakhir</th><th>Aksi</th></tr></thead>
                <tbody>
                  @forelse($sessions as $ses)
                    <tr>
                      <td><b>{{ $ses->user?->name ?? '-' }}</b><br><span style="font-size:10.5px;color:#64748b;">{{ $ses->wa_phone }}</span></td>
                      <td>{{ $ses->active_flow ?: 'idle' }} / <code>{{ $ses->current_step ?: '-' }}</code></td>
                      <td>{{ $ses->last_interaction_at?->format('d/m H:i:s') ?? '-' }}</td>
                      <td>
                        @if($user->isSuperAdmin())
                          <form method="POST" action="{{ route('wabot.admin.sessions.delete', $ses->id) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-del">Reset</button>
                          </form>
                        @else
                          -
                        @endif
                      </td>
                    </tr>
                  @empty
                    <tr><td colspan="4" style="color:#64748b;">Belum ada sesi chat tersimpan.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
