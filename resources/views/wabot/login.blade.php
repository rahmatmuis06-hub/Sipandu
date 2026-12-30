<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIPANDU WhatsApp Bot — Autentikasi RBAC &amp; WA Bot</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      min-height: 100vh;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: linear-gradient(135deg, #060d33 0%, #0f1f6e 55%, #1e3a8a 100%);
      display: flex; align-items: center; justify-content: center;
      padding: 24px; color: #0f172a;
    }
    .shell {
      width: 100%; max-width: 1060px; min-height: 590px;
      background: #ffffff; border-radius: 22px; overflow: hidden;
      display: grid; grid-template-columns: 1.05fr 1fr;
      box-shadow: 0 28px 70px rgba(3, 7, 24, 0.45);
    }
    .left {
      background: linear-gradient(160deg, #0a1550 0%, #1a2f9b 100%);
      color: #ffffff; padding: 36px;
      display: flex; flex-direction: column; justify-content: space-between; gap: 20px;
    }
    .brand-hdr { display: flex; align-items: center; gap: 13px; margin-bottom: 18px; }
    .brand-logo {
      width: 48px; height: 48px; border-radius: 12px; background: #ffffff; padding: 5px;
      display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .brand-logo img { width: 100%; height: 100%; object-fit: contain; }
    .brand-t1 { font-size: 20px; font-weight: 800; letter-spacing: -0.2px; }
    .brand-t2 { font-size: 12px; color: #bfdbfe; margin-top: 2px; }
    .lead { font-size: 13.5px; color: #e2e8f0; line-height: 1.6; }
    .role-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; margin-top: 16px; }
    .rchip {
      background: rgba(255,255,255,0.11); border: 1px solid rgba(255,255,255,0.2);
      padding: 8px 11px; border-radius: 9px; font-size: 12px; font-weight: 600; color: #f8fafc;
    }
    .rchip.full { grid-column: span 2; }
    .wa-bind-box {
      background: rgba(16,185,129,0.16); border: 1px solid rgba(110,231,183,0.45);
      border-radius: 13px; padding: 15px 16px;
    }
    .wa-bind-hdr { font-size: 13px; font-weight: 800; color: #6ee7b7; margin-bottom: 5px; display: flex; justify-content: space-between; align-items: center; gap: 8px; }
    .wa-bind-desc { font-size: 12px; color: #ecfdf5; line-height: 1.5; }

    .right { padding: 38px 40px; display: flex; flex-direction: column; justify-content: center; }
    .mode-pill {
      display: inline-flex; align-items: center; gap: 7px; align-self: flex-start;
      background: #f1f5f9; border: 1px solid #e2e8f0; color: #0f1f6e;
      padding: 5px 12px; border-radius: 999px; font-size: 11.5px; font-weight: 800; margin-bottom: 14px;
    }
    .dot-live { width: 8px; height: 8px; border-radius: 50%; background: #10b981; }
    h2 { font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 6px; }
    .sub { font-size: 13px; color: #64748b; line-height: 1.5; margin-bottom: 20px; }
    .fg { margin-bottom: 14px; }
    .lbl { display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 6px; }
    .inp-wrap { position: relative; }
    input[type="text"], input[type="password"] {
      width: 100%; padding: 11px 14px; border: 1.5px solid #cbd5e1; border-radius: 10px;
      font-size: 13.5px; color: #0f172a; background: #f8fafc; transition: all 0.2s;
    }
    input:focus { outline: none; border-color: #1a2f9b; background: #ffffff; box-shadow: 0 0 0 3px rgba(26,47,155,0.12); }
    .toggle-pw {
      position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
      border: 0; background: transparent; color: #475569; font-size: 11.5px; font-weight: 700; cursor: pointer; padding: 4px 6px;
    }
    .chk-row { display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: #475569; margin: 4px 0 18px 0; cursor: pointer; }
    .btn-submit {
      width: 100%; border: 0; border-radius: 11px; padding: 12.5px;
      background: linear-gradient(135deg, #1a2f9b 0%, #2563eb 100%);
      color: #ffffff; font-size: 14px; font-weight: 800; cursor: pointer;
      box-shadow: 0 8px 20px rgba(26,47,155,0.28); transition: transform 0.15s;
    }
    .btn-submit:hover { transform: translateY(-1px); }
    .alert { padding: 10px 13px; border-radius: 10px; font-size: 12.5px; margin-bottom: 14px; font-weight: 600; }
    .alert-err { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
    .alert-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .meta-foot {
      margin-top: 20px; padding-top: 14px; border-top: 1px solid #f1f5f9;
      display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;
      font-size: 11.5px; color: #64748b;
    }
    .meta-foot code { background: #f1f5f9; padding: 2px 6px; border-radius: 5px; color: #0f1f6e; font-family: Consolas, monospace; }
    @media (max-width: 820px) {
      .shell { grid-template-columns: 1fr; }
      .left, .right { padding: 26px; }
    }
  </style>
</head>
<body>
  <div class="shell">
    <div class="left">
      <div>
        <div class="brand-hdr">
          <div class="brand-logo">
            <img src="{{ asset('storage/logo_kemendikdasmen.png') }}" alt="Logo BPMP" onerror="this.style.display='none';this.parentElement.innerHTML='<b style=&quot;color:#0f1f6e;font-size:15px;&quot;>SP</b>'">
          </div>
          <div>
            <div class="brand-t1">SIPANDU RBAC &amp; WA Auth</div>
            <div class="brand-t2">Balai Penjaminan Mutu Pendidikan Prov. Gorontalo</div>
          </div>
        </div>

        <p class="lead">Satu akun terverifikasi memberi akses penuh pada Portal Konsol WhatsApp Bot untuk meminjam barang Multi-NUP, mengajukan mutasi lokasi aset, meminta persediaan, hingga persetujuan interaktif bagi 7 peran internal:</p>

        <div class="role-grid">
          <div class="rchip">1. Pegawai (Pemohon)</div>
          <div class="rchip">2. Admin Aset Tetap</div>
          <div class="rchip">3. Admin Persediaan</div>
          <div class="rchip">4. Admin Sarpras</div>
          <div class="rchip">5. Kasubag Umum</div>
          <div class="rchip">6. Kepala BPMP</div>
          <div class="rchip full">7. Super Admin (Operator &amp; Konfigurasi WA Bot)</div>
        </div>
      </div>

      <div class="wa-bind-box">
        <div class="wa-bind-hdr">
          <span>✔ Penautan Nomor WhatsApp Otomatis</span>
          <span>{{ $config->bot_display_number }}</span>
        </div>
        <div class="wa-bind-desc">Nomor telepon yang terdaftar pada kolom <b>users.nomor_telepon</b> otomatis dikenali oleh WhatsApp Bot SIPANDU (Mode: <b>{{ strtoupper($config->mode) }}</b>) sesuai kewenangan peran Anda.</div>
      </div>
    </div>

    <div class="right">
      <div class="mode-pill"><span class="dot-live"></span> SIPANDU WhatsApp Bot Engine • /{{ config('wabot.prefix', 'wa-bot') }}</div>
      <h2>Masuk Konsol WhatsApp Bot</h2>
      <p class="sub">Gunakan akun internal SIPANDU Anda. Halaman link khusus ini terisolasi dan tidak tampil di dashboard portal utama.</p>

      @if($errors->any())
        <div class="alert alert-err">{{ $errors->first() }}</div>
      @endif
      @if(session('success'))
        <div class="alert alert-ok">{{ session('success') }}</div>
      @endif
      @if(session('info'))
        <div class="alert alert-ok">{{ session('info') }}</div>
      @endif

      <form method="POST" action="{{ route('wabot.login.post') }}">
        @csrf
        <div class="fg">
          <label class="lbl" for="username">Username atau Email SIPANDU</label>
          <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus placeholder="Masukkan username atau email Anda">
        </div>
        <div class="fg">
          <label class="lbl" for="password">Kata Sandi</label>
          <div class="inp-wrap">
            <input id="password" type="password" name="password" required placeholder="Masukkan kata sandi">
            <button type="button" class="toggle-pw" onclick="togglePw()">Tampilkan</button>
          </div>
        </div>
        <label class="chk-row">
          <input type="checkbox" name="remember" value="1">
          <span>Ingat sesi saya di link bot ini</span>
        </label>
        <button type="submit" class="btn-submit">Masuk ke WhatsApp Bot Console</button>
      </form>

      <div class="meta-foot">
        <span>Webhook Cloud API: <code>/api/whatsapp/webhook</code></span>
        <span>Status: <b style="color:#059669;">{{ $config->is_active ? 'Aktif' : 'Nonaktif' }}</b></span>
      </div>
    </div>
  </div>
  <script>
    function togglePw() {
      const inp = document.getElementById('password');
      const btn = document.querySelector('.toggle-pw');
      if (inp.type === 'password') { inp.type = 'text'; btn.textContent = 'Sembunyikan'; }
      else { inp.type = 'password'; btn.textContent = 'Tampilkan'; }
    }
  </script>
</body>
</html>
