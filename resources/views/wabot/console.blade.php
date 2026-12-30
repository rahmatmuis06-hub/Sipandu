<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>SIPANDU WhatsApp Bot Console — {{ $activeUser->role_label }}</title>
  @php
    $sidebarBg = match ($activeUser->role) {
        'superadmin'      => 'linear-gradient(180deg, #0f172a 0%, #1e293b 100%)',
        'kasubag'         => 'linear-gradient(180deg, #312e81 0%, #3730a3 100%)',
        'adminasettetap'  => 'linear-gradient(180deg, #7c2d12 0%, #9a3412 100%)',
        'adminpersediaan' => 'linear-gradient(180deg, #14532d 0%, #166534 100%)',
        'adminsarpras'    => 'linear-gradient(180deg, #164e63 0%, #155e75 100%)',
        'kepalabpmp'      => 'linear-gradient(180deg, #4c1d95 0%, #5b21b6 100%)',
        default           => 'linear-gradient(180deg, #1e3a8a 0%, #1e40af 100%)',
    };
    $stats = $syncData['stats'] ?? [
        'peminjaman_total' => 0,
        'peminjaman_disetujui' => 0,
        'mutasi_total' => 0,
        'mutasi_selesai' => 0,
        'persediaan_total' => 0,
        'logs_total' => 0,
    ];
    $flowLabel = $session?->active_flow ? strtoupper(str_replace('_', ' ', $session->active_flow)) : 'Menu Siap';
  @endphp
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #f1f5f9; color: #0f172a; min-height: 100vh; display: flex;
    }

    /* Sidebar SIPANDU */
    .sidebar {
      width: 248px; flex-shrink: 0; background: {{ $sidebarBg }}; color: #ffffff;
      display: flex; flex-direction: column; padding: 16px 12px;
      box-shadow: 4px 0 18px rgba(15,23,42,0.12);
      position: sticky; top: 0; height: 100vh; overflow-y: auto; z-index: 30;
    }
    .sb-brand {
      display: flex; align-items: center; gap: 10px; padding: 4px 6px 14px 6px;
      border-bottom: 1px solid rgba(255,255,255,0.15); margin-bottom: 10px;
    }
    .sb-logo {
      width: 36px; height: 36px; border-radius: 10px; background: #ffffff; padding: 3px;
      display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .sb-logo img { width: 100%; height: 100%; object-fit: contain; }
    .sb-t1 { font-size: 15px; font-weight: 800; letter-spacing: 0.4px; }
    .sb-t2 { font-size: 10.5px; color: rgba(255,255,255,0.78); }
    .role-chip {
      align-self: flex-start; background: rgba(255,255,255,0.16); color: #ffffff;
      font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 999px; margin: 0 6px 10px 6px;
    }
    .nav-sec {
      font-size: 10px; text-transform: uppercase; letter-spacing: 0.7px;
      color: rgba(255,255,255,0.58); font-weight: 700; margin: 12px 8px 5px 8px;
    }
    .nav-item {
      width: 100%; text-align: left; border: 0; background: transparent; cursor: pointer;
      display: flex; align-items: center; gap: 9px; padding: 9px 10px; border-radius: 9px;
      font-size: 12.5px; font-weight: 600; color: rgba(255,255,255,0.88); margin-bottom: 2px;
      text-decoration: none; transition: background 0.15s;
    }
    .nav-item:hover { background: rgba(255,255,255,0.12); color: #ffffff; }
    .nav-item.active { background: rgba(255,255,255,0.2); color: #ffffff; font-weight: 700; box-shadow: inset 3px 0 0 #38bdf8; }
    .dot { width: 6px; height: 6px; border-radius: 50%; background: rgba(255,255,255,0.65); flex-shrink: 0; }
    .nav-item.active .dot { background: #38bdf8; }
    .nav-pill { background: #25D366; color: #052e16; font-size: 10px; font-weight: 800; padding: 1px 7px; border-radius: 999px; margin-left: auto; }
    .sb-foot {
      margin-top: auto; background: rgba(0,0,0,0.24); border-radius: 10px;
      padding: 10px 11px; font-size: 11px; color: #d1fae5; line-height: 1.5;
    }

    /* Main Workspace */
    .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .topbar {
      min-height: 60px; background: #ffffff; border-bottom: 1px solid #e2e8f0;
      padding: 10px 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    }
    .tb-left { display: flex; align-items: center; gap: 12px; }
    .mob-toggle {
      display: none; border: 1px solid #cbd5e1; background: #f8fafc; color: #0f172a;
      border-radius: 8px; padding: 6px 10px; font-size: 13px; font-weight: 700; cursor: pointer;
    }
    .tb-title { font-size: 16px; font-weight: 800; color: #0f172a; }
    .tb-sub { font-size: 11.5px; color: #64748b; }
    .tb-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .wa-live {
      display: inline-flex; align-items: center; gap: 6px; background: #ecfdf5; color: #065f46;
      border: 1px solid #6ee7b7; padding: 5px 11px; border-radius: 999px; font-size: 11.5px; font-weight: 700;
    }
    .wa-live i { width: 8px; height: 8px; border-radius: 50%; background: #10b981; display: inline-block; animation: pulse 1.8s infinite; }
    @keyframes pulse { 0%,100% { opacity: 1; } 50% { opacity: 0.4; } }
    .sim-select {
      padding: 6px 10px; border-radius: 8px; border: 1px solid #cbd5e1;
      font-size: 12px; background: #f8fafc; color: #0f172a; font-weight: 600;
    }
    .user-box { display: flex; align-items: center; gap: 8px; padding-left: 10px; border-left: 1px solid #e2e8f0; }
    .u-av {
      width: 32px; height: 32px; border-radius: 50%; background: #0f1f6e; color: #ffffff;
      font-weight: 800; font-size: 12px; display: flex; align-items: center; justify-content: center;
    }
    .btn-logout {
      border: 1px solid #e2e8f0; background: #ffffff; color: #b91c1c;
      padding: 6px 11px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .btn-logout:hover { background: #fef2f2; border-color: #fecaca; }

    .content { padding: 18px 22px; display: flex; flex-direction: column; gap: 15px; }

    /* Banner Hijau */
    .wa-banner {
      background: linear-gradient(90deg, #065f46 0%, #059669 100%);
      color: #ffffff; border-radius: 14px; padding: 13px 18px;
      display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;
      box-shadow: 0 6px 16px rgba(5, 150, 105, 0.18);
    }
    .wb-t { font-size: 14px; font-weight: 800; }
    .wb-s { font-size: 11.5px; color: #d1fae5; margin-top: 2px; }
    .wb-btns { display: flex; gap: 8px; flex-wrap: wrap; }
    .wb-btn-white {
      background: #ffffff; color: #065f46; border: 0; padding: 7px 13px;
      border-radius: 8px; font-weight: 800; font-size: 12px; cursor: pointer;
    }
    .wb-btn-ghost {
      background: rgba(255,255,255,0.16); color: #ffffff; border: 1px solid rgba(255,255,255,0.3);
      padding: 7px 12px; border-radius: 8px; font-weight: 700; font-size: 12px; cursor: pointer;
    }

    /* 4 KPI Cards */
    .kpi-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
    .kpi {
      background: #ffffff; border: 1px solid #e2e8f0; border-radius: 13px; padding: 13px 15px;
      box-shadow: 0 2px 6px rgba(15,23,42,0.04);
    }
    .kpi-l { font-size: 11.5px; font-weight: 600; color: #64748b; }
    .kpi-v { font-size: 23px; font-weight: 800; color: #0f172a; margin: 3px 0; }
    .kpi-s { font-size: 11px; font-weight: 600; color: #059669; }

    /* Workspace: Phone + Live DB Sync */
    .workspace { display: grid; grid-template-columns: 420px 1fr; gap: 18px; align-items: start; }

    /* Smartphone WhatsApp Frame */
    .phone-wrap {
      background: #1e293b; border-radius: 32px; padding: 10px;
      box-shadow: 0 20px 42px rgba(15,23,42,0.22), inset 0 0 0 2px #475569;
    }
    .phone-screen {
      background: #efeae2;
      background-image: radial-gradient(rgba(15,23,42,0.045) 1px, transparent 1px);
      background-size: 16px 16px;
      border-radius: 23px; overflow: hidden; display: flex; flex-direction: column;
      height: 618px; position: relative;
    }
    .sysbar {
      background: #075e54; color: #e2e8f0; font-size: 10.5px; font-weight: 600;
      padding: 6px 16px 2px 16px; display: flex; justify-content: space-between;
    }
    .wa-hdr {
      background: #075e54; color: #ffffff; padding: 8px 14px 10px 14px;
      display: flex; align-items: center; gap: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.18);
    }
    .wa-av {
      width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
      background: linear-gradient(135deg, #1a2f9b, #25D366);
      display: flex; align-items: center; justify-content: center;
      font-weight: 800; font-size: 13px; color: #ffffff; border: 1.5px solid rgba(255,255,255,0.45);
    }
    .wa-name { font-size: 13.5px; font-weight: 700; display: flex; align-items: center; gap: 5px; }
    .vcheck {
      display: inline-flex; align-items: center; justify-content: center;
      width: 14px; height: 14px; border-radius: 50%; background: #25D366; color: #052e16; font-size: 9.5px; font-weight: 900;
    }
    .wa-sub { font-size: 10.5px; color: #a7f3d0; }
    .wa-menu-trigger {
      background: rgba(255,255,255,0.16); color: #ffffff; border: 0; border-radius: 8px;
      padding: 5px 9px; font-size: 11px; font-weight: 700; cursor: pointer;
    }
    .chat-box {
      flex: 1; padding: 12px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px;
    }
    .date-chip {
      align-self: center; background: #ffffff; color: #475569; font-size: 10px; font-weight: 700;
      padding: 3px 11px; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.08);
    }
    .msg {
      max-width: 89%; padding: 8px 11px; border-radius: 11px; font-size: 12px; line-height: 1.44;
      box-shadow: 0 1px 2px rgba(0,0,0,0.1); word-break: break-word;
    }
    .msg-in { align-self: flex-end; background: #d9fdd3; border-top-right-radius: 2px; color: #111827; }
    .msg-out { align-self: flex-start; background: #ffffff; border-top-left-radius: 2px; color: #111827; }
    .msg code { background: #f1f5f9; padding: 1px 5px; border-radius: 4px; font-family: Consolas, monospace; font-size: 11px; color: #0f1f6e; }
    .msg-meta { font-size: 9.5px; color: #64748b; text-align: right; margin-top: 4px; }
    .ticks { color: #0284c7; font-weight: 800; }
    .btn-stack { display: flex; flex-direction: column; gap: 5px; margin-top: 7px; border-top: 1px solid #e2e8f0; padding-top: 7px; }
    .wa-btn {
      width: 100%; text-align: center; padding: 7px 10px; border-radius: 8px;
      background: #f8fafc; color: #027eb5; font-weight: 700; font-size: 11.5px;
      border: 1px solid #cbd5e1; cursor: pointer; transition: background 0.15s;
    }
    .wa-btn:hover { background: #e0f2fe; }
    .wa-btn-green { background: #ecfdf5; color: #047857; border-color: #6ee7b7; }
    .wa-btn-green:hover { background: #d1fae5; }
    .wa-btn-red { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
    .wa-btn-red:hover { background: #fee2e2; }
    .wa-btn-list { background: #eff6ff; color: #1d4ed8; border-color: #93c5fd; }

    /* Interactive List Bottom Sheet */
    .sheet-overlay {
      position: absolute; inset: 0; background: rgba(15,23,42,0.48);
      display: none; align-items: flex-end; z-index: 20;
    }
    .sheet-overlay.open { display: flex; }
    .sheet {
      width: 100%; max-height: 78%; overflow-y: auto; background: #ffffff;
      border-top-left-radius: 18px; border-top-right-radius: 18px; padding: 13px 15px 16px 15px;
      box-shadow: 0 -8px 28px rgba(0,0,0,0.22);
    }
    .sheet-hdr {
      display: flex; justify-content: space-between; align-items: center;
      font-size: 13.5px; font-weight: 800; color: #075e54;
      padding-bottom: 9px; border-bottom: 1px solid #e2e8f0; margin-bottom: 6px;
    }
    .sheet-close { border: 0; background: #f1f5f9; color: #334155; border-radius: 7px; padding: 4px 9px; font-weight: 700; cursor: pointer; font-size: 11px; }
    .list-opt {
      width: 100%; text-align: left; border: 0; background: transparent; cursor: pointer;
      display: flex; justify-content: space-between; align-items: center; gap: 10px;
      padding: 8px 4px; border-bottom: 1px solid #f1f5f9;
    }
    .list-opt:hover { background: #f8fafc; }
    .opt-t { font-size: 12px; font-weight: 700; color: #0f172a; }
    .opt-s { font-size: 10.5px; color: #64748b; margin-top: 1px; }
    .radio { width: 15px; height: 15px; border-radius: 50%; border: 2px solid #94a3b8; flex-shrink: 0; }
    .list-opt:hover .radio { border-color: #00a884; }

    .input-bar {
      background: #f0f2f5; padding: 8px 10px; display: flex; align-items: center; gap: 8px;
      border-top: 1px solid #cbd5e1;
    }
    .input-bar input {
      flex: 1; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 20px;
      padding: 8px 14px; font-size: 12.5px; color: #0f172a;
    }
    .input-bar input:focus { outline: none; border-color: #00a884; }
    .send-btn {
      width: 34px; height: 34px; border-radius: 50%; border: 0; background: #00a884; color: #ffffff;
      font-weight: 800; font-size: 13px; cursor: pointer; display: flex; align-items: center; justify-content: center;
    }

    /* Right Sync Panel */
    .sync-col { display: flex; flex-direction: column; gap: 14px; min-width: 0; }
    .panel {
      background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 15px 17px;
      box-shadow: 0 2px 8px rgba(15,23,42,0.04);
    }
    .panel-hdr { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 11px; flex-wrap: wrap; }
    .panel-t { font-size: 14px; font-weight: 800; color: #0f172a; }
    .tabs { display: flex; gap: 6px; flex-wrap: wrap; }
    .tab-btn {
      border: 1px solid #e2e8f0; background: #f8fafc; color: #475569; padding: 5px 11px;
      border-radius: 8px; font-size: 11.5px; font-weight: 700; cursor: pointer;
    }
    .tab-btn.active { background: #1a2f9b; color: #ffffff; border-color: #1a2f9b; }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 12px; }
    th { text-align: left; padding: 8px 10px; background: #f8fafc; color: #475569; font-weight: 700; border-bottom: 1.5px solid #e2e8f0; white-space: nowrap; }
    td { padding: 9px 10px; border-bottom: 1px solid #f1f5f9; color: #1e293b; vertical-align: middle; }
    .badge { display: inline-flex; align-items: center; gap: 4px; padding: 2.5px 9px; border-radius: 999px; font-size: 10.5px; font-weight: 700; }
    .b-wa { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
    .b-green { background: #dcfce7; color: #166534; }
    .b-amber { background: #fef3c7; color: #92400e; }
    .b-blue { background: #dbeafe; color: #1e40af; }
    .b-red { background: #fee2e2; color: #991b1b; }
    .b-slate { background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; }
    .act-btn {
      display: inline-block; border: 0; border-radius: 7px; padding: 5px 10px; font-size: 11px;
      font-weight: 700; cursor: pointer; text-decoration: none;
    }
    .act-emerald { background: #059669; color: #ffffff; }
    .act-navy { background: #1a2f9b; color: #ffffff; }
    .act-outline { background: #ffffff; color: #334155; border: 1px solid #cbd5e1; }

    @media (max-width: 1120px) {
      .workspace { grid-template-columns: 1fr; }
      .phone-wrap { max-width: 440px; margin: 0 auto; width: 100%; }
      .kpi-row { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 860px) {
      .sidebar { position: fixed; left: -260px; transition: left 0.25s; }
      .sidebar.open { left: 0; }
      .mob-toggle { display: inline-block; }
    }
  </style>
</head>
<body>
  <aside class="sidebar" id="sidebar">
    <div class="sb-brand">
      <div class="sb-logo">
        <img src="{{ asset('storage/logo_kemendikdasmen.png') }}" alt="Logo" onerror="this.style.display='none';this.parentElement.innerHTML='<b style=&quot;color:#0f1f6e;font-size:13px;&quot;>SP</b>'">
      </div>
      <div>
        <div class="sb-t1">SIPANDU</div>
        <div class="sb-t2">BPMP Prov. Gorontalo</div>
      </div>
    </div>
    <div class="role-chip">{{ $activeUser->role_label }}</div>

    <div class="nav-sec">Layanan WhatsApp Bot</div>
    <button type="button" class="nav-item active" onclick="sendWaAction('main_menu', 'Menu')"><span class="dot"></span>Menu Utama Bot<span class="nav-pill">Live</span></button>
    <button type="button" class="nav-item" onclick="sendWaAction('flow_pinjam_barang', '1. Pinjam Barang')"><span class="dot"></span>Pinjam Barang (Multi-NUP)</button>
    <button type="button" class="nav-item" onclick="sendWaAction('flow_mutasi_barang', '2. Mutasi Barang')"><span class="dot"></span>Pemindahan / Mutasi</button>
    <button type="button" class="nav-item" onclick="sendWaAction('flow_permintaan_persediaan', '3. Persediaan')"><span class="dot"></span>Permintaan Persediaan</button>
    <button type="button" class="nav-item" onclick="sendWaAction('flow_cek_stok', '4. Cek Stok')"><span class="dot"></span>Cek Stok &amp; NUP Aset</button>
    <button type="button" class="nav-item" onclick="sendWaAction('flow_lapor_kerusakan', '5. Lapor Kerusakan')"><span class="dot"></span>Lapor Kerusakan</button>
    <button type="button" class="nav-item" onclick="sendWaAction('flow_cek_status', 'Status')"><span class="dot"></span>Cek Status &amp; BAST</button>

    @if($activeUser->hasRole(['adminasettetap', 'adminpersediaan', 'kasubag', 'superadmin']))
      <div class="nav-sec">Persetujuan Cepat</div>
      <button type="button" class="nav-item" onclick="sendWaAction('flow_antrean_approval', 'Antrean')"><span class="dot"></span>Antrean Approval WA</button>
    @endif

    @if($user->hasRole(['superadmin','kasubag','adminasettetap','adminpersediaan','adminsarpras']))
      <div class="nav-sec">Administrasi Bot</div>
      <a href="{{ route('wabot.admin') }}" class="nav-item"><span class="dot"></span>Konfigurasi &amp; Log WA</a>
    @endif

    <div class="sb-foot">
      <b>Bot WA Aktif:</b> {{ $config->bot_display_number }}<br>
      Mode: <b>{{ strtoupper($config->mode) }}</b> • Link: /{{ config('wabot.prefix', 'wa-bot') }}
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <div class="tb-left">
        <button type="button" class="mob-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰ Menu</button>
        <div>
          <div class="tb-title">SIPANDU WhatsApp Bot Console</div>
          <div class="tb-sub">Simulasi &amp; sinkronisasi percakapan WhatsApp langsung ke basis data SIPANDU</div>
        </div>
      </div>

      <div class="tb-right">
        <div class="wa-live"><i></i>WA Cloud API Sync: Real-Time</div>

        @if($user->isSuperAdmin() && $simulateUsers->isNotEmpty())
          <form method="GET" action="{{ route('wabot.console') }}">
            <select name="as_user" class="sim-select" onchange="this.form.submit()" title="Simulasi Lintas Peran">
              @foreach($simulateUsers as $su)
                <option value="{{ $su->id }}" @selected($su->id === $activeUser->id)>Simulasi: {{ $su->name }} ({{ $su->role_label }})</option>
              @endforeach
            </select>
          </form>
        @endif

        <div class="user-box">
          <div class="u-av">{{ strtoupper(substr($activeUser->name, 0, 2)) }}</div>
          <div>
            <div style="font-size:12px;font-weight:700;">{{ $activeUser->name }}</div>
            <div style="font-size:10.5px;color:#64748b;">{{ $activeUser->unitKerja?->nama_unit ?? $activeUser->role_label }}</div>
          </div>
        </div>

        <form method="POST" action="{{ route('wabot.logout') }}">
          @csrf
          <button type="submit" class="btn-logout">Keluar</button>
        </form>
      </div>
    </header>

    <main class="content">
      <div class="wa-banner">
        <div>
          <div class="wb-t">WhatsApp Bot SIPANDU Terhubung &amp; Aktif ({{ $activeUser->nomor_telepon ?: 'Akun Terautentikasi' }})</div>
          <div class="wb-s">Seluruh pengajuan peminjaman Multi-NUP, pemindahan/mutasi barang, permintaan persediaan, dan persetujuan via chat langsung tersinkron ke tabel di bawah.</div>
        </div>
        <div class="wb-btns">
          <button type="button" class="wb-btn-white" onclick="openMenuSheet()">☰ Buka Interactive List</button>
          <button type="button" class="wb-btn-ghost" onclick="resetWaSession()">↻ Reset Sesi</button>
        </div>
      </div>

      <section class="kpi-row">
        <div class="kpi">
          <div class="kpi-l">Peminjaman Barang (Multi-NUP)</div>
          <div class="kpi-v" id="kpiPinjam">{{ $stats['peminjaman_total'] }}</div>
          <div class="kpi-s" id="kpiPinjamSub">{{ $stats['peminjaman_disetujui'] }} Disetujui &amp; Siap BAST</div>
        </div>
        <div class="kpi">
          <div class="kpi-l">Ajuan Pemindahan / Mutasi</div>
          <div class="kpi-v" id="kpiMutasi">{{ $stats['mutasi_total'] }}</div>
          <div class="kpi-s" id="kpiMutasiSub">{{ $stats['mutasi_selesai'] }} Lokasi Aset Diperbarui</div>
        </div>
        <div class="kpi">
          <div class="kpi-l">Permintaan Persediaan (ATK)</div>
          <div class="kpi-v" id="kpiPersediaan">{{ $stats['persediaan_total'] }}</div>
          <div class="kpi-s">Validasi Stok Bebas Real-Time</div>
        </div>
        <div class="kpi">
          <div class="kpi-l">Log Pesan WhatsApp Bot</div>
          <div class="kpi-v" id="kpiLogs">{{ $stats['logs_total'] }}</div>
          <div class="kpi-s" id="kpiFlowState">Sesi: {{ $flowLabel }}</div>
        </div>
      </section>

      <section class="workspace">
        <!-- Smartphone Frame -->
        <div class="phone-wrap">
          <div class="phone-screen">
            <div class="sysbar">
              <span>{{ now()->format('H:i') }}</span>
              <span>5G • 98%</span>
            </div>
            <div class="wa-hdr">
              <div class="wa-av">SP</div>
              <div style="flex:1;min-width:0;">
                <div class="wa-name">SIPANDU Bot • BPMP Gorontalo <span class="vcheck">✓</span></div>
                <div class="wa-sub" id="waSubStatus">{{ $activeUser->name }} • {{ $flowLabel }}</div>
              </div>
              <button type="button" class="wa-menu-trigger" onclick="openMenuSheet()" title="Buka Menu List">☰ Menu</button>
            </div>

            <div class="chat-box" id="chatBox"></div>

            <!-- Interactive List Sheet Overlay -->
            <div class="sheet-overlay" id="sheetOverlay" onclick="if(event.target===this) closeMenuSheet()">
              <div class="sheet">
                <div class="sheet-hdr">
                  <span id="sheetTitle">Pilih Layanan SIPANDU</span>
                  <button type="button" class="sheet-close" onclick="closeMenuSheet()">Tutup ✕</button>
                </div>
                <div id="sheetBody"></div>
              </div>
            </div>

            <form class="input-bar" onsubmit="event.preventDefault(); sendWaInput();">
              <input type="text" id="waInput" placeholder="Ketik pesan (Menu, Proyektor, Status, Batal)..." autocomplete="off">
              <button type="submit" class="send-btn" title="Kirim">▶</button>
            </form>
          </div>
        </div>

        <!-- Right Live DB Sync Panels -->
        <div class="sync-col">
          <div class="panel">
            <div class="panel-hdr">
              <div>
                <div class="panel-t">Riwayat Transaksi Terpadu (Sinkronisasi WhatsApp Bot &amp; MySQL)</div>
                <div style="font-size:11px;color:#64748b;">Klik tombol aksi pada tabel untuk verifikasi cepat atau pantau pembaruan dari chat</div>
              </div>
              <div class="tabs">
                <button type="button" class="tab-btn active" onclick="switchTab('all', this)">Semua</button>
                <button type="button" class="tab-btn" onclick="switchTab('pinjam', this)">Peminjaman</button>
                <button type="button" class="tab-btn" onclick="switchTab('mutasi', this)">Mutasi</button>
                <button type="button" class="tab-btn" onclick="switchTab('persediaan', this)">Persediaan</button>
              </div>
            </div>
          </div>

          <div class="panel sync-sec" data-sec="pinjam">
            <div class="panel-hdr">
              <div class="panel-t">Peminjaman Barang (Multi-NUP)</div>
              <span class="badge b-wa">peminjaman_barang</span>
            </div>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Tiket</th><th>Pemohon</th><th>Barang &amp; Multi-NUP</th><th>Status</th><th>Aksi / BAST</th></tr></thead>
                <tbody id="tblPinjam"></tbody>
              </table>
            </div>
          </div>

          <div class="panel sync-sec" data-sec="mutasi">
            <div class="panel-hdr">
              <div class="panel-t">Pemindahan / Ajuan Mutasi Barang</div>
              <span class="badge b-wa">ajuan_mutasi &amp; mutasi_barang</span>
            </div>
            <div class="table-wrap">
              <table>
                <thead><tr><th>No. Ajuan</th><th>Barang &amp; NUP</th><th>Perpindahan Lokasi</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody id="tblMutasi"></tbody>
              </table>
            </div>
          </div>

          <div class="panel sync-sec" data-sec="persediaan">
            <div class="panel-hdr">
              <div class="panel-t">Permintaan Persediaan (ATK / BHP)</div>
              <span class="badge b-wa">permintaan_persediaan</span>
            </div>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Tiket</th><th>Barang &amp; Pemohon</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody id="tblPersediaan"></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const simulateUserId = {{ (int) $activeUser->id }};
    const activeRole = @json($activeUser->role);
    const bastBaseUrl = @json(url(trim((string) config('wabot.prefix', 'wa-bot'), '/') . '/bast'));
    let currentMessages = @json($messages);
    let currentSync = @json($syncData);
    let latestListSections = [];

    function esc(s) {
      return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    function formatWaText(raw) {
      let s = esc(raw);
      s = s.replace(/`([^`]+)`/g, '<code>$1</code>');
      s = s.replace(/\*([^*\n]+)\*/g, '<b>$1</b>');
      s = s.replace(/(^|\s)_([^_\n]+)_/g, '$1<i>$2</i>');
      s = s.replace(/\n/g, '<br>');
      return s;
    }

    function buttonClass(id, title) {
      const low = (String(id) + ' ' + String(title)).toLowerCase();
      if (low.includes('confirm') || low.includes('setuju') || low.includes('acc') || low.includes('terbit')) return 'wa-btn wa-btn-green';
      if (low.includes('cancel') || low.includes('batal') || low.includes('tolak')) return 'wa-btn wa-btn-red';
      return 'wa-btn';
    }

    function renderChat(msgs) {
      const box = document.getElementById('chatBox');
      box.innerHTML = '<div class="date-chip">HARI INI • LIVE SINKRONISASI DB</div>';
      latestListSections = [];

      msgs.forEach((m) => {
        const div = document.createElement('div');
        div.className = 'msg ' + (m.direction === 'in' ? 'msg-in' : 'msg-out');
        let html = '<div>' + (m.direction === 'out' ? formatWaText(m.message_text) : esc(m.message_text)) + '</div>';

        const ip = m.interactive_payload || {};
        if (m.direction === 'out') {
          const hasList = Array.isArray(ip.list_sections) && ip.list_sections.length > 0;
          const hasButtons = Array.isArray(ip.buttons) && ip.buttons.length > 0;

          if (hasList) {
            latestListSections = ip.list_sections;
          }

          if (hasButtons || hasList) {
            html += '<div class="btn-stack">';
            if (hasList) {
              const lbl = esc(ip.list_button_label || 'Pilih Menu');
              html += `<button type="button" class="wa-btn wa-btn-list" onclick="openMenuSheet()">☰ ${lbl}</button>`;
            }
            if (hasButtons) {
              ip.buttons.forEach(b => {
                const cls = buttonClass(b.id, b.title);
                html += `<button type="button" class="${cls}" onclick="sendWaAction('${esc(b.id)}', '${esc(b.title)}')">${esc(b.title)}</button>`;
              });
            }
            html += '</div>';
          }
        }

        const t = m.created_at ? String(m.created_at).slice(11, 16) : '';
        const ticks = m.direction === 'in' ? ' <span class="ticks">✓✓</span>' : '';
        html += `<div class="msg-meta">${esc(t)}${ticks}</div>`;
        div.innerHTML = html;
        box.appendChild(div);
      });
      box.scrollTop = box.scrollHeight;
    }

    function openMenuSheet() {
      const body = document.getElementById('sheetBody');
      const fallbackSections = [{
        title: 'Menu Layanan SIPANDU',
        rows: [
          { id: 'flow_pinjam_barang', title: '1. Pinjam Barang (Multi-NUP)', description: 'Proyektor, laptop, kamera, peralatan kerja' },
          { id: 'flow_mutasi_barang', title: '2. Pemindahan / Mutasi Barang', description: 'Pindah lokasi ruangan aset BMN & NUP' },
          { id: 'flow_permintaan_persediaan', title: '3. Permintaan Persediaan (ATK)', description: 'Kertas, tinta, alat tulis multi-item' },
          { id: 'flow_cek_stok', title: '4. Cek Stok & NUP Aset', description: 'Cari ketersediaan aset tetap dan persediaan' },
          { id: 'flow_lapor_kerusakan', title: '5. Lapor Kerusakan Aset', description: 'Catat kerusakan untuk Admin Sarpras' },
          { id: 'flow_cek_status', title: '6. Cek Status & Unduh BAST', description: 'Lihat progres persetujuan real-time' },
        ]
      }];
      const sections = latestListSections.length > 0 ? latestListSections : fallbackSections;
      document.getElementById('sheetTitle').textContent = sections[0]?.title || 'Pilih Layanan SIPANDU';

      let html = '';
      sections.forEach(sec => {
        (sec.rows || []).forEach(r => {
          html += `<button type="button" class="list-opt" onclick="closeMenuSheet(); sendWaAction('${esc(r.id)}', '${esc(r.title)}')">
            <div><div class="opt-t">${esc(r.title)}</div><div class="opt-s">${esc(r.description || '')}</div></div>
            <div class="radio"></div>
          </button>`;
        });
      });
      body.innerHTML = html;
      document.getElementById('sheetOverlay').classList.add('open');
    }

    function closeMenuSheet() {
      document.getElementById('sheetOverlay').classList.remove('open');
    }

    function statusBadge(st) {
      const s = String(st || '').toLowerCase();
      if (['disetujui', 'selesai', 'mutasi selesai'].includes(s)) return 'b-green';
      if (['ditolak', 'dibatalkan'].includes(s)) return 'b-red';
      if (['diteruskan_kasubag', 'proses_pengembalian'].includes(s)) return 'b-blue';
      return 'b-amber';
    }

    function renderSync(sync, sessionObj) {
      const stats = sync.stats || {};
      document.getElementById('kpiPinjam').textContent = stats.peminjaman_total ?? 0;
      document.getElementById('kpiPinjamSub').textContent = `${stats.peminjaman_disetujui ?? 0} Disetujui & Siap BAST`;
      document.getElementById('kpiMutasi').textContent = stats.mutasi_total ?? 0;
      document.getElementById('kpiMutasiSub').textContent = `${stats.mutasi_selesai ?? 0} Lokasi Aset Diperbarui`;
      document.getElementById('kpiPersediaan').textContent = stats.persediaan_total ?? 0;
      document.getElementById('kpiLogs').textContent = stats.logs_total ?? 0;

      if (sessionObj !== undefined) {
        const flowText = sessionObj && sessionObj.active_flow
          ? sessionObj.active_flow.replace(/_/g, ' ').toUpperCase()
          : 'Menu Siap';
        document.getElementById('kpiFlowState').textContent = 'Sesi: ' + flowText;
        document.getElementById('waSubStatus').textContent = @json($activeUser->name) + ' • ' + flowText;
      }

      const canAdminAset = ['adminasettetap', 'superadmin'].includes(activeRole);
      const canKasubag = ['kasubag', 'superadmin'].includes(activeRole);
      const canAdminPers = ['adminpersediaan', 'superadmin'].includes(activeRole);

      const pBody = document.getElementById('tblPinjam');
      pBody.innerHTML = (sync.peminjaman || []).map(p => {
        const nups = String(p.nup || '-').split(',').map(n => `<span class="badge b-slate">NUP ${esc(n.trim())}</span>`).join(' ');
        const canBast = ['disetujui', 'selesai', 'proses_pengembalian'].includes(p.status);
        let actionHtml = canBast ? `<a href="${bastBaseUrl}/${p.id}" class="act-btn act-emerald">Unduh BAST</a>` : '<span style="color:#64748b;">-</span>';
        if (p.status === 'pending' && canAdminAset) {
          actionHtml = `<button type="button" class="act-btn act-navy" onclick="sendWaAction('wa_forward_pinjam:${p.id}', 'Teruskan PJM-${p.id}')">Teruskan</button>`;
        } else if (p.status === 'diteruskan_kasubag' && canKasubag) {
          actionHtml = `<button type="button" class="act-btn act-emerald" onclick="sendWaAction('wa_approve_pinjam:${p.id}', 'Setujui PJM-${p.id}')">Setujui</button>`;
        }
        return `<tr>
          <td><b>PJM-${p.id}</b></td>
          <td>${esc(p.user?.name || '-')}</td>
          <td><b>${esc(p.nama_barang)}</b><br>${nups}</td>
          <td><span class="badge ${statusBadge(p.status)}">${esc(p.status)}</span></td>
          <td>${actionHtml}</td>
        </tr>`;
      }).join('') || '<tr><td colspan="5" style="color:#64748b;">Belum ada data peminjaman.</td></tr>';

      const mBody = document.getElementById('tblMutasi');
      mBody.innerHTML = (sync.ajuan_mutasi || []).map(m => {
        const done = m.status_label === 'Mutasi Selesai';
        let actHtml = '<span style="color:#64748b;">-</span>';
        if (!done && canAdminAset) {
          actHtml = `<button type="button" class="act-btn act-emerald" onclick="sendWaAction('wa_approve_mutasi:${m.id}', 'Setujui Mutasi AJN-${m.id}')">Acc Mutasi</button>`;
        }
        return `<tr>
          <td><b>AJN-${String(m.id).padStart(3,'0')}</b></td>
          <td><b>${esc(m.nama_barang)}</b><br><span class="badge b-slate">NUP ${esc(m.nup || '-')}</span></td>
          <td>${esc(m.lokasi_awal)} &rarr; <b>${esc(m.lokasi_akhir)}</b></td>
          <td><span class="badge ${statusBadge(m.status_label)}">${esc(m.status_label)}</span></td>
          <td>${actHtml}</td>
        </tr>`;
      }).join('') || '<tr><td colspan="5" style="color:#64748b;">Belum ada ajuan mutasi.</td></tr>';

      const prBody = document.getElementById('tblPersediaan');
      prBody.innerHTML = (sync.permintaan_persediaan || []).map(pr => {
        let actHtml = '<span style="color:#64748b;">-</span>';
        if (pr.status === 'pending' && canAdminPers) {
          actHtml = `<button type="button" class="act-btn act-emerald" onclick="sendWaAction('wa_approve_persediaan:${pr.id}', 'Acc PRM-${pr.id}')">Setujui</button>`;
        }
        return `<tr>
          <td><b>PRM-${pr.id}</b></td>
          <td><b>${esc(pr.nama_barang)}</b><br><span style="font-size:10.5px;color:#64748b;">${esc(pr.user?.name || '-')}</span></td>
          <td><b>${pr.jumlah_diminta}</b></td>
          <td><span class="badge ${statusBadge(pr.status)}">${esc(pr.status)}</span></td>
          <td>${actHtml}</td>
        </tr>`;
      }).join('') || '<tr><td colspan="5" style="color:#64748b;">Belum ada permintaan persediaan.</td></tr>';
    }

    function switchTab(target, btn) {
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      document.querySelectorAll('.sync-sec').forEach(sec => {
        sec.style.display = (target === 'all' || sec.dataset.sec === target) ? 'block' : 'none';
      });
    }

    async function sendWaInput() {
      const inp = document.getElementById('waInput');
      const val = inp.value.trim();
      if (!val) return;
      inp.value = '';
      await postWa({ message: val });
    }

    async function sendWaAction(actionId, labelText) {
      await postWa({ action_id: actionId, message: labelText });
    }

    async function postWa(payload) {
      payload.simulate_user_id = simulateUserId;
      const res = await fetch('{{ route("wabot.console.send") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify(payload)
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data.success) {
        renderChat(data.messages || []);
        renderSync(data.sync || {}, data.session);
      }
    }

    async function resetWaSession() {
      const res = await fetch('{{ route("wabot.console.reset") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: JSON.stringify({ simulate_user_id: simulateUserId })
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data.success) {
        renderChat(data.messages || []);
        renderSync(data.sync || {}, data.session);
      }
    }

    renderChat(currentMessages);
    renderSync(currentSync);
  </script>
</body>
</html>
