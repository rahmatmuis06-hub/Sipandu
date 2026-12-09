<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SIPANDU - Monitoring Peminjaman Gedung</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  :root {
    --primary: #4F46E5;
    --primary-light: #EEF2FF;
    --primary-dark: #3730A3;
    --danger: #EF4444;
    --danger-light: #FEF2F2;
    --emerald: #10B981;
    --emerald-light: #ECFDF5;
    --amber: #F59E0B;
    --amber-light: #FFFBEB;
    --blue: #3B82F6;
    --blue-light: #EFF6FF;
    --radius: 16px;
    --bg: #F8FAFC;
    --surface: #FFFFFF;
    --text: #0F172A;
    --text-muted: #64748B;
    --muted: #94A3B8;
    --border: #E2E8F0;
  }
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

  .main { margin-left: 256px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; }

  .topbar {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 0 32px;
    height: 60px;
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 50;
  }
  .topbar-title { font-size: 16px; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 10px; }
  .date-text { font-size: 13px; color: var(--text-muted); font-weight: 500; }

  .content { padding: 28px 32px; flex: 1; }

  .page-top {
    display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;
  }
  .page-top h1 { font-size: 24px; font-weight: 800; color: var(--text); margin-bottom: 4px; display: flex; align-items: center; gap: 10px; }
  .page-top p { font-size: 13.5px; color: var(--text-muted); }

  .btn-primary-link {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 18px; border-radius: 10px;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: #fff; text-decoration: none; font-size: 13px; font-weight: 600;
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
    transition: all 0.2s;
  }
  .btn-primary-link:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35); }

  /* STATS CARDS */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 24px;
  }
  .stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px;
    display: flex; align-items: center; gap: 16px;
    transition: transform 0.2s, box-shadow 0.2s;
  }
  .stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.05); }
  .stat-icon {
    width: 48px; height: 48px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; flex-shrink: 0;
  }
  .stat-info .val { font-size: 22px; font-weight: 800; color: var(--text); line-height: 1.2; }
  .stat-info .lbl { font-size: 12.5px; color: var(--text-muted); font-weight: 500; margin-top: 2px; }
  .stat-info .sub { font-size: 11px; color: var(--muted); margin-top: 4px; }

  /* ACTIVE SCHEDULE CARD */
  .active-loans-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 22px;
    margin-bottom: 24px;
  }
  .section-title {
    font-size: 16px; font-weight: 700; color: var(--text);
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 16px;
  }
  .active-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 14px;
  }
  .active-item {
    background: #FAFAFC; border: 1.5px solid #EEF2F6;
    border-radius: 12px; padding: 16px;
    display: flex; flex-direction: column; gap: 8px;
    border-left: 4px solid var(--primary);
  }
  .active-item-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
  .active-building { font-size: 14px; font-weight: 700; color: var(--text); }
  .active-badge { font-size: 10.5px; font-weight: 700; padding: 3px 8px; border-radius: 12px; white-space: nowrap; }
  .active-user { font-size: 12.5px; color: var(--text-muted); }
  .active-date { font-size: 11.5px; color: var(--text); font-weight: 600; display: flex; align-items: center; gap: 6px; }

  /* FILTER CARD */
  .filter-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 18px 20px;
    margin-bottom: 20px;
  }
  .filter-form { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
  .search-box {
    flex: 1; min-width: 220px;
    display: flex; align-items: center; gap: 10px;
    background: var(--bg); border: 1px solid var(--border);
    border-radius: 10px; padding: 9px 14px;
  }
  .search-box input { border: none; background: transparent; outline: none; font-size: 13px; width: 100%; color: var(--text); font-family: inherit; }
  .filter-select, .filter-date {
    padding: 9px 14px; border: 1px solid var(--border); border-radius: 10px;
    background: var(--bg); font-size: 13px; color: var(--text); outline: none;
    font-family: inherit;
  }
  .btn-filter {
    padding: 9px 18px; border-radius: 10px; border: none;
    background: var(--primary); color: #fff; font-size: 13px; font-weight: 600;
    cursor: pointer; display: inline-flex; align-items: center; gap: 6px;
    transition: background 0.2s;
  }
  .btn-filter:hover { background: var(--primary-dark); }
  .btn-reset {
    padding: 9px 14px; border-radius: 10px; border: 1px solid var(--border);
    background: var(--surface); color: var(--text-muted); font-size: 13px; font-weight: 600;
    cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
  }
  .btn-reset:hover { background: var(--bg); color: var(--text); }

  /* TABLE CARD */
  .table-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow-x: auto;
  }
  table { width: 100%; border-collapse: collapse; min-width: 880px; }
  thead tr { background: #FAF5FF; }
  th {
    padding: 14px 16px; text-align: left; font-size: 11.5px;
    font-weight: 700; color: var(--primary); text-transform: uppercase;
    letter-spacing: 0.5px; border-bottom: 1px solid var(--border);
  }
  td {
    padding: 14px 16px; font-size: 13px;
    border-bottom: 1px solid var(--border); vertical-align: middle;
  }
  tbody tr:hover { background: #FAFAFC; }

  /* BADGES */
  .badge {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; white-space: nowrap;
  }
  .badge-lunas { background: var(--emerald-light); color: var(--emerald); }
  .badge-belum { background: var(--amber-light); color: var(--amber); }

  .btn-detail {
    padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border);
    background: var(--surface); color: var(--text); font-size: 12px; font-weight: 600;
    cursor: pointer; display: inline-flex; align-items: center; gap: 6px;
    text-decoration: none; transition: all 0.2s;
  }
  .btn-detail:hover { background: var(--primary-light); color: var(--primary); border-color: var(--primary); }

  /* MODAL DETAIL */
  .modal-overlay {
    display: none; position: fixed; inset: 0;
    background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);
    z-index: 1000; align-items: center; justify-content: center; padding: 20px;
  }
  .modal-overlay.show { display: flex; }
  .modal-box {
    background: #fff; width: 100%; max-width: 620px; max-height: 90vh; overflow-y: auto;
    border-radius: 18px; padding: 26px; box-shadow: 0 20px 40px rgba(0,0,0,0.15);
  }
  .modal-header {
    display: flex; justify-content: space-between; align-items: center;
    padding-bottom: 16px; border-bottom: 1px solid var(--border); margin-bottom: 18px;
  }
  .modal-title { font-size: 17px; font-weight: 800; color: var(--text); }
  .btn-close { background: none; border: none; font-size: 20px; color: var(--muted); cursor: pointer; }
  .detail-grid { display: grid; grid-template-columns: 155px 1fr; gap: 10px 14px; font-size: 13px; }
  .detail-grid .lbl { color: var(--text-muted); font-weight: 600; }
  .detail-grid .val { color: var(--text); font-weight: 500; word-break: break-word; }

  @media(max-width: 1024px) {
    .main { margin-left: 0; }
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
  }
  @media(max-width: 768px) {
    .main { margin-left: 0; padding-top: 60px; }
    .stats-grid { grid-template-columns: 1fr; }
    .content { padding: 20px 16px; }
    .detail-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

@include('partials.sidebar')

<main class="main">
  <div class="topbar">
    <div class="topbar-title">
      <i class="fas fa-building" style="color:var(--primary)"></i>
      Monitoring Peminjaman Gedung
    </div>
    <div class="date-text">
      <i class="fas fa-calendar-alt" style="margin-right: 6px;"></i>
      {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}
    </div>
  </div>

  <div class="content">
    <div class="page-top">
      <div>
        <h1><i class="fas fa-building-columns" style="color:var(--primary);"></i> Monitoring Peminjaman Gedung</h1>
        <p>Pantau jadwal penyewaan gedung, status pembayaran PNBP, dan dokumen Surat Perjanjian Sewa (hanya baca / tanpa persetujuan Kasubag). Periode: <strong>{{ $periodeLabel }}</strong></p>
      </div>
      <a href="{{ route('kasubag.laporan-peminjaman-gedung') }}" class="btn-primary-link">
        <i class="fas fa-file-pdf"></i> Laporan &amp; Unduh PDF &rarr;
      </a>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon" style="background:var(--blue-light); color:var(--blue);"><i class="fas fa-building"></i></div>
        <div class="stat-info">
          <div class="val">{{ number_format($stats['total_peminjaman'] ?? 0, 0, ',', '.') }}</div>
          <div class="lbl">Total Peminjaman Gedung</div>
          <div class="sub">{{ $periodeLabel }}</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:var(--primary-light); color:var(--primary);"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-info">
          <div class="val" style="color:var(--primary);">{{ number_format($stats['aktif_count'] ?? 0, 0, ',', '.') }}</div>
          <div class="lbl">Jadwal Aktif / Mendatang</div>
          <div class="sub">Tanggal sewa &ge; hari ini</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:var(--emerald-light); color:var(--emerald);"><i class="fas fa-coins"></i></div>
        <div class="stat-info">
          <div class="val" style="font-size:18px; color:var(--emerald);">Rp {{ number_format($stats['total_pendapatan'] ?? 0, 0, ',', '.') }}</div>
          <div class="lbl">Total PNBP Peminjaman</div>
          <div class="sub">Lunas: Rp {{ number_format($stats['total_lunas'] ?? 0, 0, ',', '.') }}</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:var(--amber-light); color:var(--amber);"><i class="fas fa-receipt"></i></div>
        <div class="stat-info">
          <div class="val" style="font-size:18px; color:var(--amber);">{{ $stats['lunas_count'] ?? 0 }} / {{ $stats['belum_lunas_count'] ?? 0 }}</div>
          <div class="lbl">Lunas / Belum Lunas</div>
          <div class="sub">Belum Lunas: Rp {{ number_format($stats['total_belum_lunas'] ?? 0, 0, ',', '.') }}</div>
        </div>
      </div>
    </div>

    <!-- JADWAL PEMINJAMAN GEDUNG AKTIF / MENDATANG -->
    <div class="active-loans-card">
      <div class="section-title">
        <span><i class="fas fa-calendar-days" style="color:var(--primary); margin-right:8px;"></i> Jadwal Peminjaman Gedung Aktif / Mendatang</span>
        <span style="font-size:12px; color:var(--text-muted); font-weight:500;">{{ $jadwalAktif->count() }} Jadwal</span>
      </div>

      @if($jadwalAktif->count() > 0)
        <div class="active-grid">
          @foreach($jadwalAktif as $akt)
            <div class="active-item">
              <div class="active-item-top">
                <span class="active-building">{{ $akt->gedung->nama_gedung ?? $akt->nama_fasilitas ?? 'Gedung BPMP' }}</span>
                @if($akt->status_pembayaran === 'lunas')
                  <span class="active-badge badge-lunas">Lunas</span>
                @else
                  <span class="active-badge badge-belum">Belum Lunas</span>
                @endif
              </div>
              <div class="active-user">
                <i class="fas fa-user" style="color:var(--muted); margin-right:4px;"></i>
                <strong>{{ $akt->nama_lengkap }}</strong> ({{ $akt->instansi_lembaga }})
              </div>
              <div style="font-size:12px; color:var(--text-muted);">
                <i class="fas fa-bullseye" style="color:var(--muted); margin-right:4px;"></i>
                {{ Str::limit($akt->tujuan_penggunaan ?? '-', 45) }}
              </div>
              <div class="active-date">
                <i class="fas fa-clock" style="color:var(--primary);"></i>
                {{ $akt->tanggal_pinjam?->format('d M Y') }} s/d {{ ($akt->tanggal_kembali ?? $akt->tanggal_pinjam)?->format('d M Y') }}
              </div>
            </div>
          @endforeach
        </div>
      @else
        <div style="text-align:center; padding:24px; color:var(--muted); font-size:13px;">
          <i class="fas fa-building-circle-check" style="font-size:28px; margin-bottom:8px; display:block; opacity:0.4;"></i>
          Belum ada jadwal peminjaman gedung yang sedang berlangsung atau mendatang.
        </div>
      @endif
    </div>

    <!-- FILTER TOOLBAR -->
    <div class="filter-card">
      <form action="{{ route('kasubag.monitoring-peminjaman-gedung') }}" method="GET" class="filter-form">
        <div class="search-box">
          <i class="fas fa-search" style="color:var(--muted)"></i>
          <input type="text" name="search" placeholder="Cari pemohon, instansi, gedung, atau keperluan..." value="{{ $filters['search'] ?? request('search') }}">
        </div>

        <select name="status_pembayaran" class="filter-select">
          <option value="">Semua Pembayaran</option>
          <option value="lunas" {{ ($filters['status_pembayaran'] ?? request('status_pembayaran')) === 'lunas' ? 'selected' : '' }}>Lunas</option>
          <option value="belum_lunas" {{ ($filters['status_pembayaran'] ?? request('status_pembayaran')) === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas</option>
        </select>

        <input type="date" name="tanggal_mulai" class="filter-date" value="{{ $filters['tanggal_mulai'] ?? request('tanggal_mulai') }}" title="Tanggal Pinjam Dari">
        <span style="font-size:12px; color:var(--muted);">s/d</span>
        <input type="date" name="tanggal_akhir" class="filter-date" value="{{ $filters['tanggal_akhir'] ?? request('tanggal_akhir') }}" title="Tanggal Pinjam Sampai">

        <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Filter</button>
        @if(request()->anyFilled(['search', 'status_pembayaran', 'tanggal_mulai', 'tanggal_akhir']))
          <a href="{{ route('kasubag.monitoring-peminjaman-gedung') }}" class="btn-reset"><i class="fas fa-rotate-left"></i> Reset</a>
        @endif
      </form>
    </div>

    <!-- TABLE RIWAYAT PEMINJAMAN GEDUNG (READ-ONLY) -->
    <div class="table-card">
      <table>
        <thead>
          <tr>
            <th style="width: 50px;">No</th>
            <th>Pemohon / Instansi</th>
            <th>Gedung / Fasilitas</th>
            <th>Jadwal Pinjam</th>
            <th>Tujuan</th>
            <th>Total Bayar</th>
            <th>Status Pembayaran</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($peminjaman as $index => $item)
            <tr>
              <td><strong>{{ $peminjaman->firstItem() + $index }}</strong></td>
              <td>
                <strong style="color:var(--text); display:block;">{{ $item->nama_lengkap }}</strong>
                <span style="font-size:11.5px; color:var(--text-muted);">{{ $item->instansi_lembaga }}</span>
              </td>
              <td>{{ $item->gedung->nama_gedung ?? $item->nama_fasilitas ?? '—' }}</td>
              <td>
                <div style="font-size:12.5px; font-weight:600; color:var(--text);">
                  {{ $item->tanggal_pinjam?->format('d/m/Y') ?? '-' }}
                  @if($item->tanggal_kembali && !$item->tanggal_kembali->isSameDay($item->tanggal_pinjam))
                    s/d {{ $item->tanggal_kembali->format('d/m/Y') }}
                  @endif
                </div>
                <span style="font-size:11px; color:var(--text-muted);">
                  {{ $item->jam_mulai ? \Carbon\Carbon::parse($item->jam_mulai)->format('H:i') : '08:00' }} - {{ $item->jam_selesai ? \Carbon\Carbon::parse($item->jam_selesai)->format('H:i') : '17:00' }}
                </span>
              </td>
              <td>{{ Str::limit($item->tujuan_penggunaan ?? '-', 45) }}</td>
              <td><strong>Rp {{ number_format($item->total_pembayaran ?? 0, 0, ',', '.') }}</strong></td>
              <td>
                @if($item->status_pembayaran === 'lunas')
                  <span class="badge badge-lunas"><i class="fas fa-check-circle"></i> Lunas</span>
                @else
                  <span class="badge badge-belum"><i class="fas fa-clock"></i> Belum Lunas</span>
                @endif
              </td>
              <td>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                  <button type="button" class="btn-detail" onclick="showDetail({{ $item->id }})">
                    <i class="fas fa-eye"></i> Detail
                  </button>
                  <a href="{{ route('kasubag.peminjaman-gedung.surat-perjanjian', $item->id) }}" target="_blank" class="btn-detail" style="color:var(--primary); border-color:#C7D2FE; background:#EEF2FF;">
                    <i class="fas fa-file-pdf"></i> Surat Sewa
                  </a>
                  @if(!empty($item->surat_perjanjian_path))
                    <a href="{{ asset('storage/' . $item->surat_perjanjian_path) }}" target="_blank" class="btn-detail" style="color:var(--emerald);">
                      <i class="fas fa-file-circle-check"></i> Arsip Final
                    </a>
                  @endif
                  @if(!empty($item->surat_path))
                    <a href="{{ route('kasubag.download-surat', $item) }}" target="_blank" class="btn-detail">
                      <i class="fas fa-download"></i> Surat Permohonan
                    </a>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" style="text-align:center; padding: 48px; color:var(--muted);">
                <i class="fas fa-building" style="font-size:32px; margin-bottom:12px; display:block; opacity:0.4;"></i>
                Tidak ada data peminjaman gedung yang ditemukan.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>

      @if($peminjaman->hasPages())
        <div style="padding: 16px 20px; border-top: 1px solid var(--border);">
          {{ $peminjaman->links() }}
        </div>
      @endif
    </div>
  </div>
</main>

<!-- MODAL DETAIL PEMINJAMAN GEDUNG (READ-ONLY) -->
<div class="modal-overlay" id="detailModal">
  <div class="modal-box">
    <div class="modal-header">
      <div class="modal-title"><i class="fas fa-building" style="color:var(--primary); margin-right:6px;"></i> Detail Peminjaman Gedung</div>
      <button type="button" class="btn-close" onclick="closeDetailModal()">&times;</button>
    </div>

    <div class="detail-grid">
      <div class="lbl">Pemohon</div><div class="val" id="detPemohon">-</div>
      <div class="lbl">NIP / NIK</div><div class="val" id="detNip">-</div>
      <div class="lbl">Instansi / Lembaga</div><div class="val" id="detInstansi">-</div>
      <div class="lbl">No. Kontak</div><div class="val" id="detKontak">-</div>
      <div class="lbl">Nomor Surat Sewa</div><div class="val" id="detNomorSurat">-</div>
      <div class="lbl">Gedung / Fasilitas</div><div class="val" id="detGedung">-</div>
      <div class="lbl">Jadwal Sewa</div><div class="val" id="detJadwal">-</div>
      <div class="lbl">Jam Penggunaan</div><div class="val" id="detJam">-</div>
      <div class="lbl">Tujuan / Peruntukan</div><div class="val" id="detTujuan">-</div>
      <div class="lbl">Total Biaya Sewa</div><div class="val" id="detTotalBayar">-</div>
      <div class="lbl">Status Pembayaran</div><div class="val" id="detStatusBayar">-</div>
      <div class="lbl">Dokumen</div><div class="val" id="detDokumen">-</div>
    </div>

    <div style="margin-top:24px; display:flex; justify-content:flex-end; gap:10px;">
      <a id="detPreviewSuratBtn" href="#" target="_blank" class="btn-detail" style="color:var(--primary); border-color:#C7D2FE; background:#EEF2FF; padding:9px 16px;">
        <i class="fas fa-file-pdf"></i> Preview Surat Sewa
      </a>
      <button type="button" class="btn-filter" onclick="closeDetailModal()">Tutup</button>
    </div>
  </div>
</div>

<script>
  function showDetail(id) {
    document.getElementById('detailModal').classList.add('show');

    fetch(`/kasubag/peminjaman-gedung/${id}`)
      .then(res => res.json())
      .then(data => {
        document.getElementById('detPemohon').innerText = data.nama_lengkap || '-';
        document.getElementById('detNip').innerText = data.nip_nik || '-';
        document.getElementById('detInstansi').innerText = data.instansi_lembaga || '-';
        document.getElementById('detKontak').innerText = data.nomor_kontak || '-';
        document.getElementById('detNomorSurat').innerText = data.nomor_surat || '(Belum diisi)';
        document.getElementById('detGedung').innerText = data.gedung?.nama_gedung || data.nama_fasilitas || data.fasilitas || '-';

        const tglPinjam = data.tanggal_pinjam ? new Date(data.tanggal_pinjam).toLocaleDateString('id-ID', {day:'numeric', month:'long', year:'numeric'}) : '-';
        const tglKembali = data.tanggal_kembali ? new Date(data.tanggal_kembali).toLocaleDateString('id-ID', {day:'numeric', month:'long', year:'numeric'}) : '-';
        document.getElementById('detJadwal').innerText = `${tglPinjam} s/d ${tglKembali} (${data.lama_peminjaman_hari || 1} hari)`;

        const jamMulai = data.jam_mulai ? String(data.jam_mulai).substring(11, 16) || String(data.jam_mulai).substring(0, 5) : '08:00';
        const jamSelesai = data.jam_selesai ? String(data.jam_selesai).substring(11, 16) || String(data.jam_selesai).substring(0, 5) : '17:00';
        document.getElementById('detJam').innerText = `${jamMulai} - ${jamSelesai}`;

        document.getElementById('detTujuan').innerText = data.tujuan_penggunaan || '-';
        document.getElementById('detTotalBayar').innerText = `Rp ${parseFloat(data.total_pembayaran || 0).toLocaleString('id-ID')}`;
        document.getElementById('detStatusBayar').innerText = data.status_pembayaran === 'lunas' ? 'Lunas' : 'Belum Lunas';

        document.getElementById('detPreviewSuratBtn').href = `/kasubag/peminjaman-gedung/${id}/surat-perjanjian`;

        const links = [];
        if (data.surat_perjanjian_url) {
          links.push(`<a href="${data.surat_perjanjian_url}" target="_blank" style="color:var(--emerald); font-weight:600;">Arsip Final PDF</a>`);
        }
        if (data.surat_url) {
          links.push(`<a href="${data.surat_url}" target="_blank" style="color:var(--primary); font-weight:600;">Surat Permohonan</a>`);
        }
        document.getElementById('detDokumen').innerHTML = links.length ? links.join(' &middot; ') : '-';
      })
      .catch(err => {
        console.error('Error:', err);
        alert('Gagal memuat detail peminjaman gedung.');
      });
  }

  function closeDetailModal() {
    document.getElementById('detailModal').classList.remove('show');
  }

  document.getElementById('detailModal').addEventListener('click', function(e) {
    if (e.target === this) closeDetailModal();
  });
</script>
</body>
</html>
