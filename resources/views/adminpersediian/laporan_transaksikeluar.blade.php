<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SIPANDU - Laporan Transaksi Keluar</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root {
    --danger: #EF4444;
    --danger-light: #FEF2F2;
    --blue: #4F6FFF;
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
  .notif-btn {
    width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--border);
    background: var(--surface); display: flex; align-items: center; justify-content: center;
    cursor: pointer; position: relative;
  }
  .notif-dot { width: 8px; height: 8px; background: var(--danger); border-radius: 50%; position: absolute; top: 6px; right: 6px; border: 2px solid white; }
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

  /* PAGE HEADER */
  .page-top {
    display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 24px;
  }
  .page-top h1 { font-size: 22px; font-weight: 800; color: var(--danger); margin-bottom: 4px; }
  .page-top p { font-size: 13px; color: var(--muted); }
  .btn-unduh {
    display: flex; align-items: center; gap: 7px;
    padding: 10px 18px; border-radius: 10px;
    background: linear-gradient(135deg, var(--danger), #DC2626);
    color: white; font-size: 13.5px; font-weight: 700;
    font-family: inherit; border: none; cursor: pointer; text-decoration: none;
    box-shadow: 0 4px 14px rgba(239,68,68,.3);
    transition: all .2s;
  }
  .btn-unduh:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(239,68,68,.4); }

  /* FILTER BAR */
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
    background: var(--bg); padding: 4px 10px; border-radius: 10px;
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
    background: var(--danger); color: #fff; font-family: inherit;
    font-size: 13px; font-weight: 700; cursor: pointer; transition: all .15s;
  }
  .btn-filter:hover { background: #DC2626; }
  .periode-pill {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 12px; border-radius: 999px;
    background: #FEF2F2; color: #B91C1C;
    border: 1px solid #FECACA; font-size: 12px; font-weight: 700;
  }
  .filter-input {
    padding: 10px 14px; border-radius: 10px;
    border: 1.5px solid var(--border); background: var(--bg);
    font-family: inherit; font-size: 13px; color: var(--text);
    transition: border-color .15s;
  }
  .filter-input:focus { outline: none; border-color: var(--blue); }
  .filter-select { padding: 10px 14px; border-radius: 10px; border: 1.5px solid var(--border); background: var(--bg); font-family: inherit; font-size: 13px; cursor: pointer; }

  /* STAT CARDS */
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
  .stat-label-sm { font-size: 13px; font-weight: 600; color: #64748B; }
  .stat-value { font-size: 30px; font-weight: 800; margin-bottom: 4px; }
  .stat-sub { font-size: 12px; color: var(--muted); }

  .ic-danger { background: var(--danger-light); }
  .ic-danger svg { fill: var(--danger); }
  .ic-amber { background: #FEF3C7; }
  .ic-amber svg { fill: var(--amber); }
  .ic-blue { background: #EFF6FF; }
  .ic-blue svg { fill: var(--blue); }

  /* CHART */
  .chart-card {
    background: linear-gradient(135deg, var(--danger-light) 0%, #FFF5F5 100%);
    border-radius: var(--radius);
    border: 1px solid #FECACA;
    padding: 24px;
    margin-bottom: 24px;
  }
  .chart-title { font-size: 16px; font-weight: 700; color: var(--text); margin-bottom: 20px; }
  .chart-area { height: 200px; display: flex; align-items: flex-end; gap: 8px; margin-bottom: 8px; position: relative; }
  .chart-col { display: flex; flex-direction: column; align-items: center; flex: 1; gap: 6px; }
  .bar-wrap { flex: 1; display: flex; align-items: flex-end; width: 100%; }
  .bar {
    width: 100%; border-radius: 6px 6px 0 0;
    background: linear-gradient(180deg, var(--danger), #B91C1C);
    min-height: 4px;
    transition: opacity .2s;
  }
  .bar:hover { opacity: .8; }
  .bar-val { font-size: 11px; font-weight: 700; color: #7F1D1D; }
  .bar-label { font-size: 10px; color: #6B7280; }

  /* TABLE */
  .table-card {
    background: var(--surface);
    border-radius: var(--radius);
    border: 1px solid var(--border);
    overflow: hidden;
  }
  .table-toolbar {
    display: flex; align-items: center; gap: 12px;
    padding: 16px 20px;
    border-bottom: 1px solid var(--border);
  }
  
  .table-responsive {
      width: 100%;
      overflow-x: auto;
  }
  
  table { width: 100%; border-collapse: collapse; white-space: nowrap; }
  thead tr { background: var(--danger-light); }
  th {
    padding: 13px 20px;
    text-align: left;
    font-size: 11px; font-weight: 700;
    color: var(--danger); letter-spacing: .8px; text-transform: uppercase;
    border-bottom: 1.5px solid #FECACA;
  }
  td {
    padding: 14px 20px;
    font-size: 13.5px; color: var(--text);
    border-bottom: 1px solid var(--border);
  }
  tr:last-child td { border-bottom: none; }
  tbody tr:hover { background: #fafafa; }

  .font-mono { font-family: 'Monaco', monospace; }
  .text-danger { color: var(--danger) !important; font-weight: 700; }
  .text-muted { color: var(--muted); }
  .cell-wrap { white-space: normal; min-width: 170px; max-width: 240px; line-height: 1.4; }
  .req-badge {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 4px 9px; border-radius: 7px; background: #EFF6FF;
    color: #1D4ED8; border: 1px solid #BFDBFE;
    font-size: 11.5px; font-weight: 700; text-decoration: none; white-space: nowrap;
  }
  .req-badge:hover { background: #DBEAFE; }
  .manual-badge {
    display: inline-block; padding: 4px 9px; border-radius: 7px;
    background: #F1F5F9; color: #475569; border: 1px solid #E2E8F0;
    font-size: 11.5px; font-weight: 600; white-space: nowrap;
  }
  .btn-detail-row {
    padding: 6px 12px; border-radius: 8px; border: 1px solid #BFDBFE;
    background: #EFF6FF; color: #1D4ED8; font-family: inherit;
    font-size: 12px; font-weight: 700; cursor: pointer; transition: all .15s;
  }
  .btn-detail-row:hover { background: #DBEAFE; border-color: #93C5FD; }

  .modal-overlay {
    position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(3px); display: flex; align-items: center; justify-content: center;
    z-index: 1200; opacity: 0; visibility: hidden; transition: all .2s ease; padding: 16px;
  }
  .modal-overlay.show { opacity: 1; visibility: visible; }
  .modal-box {
    background: var(--surface); border-radius: 18px; width: 100%; max-width: 640px;
    max-height: 90vh; display: flex; flex-direction: column; overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
  }
  .modal-head {
    padding: 18px 24px; border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
    background: #F8FAFF;
  }
  .modal-body { padding: 22px 24px; overflow-y: auto; flex: 1; }
  .modal-foot {
    padding: 14px 24px; border-top: 1px solid var(--border);
    background: #FAFBFF; display: flex; justify-content: flex-end; gap: 10px;
  }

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
    .filter-row { flex-direction: column; align-items: stretch; gap: 10px; }
    .filter-group { width: 100%; flex-wrap: wrap; }
    .filter-input { flex: 1; min-width: 0; }
    .table-footer { flex-direction: column; align-items: flex-start; gap: 10px; padding: 14px 16px; }
    th, td { padding: 10px 12px; font-size: 12.5px; }
  }
</style>
</head>
<body>

@include('partials.sidebar')

<main class="main">
<div class="topbar">
  <span class="topbar-title">Laporan Transaksi Keluar</span>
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
    <h1>Laporan Transaksi Keluar</h1>
    <p>Berikut Daftar data transaksi Keluar Persediaan</p>
  </div>
  <a href="{{ route('adminpersediaan.laporan-transaksi-keluar.pdf', request()->query()) }}" class="btn-unduh" target="_blank">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="white">
      <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/>
    </svg>
    Unduh PDF
  </a>
</div>

  {{-- FILTER --}}
  <div class="filter-bar">
    <form method="GET" action="{{ route('adminpersediaan.laporan-transaksi-keluar') }}">
      <div class="filter-row">
        <div class="filter-group">
          <input type="text" name="search" class="filter-input" placeholder="Cari barang, pemohon, REQ-xxxx, keterangan..." value="{{ request('search') }}" style="width: 280px;">
        </div>
        <div class="date-range-group">
          <label for="tanggal_mulai">Dari</label>
          <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="filter-input" value="{{ $tanggalMulai ?? request('tanggal_mulai') }}" max="{{ $tanggalSelesai ?? request('tanggal_selesai') }}">
          <span class="date-sep">s/d</span>
          <label for="tanggal_selesai">Sampai</label>
          <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="filter-input" value="{{ $tanggalSelesai ?? request('tanggal_selesai') }}" min="{{ $tanggalMulai ?? request('tanggal_mulai') }}">
        </div>
        <div class="filter-group">
          <select name="kode_kategori" class="filter-select" onchange="this.form.submit()">
            <option value="">Semua Kategori</option>
            @foreach(\App\Models\TransaksiKeluarPersediaan::select('kode_kategori', 'kategori')->distinct()->orderBy('kategori')->get() as $kategori)
              <option value="{{ $kategori->kode_kategori }}" {{ request('kode_kategori') == $kategori->kode_kategori ? 'selected' : '' }}>{{ $kategori->kategori }}</option>
            @endforeach
          </select>
        </div>
        <button type="submit" class="btn-filter">Terapkan</button>
        @if(request()->hasAny(['search', 'tanggal_mulai', 'tanggal_selesai', 'tanggal_input', 'kode_kategori']))
          <a href="{{ route('adminpersediaan.laporan-transaksi-keluar') }}" class="filter-input" style="background:#FEF2F2;color:#EF4444;text-decoration:none;border-color:#FECACA;font-weight:600;">Reset</a>
        @endif
      </div>
    </form>
  </div>

  {{-- STATS CARDS --}}
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-header">
        <div class="stat-icon ic-danger">
          <svg width="16" height="16" viewBox="0 0 24 24"><path d="M19 3H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V5a2 2 0 00-2-2zM9 14H7v-2h2v2zm4 0h-2v-2h2v2zm4 0h-2v-2h2v2zm0-4H7V8h10v2z"/></svg>
        </div>
        <span class="stat-label-sm">Total Transaksi Keluar</span>
      </div>
      <!-- Diubah dari $stats['total_transaksi'] menjadi $totalTransaksi -->
      <div class="stat-value text-danger">{{ number_format($totalTransaksi ?? 0, 0, ',', '.') }}</div>
      <div class="stat-sub">Data sesuai filter</div>
    </div>
    <div class="stat-card">
      <div class="stat-header">
        <div class="stat-icon ic-amber">
          <svg width="16" height="16" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
        </div>
        <span class="stat-label-sm">Total Nilai Keluar</span>
      </div>
      <!-- Diubah dari $stats['total_nilai'] menjadi $totalNilai -->
      <div class="stat-value" style="font-size:24px; color:var(--amber);">Rp {{ number_format($totalNilai ?? 0, 0, ',', '.') }}</div>
      <div class="stat-sub">Data sesuai filter</div>
    </div>
    <div class="stat-card">
      <div class="stat-header">
        <div class="stat-icon ic-blue">
          <svg width="16" height="16" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z"/></svg>
        </div>
        <span class="stat-label-sm">Total Item Keluar</span>
      </div>
      <!-- Diubah dari $stats['total_item'] menjadi $totalItem -->
      <div class="stat-value" style="color:var(--blue);">{{ number_format($totalItem ?? 0, 0, ',', '.') }}</div>
    </div>
  </div>

  {{-- TABLE --}}
    <div class="table-card">
      <div class="table-toolbar" style="justify-content: space-between;">
        <span style="font-size:13px;color:var(--muted);font-weight:600;">
          @if($transaksi instanceof \Illuminate\Pagination\LengthAwarePaginator)
            {{ $transaksi->firstItem() ?? 0 }}–{{ $transaksi->lastItem() ?? 0 }} dari {{ $transaksi->total() }} data
          @else
            {{ $transaksi->count() }} data
          @endif
        </span>
        @if(!empty($tanggalMulai) && !empty($tanggalSelesai))
          <span class="periode-pill">Periode: {{ \Carbon\Carbon::parse($tanggalMulai)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}</span>
        @elseif(!empty($tanggalMulai))
          <span class="periode-pill">Mulai: {{ \Carbon\Carbon::parse($tanggalMulai)->format('d/m/Y') }}</span>
        @elseif(!empty($tanggalSelesai))
          <span class="periode-pill">Sampai: {{ \Carbon\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}</span>
        @elseif(!empty($tanggalInput))
          <span class="periode-pill">Tanggal: {{ \Carbon\Carbon::parse($tanggalInput)->format('d/m/Y') }}</span>
        @endif
      </div>
      
      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th width="4%">No</th>
              <th width="8%">Tgl Keluar</th>
              <th width="9%">ID Request</th>
              <th width="18%">Pemohon / Penerima</th>
              <th width="12%">Kode Unik Barang</th>
              <th width="11%">Kategori</th>
              <th width="15%">Nama Barang</th>
              <th width="7%">Jml Keluar</th>
              <th width="6%">Harga</th>
              <th width="6%">Total</th>
              <th width="4%">Detail</th>
            </tr>
          </thead>
          @php $fifoEnabled = $fifoEnabled ?? \App\Services\PersediaanBatchService::isFifoEnabled(); @endphp
          <tbody>
            @forelse($transaksi as $index => $item)
            @php
              $tglKeluarFmt = $item->tanggal_input ? \Carbon\Carbon::parse($item->tanggal_input)->format('d/m/Y') : '-';
              $meta = ($keluarMetaMap[$item->id] ?? null) ?: [
                  'permintaan_id'      => null,
                  'request_code'       => null,
                  'sumber'             => 'Pengeluaran Admin',
                  'pemohon'            => $item->user->name ?? 'Admin Persediaan',
                  'admin_input'        => $item->user->name ?? 'Admin Persediaan',
                  'tujuan'             => trim((string) ($item->keterangan ?? '')),
                  'tanggal_permintaan' => null,
                  'tanggal_disetujui'  => $tglKeluarFmt,
                  'jumlah_diminta'     => null,
                  'jumlah_disetujui'   => (int) ($item->jumlah_keluar ?? 0),
                  'satuan'             => $item->satuan ?? ($item->persediaan->satuan ?? 'Unit'),
                  'is_adjusted'        => false,
                  'keterangan'         => trim((string) ($item->keterangan ?? '')),
              ];
              $satuanRow = $meta['satuan'] ?? ($item->satuan ?? ($item->persediaan->satuan ?? 'Unit'));
              $detailPayload = [
                  'sumber'             => $meta['sumber'],
                  'request_code'       => $meta['request_code'],
                  'permintaan_id'      => $meta['permintaan_id'],
                  'permintaan_url'     => !empty($meta['permintaan_id']) ? route('adminpersediaan.permintaan.show', $meta['permintaan_id']) : null,
                  'pemohon'            => $meta['pemohon'],
                  'admin_input'        => $meta['admin_input'],
                  'tujuan'             => $meta['tujuan'],
                  'keterangan'         => $meta['keterangan'],
                  'tanggal_permintaan' => $meta['tanggal_permintaan'],
                  'tanggal_keluar'     => $tglKeluarFmt,
                  'kode_unik_barang'   => $item->kode_unik_barang,
                  'kategori'           => $item->kategori ?? '-',
                  'nama_barang'        => $item->nama_barang ?? '-',
                  'jumlah_diminta'     => $meta['jumlah_diminta'],
                  'jumlah_keluar'      => (int) ($item->jumlah_keluar ?? 0),
                  'satuan'             => $satuanRow,
                  'is_adjusted'        => (bool) ($meta['is_adjusted'] ?? false),
                  'harga'              => (float) ($item->getRawOriginal('harga') ?? $item->harga ?? 0),
                  'total'              => (float) ($item->getRawOriginal('total') ?? $item->total ?? 0),
                  'fifo_groups'        => !empty($fifoEnabled) ? $item->getFifoPriceGroups() : [],
              ];
            @endphp
            <tr>
              <td>{{ ($transaksi instanceof \Illuminate\Pagination\LengthAwarePaginator) ? ($transaksi->currentPage() - 1) * $transaksi->perPage() + $loop->iteration : $loop->iteration }}</td>
              <td>
                <strong>{{ $tglKeluarFmt }}</strong>
                @if(!empty($meta['tanggal_permintaan']) && $meta['tanggal_permintaan'] !== $tglKeluarFmt)
                  <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">Minta: {{ $meta['tanggal_permintaan'] }}</div>
                @endif
              </td>
              <td>
                @if(!empty($meta['request_code']) && !empty($meta['permintaan_id']))
                  <a href="{{ route('adminpersediaan.permintaan.show', $meta['permintaan_id']) }}" class="req-badge" title="Lihat detail permintaan">
                    {{ $meta['request_code'] }}
                  </a>
                @elseif(!empty($meta['request_code']))
                  <span class="req-badge">{{ $meta['request_code'] }}</span>
                @else
                  <span class="manual-badge">Manual Admin</span>
                @endif
              </td>
              <td class="cell-wrap">
                <div style="font-weight:700; color:var(--text);">
                  {{ $meta['sumber'] === 'Permintaan Pegawai' ? $meta['pemohon'] : 'Admin: ' . $meta['pemohon'] }}
                </div>
                @if(!empty($meta['tujuan']))
                  <div style="font-size:11.5px; color:var(--text-muted); margin-top:2px;" title="{{ $meta['tujuan'] }}">
                    {{ Str::limit($meta['tujuan'], 48) }}
                  </div>
                @endif
              </td>
              <td class="font-mono"><strong>{{ $item->kode_unik_barang }}</strong></td>
              <td>{{ $item->kategori ?? '-' }}</td>
              <td style="white-space:normal; min-width:150px; max-width:220px;">{{ Str::limit($item->nama_barang ?? '-', 45) }}</td>
              <td class="text-danger">
                <strong>{{ number_format($item->jumlah_keluar ?? 0, 0, ',', '.') }} {{ $satuanRow }}</strong>
                @if(!empty($meta['is_adjusted']) && $meta['jumlah_diminta'] !== null)
                  <div style="font-size:11px; color:#B45309; font-weight:700; margin-top:2px;">Diminta: {{ number_format($meta['jumlah_diminta'], 0, ',', '.') }} {{ $satuanRow }}</div>
                @endif
              </td>
              <td class="font-mono">@include('partials.fifo_harga_cell', ['item' => $item, 'fifoEnabled' => $fifoEnabled, 'column' => 'harga', 'mode' => 'web'])</td>
              <td class="font-mono text-danger">@include('partials.fifo_harga_cell', ['item' => $item, 'fifoEnabled' => $fifoEnabled, 'column' => 'total', 'mode' => 'web'])</td>
              <td>
                <button type="button"
                  class="btn-detail-row"
                  data-detail='{{ json_encode($detailPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}'
                  onclick="openDetailKeluar(this)">
                  Detail
                </button>
              </td>
            </tr>
            @empty
            <tr>
              <td colspan="11" style="text-align:center; padding:60px; color:var(--muted);">
                Belum ada data transaksi keluar pada filter ini.
              </td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="table-footer">
        <span style="font-size:13px;color:var(--muted);font-weight:600;">
          @if($transaksi instanceof \Illuminate\Pagination\LengthAwarePaginator)
            Menampilkan {{ $transaksi->firstItem() ?? 0 }}–{{ $transaksi->lastItem() ?? 0 }} dari {{ $transaksi->total() }} data
          @else
            {{ $transaksi->count() }} data lengkap
          @endif
        </span>
        
        @if($transaksi instanceof \Illuminate\Pagination\LengthAwarePaginator)
          <div>{{ $transaksi->appends(request()->query())->links() }}</div>
        @endif
      </div>
    </div>
  </div>
</main>

<div id="detailKeluarModal" class="modal-overlay" aria-hidden="true">
  <div class="modal-box">
    <div class="modal-head">
      <div>
        <h3 style="font-size:17px; font-weight:800; color:var(--text);">Detail Transaksi Keluar</h3>
        <p id="detailKeluarSubtitle" style="font-size:12.5px; color:var(--text-muted); margin-top:2px;"></p>
      </div>
      <button type="button" onclick="closeDetailKeluar()" style="width:32px; height:32px; border-radius:8px; border:1px solid var(--border); background:#fff; cursor:pointer; font-size:18px; color:var(--text-muted);">&times;</button>
    </div>
    <div class="modal-body" id="detailKeluarBody"></div>
    <div class="modal-foot">
      <button type="button" onclick="closeDetailKeluar()" style="padding:9px 18px; border-radius:9px; border:1px solid var(--border); background:#fff; color:var(--text); font-weight:600; font-family:inherit; cursor:pointer;">Tutup</button>
    </div>
  </div>
</div>

<script>
  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatRupiah(angka) {
    return 'Rp ' + new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0 }).format(Math.round(Number(angka) || 0));
  }

  function openDetailKeluar(btn) {
    let d = {};
    try {
      d = JSON.parse(btn.getAttribute('data-detail') || '{}');
    } catch (e) {
      return;
    }

    const subtitleParts = [d.sumber || 'Pengeluaran'];
    if (d.request_code) subtitleParts.push(d.request_code);
    document.getElementById('detailKeluarSubtitle').textContent = subtitleParts.join(' • ');

    const isPermintaan = d.sumber === 'Permintaan Pegawai';
    const linkHtml = d.permintaan_url
      ? `<a href="${escapeHtml(d.permintaan_url)}" style="display:inline-flex; align-items:center; gap:6px; padding:6px 12px; border-radius:8px; background:#2563EB; color:#fff; text-decoration:none; font-size:12px; font-weight:700;">Lihat Detail Permintaan (${escapeHtml(d.request_code || '')}) &rarr;</a>`
      : '';

    const qtyUnit = d.satuan ? ` ${escapeHtml(d.satuan)}` : '';
    let qtyComparisonHtml = `<div style="font-size:18px; font-weight:800; color:var(--danger);">${Number(d.jumlah_keluar || 0).toLocaleString('id-ID')}${qtyUnit}</div>`;
    if (d.jumlah_diminta !== null && d.jumlah_diminta !== undefined) {
      qtyComparisonHtml = `
        <div style="display:flex; flex-wrap:wrap; gap:12px; align-items:baseline;">
          <span style="font-size:13px; color:#475569;">Diminta: <strong style="color:var(--text);">${Number(d.jumlah_diminta).toLocaleString('id-ID')}${qtyUnit}</strong></span>
          <span style="font-size:13px; color:${d.is_adjusted ? '#B45309' : '#059669'};">Disetujui / Keluar: <strong>${Number(d.jumlah_keluar || 0).toLocaleString('id-ID')}${qtyUnit}</strong></span>
        </div>
        ${d.is_adjusted ? '<div style="margin-top:6px; font-size:11.5px; color:#92400E; background:#FFFBEB; border:1px solid #FDE68A; padding:6px 10px; border-radius:8px;">Jumlah yang disetujui &amp; keluar berbeda dari pengajuan awal pemohon.</div>' : ''}
      `;
    }

    let fifoHtml = '';
    if (Array.isArray(d.fifo_groups) && d.fifo_groups.length > 1) {
      const fifoRows = d.fifo_groups.map((g, idx) => `
        <tr>
          <td style="padding:7px 10px; border-bottom:1px solid #E2E8F0;">Harga #${idx + 1}</td>
          <td style="padding:7px 10px; border-bottom:1px solid #E2E8F0; text-align:right;">${Number(g.qty || 0).toLocaleString('id-ID')}${qtyUnit}</td>
          <td style="padding:7px 10px; border-bottom:1px solid #E2E8F0; text-align:right; font-family:monospace;">${formatRupiah(g.harga_satuan)}</td>
          <td style="padding:7px 10px; border-bottom:1px solid #E2E8F0; text-align:right; font-family:monospace; font-weight:700;">${formatRupiah(g.subtotal ?? ((g.qty || 0) * (g.harga_satuan || 0)))}</td>
        </tr>
      `).join('');
      fifoHtml = `
        <div style="margin-top:14px; border:1px solid #A7F3D0; border-radius:10px; overflow:hidden;">
          <div style="padding:8px 12px; background:#ECFDF5; font-size:12px; font-weight:700; color:#065F46;">Rincian Harga Keluar (FIFO — ${d.fifo_groups.length} Harga)</div>
          <table style="width:100%; border-collapse:collapse; font-size:12px; white-space:normal;">
            <tbody>${fifoRows}</tbody>
          </table>
        </div>
      `;
    }

    document.getElementById('detailKeluarBody').innerHTML = `
      <div style="background:#EFF6FF; border:1px solid #BFDBFE; border-radius:12px; padding:14px 16px; margin-bottom:16px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
          <span style="font-size:12px; font-weight:800; color:#1D4ED8; text-transform:uppercase;">
            ${escapeHtml(d.sumber || 'Pengeluaran')}${d.request_code ? ' &bull; ' + escapeHtml(d.request_code) : ''}
          </span>
          ${linkHtml}
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:13px;">
          <div>
            <div style="font-size:11px; color:#64748B; font-weight:700; text-transform:uppercase;">${isPermintaan ? 'Pemohon / Diambil Oleh' : 'Diinput Oleh Admin'}</div>
            <div style="font-weight:700; color:var(--text); margin-top:2px;">${escapeHtml(d.pemohon || '-')}</div>
          </div>
          <div>
            <div style="font-size:11px; color:#64748B; font-weight:700; text-transform:uppercase;">Disetujui / Dicatat Oleh</div>
            <div style="font-weight:600; color:var(--text); margin-top:2px;">${escapeHtml(d.admin_input || '-')}</div>
          </div>
          ${isPermintaan ? `
          <div>
            <div style="font-size:11px; color:#64748B; font-weight:700; text-transform:uppercase;">Tgl Pengajuan Permintaan</div>
            <div style="font-weight:600; color:var(--text); margin-top:2px;">${escapeHtml(d.tanggal_permintaan || '-')}</div>
          </div>` : ''}
          <div>
            <div style="font-size:11px; color:#64748B; font-weight:700; text-transform:uppercase;">Tgl Disetujui / Barang Keluar</div>
            <div style="font-weight:700; color:#059669; margin-top:2px;">${escapeHtml(d.tanggal_keluar || '-')}</div>
          </div>
        </div>
        <div style="margin-top:10px; padding-top:10px; border-top:1px dashed #BFDBFE;">
          <div style="font-size:11px; color:#64748B; font-weight:700; text-transform:uppercase;">${isPermintaan ? 'Tujuan Penggunaan' : 'Keterangan'}</div>
          <div style="font-size:13px; color:var(--text); margin-top:3px; line-height:1.5;">${escapeHtml(d.tujuan || d.keterangan || '-')}</div>
        </div>
      </div>

      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <div style="background:var(--bg); padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--text-muted); font-weight:700; text-transform:uppercase;">Barang</div>
          <div style="font-weight:700; color:var(--text); margin-top:3px;">${escapeHtml(d.nama_barang || '-')}</div>
          <div style="font-size:12px; color:var(--text-muted); margin-top:2px; font-family:monospace;">${escapeHtml(d.kode_unik_barang || '-')} &bull; ${escapeHtml(d.kategori || '-')}</div>
        </div>
        <div style="background:var(--bg); padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--text-muted); font-weight:700; text-transform:uppercase;">Kuantitas</div>
          <div style="margin-top:4px;">${qtyComparisonHtml}</div>
        </div>
        <div style="background:var(--bg); padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--text-muted); font-weight:700; text-transform:uppercase;">Harga Satuan</div>
          <div style="font-weight:700; font-family:monospace; color:var(--text); margin-top:3px;">${formatRupiah(d.harga)}</div>
        </div>
        <div style="background:#FEF2F2; border:1px solid #FECACA; padding:12px 14px; border-radius:10px;">
          <div style="font-size:11px; color:var(--danger); font-weight:700; text-transform:uppercase;">Total Nilai Keluar</div>
          <div style="font-size:17px; font-weight:800; font-family:monospace; color:var(--danger); margin-top:3px;">${formatRupiah(d.total)}</div>
        </div>
      </div>
      ${fifoHtml}
    `;

    const modal = document.getElementById('detailKeluarModal');
    modal.classList.add('show');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }

  function closeDetailKeluar() {
    const modal = document.getElementById('detailKeluarModal');
    modal.classList.remove('show');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }

  document.getElementById('detailKeluarModal')?.addEventListener('click', function (e) {
    if (e.target === this) closeDetailKeluar();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeDetailKeluar();
  });

  (function () {
    const startInput = document.getElementById('tanggal_mulai');
    const endInput = document.getElementById('tanggal_selesai');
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
