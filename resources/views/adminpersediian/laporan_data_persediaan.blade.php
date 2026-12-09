<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SIPANDU - Laporan Data Persediaan</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root {
    --blue: #2563EB;
    --blue-dark: #1E40AF;
    --blue-light: #EFF6FF;
    --green: #10B981;
    --danger: #EF4444;
    --amber: #F59E0B;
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
  .page-top h1 { font-size: 22px; font-weight: 800; color: var(--blue-dark); margin-bottom: 4px; }
  .page-top p { font-size: 13px; color: var(--text-muted); }
  .page-actions {
    display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
  }
  .btn-unduh {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 10px 18px; border-radius: 10px;
    background: linear-gradient(135deg, var(--blue), var(--blue-dark));
    color: white; font-size: 13.5px; font-weight: 700;
    font-family: inherit; border: none; cursor: pointer; text-decoration: none;
    box-shadow: 0 4px 14px rgba(37,99,235,.28);
    transition: all .2s;
    white-space: nowrap;
  }
  .btn-unduh:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(37,99,235,.38); }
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
    background: var(--blue); color: #fff; font-family: inherit;
    font-size: 13px; font-weight: 700; cursor: pointer; transition: all .15s;
  }
  .btn-filter:hover { background: var(--blue-dark); }
  .periode-pill {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 12px; border-radius: 999px;
    background: var(--blue-light); color: var(--blue-dark);
    border: 1px solid #BFDBFE; font-size: 12px; font-weight: 700;
  }
  .filter-input {
    padding: 10px 14px; border-radius: 10px;
    border: 1.5px solid var(--border); background: var(--bg);
    font-family: inherit; font-size: 13px; color: var(--text);
    transition: border-color .15s;
  }
  .filter-input:focus { outline: none; border-color: var(--blue); }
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

  .ic-blue { background: var(--blue-light); }
  .ic-blue svg { fill: var(--blue); }
  .ic-green { background: #DCFCE7; }
  .ic-green svg { fill: var(--green); }
  .ic-amber { background: #FEF3C7; }
  .ic-amber svg { fill: var(--amber); }
  .ic-purple { background: #F5F3FF; }
  .ic-purple svg { fill: var(--purple); }

  .table-card {
    background: var(--surface);
    border-radius: var(--radius);
    border: 1px solid var(--border);
    overflow: hidden;
    margin-bottom: 24px;
  }
  .btn-month-shortcut {
    padding: 10px 14px; border-radius: 10px; border: 1.5px solid #BFDBFE;
    background: var(--blue-light); color: var(--blue-dark);
    font-size: 13px; font-weight: 700; text-decoration: none; white-space: nowrap;
  }
  .btn-month-shortcut:hover { background: #DBEAFE; }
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
    background: #EFF6FF;
    font-weight: 800;
    border-top: 2px solid #93C5FD;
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
  thead tr { background: var(--blue-light); }
  th {
    padding: 13px 16px;
    text-align: left;
    font-size: 11px; font-weight: 700;
    color: var(--blue-dark); letter-spacing: .6px; text-transform: uppercase;
    border-bottom: 1.5px solid #BFDBFE;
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
  .text-blue { color: var(--blue-dark); font-weight: 700; }

  .badge-stok {
    display: inline-block; padding: 3px 9px; border-radius: 999px;
    font-size: 11px; font-weight: 700; margin-left: 6px;
  }
  .badge-tersedia { background: #DCFCE7; color: #166534; }
  .badge-menipis { background: #FEF3C7; color: #92400E; }
  .badge-habis { background: #FEE2E2; color: #991B1B; }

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
    .btn-unduh { justify-content: center; }
    .filter-row { flex-direction: column; align-items: stretch; gap: 10px; }
    .filter-group { width: 100%; flex-wrap: wrap; }
    .filter-input, .filter-select { width: 100%; min-width: 0; }
    .date-range-group { width: 100%; }
    .date-range-group .filter-input { width: auto; flex: 1; }
    .table-footer { flex-direction: column; align-items: flex-start; gap: 10px; padding: 14px 16px; }
    th, td { padding: 10px 12px; font-size: 12.5px; }
  }

  .btn-kartu {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 10px 18px; border-radius: 10px;
    background: linear-gradient(135deg, #7C3AED, #5B21B6);
    color: white; font-size: 13.5px; font-weight: 700;
    font-family: inherit; border: none; cursor: pointer; text-decoration: none;
    box-shadow: 0 4px 14px rgba(124,58,237,.28);
    transition: all .2s;
    white-space: nowrap;
  }
  .btn-kartu:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(124,58,237,.38); }

  .kartu-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.52);
    z-index: 999;
    align-items: center;
    justify-content: center;
    padding: 16px;
  }
  .kartu-modal-overlay.show { display: flex; }
  .kartu-modal-card {
    width: 100%;
    max-width: 540px;
    background: #FFFFFF;
    border-radius: 16px;
    border: 1px solid var(--border);
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
    overflow: hidden;
  }
  .kartu-modal-head {
    padding: 18px 22px;
    background: linear-gradient(135deg, #F5F3FF, #EEF2FF);
    border-bottom: 1px solid #DDD6FE;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }
  .kartu-modal-body { padding: 20px 22px; display: flex; flex-direction: column; gap: 14px; }
  .kartu-modal-foot {
    padding: 14px 22px;
    background: #F8FAFC;
    border-top: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    flex-wrap: wrap;
  }
  .kartu-label { display: block; font-size: 12.5px; font-weight: 700; color: var(--text); margin-bottom: 6px; }
  .kartu-scope-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
  .kartu-scope-opt {
    display: flex; align-items: center; gap: 8px;
    padding: 10px 12px; border-radius: 10px;
    border: 1.5px solid var(--border); background: var(--bg);
    font-size: 13px; font-weight: 700; cursor: pointer;
  }
  .kartu-scope-opt.active { border-color: #7C3AED; background: #F5F3FF; color: #5B21B6; }
</style>
</head>
<body>

@include('partials.sidebar')

<main class="main">
  <div class="topbar">
    <span class="topbar-title">Laporan Data Persediaan</span>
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
        <h1>Laporan Data Persediaan</h1>
        <p>Rekapitulasi stok persediaan, mutasi masuk/keluar, dan nilai persediaan berdasarkan rentang bulan</p>
        <div style="margin-top:8px;"><span class="periode-pill">Periode: {{ $periodeLabel ?? 'Semua Periode' }}</span></div>
      </div>
      <div class="page-actions">
        <a href="{{ route('adminpersediaan.laporan-data-persediaan.pdf', request()->query()) }}" class="btn-unduh" target="_blank">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="white">
            <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/>
          </svg>
          Unduh PDF
        </a>
        <a href="{{ route('adminpersediaan.laporan-data-persediaan.excel', request()->query()) }}" class="btn-excel">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="white">
            <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm1.5 14.5h-2l-1.5-2.3-1.5 2.3h-2l2.5-3.5L8.7 9.5h2l1.3 2 1.3-2h2l-2.3 3.5 2.5 3.5zM13 9V3.5L18.5 9H13z"/>
          </svg>
          Unduh Excel
        </a>
        <button type="button" class="btn-kartu" onclick="openKartuPersediaanModal()">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="white">
            <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-2 10H7v-2h10v2zm0-4H7V7h10v2zm-4 8H7v-2h6v2z"/>
          </svg>
          Kartu Persediaan
        </button>
      </div>
    </div>

    <div class="filter-bar">
      <form method="GET" action="{{ route('adminpersediaan.laporan-data-persediaan') }}">
        <div class="filter-row">
          <div class="filter-group">
            <input type="text" name="search" class="filter-input" placeholder="Cari kode, nama barang, kategori..." value="{{ request('search') }}" style="width: 240px;">
          </div>

          <div class="date-range-group">
            <label for="bulan_mulai">Bulan Mulai</label>
            <input type="month" id="bulan_mulai" name="bulan_mulai" class="filter-input" value="{{ $bulanMulai ?? request('bulan_mulai') }}" max="{{ $bulanSelesai ?? request('bulan_selesai') }}">
            <span class="date-sep">s/d</span>
            <label for="bulan_selesai">Bulan Selesai</label>
            <input type="month" id="bulan_selesai" name="bulan_selesai" class="filter-input" value="{{ $bulanSelesai ?? request('bulan_selesai') }}" min="{{ $bulanMulai ?? request('bulan_mulai') }}">
          </div>

          <div class="filter-group">
            <select name="kode_kategori" class="filter-select" onchange="this.form.submit()">
              <option value="">Semua Kategori</option>
              @foreach($kategoriOptions as $kategori)
                <option value="{{ $kategori->kode_kategori }}" {{ request('kode_kategori') == $kategori->kode_kategori ? 'selected' : '' }}>
                  {{ $kategori->kategori ?? $kategori->kode_kategori }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="filter-group">
            <select name="stok_status" class="filter-select" onchange="this.form.submit()">
              <option value="">Semua Status Stok</option>
              <option value="tersedia" {{ request('stok_status') === 'tersedia' ? 'selected' : '' }}>Tersedia (&gt; 5)</option>
              <option value="menipis" {{ request('stok_status') === 'menipis' ? 'selected' : '' }}>Menipis (1 - 5)</option>
              <option value="habis" {{ request('stok_status') === 'habis' ? 'selected' : '' }}>Habis (0)</option>
            </select>
          </div>

          <button type="submit" class="btn-filter">Terapkan</button>

          <a href="{{ route('adminpersediaan.laporan-data-persediaan', array_merge(request()->except(['bulan_mulai', 'bulan_selesai']), ['bulan_mulai' => now()->format('Y-m'), 'bulan_selesai' => now()->format('Y-m')])) }}" class="btn-month-shortcut">Bulan Ini</a>

          @if(request()->hasAny(['search', 'bulan_mulai', 'bulan_selesai', 'kode_kategori', 'kategori', 'stok_status']))
            <a href="{{ route('adminpersediaan.laporan-data-persediaan') }}" class="filter-input" style="background:#FEF2F2;color:#EF4444;text-decoration:none;border-color:#FECACA;font-weight:600;">Reset</a>
          @endif
        </div>
      </form>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon ic-blue">
            <svg width="16" height="16" viewBox="0 0 24 24"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
          </div>
          <span class="stat-label-sm">Jumlah Bulan &amp; Jenis</span>
        </div>
        <div class="stat-value text-blue">{{ number_format($stats['total_bulan'] ?? count($monthlyRecaps), 0, ',', '.') }} Bulan</div>
        <div class="stat-sub">{{ number_format($stats['total_jenis'] ?? 0, 0, ',', '.') }} jenis | Menipis: {{ number_format($stats['stok_menipis'] ?? 0, 0, ',', '.') }} | Habis: {{ number_format($stats['stok_habis'] ?? 0, 0, ',', '.') }}</div>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon ic-green">
            <svg width="16" height="16" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-2 10h-4v4h-2v-4H7v-2h4V7h2v4h4v2z"/></svg>
          </div>
          <span class="stat-label-sm">Stok Akhir Periode</span>
        </div>
        <div class="stat-value text-green">{{ number_format($stats['total_stok'] ?? 0, 0, ',', '.') }}</div>
        <div class="stat-sub">Posisi stok akhir bulan terakhir</div>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon ic-amber">
            <svg width="16" height="16" viewBox="0 0 24 24"><path d="M7 10l5 5 5-5H7z"/></svg>
          </div>
          <span class="stat-label-sm">Total Mutasi Periode</span>
        </div>
        <div class="stat-value" style="font-size: 22px;">
          <span class="text-green">+{{ number_format($stats['total_masuk_periode'] ?? 0, 0, ',', '.') }}</span>
          <span style="color:var(--muted);margin:0 4px;">/</span>
          <span class="text-danger">-{{ number_format($stats['total_keluar_periode'] ?? 0, 0, ',', '.') }}</span>
        </div>
        <div class="stat-sub">{{ $periodeLabel ?? 'Semua Periode' }}</div>
      </div>

      <div class="stat-card">
        <div class="stat-header">
          <div class="stat-icon ic-purple">
            <svg width="16" height="16" viewBox="0 0 24 24"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>
          </div>
          <span class="stat-label-sm">Nilai Akhir Periode</span>
        </div>
        <div class="stat-value" style="font-size: 22px;">Rp {{ number_format($stats['total_nilai'] ?? 0, 0, ',', '.') }}</div>
        <div class="stat-sub">Cut-off akhir bulan terakhir</div>
      </div>
    </div>

    @if(count($monthlyRecaps) > 1)
    <div class="table-card">
      <div class="table-toolbar">
        <span style="font-size:14px;color:var(--blue-dark);font-weight:800;">Ringkasan Rekap Per Bulan</span>
        <span class="periode-pill">Periode: {{ $periodeLabel ?? 'Semua Periode' }}</span>
      </div>
      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Bulan</th>
              <th class="text-center">Jenis Barang</th>
              <th class="text-center">Saldo Awal</th>
              <th class="text-center">Masuk</th>
              <th class="text-center">Keluar</th>
              <th class="text-center">Stok Akhir</th>
              <th class="text-right">Nilai Akhir</th>
              <th class="text-center">Unduh Khusus Bulan</th>
            </tr>
          </thead>
          <tbody>
            @foreach($monthlyRecaps as $recap)
              @php
                $monthQuery = array_merge(request()->except(['bulan_mulai', 'bulan_selesai']), [
                    'bulan_mulai' => $recap['bulan'],
                    'bulan_selesai' => $recap['bulan'],
                ]);
              @endphp
              <tr>
                <td>{{ $loop->iteration }}</td>
                <td><strong>{{ $recap['label'] }}</strong></td>
                <td class="text-center">{{ number_format($recap['total_jenis'], 0, ',', '.') }}</td>
                <td class="text-center font-mono">{{ number_format($recap['total_saldo_awal'], 0, ',', '.') }}</td>
                <td class="text-center text-green">+{{ number_format($recap['total_masuk'], 0, ',', '.') }}</td>
                <td class="text-center text-danger">-{{ number_format($recap['total_keluar'], 0, ',', '.') }}</td>
                <td class="text-center"><strong>{{ number_format($recap['total_stok_akhir'], 0, ',', '.') }}</strong></td>
                <td class="text-right font-mono text-blue">Rp {{ number_format($recap['total_nilai_akhir'], 0, ',', '.') }}</td>
                <td class="text-center">
                  <a href="{{ route('adminpersediaan.laporan-data-persediaan.pdf', $monthQuery) }}" class="mini-dl mini-dl-pdf" target="_blank">PDF</a>
                  <a href="{{ route('adminpersediaan.laporan-data-persediaan.excel', $monthQuery) }}" class="mini-dl mini-dl-excel">Excel</a>
                </td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr>
              <td colspan="2" class="text-right">TOTAL PERIODE ({{ count($monthlyRecaps) }} BULAN)</td>
              <td class="text-center">{{ number_format($stats['total_jenis'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-center font-mono">{{ number_format($monthlyRecaps[0]['total_saldo_awal'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-center text-green">+{{ number_format($stats['total_masuk_periode'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-center text-danger">-{{ number_format($stats['total_keluar_periode'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-center"><strong>{{ number_format($stats['total_stok'] ?? 0, 0, ',', '.') }}</strong></td>
              <td class="text-right font-mono text-blue">Rp {{ number_format($stats['total_nilai'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-center">-</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
    @endif

    @forelse($monthlyRecaps as $recap)
      @php
        $monthQuery = array_merge(request()->except(['bulan_mulai', 'bulan_selesai']), [
            'bulan_mulai' => $recap['bulan'],
            'bulan_selesai' => $recap['bulan'],
        ]);
      @endphp
      <div class="table-card">
        <div class="table-toolbar">
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <strong style="font-size:15px;color:var(--blue-dark);">Rekap Bulan {{ $recap['label'] }}</strong>
            <span class="periode-pill">Periode: {{ $recap['label'] }}</span>
            <span style="font-size:12px;color:var(--text-muted);font-weight:600;">{{ number_format($recap['total_jenis'], 0, ',', '.') }} jenis barang</span>
          </div>
          <div style="display:flex;align-items:center;gap:6px;">
            <a href="{{ route('adminpersediaan.laporan-data-persediaan.pdf', $monthQuery) }}" class="mini-dl mini-dl-pdf" target="_blank">Unduh PDF {{ $recap['label'] }}</a>
            <a href="{{ route('adminpersediaan.laporan-data-persediaan.excel', $monthQuery) }}" class="mini-dl mini-dl-excel">Unduh Excel {{ $recap['label'] }}</a>
          </div>
        </div>

        <div class="table-responsive">
          <table>
            <thead>
              <tr>
                <th>No</th>
                <th>Kode Barang</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Satuan</th>
                <th class="text-center">Saldo Awal</th>
                <th class="text-center">Masuk</th>
                <th class="text-center">Keluar</th>
                <th class="text-center">Stok Akhir</th>
                <th class="text-right">Nilai Akhir</th>
                <th class="text-center">Kartu</th>
              </tr>
            </thead>
            <tbody>
              @forelse($recap['items'] as $item)
                @php
                  $stokQty = (int) ($item->stok_akhir ?? 0);
                  $statusClass = $stokQty <= 0 ? 'badge-habis' : ($stokQty <= 5 ? 'badge-menipis' : 'badge-tersedia');
                  $statusLabel = $item->status_stok ?? ($stokQty <= 0 ? 'Habis' : ($stokQty <= 5 ? 'Menipis' : 'Tersedia'));
                @endphp
                <tr>
                  <td>{{ $loop->iteration }}</td>
                  <td class="font-mono"><strong>{{ $item->kode_unik_barang }}</strong></td>
                  <td>{{ Str::limit($item->nama_barang ?? '-', 40) }}</td>
                  <td>{{ $item->kategori ?? '-' }}</td>
                  <td>{{ $item->satuan ?? '-' }}</td>
                  <td class="text-center font-mono">{{ number_format($item->saldo_awal ?? 0, 0, ',', '.') }}</td>
                  <td class="text-center text-green">+{{ number_format($item->masuk_periode ?? 0, 0, ',', '.') }}</td>
                  <td class="text-center text-danger">-{{ number_format($item->keluar_periode ?? 0, 0, ',', '.') }}</td>
                  <td class="text-center">
                    <strong>{{ number_format($stokQty, 0, ',', '.') }}</strong>
                    <span class="badge-stok {{ $statusClass }}">{{ $statusLabel }}</span>
                  </td>
                  <td class="text-right font-mono text-blue">Rp {{ number_format($item->nilai_akhir ?? 0, 0, ',', '.') }}</td>
                  <td class="text-center">
                    <button type="button" class="mini-dl" style="background:#F5F3FF;color:#5B21B6;border:1px solid #DDD6FE;cursor:pointer;"
                      onclick="openKartuPersediaanModal({{ (int) $item->id }})">
                      Kartu
                    </button>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="11" style="text-align:center; padding:36px; color:var(--muted);">
                    Tidak ada data persediaan pada bulan {{ $recap['label'] }}.
                  </td>
                </tr>
              @endforelse
            </tbody>
            @if($recap['items']->isNotEmpty())
            <tfoot>
              <tr>
                <td colspan="5" class="text-right">SUBTOTAL {{ strtoupper($recap['label']) }}</td>
                <td class="text-center font-mono">{{ number_format($recap['total_saldo_awal'], 0, ',', '.') }}</td>
                <td class="text-center text-green">+{{ number_format($recap['total_masuk'], 0, ',', '.') }}</td>
                <td class="text-center text-danger">-{{ number_format($recap['total_keluar'], 0, ',', '.') }}</td>
                <td class="text-center">{{ number_format($recap['total_stok_akhir'], 0, ',', '.') }}</td>
                <td class="text-right font-mono text-blue">Rp {{ number_format($recap['total_nilai_akhir'], 0, ',', '.') }}</td>
                <td class="text-center">-</td>
              </tr>
            </tfoot>
            @endif
          </table>
        </div>
      </div>
    @empty
      <div class="table-card" style="padding:48px;text-align:center;color:var(--muted);">
        Belum ada data rekap persediaan pada periode atau filter yang dipilih.
      </div>
    @endforelse
  </div>
</main>

{{-- MODAL KARTU PERSEDIAAN --}}
<div id="kartuPersediaanModal" class="kartu-modal-overlay" onclick="if (event.target === this) closeKartuPersediaanModal()">
  <div class="kartu-modal-card">
    <div class="kartu-modal-head">
      <div>
        <div style="font-size: 16px; font-weight: 800; color: #4C1D95;">Unduh Kartu Persediaan Barang</div>
        <div style="font-size: 12px; color: #6D28D9; margin-top: 2px;">Format BPMP Provinsi Gorontalo dengan TTD Kasubag &amp; Pengelola Persediaan</div>
      </div>
      <button type="button" onclick="closeKartuPersediaanModal()" style="width: 32px; height: 32px; border-radius: 8px; border: 1px solid #DDD6FE; background: #fff; color: #64748B; font-size: 18px; line-height: 1; cursor: pointer;">&times;</button>
    </div>

    <div class="kartu-modal-body">
      <div>
        <span class="kartu-label">Cakupan Barang</span>
        <div class="kartu-scope-row">
          <label class="kartu-scope-opt active" id="optScopeSingle" onclick="toggleKartuScope('single')">
            <input type="radio" name="kartu_scope" value="single" checked>
            <span>Per Barang Tertentu</span>
          </label>
          <label class="kartu-scope-opt" id="optScopeAll" onclick="toggleKartuScope('all')">
            <input type="radio" name="kartu_scope" value="all">
            <span>Semua Barang</span>
          </label>
        </div>
      </div>

      <div id="kartuBarangWrap">
        <label for="kartuBarangFilter" class="kartu-label">Pilih Barang Persediaan</label>
        <input type="text" id="kartuBarangFilter" class="filter-input" style="width: 100%; margin-bottom: 8px;" placeholder="Ketik nama atau kode barang untuk memfilter..." oninput="filterKartuBarangOptions()">
        <select id="kartu_persediaan_id" class="filter-select" style="width: 100%;"></select>
      </div>

      <div id="kartuAllNote" style="display: none; padding: 10px 12px; border-radius: 10px; background: #EFF6FF; border: 1px solid #BFDBFE; color: #1E40AF; font-size: 12px; line-height: 1.5;">
        Seluruh barang persediaan (mengikuti filter kategori/pencarian yang sedang aktif) akan dicetak <strong>1 halaman per barang</strong> pada PDF dan <strong>1 worksheet per barang</strong> pada Excel.
      </div>

      <div>
        <label for="kartu_tahun" class="kartu-label">Periode Tahun Kartu</label>
        <select id="kartu_tahun" class="filter-select" style="width: 100%;">
          <option value="all">Semua Tahun</option>
          @foreach(($tahunOptions ?? [now()->year]) as $th)
            <option value="{{ $th }}" {{ (int) $th === (int) now()->year ? 'selected' : '' }}>Tahun {{ $th }}</option>
          @endforeach
        </select>
      </div>

      <div style="padding: 10px 12px; border-radius: 10px; background: #F8FAFC; border: 1px solid var(--border); color: var(--text-muted); font-size: 11.5px; line-height: 1.5;">
        Tanda tangan <strong>Atasan Langsung</strong> diisi otomatis dari profil akun <strong>Kasubag</strong>, dan <strong>Pengelola Persediaan</strong> dari akun <strong>Admin Persediaan</strong>.
      </div>

      <div id="kartuModalError" style="display: none; padding: 8px 10px; border-radius: 8px; background: #FEF2F2; border: 1px solid #FECACA; color: #DC2626; font-size: 12px; font-weight: 600;"></div>
    </div>

    <div class="kartu-modal-foot">
      <button type="button" class="btn-keluar" onclick="closeKartuPersediaanModal()">Batal</button>
      <button type="button" class="btn-unduh" onclick="submitKartuPersediaan('pdf')">Unduh PDF</button>
      <button type="button" class="btn-excel" onclick="submitKartuPersediaan('excel')">Unduh Excel</button>
    </div>
  </div>
</div>

<script>
  const KARTU_BARANG_LIST = @json($kartuBarangOptions ?? []);
  const KARTU_PDF_URL = @json(route('adminpersediaan.kartu-persediaan.pdf'), JSON_UNESCAPED_SLASHES);
  const KARTU_EXCEL_URL = @json(route('adminpersediaan.kartu-persediaan.excel'), JSON_UNESCAPED_SLASHES);
  let activeKartuScope = 'single';

  function renderKartuBarangSelect(selectedId = '') {
    const selectEl = document.getElementById('kartu_persediaan_id');
    const filterEl = document.getElementById('kartuBarangFilter');
    if (!selectEl) return;

    const kw = (filterEl ? filterEl.value : '').trim().toLowerCase();
    const currentVal = selectedId ? String(selectedId) : String(selectEl.value || '');
    const filtered = KARTU_BARANG_LIST.filter(item => {
      if (!kw) return true;
      return String(item.nama_barang || '').toLowerCase().includes(kw)
        || String(item.kode_unik_barang || '').toLowerCase().includes(kw)
        || String(item.kode_barang || '').toLowerCase().includes(kw);
    });

    selectEl.innerHTML = '';
    if (filtered.length === 0) {
      const emptyOpt = document.createElement('option');
      emptyOpt.value = '';
      emptyOpt.textContent = '-- Barang tidak ditemukan --';
      selectEl.appendChild(emptyOpt);
      return;
    }

    const placeholderOpt = document.createElement('option');
    placeholderOpt.value = '';
    placeholderOpt.textContent = '-- Pilih Barang Persediaan --';
    selectEl.appendChild(placeholderOpt);

    filtered.forEach(item => {
      const opt = document.createElement('option');
      opt.value = String(item.id);
      opt.textContent = `${item.kode_unik_barang || item.kode_barang} - ${item.nama_barang} (${item.satuan || 'Unit'})`;
      if (String(item.id) === currentVal) {
        opt.selected = true;
      }
      selectEl.appendChild(opt);
    });
  }

  function filterKartuBarangOptions() {
    renderKartuBarangSelect();
  }

  function toggleKartuScope(scope) {
    activeKartuScope = scope === 'all' ? 'all' : 'single';
    const singleOpt = document.getElementById('optScopeSingle');
    const allOpt = document.getElementById('optScopeAll');
    const barangWrap = document.getElementById('kartuBarangWrap');
    const allNote = document.getElementById('kartuAllNote');
    const errEl = document.getElementById('kartuModalError');

    if (errEl) errEl.style.display = 'none';
    if (singleOpt && allOpt) {
      singleOpt.classList.toggle('active', activeKartuScope === 'single');
      allOpt.classList.toggle('active', activeKartuScope === 'all');
      const rSingle = singleOpt.querySelector('input[type="radio"]');
      const rAll = allOpt.querySelector('input[type="radio"]');
      if (rSingle) rSingle.checked = activeKartuScope === 'single';
      if (rAll) rAll.checked = activeKartuScope === 'all';
    }
    if (barangWrap) barangWrap.style.display = activeKartuScope === 'single' ? 'block' : 'none';
    if (allNote) allNote.style.display = activeKartuScope === 'all' ? 'block' : 'none';
  }

  function openKartuPersediaanModal(persediaanId = null) {
    const modal = document.getElementById('kartuPersediaanModal');
    const filterEl = document.getElementById('kartuBarangFilter');
    const errEl = document.getElementById('kartuModalError');
    if (filterEl) filterEl.value = '';
    if (errEl) errEl.style.display = 'none';

    if (persediaanId) {
      toggleKartuScope('single');
      renderKartuBarangSelect(persediaanId);
    } else {
      toggleKartuScope('single');
      renderKartuBarangSelect();
    }

    if (modal) {
      modal.classList.add('show');
    }
  }

  function closeKartuPersediaanModal() {
    const modal = document.getElementById('kartuPersediaanModal');
    if (modal) modal.classList.remove('show');
  }

  function submitKartuPersediaan(format) {
    const errEl = document.getElementById('kartuModalError');
    const tahun = document.getElementById('kartu_tahun')?.value || 'all';
    const selectEl = document.getElementById('kartu_persediaan_id');
    const params = new URLSearchParams();
    params.set('tahun', tahun);

    if (activeKartuScope === 'single') {
      const pid = selectEl ? selectEl.value : '';
      if (!pid) {
        if (errEl) {
          errEl.textContent = 'Silakan pilih barang persediaan terlebih dahulu atau pilih Semua Barang.';
          errEl.style.display = 'block';
        }
        return;
      }
      params.set('persediaan_id', pid);
    } else {
      params.set('persediaan_id', 'all');
      const urlParams = new URLSearchParams(window.location.search);
      if (urlParams.get('kode_kategori')) params.set('kode_kategori', urlParams.get('kode_kategori'));
      if (urlParams.get('kategori')) params.set('kategori', urlParams.get('kategori'));
      if (urlParams.get('search')) params.set('search', urlParams.get('search'));
    }

    const baseUrl = format === 'excel' ? KARTU_EXCEL_URL : KARTU_PDF_URL;
    const targetUrl = `${baseUrl}?${params.toString()}`;
    closeKartuPersediaanModal();

    if (format === 'pdf') {
      window.open(targetUrl, '_blank');
    } else {
      window.location.href = targetUrl;
    }
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeKartuPersediaanModal();
  });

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
