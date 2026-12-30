<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIPANDU WhatsApp Bot — Akses Link Khusus</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      min-height: 100vh;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: linear-gradient(135deg, #060d33 0%, #0f1f6e 50%, #065f46 100%);
      display: flex; align-items: center; justify-content: center; padding: 24px; color: #0f172a;
    }
    .card {
      width: 100%; max-width: 920px; background: #fff; border-radius: 20px; overflow: hidden;
      display: grid; grid-template-columns: 1.05fr 1fr; box-shadow: 0 25px 60px rgba(0,0,0,0.35);
    }
    .left {
      background: linear-gradient(160deg, #0a1550 0%, #1a2f9b 65%, #047857 100%);
      color: #fff; padding: 36px; display: flex; flex-direction: column; justify-content: space-between;
    }
    .pill {
      display: inline-block; background: rgba(37,211,102,0.18); border: 1px solid rgba(110,231,183,0.45);
      color: #6ee7b7; padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; margin-bottom: 16px;
    }
    h1 { font-size: 26px; line-height: 1.25; margin-bottom: 12px; }
    .desc { font-size: 13.5px; color: #dbeafe; line-height: 1.6; }
    .list { margin-top: 20px; display: flex; flex-direction: column; gap: 8px; font-size: 13px; color: #ecfdf5; }
    .right { padding: 36px; display: flex; flex-direction: column; justify-content: center; }
    .right h2 { font-size: 20px; color: #0f1f6e; margin-bottom: 6px; }
    .sub { font-size: 13px; color: #64748b; margin-bottom: 20px; }
    .fg { margin-bottom: 14px; }
    label { display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px; }
    input[type="text"], input[type="password"] {
      width: 100%; padding: 11px 13px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 14px;
    }
    input:focus { outline: none; border-color: #1a2f9b; box-shadow: 0 0 0 3px rgba(26,47,155,0.12); }
    .btn {
      width: 100%; border: 0; border-radius: 10px; padding: 12px; font-size: 14px; font-weight: 700;
      background: linear-gradient(135deg, #1a2f9b, #059669); color: #fff; cursor: pointer; margin-top: 6px;
    }
    .alert { padding: 10px 12px; border-radius: 9px; font-size: 12.5px; margin-bottom: 14px; }
    .alert-err { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
    .alert-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .meta-foot { margin-top: 16px; font-size: 11.5px; color: #64748b; text-align: center; }
    @media (max-width: 760px) { .card { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="card">
    <div class="left">
      <div>
        <div class="pill">● Akses Link Khusus • /{{ config('wabot.prefix', 'wa-bot') }}</div>
        <h1>SIPANDU WhatsApp Bot Engine</h1>
        <p class="desc">Portal layanan chat WhatsApp resmi BPMP Provinsi Gorontalo yang terhubung langsung ke basis data MySQL SIPANDU untuk peminjaman barang Multi-NUP, mutasi/pemindahan lokasi aset, permintaan persediaan, serta persetujuan interaktif.</p>
        <div class="list">
          <div>✔ Peminjaman Barang (Multi-NUP) &amp; Cek Bentrok Jadwal</div>
          <div>✔ Pemindahan / Mutasi Lokasi Barang (Ajuan &amp; Eksekusi)</div>
          <div>✔ Permintaan Persediaan Multi-Item &amp; Validasi Stok Bebas</div>
          <div>✔ Persetujuan Admin &amp; Kasubag + BAST PDF Real-Time</div>
        </div>
      </div>
      <div style="font-size:12px;color:#bfdbfe;margin-top:24px;">
        Nomor Bot Resmi: <b>{{ $config->bot_display_number }}</b> • Mode: <b>{{ strtoupper($config->mode) }}</b>
      </div>
    </div>

    <div class="right">
      <h2>Masuk Konsol WhatsApp Bot</h2>
      <p class="sub">Gunakan akun internal SIPANDU Anda. Halaman ini terpisah dari dashboard dan menu utama SIPANDU.</p>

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
          <label for="username">Username atau Email</label>
          <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus placeholder="Masukkan username SIPANDU">
        </div>
        <div class="fg">
          <label for="password">Kata Sandi</label>
          <input id="password" type="password" name="password" required placeholder="Masukkan kata sandi">
        </div>
        <label style="display:flex;align-items:center;gap:8px;font-weight:500;margin-bottom:14px;">
          <input type="checkbox" name="remember" value="1"> Ingat sesi saya di link bot ini
        </label>
        <button type="submit" class="btn">Masuk ke WhatsApp Bot Console</button>
      </form>

      <div class="meta-foot">
        Endpoint Webhook Cloud API: <code>/api/whatsapp/webhook</code>
      </div>
    </div>
  </div>
</body>
</html>
