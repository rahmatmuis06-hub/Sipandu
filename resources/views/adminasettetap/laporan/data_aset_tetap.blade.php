<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SIPANDU - Laporan Data Aset Tetap</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root {
    --orange: #EA580C;
    --orange-dark: #C2410C;
    --orange-light: #FFF7ED;
    --green: #10B981;
    --amber: #F59E0B;
    --danger: #EF4444;
    --purple: #8B5CF6;
    --radius: 16px;
    --bg: #F4F6FB;
    --surface: #FFFFFF;
    --text: #1E293B;
    --text-muted: #64748B;
    --muted: #94A3B8;
    --border: #E8EDF5;
  }
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

  .main { margin-left: 240px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; }

  .topbar {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 0 28px;
    height: 56px;
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 50;
  }
  .topbar-title { font-size: 16px; font-weight: 700; color: var(--text); }
  .topbar-right { display: flex; align-items: center; gap: 16px; }
  .date-text { font-size: 13px; color: var(--text-muted); font-weight: 500; }
  .btn-keluar {
    display: flex; align-items: center; gap: 6px;
    padding: 7px 14px; border-radius: 8px;
    border: 1px solid var(--border);
    background: var(--surface); color: var(--text-muted);
    font-size: 13px; font-weight: 600; font-family: inherit; cursor: pointer; transition: all .15s;
  }
  .btn-keluar:hover { background: var(--bg); }

  .content { padding: 28px; flex: 1; }

  .page-top {
    display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 24px;
  }
  .page-top h1 { font-size: 22px; font-weight: 800; color: var(--orange-dark); margin-bottom: 4px; }
  .page-top p { font-size: 13px; color: var(--text-muted); }
  .page-actions {
    display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
  }
  .btn-unduh {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 10px 18px; border-radius: 10px;
    background: linear-gradient(135deg, var(--orange), var(--orange-dark));
    color: white; font-size: 13.5px; font-weight: 700;
    font-family: inherit; border: none; cursor: pointer; text-decoration: none;
    box-shadow: 0 4px 14px rgba(234,88,12,.28);
    transition: all .2s;
    white-space: nowrap;
  }
  .btn-unduh:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(234,88,12,.38); }
  .btn-excel {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 10px 18px; border-radius: 10px;
    background: linear-gradient(135deg, #059669, #047857);
    color: white; font-size: 13.5px; font-weight: 700;
    font-family: inherit; border: none; cursor: pointer; text-decoration: none;
    box-shadow: 0 4px 14px rgba(5,150,105,.28);
    transition: all .2s;
    white-space: nowrap;
  }
  .btn-excel:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(5,150,105,.38); }

  .filter-bar {
    background: var(--surface);
    border-radius: var(--radius);
    border: 1px solid var(--border);
    padding: 20px;
    margin-bottom: 24px;
  }
  .filter-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
  .filter-group { display: flex; align-items: center; gap: 8px; }
  .date-range-group {
    display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    background: var(--bg); padding: 4px 12px; border-radius: 10px;
    border: 1.5px solid var(--border);
  }
  .date-range-group label {
    font-size: 12px; font-weight: 700; color: var(--text-muted); white-space: nowrap;
  }
  .date-range-group .filter-input {
    border: none; background: transparent; padding: 6px 4px;
  }
  .date-sep { font-size: 12px; font-weight: 700; color: var(--muted); }
  .btn-filter {
    padding: 10px 18px; border-radius: 10px; border: none;
    background: var(--orange); color: #fff; font-family: inherit;
    font-size: 13px; font-weight: 700; cursor: pointer; transition: all .15s;
  }
  .btn-filter:hover { background: var(--orange-dark); }
  .periode-pill {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 12px; border-radius: 999px;
    background: var(--orange-light); color: var(--orange-dark);
    border: 1px solid #FED7AA; font-size: 12px; font-weight: 700;
  }
  .filter-input {
    padding: 10px 14px; border-radius: 10px;
    border: 1.5px solid var(--border); background: var(--bg);
    font-family: inherit; font-size: 13px; color: var(--text);
    transition: border-color .15s;
  }
  .filter-input:focus { outline: none; border-color: var(--orange); }
  .filter-select {
    padding: 10px 14px; border-radius: 10px;
    border: 1.5px solid var(--border); background: var(--bg);
    font-family: inherit; font-size: 13px; color: var(--text); cursor: pointer;
  }

  .stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
  }
  .stat-card {
    background: var(--surface);
    border-radius: var(--radius);
    padding: 20px 22px;
    border: 1px solid var(--border);
    transition: transform .2s, box-shadow .2s;
  }
  .stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,.06); }
  .stat-header { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; }
  .stat-icon {
    width: 32px; height: 32px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
  }
  .stat-label-sm { font-size: 13px; font-weight: 600; color: var(--text-muted); }
  .stat-value { font-size: 26px; font-weight: 800; margin-bottom: 4px; }
  .stat-sub { font-size: 12px; color: var(--muted); }

  .ic-orange { background: var(--orange-light); }
  .ic-orange svg { fill: var(--orange); }
  .ic-purple { background: #F5F3FF; }
  .ic-purple svg { fill: var(--purple); }
  .ic-green { background: #DCFCE7; }
  .ic-green svg { fill: var(--green); }
  .ic-amber { background: #FEF3C7; }
  .ic-amber svg { fill: var(--amber); }

  .table-card {
    background: var(--surface);
    border-radius: var(--radius);
    border: 1px solid var(--border);
    overflow: hidden;
    margin-bottom: 24px;
  }
  .btn-month-shortcut {
    padding: 10px 14px; border-radius: 10px; border: 1.5px solid #FED7AA;
    background: var(--orange-light); color: var(--orange-dark);
    font-size: 13px; font-weight: 700; text-decoration: none; white-space: nowrap;
  }
  .btn-month-shortcut:hover { background: #FFEDD5; }
  .mini-dl {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 4px 10px; border-radius: 8px;
    font-size: 11px; font-weight: 700; text-decoration: none;
  }
  .mini-dl-pdf { background: #FEE2E2; color: #B91C1C; border: 1px solid #FECACA; }
  .mini-dl-pdf:hover { background: #FECACA; }
  .mini-dl-excel { background: #D1FAE5; color: #047857; border: 1px solid #A7F3D0; }
  .mini-dl-excel:hover { background: #A7F3D0; }
  tfoot td {
    background: #FFF7ED;
    font-weight: 800;
    border-top: 2px solid #FDBA74;
    border-bottom: none;
  }
  .table-toolbar {
    display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
    padding: 16px 20px;
    border-bottom: 1px solid var(--border);
  }
  .table-responsive {
    width: 100%;
    overflow-x: auto;
  }
  table { width: 100%; border-collapse: collapse; white-space: nowrap; }
  thead tr { background: var(--orange-light); }
  th {
    padding: 13px 16px;
    text-align: left;
    font-size: 11px; font-weight: 700;
    color: var(--orange-dark); letter-spacing: .6px; text-transform: uppercase;
    border-bottom: 1.5px solid #FED7AA;
  }
  td {
    padding: 14px 16px;
    font-size: 13px; color: var(--text);
    border-bottom: 1px solid var(--border);
  }
  tr:last-child td { border-bottom: none; }
  tbody tr:hover { background: #F8FAFC; }

  .font-mono { font-family: 'Monaco', 'Consolas', monospace; }
  .text-right { text-align: right; }
  .text-center { text-align: center; }
  .text-green { color: #059669; font-weight: 700; }
  .text-danger { color: #DC2626; font-weight: 700; }
  .text-orange { color: var(--orange-dark); font-weight: 700; }

  .badge-kondisi {
    display: inline-block; padding: 3px 10px; border-radius: 999px;
    font-size: 11px; font-weight: 700;
  }
  .badge-baik { background: #DCFCE7; color: #166534; }
  .badge-ringan { background: #FEF3C7; color: #92400E; }
  .badge-berat { background: #FEE2E2; color: #991B1B; }

  .table-footer {
    display: flex; align-items: center; justify-content: space-between;
    padding: 14px 20px;
    border-top: 1px solid var(--border);
    font-size: 13px; color: var(--muted);
  }

  @media (max-width: 1024px) {
    .main { margin-left: 0 !important; width: 100% !important; }
  }
  @media (max-width: 768px) {
    .main { margin-left: 0 !important; width: 100% !important; padding-top: 65px !important; }
    .topbar { padding: 10px 16px; height: auto; flex-wrap: wrap; gap: 8px; }
    .content { padding: 16px 14px !important; }
    .page-top { flex-direction: column; align-items: stretch; gap: 12px; }
    .page-actions { width: 100%; }
    .btn-unduh, .btn-excel { flex: 1; justify-content: center; }
    .filter-row { flex-direction: column; align-items: stretch; gap: 10px; }
    .filter-group { width: 100%; flex-wrap: wrap; }
    .filter-input, .filter-select { width: 100%; min-width: 0; }
    .date-range-group { width: 100%; }
    .date-range-group .filter-input { width: auto; flex: 1; }
    .table-footer { flex-direction: column; align-items: flex-start; gap: 10px; padding: 14px 16px; }
    th, td { padding: 10px 12px; font-size: 12.5px; }
  }
</style>
</head>
<body>

@include('partials.sidebar')

<main class="main">
  <div class="topbar">
    <span class="topbar-title">Laporan Data Aset Tetap</span>
    <div class="topbar-right">
      <span class="date-text">{{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, DD MMMM YYYY') }}</span>
      <form method="POST" action="{{ route('logout', [], false) }}" style="margin: 0;">
        @csrf
        <button type="submit" class="btn-keluar">Keluar</button>
      </form>
    </div>
  </div>

  <div class="content">
    <div class="page-top">
      <div>
        <h1>Laporan Data Aset Tetap</h1>
        <p>Rekapitulasi master aset tetap, kondisi, lokasi, dan nilai perolehan per periode</p>
        <div style="margin-top:8px;"><span class="periode-pill">Periode: {{ $periodeLabel ?? 'Semua Periode' }}</span></div>
      </div>
      <div class="page-actions">
        <a href="{{ route('adminasettetap.data-bmn-keseluruhan', request()->only(['search', 'kategori', 'kondisi', 'status'])) }}" class="btn-month-shortcut" style="border-color:#BFDBFE; background:#EFF6FF; color:#1D4ED8;">
          Data BMN Keseluruhan
        </a>
        <a href="{{ route('adminasettetap.laporan-data-aset-tetap.pdf', request()->query()) }}" class="btn-unduh" target="_blank">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="white">
            <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/>
          </svg>
          Unduh PDF
        </a>
        <a href="{{ route('adminasettetap.laporan-data-aset-tetap.excel', request()->query()) }}" class="btn-excel">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="white">
            <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm1.5 14.5h-2l-1.5-2.3-1.5 2.3h-2l2.5-3.5L8.7 9.5h2l1.3 2 1.3-2h2l-2.3 3.5 2.5 3.5zM13 9V3.5L18.5 9H13z"/>
          </svg>
          Unduh Excel
        </a>
      </div>
    </div>

    <div class="filter-bar">
      <form method="GET" action="{{ route('adminasettetap.laporan-data-aset-tetap') }}">
        <div class="filter-row">
          <div class="filter-group">
            <input type="text" name="search" class="filter-input" placeholder="Cari kode, NUP, nama aset, merek, lokasi..." value="{{ request('search') }}" style="width: 250px;">
          </div>

          <div class="date-range-group">
            <label for="bulan_mulai">Bulan Mulai</label>
            <input type="month" id="bulan_mulai" name="bulan_mulai" class="filter-input" value="{{ $bulanMulai ?? request('bulan_mulai') }}" max="{{ $bulanSelesai ?? request('bulan_selesai') }}">
            <span class="date-sep">s/d</span>
            <label for="bulan_selesai">Bulan Selesai</label>
            <input type="month" id="bulan_selesai" name="bulan_selesai" class="filter-input" value="{{ $bulanSelesai ?? request('bulan_selesai') }}" min="{{ $bulanMulai ?? request('bulan_mulai') }}">
          </div>

          <div class="filter-group">
            <select name="kategori" class="filter-select" onchange="this.form.submit()">
              <option value="">Semua Kategori</option>
              @foreach($kategoriOptions as $kat)
                <option value="{{ $kat }}" {{ request('kategori') == $kat ? 'selected' : '' }}>{{ $kat }}</option>
              @endforeach
            </select>
          </div>

          <div class="filter-group">
            <select name="kondisi" class="filter-select" onchange="this.form.submit()">
              <option value="">Semua Kondisi</option>
              <option value="Baik" {{ strtolower((string) request('kondisi')) === 'baik' ? 'selected' : '' }}>Baik</option>
              <option value="Rusak Ringan" {{ strtolower((string) request('kondisi')) === 'rusak ringan' ? 'selected' : '' }}>Rusak Ringan</option>
              <option value="Rusak Berat" {{ strtolower((string) request('kondisi')) === 'rusak berat' ? 'selected' : '' }}>Rusak Berat</option>
            </select>
          </div>

          <button type="submit" class="btn-filter">Terapkan</button>

          <a href="{{ route('adminasettetap.laporan-data-aset-tetap', array_merge(request()->except(['bulan_mulai', 'bulan_selesai', 'start_date', 'end_date']), ['bulan_mulai' => now()->format('Y-m'), 'bulan_selesai' => now()->format('Y-m')])) }}" class="btn-month-shortcut">Bulan Ini</a>

          @if(request()->hasAny(['search', 'bulan_mulai', 'bulan_selesai', 'start_date', 'end_date', 'kategori', 'kondisi', 'status']))
            <a href="{{ route('adminasettetap.laporan-data-aset-tetap') }}" class="filter-input" style="background:#FEF2F2;color:#EF4444;text-decoration:none;border-color:#FECACA;font-weight:600;">Reset</a>
          @endif
        </div>
      </form>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon ic-orange">
            <svg width="16" height="16" viewBox="0 0 24 24"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
          </div>
          <span class="stat-label-sm">Bulan &amp; Total Item Aset</span>
        </div>
        <div class="stat-value text-orange">{{ number_format($stats['total_bulan'] ?? count($monthlyRecaps), 0, ',', '.') }} Bulan</div>
        <div class="stat-sub">{{ number_format($stats['total_aset'] ?? 0, 0, ',', '.') }} item ({{ number_format($stats['total_unit'] ?? 0, 0, ',', '.') }} unit)</div>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon ic-purple">
            <svg width="16" height="16" viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>
          </div>
          <span class="stat-label-sm">Total Nilai Perolehan</span>
        </div>
        <div class="stat-value" style="font-size: 22px;">Rp {{ number_format($stats['total_nilai'] ?? 0, 0, ',', '.') }}</div>
        <div class="stat-sub">{{ $periodeLabel ?? 'Semua Periode' }}</div>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon ic-green">
            <svg width="16" height="16" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
          </div>
          <span class="stat-label-sm">Kondisi Baik</span>
        </div>
        <div class="stat-value text-green">{{ number_format($stats['baik'] ?? 0, 0, ',', '.') }}</div>
        <div class="stat-sub">Aset siap pakai sesuai filter</div>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon ic-amber">
            <svg width="16" height="16" viewBox="0 0 24 24"><path d="M12 2L1 21h22L12 2zm1 14h-2v2h2v-2zm0-6h-2v4h2v-4z"/></svg>
          </div>
          <span class="stat-label-sm">Rusak Ringan / Berat</span>
        </div>
        <div class="stat-value" style="font-size: 22px;">
          <span style="color:#D97706;">{{ number_format($stats['rusak_ringan'] ?? 0, 0, ',', '.') }}</span>
          <span style="color:var(--muted);margin:0 4px;">/</span>
          <span class="text-danger">{{ number_format($stats['rusak_berat'] ?? 0, 0, ',', '.') }}</span>
        </div>
        <div class="stat-sub">Perlu perhatian / pemeliharaan</div>
      </div>
    </div>

    @if(count($monthlyRecaps) > 1)
    <div class="table-card">
      <div class="table-toolbar">
        <span style="font-size:14px;color:var(--orange-dark);font-weight:800;">Ringkasan Rekap Per Bulan</span>
        <span class="periode-pill">Periode: {{ $periodeLabel ?? 'Semua Periode' }}</span>
      </div>
      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Bulan</th>
              <th class="text-center">Item Aset</th>
              <th class="text-center">Total Unit</th>
              <th class="text-center">Baik</th>
              <th class="text-center">Rusak Ringan</th>
              <th class="text-center">Rusak Berat</th>
              <th class="text-center">Keluar / Mutasi</th>
              <th class="text-right">Nilai Perolehan</th>
              <th class="text-center">Unduh Khusus Bulan</th>
            </tr>
          </thead>
          <tbody>
            @foreach($monthlyRecaps as $recap)
              @php
                $monthQuery = array_merge(request()->except(['bulan_mulai', 'bulan_selesai', 'start_date', 'end_date']), [
                    'bulan_mulai' => $recap['bulan'],
                    'bulan_selesai' => $recap['bulan'],
                ]);
              @endphp
              <tr>
                <td>{{ $loop->iteration }}</td>
                <td><strong>{{ $recap['label'] }}</strong></td>
                <td class="text-center">{{ number_format($recap['total_aset'], 0, ',', '.') }}</td>
                <td class="text-center font-mono">{{ number_format($recap['total_unit'], 0, ',', '.') }}</td>
                <td class="text-center text-green">{{ number_format($recap['baik'], 0, ',', '.') }}</td>
                <td class="text-center" style="color:#D97706;font-weight:700;">{{ number_format($recap['rusak_ringan'], 0, ',', '.') }}</td>
                <td class="text-center text-danger">{{ number_format($recap['rusak_berat'], 0, ',', '.') }}</td>
                <td class="text-center font-mono">{{ number_format($recap['keluar_bulan'], 0, ',', '.') }} / {{ number_format($recap['mutasi_bulan'], 0, ',', '.') }}</td>
                <td class="text-right font-mono text-orange">Rp {{ number_format($recap['total_nilai'], 0, ',', '.') }}</td>
                <td class="text-center">
                  <a href="{{ route('adminasettetap.laporan-data-aset-tetap.pdf', $monthQuery) }}" class="mini-dl mini-dl-pdf" target="_blank">PDF</a>
                  <a href="{{ route('adminasettetap.laporan-data-aset-tetap.excel', $monthQuery) }}" class="mini-dl mini-dl-excel">Excel</a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
    @endif

    @forelse($monthlyRecaps as $recap)
      @php
        $monthQuery = array_merge(request()->except(['bulan_mulai', 'bulan_selesai', 'start_date', 'end_date']), [
            'bulan_mulai' => $recap['bulan'],
            'bulan_selesai' => $recap['bulan'],
        ]);
        $rows = $recap['web_items'] ?? $recap['items'];
      @endphp
      <div class="table-card">
        <div class="table-toolbar">
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <strong style="font-size:15px;color:var(--orange-dark);">Rekap Bulan {{ $recap['label'] }}</strong>
            <span class="periode-pill">Periode: {{ $recap['label'] }}</span>
            <span style="font-size:12px;color:var(--text-muted);font-weight:600;">
              {{ number_format($recap['total_aset'], 0, ',', '.') }} item ({{ number_format($recap['total_unit'], 0, ',', '.') }} unit) · Keluar: {{ $recap['keluar_bulan'] }} · Mutasi: {{ $recap['mutasi_bulan'] }}
            </span>
          </div>
          <div style="display:flex;align-items:center;gap:6px;">
            <a href="{{ route('adminasettetap.laporan-data-aset-tetap.pdf', $monthQuery) }}" class="mini-dl mini-dl-pdf" target="_blank">Unduh PDF {{ $recap['label'] }}</a>
            <a href="{{ route('adminasettetap.laporan-data-aset-tetap.excel', $monthQuery) }}" class="mini-dl mini-dl-excel">Unduh Excel {{ $recap['label'] }}</a>
          </div>
        </div>

        @if(!empty($recap['web_truncated']))
          <div style="padding:10px 20px;background:#FFFBEB;border-bottom:1px solid #FDE68A;color:#92400E;font-size:12px;font-weight:600;">
            Menampilkan {{ number_format($webMonthLimit ?? 100, 0, ',', '.') }} item pertama dari {{ number_format($recap['total_aset'], 0, ',', '.') }} item pada bulan {{ $recap['label'] }}. Gunakan tombol <strong>Unduh Excel</strong> untuk data lengkap seluruh baris.
          </div>
        @endif

        <div class="table-responsive">
          <table>
            <thead>
              <tr>
                <th>No</th>
                <th>Kode / NUP</th>
                <th>Nama Barang</th>
                <th>Merek</th>
                <th>Kategori</th>
                <th>Tgl Perolehan</th>
                <th class="text-center">Kondisi</th>
                <th>Lokasi</th>
                <th class="text-center">Jumlah</th>
                <th class="text-right">Nilai Perolehan</th>
              </tr>
            </thead>
            <tbody>
              @forelse($rows as $item)
                @php
                  $kondisiLower = strtolower((string) ($item->kondisi ?? ''));
                  $badgeClass = $kondisiLower === 'baik'
                      ? 'badge-baik'
                      : ($kondisiLower === 'rusak ringan' ? 'badge-ringan' : 'badge-berat');
                  $tglTampil = $item->tanggal_perolehan
                      ? \Carbon\Carbon::parse($item->tanggal_perolehan)->format('d/m/Y')
                      : ($item->tanggal_input ? \Carbon\Carbon::parse($item->tanggal_input)->format('d/m/Y') : '-');
                @endphp
                <tr>
                  <td>{{ $loop->iteration }}</td>
                  <td class="font-mono">
                    <strong>{{ $item->kode_barang ?? '-' }}</strong>
                    @if(!empty($item->nup))
                      <span style="color:var(--muted);">/ NUP {{ $item->nup }}</span>
                    @endif
                  </td>
                  <td>{{ Str::limit($item->nama_barang ?? '-', 38) }}</td>
                  <td>{{ $item->merek ?? '-' }}</td>
                  <td>{{ $item->kategori ?? '-' }}</td>
                  <td>{{ $tglTampil }}</td>
                  <td class="text-center">
                    <span class="badge-kondisi {{ $badgeClass }}">{{ $item->kondisi ?? '-' }}</span>
                  </td>
                  <td>{{ Str::limit($item->lokasi ?? '-', 28) }}</td>
                  <td class="text-center"><strong>{{ number_format($item->jumlah ?? 1, 0, ',', '.') }}</strong></td>
                  <td class="text-right font-mono text-orange">Rp {{ number_format($item->nilai_perolehan ?? 0, 0, ',', '.') }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="10" style="text-align:center; padding:36px; color:var(--muted);">
                    Tidak ada aset tetap yang dicatat pada bulan {{ $recap['label'] }}.
                  </td>
                </tr>
              @endforelse
            </tbody>
            @if($recap['items']->isNotEmpty())
            <tfoot>
              <tr>
                <td colspan="8" class="text-right">SUBTOTAL {{ strtoupper($recap['label']) }}</td>
                <td class="text-center">{{ number_format($recap['total_unit'], 0, ',', '.') }}</td>
                <td class="text-right font-mono text-orange">Rp {{ number_format($recap['total_nilai'], 0, ',', '.') }}</td>
              </tr>
            </tfoot>
            @endif
          </table>
        </div>
      </div>
    @empty
      <div class="table-card" style="padding:48px;text-align:center;color:var(--muted);">
        Belum ada data rekap aset tetap pada periode atau filter yang dipilih.
      </div>
    @endforelse
  </div>
</main>

<script>
  (function () {
    const startInput = document.getElementById('bulan_mulai');
    const endInput = document.getElementById('bulan_selesai');
    if (!startInput || !endInput) return;

    startInput.addEventListener('change', function () {
      endInput.min = this.value || '';
      if (this.value && endInput.value && endInput.value < this.value) {
        endInput.value = this.value;
      }
    });

    endInput.addEventListener('change', function () {
      startInput.max = this.value || '';
      if (this.value && startInput.value && startInput.value > this.value) {
        startInput.value = this.value;
      }
    });
  })();
</script>

</body>
</html>
