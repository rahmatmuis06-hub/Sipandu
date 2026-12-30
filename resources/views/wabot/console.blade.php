<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>WhatsApp Bot Live Console — SIPANDU</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Segoe UI', system-ui, sans-serif; background: #f1f5f9; color: #0f172a; min-height: 100vh; display: flex; flex-direction: column; }
    .topbar {
      background: linear-gradient(90deg, #060d33, #1a2f9b); color: #fff;
      padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;
    }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 16px; }
    .pill { background: rgba(37,211,102,0.2); color: #6ee7b7; border: 1px solid rgba(110,231,183,0.4); padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; }
    .nav-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .btn-top {
      text-decoration: none; border: 1px solid rgba(255,255,255,0.28); background: rgba(255,255,255,0.12);
      color: #fff; padding: 7px 12px; border-radius: 8px; font-size: 12.5px; font-weight: 600; cursor: pointer;
    }
    .btn-top:hover { background: rgba(255,255,255,0.22); }
    .grid {
      flex: 1; padding: 18px 22px; display: grid; grid-template-columns: 440px 1fr; gap: 18px; align-items: start;
    }
    .wa-phone {
      background: #1e293b; border-radius: 26px; padding: 10px; box-shadow: 0 18px 36px rgba(15,23,42,0.18);
    }
    .wa-screen {
      background: #efeae2; border-radius: 18px; overflow: hidden; display: flex; flex-direction: column; height: 610px;
    }
    .wa-hdr {
      background: #075e54; color: #fff; padding: 12px 14px; display: flex; align-items: center; justify-content: space-between;
    }
    .chat-box {
      flex: 1; padding: 12px; overflow-y: auto; display: flex; flex-direction: column; gap: 9px;
    }
    .msg { max-width: 88%; padding: 9px 11px; border-radius: 10px; font-size: 12.5px; line-height: 1.45; white-space: pre-wrap; box-shadow: 0 1px 2px rgba(0,0,0,0.08); }
    .msg-in { align-self: flex-end; background: #d9fdd3; border-top-right-radius: 2px; }
    .msg-out { align-self: flex-start; background: #ffffff; border-top-left-radius: 2px; }
    .msg-time { font-size: 10px; color: #64748b; text-align: right; margin-top: 4px; }
    .btn-group { display: flex; flex-direction: column; gap: 5px; margin-top: 8px; border-top: 1px solid #e2e8f0; padding-top: 7px; }
    .wa-reply-btn {
      background: #f8fafc; color: #027eb5; border: 1px solid #cbd5e1; border-radius: 7px;
      padding: 6px 10px; font-size: 12px; font-weight: 700; cursor: pointer; text-align: center;
    }
    .wa-reply-btn:hover { background: #e0f2fe; }
    .input-bar {
      background: #f0f2f5; padding: 10px; display: flex; gap: 8px; border-top: 1px solid #cbd5e1;
    }
    .input-bar input {
      flex: 1; border: 1px solid #cbd5e1; border-radius: 20px; padding: 8px 14px; font-size: 13px; background: #fff;
    }
    .send-btn {
      background: #00a884; color: #fff; border: 0; border-radius: 20px; padding: 8px 16px; font-weight: 700; cursor: pointer;
    }
    .right-col { display: flex; flex-direction: column; gap: 16px; }
    .card {
      background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px;
      box-shadow: 0 2px 8px rgba(15,23,42,0.04);
    }
    .card-hdr { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; gap: 10px; flex-wrap: wrap; }
    .card-hdr h3 { font-size: 14.5px; color: #0f1f6e; }
    .quick-row { display: flex; gap: 8px; flex-wrap: wrap; }
    .qbtn {
      background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 8px;
      padding: 6px 11px; font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .qbtn:hover { background: #dbeafe; }
    table { width: 100%; border-collapse: collapse; font-size: 12px; }
    th { text-align: left; padding: 8px; background: #f8fafc; color: #475569; border-bottom: 1.5px solid #e2e8f0; }
    td { padding: 8px; border-bottom: 1px solid #f1f5f9; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #e0e7ff; color: #3730a3; }
    .badge-ok { background: #dcfce7; color: #166534; }
    .badge-warn { background: #fef3c7; color: #92400e; }
    @media (max-width: 980px) { .grid { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="topbar">
    <div class="brand">
      <span>💬 SIPANDU WhatsApp Bot Console</span>
      <span class="pill">/{{ config('wabot.prefix', 'wa-bot') }} • {{ strtoupper($config->mode) }}</span>
    </div>
    <div class="nav-actions">
      @if($user->isSuperAdmin() && $simulateUsers->isNotEmpty())
        <form method="GET" action="{{ route('wabot.console') }}" style="display:flex;align-items:center;gap:6px;">
          <label for="as_user" style="font-size:12px;">Simulasi Akun:</label>
          <select name="as_user" id="as_user" onchange="this.form.submit()" style="padding:5px 8px;border-radius:7px;border:0;font-size:12px;">
            @foreach($simulateUsers as $su)
              <option value="{{ $su->id }}" @selected($su->id === $activeUser->id)>{{ $su->name }} ({{ $su->role_label }})</option>
            @endforeach
          </select>
        </form>
      @endif
      @if($user->hasRole(['superadmin','kasubag','adminasettetap','adminpersediaan','adminsarpras']))
        <a href="{{ route('wabot.admin') }}" class="btn-top">⚙️ Panel Admin &amp; Log WA</a>
      @endif
      <form method="POST" action="{{ route('wabot.logout') }}" style="display:inline;">
        @csrf
        <button type="submit" class="btn-top">Keluar</button>
      </form>
    </div>
  </div>

  <div class="grid">
    <div class="wa-phone">
      <div class="wa-screen">
        <div class="wa-hdr">
          <div>
            <div style="font-weight:800;font-size:14px;">SIPANDU Bot • BPMP Gorontalo</div>
            <div style="font-size:11px;color:#a7f3d0;">Aktif sebagai: {{ $activeUser->name }} ({{ $activeUser->role_label }})</div>
          </div>
          <button type="button" onclick="resetWaSession()" style="background:rgba(255,255,255,0.18);border:0;color:#fff;padding:5px 9px;border-radius:7px;font-size:11px;cursor:pointer;">Reset Sesi</button>
        </div>
        <div class="chat-box" id="chatBox"></div>
        <form class="input-bar" onsubmit="event.preventDefault(); sendWaInput();">
          <input type="text" id="waInput" placeholder="Ketik pesan (Menu, 1, 2, Status, Batal)..." autocomplete="off">
          <button type="submit" class="send-btn">Kirim</button>
        </form>
      </div>
    </div>

    <div class="right-col">
      <div class="card">
        <div class="card-hdr">
          <h3>Pintasan Perintah Cepat WhatsApp Bot</h3>
          <span style="font-size:11.5px;color:#64748b;">Nomor WA Akun: <b>{{ $activeUser->nomor_telepon ?: '-' }}</b></span>
        </div>
        <div class="quick-row">
          <button type="button" class="qbtn" onclick="sendWaAction('main_menu', 'Menu')">☰ Menu Utama</button>
          <button type="button" class="qbtn" onclick="sendWaAction('flow_pinjam_barang', '1. Pinjam Barang')">📦 Pinjam Barang (Multi-NUP)</button>
          <button type="button" class="qbtn" onclick="sendWaAction('flow_mutasi_barang', '2. Mutasi Barang')">🚚 Pemindahan / Mutasi</button>
          <button type="button" class="qbtn" onclick="sendWaAction('flow_permintaan_persediaan', '3. Persediaan')">🧾 Permintaan Persediaan</button>
          <button type="button" class="qbtn" onclick="sendWaAction('flow_cek_status', 'Status')">📊 Cek Status &amp; BAST</button>
          @if($activeUser->hasRole(['adminasettetap','adminpersediaan','kasubag','superadmin']))
            <button type="button" class="qbtn" onclick="sendWaAction('flow_antrean_approval', 'Antrean')">✅ Antrean Approval</button>
          @endif
        </div>
      </div>

      <div class="card">
        <div class="card-hdr">
          <h3>Sinkronisasi Real-Time: Peminjaman Barang (Multi-NUP)</h3>
          <span class="badge">peminjaman_barang</span>
        </div>
        <table>
          <thead><tr><th>Tiket</th><th>Pemohon</th><th>Barang &amp; NUP</th><th>Status</th><th>BAST</th></tr></thead>
          <tbody id="tblPinjam"></tbody>
        </table>
      </div>

      <div class="card">
        <div class="card-hdr">
          <h3>Sinkronisasi Real-Time: Pemindahan / Ajuan Mutasi Barang</h3>
          <span class="badge">ajuan_mutasi &amp; mutasi_barang</span>
        </div>
        <table>
          <thead><tr><th>No. Ajuan</th><th>Barang &amp; NUP</th><th>Lokasi Awal ➔ Tujuan</th><th>Status</th></tr></thead>
          <tbody id="tblMutasi"></tbody>
        </table>
      </div>

      <div class="card">
        <div class="card-hdr">
          <h3>Sinkronisasi Real-Time: Permintaan Persediaan</h3>
          <span class="badge">permintaan_persediaan</span>
        </div>
        <table>
          <thead><tr><th>Tiket</th><th>Barang</th><th>Total</th><th>Status</th></tr></thead>
          <tbody id="tblPersediaan"></tbody>
        </table>
      </div>
    </div>
  </div>

  <script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const simulateUserId = {{ (int) $activeUser->id }};
    let currentMessages = @json($messages);
    let currentSync = @json($syncData);

    function esc(s) {
      return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    function renderChat(msgs) {
      const box = document.getElementById('chatBox');
      box.innerHTML = '';
      msgs.forEach((m) => {
        const div = document.createElement('div');
        div.className = 'msg ' + (m.direction === 'in' ? 'msg-in' : 'msg-out');
        let html = '<div>' + esc(m.message_text) + '</div>';
        const ip = m.interactive_payload || {};
        if (m.direction === 'out' && Array.isArray(ip.buttons) && ip.buttons.length > 0) {
          html += '<div class="btn-group">';
          ip.buttons.forEach(b => {
            html += `<button type="button" class="wa-reply-btn" onclick="sendWaAction('${esc(b.id)}', '${esc(b.title)}')">${esc(b.title)}</button>`;
          });
          html += '</div>';
        }
        const t = m.created_at ? String(m.created_at).slice(11, 16) : '';
        html += `<div class="msg-time">${esc(t)}</div>`;
        div.innerHTML = html;
        box.appendChild(div);
      });
      box.scrollTop = box.scrollHeight;
    }

    const bastBaseUrl = @json(url(trim((string) config('wabot.prefix', 'wa-bot'), '/') . '/bast'));

    function renderSync(sync) {
      const pBody = document.getElementById('tblPinjam');
      pBody.innerHTML = (sync.peminjaman || []).map(p => {
        const canBast = ['disetujui','selesai','proses_pengembalian'].includes(p.status);
        const bastLink = canBast ? `<a href="${bastBaseUrl}/${p.id}" style="color:#059669;font-weight:700;">Unduh PDF</a>` : '-';
        return `<tr><td><b>PJM-${p.id}</b></td><td>${esc(p.user?.name || '-')}</td><td>${esc(p.nama_barang)} (NUP: ${esc(p.nup || '-')})</td><td><span class="badge">${esc(p.status)}</span></td><td>${bastLink}</td></tr>`;
      }).join('') || '<tr><td colspan="5" style="color:#64748b;">Belum ada data peminjaman.</td></tr>';

      const mBody = document.getElementById('tblMutasi');
      mBody.innerHTML = (sync.ajuan_mutasi || []).map(m => {
        const stCls = m.status_label === 'Mutasi Selesai' ? 'badge-ok' : 'badge-warn';
        return `<tr><td><b>AJN-${String(m.id).padStart(3,'0')}</b></td><td>${esc(m.nama_barang)} (NUP ${esc(m.nup || '-')})</td><td>${esc(m.lokasi_awal)} ➔ <b>${esc(m.lokasi_akhir)}</b></td><td><span class="badge ${stCls}">${esc(m.status_label)}</span></td></tr>`;
      }).join('') || '<tr><td colspan="4" style="color:#64748b;">Belum ada ajuan mutasi.</td></tr>';

      const prBody = document.getElementById('tblPersediaan');
      prBody.innerHTML = (sync.permintaan_persediaan || []).map(pr => {
        return `<tr><td><b>PRM-${pr.id}</b></td><td>${esc(pr.nama_barang)}</td><td>${esc(pr.jumlah_diminta)}</td><td><span class="badge">${esc(pr.status)}</span></td></tr>`;
      }).join('') || '<tr><td colspan="4" style="color:#64748b;">Belum ada permintaan persediaan.</td></tr>';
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
        renderSync(data.sync || {});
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
        renderSync(data.sync || {});
      }
    }

    renderChat(currentMessages);
    renderSync(currentSync);
  </script>
</body>
</html>
