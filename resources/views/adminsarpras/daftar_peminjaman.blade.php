<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Peminjaman - Admin Sarana Prasarana</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root {
    --primary: #4361ee;
    --primary-light: #eef0fd;
    --success: #2ec4b6;
    --success-light: #e8faf9;
    --warning: #f4a261;
    --warning-light: #fff4ec;
    --danger: #e63946;
    --danger-light: #fdecea;
    --info: #0ea5e9;
    --info-light: #e0f2fe;
    --sidebar-bg: #fff;
    --body-bg: #f0f2f9;
    --text-primary: #1a1f36;
    --text-secondary: #6b7280;
    --border: #e5e7eb;
    --card-bg: #fff;
    --sidebar-width: 240px;
  }
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--body-bg); color: var(--text-primary); display: flex; min-height: 100vh; }

  /* Tombol Aksi */
  .action-btns { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
  .act-btn {
    width: 30px; height: 30px; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; border: none; transition: all .2s;
  }
  .act-detail { background: var(--info-light); color: var(--info); }
  .act-detail:hover { background: var(--info); color: #fff; }
  .act-edit { background: var(--primary-light); color: var(--primary); }
  .act-edit:hover { background: var(--primary); color: #fff; }
  .act-forward { background: var(--warning); color: #fff; }
  .act-forward:hover { background: #d97706; }
  .act-reject { background: var(--danger-light); color: var(--danger); }
  .act-reject:hover { background: var(--danger); color: #fff; }
  .act-dash { background: #f3f4f6; color: var(--text-secondary); }
  .act-dash:hover { background: #e5e7eb; color: var(--text-primary); }

  .badge-warning { background: var(--warning-light); color: var(--warning); }
  .topbar {
    background: var(--card-bg); border-bottom: 1px solid var(--border);
    padding: 0 28px; height: 56px; display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 50;
  }
  .topbar-title { font-size: 16px; font-weight: 700; }
  .topbar-right { display: flex; align-items: center; gap: 16px; }
  .notif-btn {
    width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--border);
    background: var(--card-bg); display: flex; align-items: center; justify-content: center;
    cursor: pointer; position: relative;
  }
  .notif-dot { width: 8px; height: 8px; background: #EF4444; border-radius: 50%; position: absolute; top: 6px; right: 6px; border: 2px solid white; }
  .date-text { font-size: 13px; color: #64748B; font-weight: 500; }
  .btn-keluar {
    display: flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px;
    border: 1px solid var(--border); background: var(--card-bg); color: #64748B;
    font-size: 13px; font-weight: 600; font-family: inherit; cursor: pointer; transition: all .15s;
  }
  .btn-keluar:hover { background: #FEF2F2; color: #EF4444; }

  .content { padding: 28px; flex: 1; overflow-x: hidden; }

  /* Tabs */
  .top-bar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
  .tabs { display: flex; gap: 4px; border-bottom: 2px solid var(--border); }
  .tab {
    padding: 10px 20px; font-size: 14px; font-weight: 500;
    color: var(--text-secondary); cursor: pointer; border-bottom: 2px solid transparent;
    margin-bottom: -2px; transition: all .2s;
  }
  .tab.active { color: var(--primary); border-bottom-color: var(--primary); font-weight: 600; }
  .tab:hover:not(.active) { color: var(--text-primary); }
  
  .btn-primary {
    display: flex; align-items: center; gap: 8px;
    padding: 10px 18px; background: var(--primary); color: #fff;
    border: none; border-radius: 10px; font-family: inherit;
    font-size: 14px; font-weight: 600; cursor: pointer; transition: background .2s;
  }
  .btn-primary:hover { background: #3251d4; }

  .page-hdr { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:22px; }
  .page-hdr h1 { font-size:22px; font-weight:700; letter-spacing:-.5px; }
  .page-hdr p { font-size:13px; color:var(--text-secondary); margin-top:2px; }

  /* Table */
  .table-card { background: var(--card-bg); border-radius: 16px; border: 1px solid var(--border); overflow-x: auto; }
  table { width: 100%; border-collapse: collapse; min-width: 900px; }
  thead th {
    font-size: 12px; font-weight: 600; color: var(--text-secondary);
    padding: 12px 16px; text-align: left; border-bottom: 1px solid var(--border);
    text-transform: uppercase; letter-spacing: .05em; background: #fafbff;
  }
  tbody td { padding: 14px 16px; font-size: 13px; border-bottom: 1px solid var(--border); }
  tbody tr:last-child td { border-bottom: none; }
  tbody tr:hover { background: #fafbff; }

  .status-badge { display: inline-flex; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; white-space: nowrap; }
  .badge-approved { background: var(--success-light); color: var(--success); }
  .badge-pending { background: var(--warning-light); color: var(--warning); }
  .badge-rejected { background: var(--danger-light); color: var(--danger); }
  .peminjam-name { font-weight: 600; color: var(--primary); }

  /* PAGINATION */
  .table-footer {
    display: flex; align-items: center; justify-content: space-between;
    padding: 14px 20px;
    border-top: 1px solid var(--border);
    font-size: 13px; color: var(--muted);
  }
  /* Modal */
  .modal-overlay {
    position: fixed; inset: 0; background: rgba(0,0,0,.4);
    display: none; align-items: center; justify-content: center; z-index: 200;
  }
  .modal-overlay.open { display: flex; }
  .modal {
    background: #fff; border-radius: 16px; padding: 28px;
    width: 520px; max-width: 90vw; box-shadow: 0 20px 60px rgba(0,0,0,.15);
  }
  .modal.modal-lg { width: 600px; }
  .modal.modal-xl { width: 760px; max-height: 92vh; overflow-y: auto; }
  .modal-title { font-size: 18px; font-weight: 700; margin-bottom: 20px; }
  .form-group { margin-bottom: 16px; }
  .form-label { font-size: 13px; font-weight: 600; margin-bottom: 6px; display: block; color: var(--text-primary); }
  .form-input {
    width: 100%; padding: 10px 14px; border: 1px solid var(--border);
    border-radius: 10px; font-family: inherit; font-size: 13px; outline: none;
    transition: border .2s; background: #fff; color: var(--text-primary);
  }
  .form-input:disabled { background: #f9fafb; color: #9ca3af; cursor: not-allowed; }
  .form-input:focus { border-color: var(--primary); }
  .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px; }
  .btn-cancel {
    padding: 10px 18px; border: 1px solid var(--border); border-radius: 10px;
    font-family: inherit; font-size: 14px; cursor: pointer; background: #fff;
    font-weight: 500; color: var(--text-secondary);
  }
  .btn-cancel:hover { background: #f9fafb; }

  /* Detail Table in Modal */
  .detail-table { width: 100%; border: none; min-width: unset; }
  .detail-table td { padding: 8px 0; border: none; font-size: 13.5px; vertical-align: top; }
  .detail-table td.label-col { font-weight: 600; width: 150px; color: var(--text-primary); }
  .detail-table td.colon-col { width: 15px; }

  @media (max-width: 1024px) {
    .main { margin-left: 0 !important; width: 100% !important; }
  }
  @media (max-width: 768px) {
    .main { margin-left: 0 !important; width: 100% !important; padding-top: 65px !important; }
    .topbar { padding: 10px 16px; height: auto; flex-wrap: wrap; gap: 8px; }
    .content { padding: 16px 14px !important; }
    .table-toolbar { flex-direction: column; align-items: stretch; padding: 14px; gap: 10px; }
    .table-footer { flex-direction: column; align-items: flex-start; gap: 10px; padding: 14px 16px; }
    .form-row { grid-template-columns: 1fr; }
    .modal, .modal.modal-lg { width: 95vw !important; max-width: 95vw !important; padding: 18px 16px; max-height: 90vh; overflow-y: auto; }
    .modal-footer { flex-direction: column-reverse; }
    .modal-footer button { width: 100%; }
    .detail-table td.label-col { width: 110px; }
  }
</style>
</head>
<body>

@include('partials.sidebar')

<main class="main">
  <div class="topbar">
    <span class="topbar-title">Daftar Peminjam</span>
    <div class="topbar-right">
      <div class="notif-btn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="#64748B"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
        <span class="notif-dot"></span>
      </div>
      <span class="date-text">{{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</span>
      <button class="btn-keluar">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zm-5 11H5V5h7V3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h7v-2z"/></svg>
        Keluar
      </button>
    </div>
  </div>

  <div class="content">
    <div class="top-bar" style="flex-wrap: wrap; gap: 14px;">
      <div class="page-hdr" style="margin-bottom: 0;">
        <div>
          <h1>Daftar Peminjaman Gedung</h1>
          <p>{{ $peminjaman->total() }} data ditemukan</p>
        </div>
      </div>
      <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin-left:auto;">
        <div class="tabs">
          <div class="tab {{ !request('status') ? 'active' : '' }}" onclick="filterTab('semua', this)">Semua</div>
          <div class="tab {{ request('status') === 'disetujui' ? 'active' : '' }}" onclick="filterTab('disetujui', this)">Disetujui</div>
          <div class="tab {{ in_array(request('status'), ['menunggu', 'pending']) ? 'active' : '' }}" onclick="filterTab('menunggu', this)">Menunggu</div>
          <div class="tab {{ request('status') === 'ditolak' ? 'active' : '' }}" onclick="filterTab('ditolak', this)">Ditolak</div>
        </div>
        <button type="button" class="btn-primary" onclick="openCreateSuratModal()">
          + Buat Surat Perjanjian Sewa
        </button>
      </div>
    </div>

    <!-- TOAST NOTIFICATION -->
    @if($errors->any())
    <div style="position:fixed;top:90px;right:20px;z-index:1000;padding:12px 20px;background:#fee;color:#dc2626;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.15);font-weight:500;max-width:420px;" id="errorToast">
        {{ $errors->first() }}
        <button onclick="this.parentElement.remove()" style="margin-left:12px;background:none;border:none;font-size:18px;cursor:pointer;float:right;">&times;</button>
    </div>
    @endif

    @if(session('error'))
    <div style="position:fixed;top:90px;right:20px;z-index:1000;padding:12px 20px;background:#fee;color:#dc2626;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.15);font-weight:500;max-width:400px;" id="errorToast">
        {{ session('error') }}
        <button onclick="this.parentElement.remove()" style="margin-left:12px;background:none;border:none;font-size:18px;cursor:pointer;float:right;">&times;</button>
    </div>
    @endif

    @if(session('success'))
    <div style="position:fixed;top:90px;right:20px;z-index:1000;padding:12px 20px;background:#d1fae5;color:#065f46;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,0.15);font-weight:500;max-width:400px;" id="successToast">
        {{ session('success') }}
        <button onclick="this.parentElement.remove()" style="margin-left:12px;background:none;border:none;font-size:18px;cursor:pointer;float:right;">&times;</button>
    </div>
    @endif

    <div class="table-card">
      <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Peminjam</th>
                <th>Fasilitas</th>
                <th>Tanggal Pinjam</th>
                <th>Tanggal Kembali</th>
                <th>Tujuan</th>
                <th>Total Bayar</th>
                <th>Status Pembayaran</th>
                <th>Cara Bayar</th>
                <th>Status</th>
                <th style="min-width: 160px; text-align: center;">Aksi</th>
            </tr>
        </thead>

        <tbody>
        @forelse($peminjaman as $item)
        @php
            $resolvedItemsSewa = \App\Services\SuratPerjanjianSewaService::resolveItemsSewa($item);
        @endphp
        <tr data-status="{{ $item->status }}">
            <td>{{ $loop->iteration + $peminjaman->firstItem() - 1 }}</td>
            <td class="peminjam-name">{{ $item->nama_lengkap }}<br><small class="text-muted" style="color:var(--text-secondary); font-weight:400;">{{ $item->instansi_lembaga }}</small></td>
            <td>{{ $item->nama_fasilitas ?? $item->fasilitas }}</td>
            <td>{{ $item->tanggal_pinjam->locale('id')->isoFormat('D MMM YYYY') }}</td>
            <td>{{ $item->tanggal_kembali->locale('id')->isoFormat('D MMM YYYY') }}</td>
            
            <td>
                    <div style="margin-bottom:4px;"><b>Tujuan:</b> {{ Str::limit($item->tujuan_penggunaan, 30) }}</div>
                    <div style="font-size: 11px; color: var(--text-secondary);">
                        <div>👥 Peserta: <b>{{ $item->jumlah_peserta ?? 0 }} Orang</b></div>
                    </div>
                </td>
            <td>Rp {{ number_format($item->total_pembayaran, 0, ',', '.') }}</td>
            <td>
                @if($item->status_pembayaran == 'lunas')
                    <span class="status-badge badge-approved">Lunas</span>
                @else
                    <span class="status-badge badge-pending">Belum Lunas</span>
                @endif
            </td>
            <td>
                <span class="status-badge" style="background: var(--primary-light); color: var(--primary);">
                    E-Billing
                </span>
            </td>
            <td>
                <span class="status-badge 
                    @if(in_array($item->status, ['disetujui', 'disetujui_kasubag', 'selesai', 'dipinjam'])) badge-approved
                    @elseif($item->status == 'pending') badge-pending
                    @elseif(in_array($item->status, ['dalam_review', 'diteruskan_kasubag'])) badge-warning
                    @else badge-rejected @endif">
                    {{ ucfirst(str_replace('_', ' ', $item->status)) }}
                </span>
                @if($item->diteruskan_ke_kasubag_date)
                <br><small style="color:var(--text-secondary);">Fwd: {{ $item->diteruskan_ke_kasubag_date->locale('id')->isoFormat('D MMM') }}</small>
                @endif
            </td>
            <td>
                @if($item->status == 'dibatalkan')
                    <div style="text-align: center;">
                        <span style="font-size: 13px; color: var(--text-secondary); font-style: italic;">Tidak ada aksi</span>
                    </div>
                @else
                    <div class="action-btns" style="justify-content: center;">
                        <button class="act-btn act-detail" title="👁️ Detail" 
                                data-item="{{ json_encode($item) }}"
                                onclick="openDetailModal(this)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>

                        <button class="act-btn act-edit" title="✏️ Edit" 
                                data-item="{{ json_encode($item) }}"
                                onclick="openEditModal(this)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/>
                            </svg>
                        </button>

                        @if(in_array($item->status, ['pending', 'dalam_review']))
                            <button class="act-btn act-forward" title="➡️ Teruskan ke Kasubag" onclick="openForwardModal({{ $item->id }})">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                            </button>

                            <button class="act-btn act-reject" title="❌ Tolak" onclick="openRejectModal({{ $item->id }})">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12 19 6.41z"/></svg>
                            </button>
                        @endif

                        @if($item->status !== 'ditolak')
                            <button type="button" class="act-btn"
                                    style="background: #e0e7ff; color: #4361ee; width: auto; padding: 0 9px; gap: 4px; font-size: 11px; font-weight: 700;"
                                    title="Kelola / Unduh Surat Perjanjian Sewa"
                                    data-item='@json($item)'
                                    data-items-sewa='@json($resolvedItemsSewa)'
                                    onclick="openSuratModal(this)">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line>
                                </svg>
                                Surat Sewa
                            </button>
                        @endif

                        @if(in_array($item->status, ['disetujui_kasubag', 'disetujui', 'selesai', 'dipinjam']))
                            <button type="button" class="act-btn" style="background: #dcfce7; color: #10b981;" title="Upload Surat Perjanjian Final" onclick="openUploadModal({{ $item->id }})">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                            </button>

                            @if($item->surat_perjanjian_path)
                            <a href="{{ asset('storage/' . $item->surat_perjanjian_path) }}" target="_blank" class="act-btn" style="background: #f3e8fd; color: #9333ea;" title="Lihat Dokumen Perjanjian Final">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                </svg>
                            </a>
                            @endif
                        @endif
                    </div>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="11" style="text-align: center; padding: 40px; color: var(--text-secondary);">
                Tidak ada data peminjaman
            </td>
        </tr>
        @endforelse
        </tbody>
      </table>
    </div>

    <!-- PAGINATION -->
    @if($peminjaman->hasPages())
    <div class="table-footer">
        <span>Menampilkan {{ ($peminjaman->currentPage() - 1) * $peminjaman->perPage() + 1 }}–{{ min($peminjaman->total(), $peminjaman->currentPage() * $peminjaman->perPage()) }} dari {{ $peminjaman->total() }} data</span>
        <div class="pagination">
          @if($peminjaman->onFirstPage())
            <button class="page-btn" disabled style="opacity:0.5; cursor:not-allowed;"><i class="fas fa-chevron-left"></i></button>
          @else
            <a href="{{ $peminjaman->previousPageUrl() }}" class="page-btn"><i class="fas fa-chevron-left"></i></a>
          @endif

          @foreach($peminjaman->getUrlRange(max(1, $peminjaman->currentPage() - 2), min($peminjaman->lastPage(), $peminjaman->currentPage() + 2)) as $page => $url)
            <a href="{{ $url }}" class="page-btn {{ $peminjaman->currentPage() == $page ? 'active' : '' }}">{{ $page }}</a>
          @endforeach

          @if($peminjaman->hasMorePages())
            <a href="{{ $peminjaman->nextPageUrl() }}" class="page-btn"><i class="fas fa-chevron-right"></i></a>
          @else
            <button class="page-btn" disabled style="opacity:0.5; cursor:not-allowed;"><i class="fas fa-chevron-right"></i></button>
          @endif
        </div>
      </div>
      @endif
    <div class="table-footer">
        <span>Menampilkan {{ $peminjaman->firstItem() ?? 0 }}–{{ $peminjaman->lastItem() ?? 0 }} dari {{ $peminjaman->total() }} data</span>
        <div class="pagination">
          {{ $peminjaman->appends(request()->query())->links() }}
        </div>
      </div>

  </div>
</main>

<!-- ✅ MODAL DETAIL PEMINJAMAN -->
<div class="modal-overlay" id="detailModal">
    <div class="modal modal-lg">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h3 class="modal-title" style="margin-bottom:0;">👁️ Detail Peminjaman Gedung</h3>
            <button onclick="closeModal('detailModal')" style="background:none; border:none; font-size:24px; cursor:pointer; color:var(--text-secondary);">&times;</button>
        </div>
        
        <table class="detail-table">
            <tr><td class="label-col">Nama Lengkap</td><td class="colon-col">:</td><td><span id="dtNama"></span></td></tr>
            <tr><td class="label-col">NIP/NIK</td><td class="colon-col">:</td><td><span id="dtNik"></span></td></tr>
            <tr><td class="label-col">Instansi/Lembaga</td><td class="colon-col">:</td><td><span id="dtInstansi"></span></td></tr>
            <tr><td class="label-col">Kontak (HP/WA)</td><td class="colon-col">:</td><td><span id="dtKontak"></span></td></tr>
            <tr><td class="label-col">Gedung / Fasilitas</td><td class="colon-col">:</td><td><span id="dtFasilitas" style="font-weight:600; color:var(--primary);"></span></td></tr>
            <tr><td class="label-col">Jadwal Pinjam</td><td class="colon-col">:</td><td><span id="dtTglPinjam"></span> <span style="color:var(--text-secondary); margin:0 6px;">s/d</span> <span id="dtTglKembali"></span></td></tr>
            <tr><td class="label-col">Jam Penggunaan</td><td class="colon-col">:</td><td><span id="dtWaktu"></span></td></tr>
            <tr><td class="label-col">Tujuan/Keperluan</td><td class="colon-col">:</td><td><span id="dtTujuan"></span></td></tr>
            <tr><td class="label-col">Tarif per Hari</td><td class="colon-col">:</td><td>Rp <span id="dtTarif"></span></td></tr>
            <tr><td class="label-col">Total Bayar</td><td class="colon-col">:</td><td><span style="font-weight:700; color:var(--success);">Rp <span id="dtTotal"></span></span></td></tr>
            <tr><td class="label-col">Status Pembayaran</td><td class="colon-col">:</td><td><span id="dtStatusBayar"></span></td></tr>
            <tr><td class="label-col">Cara Pembayaran</td><td class="colon-col">:</td><td><span id="dtCaraBayar"></span></td></tr>
            <tr><td class="label-col">Status Peminjaman</td><td class="colon-col">:</td><td><span id="dtStatus" style="font-weight:700;"></span></td></tr>
            <tr id="rowDtKomentar" style="display:none;">
                <td class="label-col" style="color:var(--danger)">Alasan / Komentar</td><td class="colon-col" style="color:var(--danger)">:</td>
                <td><span id="dtKomentar" style="color:var(--danger); font-style:italic;"></span></td>
            </tr>
            <tr> 
                <td class="label-col">Lampiran Surat</td><td class="colon-col">:
                    @if($peminjaman->first() && $peminjaman->first()->surat_path)
                        <a href="{{ route('adminsarpras.download-surat', $peminjaman->first()->id) }}" class="btn-primary" title="📄 Download Surat" download>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="#fff">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14,2 14,8 20,8"/>
                                <line x1="16" y1="13" x2="8" y2="21"/>
                                <line x1="16" y1="21" x2="8" y2="13"/>
                            </svg>
                            Download Surat
                        </a>
                    @else
                        <span style="color:var(--text-secondary); font-style:italic;">Tidak ada lampiran</span>
                    @endif
                </td>
            </tr>
        </table>

        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="closeModal('detailModal')">Tutup</button>
        </div>
    </div>
</div>


<!-- ✅ MODAL EDIT PEMINJAMAN -->
<div class="modal-overlay" id="editModal">
    <div class="modal modal-lg">
        <h3 class="modal-title">✏️ Edit Data Peminjaman</h3>
        <form id="editForm">
            <input type="hidden" id="editId" name="id">
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nama Peminjam</label>
                    <input type="text" class="form-input" id="editNama" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Fasilitas / Gedung</label>
                    <input type="text" class="form-input" id="editFasilitas" disabled>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Total Pembayaran (Rp) <span style="color:#e63946">*</span></label>
                    <input type="number" class="form-input" name="total_pembayaran" id="editTotalBayar" required min="0">
                </div>
                <div class="form-group">
                    <label class="form-label">Status Pembayaran <span style="color:#e63946">*</span></label>
                    <select class="form-input" name="status_pembayaran" id="editStatusPembayaran" required>
                        <option value="belum_lunas">Belum Lunas</option>
                        <option value="lunas">Lunas</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Status Verifikasi / Peminjaman <span style="color:#e63946">*</span></label>
                <select class="form-input" name="status" id="editStatus" required>
                    <option value="pending">Pending</option>
                    <option value="dalam_review">Dalam Review (Di Kasubag)</option>
                    <option value="disetujui_kasubag">Disetujui Kasubag</option>
                    <option value="disetujui">Disetujui Final</option>
                    <option value="ditolak">Ditolak</option>
                </select>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Batal</button>
                <button type="submit" class="btn-primary">💾 Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Forward to Kasubag -->
<div class="modal-overlay" id="forwardModal">
    <div class="modal">
        <h3 class="modal-title">📤 Teruskan ke Kasubag</h3>
        <form id="forwardForm">
            <input type="hidden" id="forwardId" name="id">
            <div class="form-group">
                <label class="form-label">Komentar untuk Kasubag (Opsional)</label>
                <textarea class="form-input" name="komentar" rows="4" placeholder="Tulis instruksi/keterangan untuk Kasubag..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('forwardModal')">Batal</button>
                <button type="submit" class="btn-primary">✅ Teruskan ke Kasubag</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reject -->
<div class="modal-overlay" id="rejectModal">
    <div class="modal">
        <h3 class="modal-title">❌ Tolak Peminjaman</h3>
        <form id="rejectForm">
            <input type="hidden" id="rejectId" name="id">
            <div class="form-group">
                <label class="form-label">Alasan Penolakan <span style="color:#e63946">*</span></label>
                <textarea class="form-input" name="komentar" rows="4" required placeholder="Jelaskan alasan penolakan secara jelas..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('rejectModal')">Batal</button>
                <button type="submit" class="btn-primary" style="background:var(--danger)">🚫 Tolak</button>
            </div>
        </form>
    </div>
</div>

<!--- Modal Upload Surat Perjanjian Final -->
<div class="modal-overlay" id="uploadModal">
    <div class="modal">
        <h3 class="modal-title">📤 Upload Surat Perjanjian Final</h3>
        <form id="uploadForm" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="form-label">File Surat (PDF) <span style="color:#e63946">*</span></label>
                <input type="file" name="surat_bast" class="form-input" accept="application/pdf" required style="background: white;">
                <p style="font-size: 11px; color: var(--text-secondary); margin-top: 8px;">Pastikan file PDF yang diunggah adalah dokumen final yang sudah ditandatangani. Ukuran maksimal 5MB.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('uploadModal')">Batal</button>
                <button type="submit" class="btn-primary" style="background: var(--success);"><i class="fas fa-upload"></i> Upload Dokumen</button>
            </div>
        </form>
    </div>
</div>

<!-- ✅ MODAL BUAT SURAT PERJANJIAN SEWA (MANUAL ADMIN SARPRAS) -->
<div class="modal-overlay" id="createSuratModal">
    <div class="modal modal-xl">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h3 class="modal-title" style="margin-bottom:0;">📄 Buat Surat Perjanjian Sewa</h3>
            <button type="button" onclick="closeModal('createSuratModal')" style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--text-secondary);">&times;</button>
        </div>
        <form method="POST" action="{{ route('adminsarpras.peminjaman.store') }}" id="createSuratForm">
            @csrf
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nomor Surat (Opsional)</label>
                    <input type="text" class="form-input" name="nomor_surat" id="createNomorSurat" placeholder="Kosongkan untuk nomor /C7.30/LK.01.02/{{ now()->year }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Surat</label>
                    <input type="date" class="form-input" name="tanggal_surat" id="createTanggalSurat" value="{{ now()->format('Y-m-d') }}">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nama PIHAK KEDUA (Penyewa) <span style="color:#e63946">*</span></label>
                    <input type="text" class="form-input" name="nama_lengkap" required placeholder="Contoh: Andi Isna Arifandi, S.Si, A.Pt">
                </div>
                <div class="form-group">
                    <label class="form-label">NIP / NIK PIHAK KEDUA <span style="color:#e63946">*</span></label>
                    <input type="text" class="form-input" name="nip_nik" required placeholder="Masukkan NIP (18 digit) atau NIK (16 digit)">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Jabatan PIHAK KEDUA <span style="color:#e63946">*</span></label>
                    <input type="text" class="form-input" name="jabatan_pihak_kedua" required placeholder="Contoh: Ketua Tim Pencegahan dan Pemberdayaan Masyarakat">
                </div>
                <div class="form-group">
                    <label class="form-label">Unit Kerja / Instansi <span style="color:#e63946">*</span></label>
                    <input type="text" class="form-input" name="instansi_lembaga" required placeholder="Contoh: BNN Kabupaten Bone Bolango">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Pilih Gedung / Fasilitas Master (Opsional)</label>
                    <select class="form-input" name="gedung_id" id="createGedungId" onchange="onCreateGedungChange(this)">
                        <option value="">-- Pilih Gedung / Ruangan --</option>
                        @foreach($gedungList ?? [] as $g)
                            @php
                                $katLabel = $kategoriOptions[$g->kategori] ?? ucwords(str_replace('_', ' ', $g->kategori ?? 'Ruang / Gedung'));
                            @endphp
                            <option value="{{ $g->id }}"
                                    data-nama="{{ $g->nama_gedung }}"
                                    data-kategori="{{ $katLabel }}"
                                    data-tarif="{{ (int) ($g->tarif_sewa ?? 0) }}">
                                {{ $g->nama_gedung }} ({{ $katLabel }} - Rp {{ number_format($g->tarif_sewa ?? 0, 0, ',', '.') }}/hari)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Perioditas Sewa</label>
                    <input type="text" class="form-input" name="perioditas_sewa" value="Per Hari" placeholder="Per Hari">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tanggal Mulai Sewa <span style="color:#e63946">*</span></label>
                    <input type="date" class="form-input" name="tanggal_pinjam" id="createTglPinjam" value="{{ now()->format('Y-m-d') }}" required onchange="recalcCreateTotal()">
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Selesai Sewa <span style="color:#e63946">*</span></label>
                    <input type="date" class="form-input" name="tanggal_kembali" id="createTglKembali" value="{{ now()->format('Y-m-d') }}" required onchange="recalcCreateTotal()">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Biaya Sewa (Rp) <span style="color:#e63946">*</span></label>
                    <input type="number" class="form-input" name="total_pembayaran" id="createTotalBayar" required min="0" value="0">
                </div>
                <div class="form-group">
                    <label class="form-label">Status Pembayaran</label>
                    <select class="form-input" name="status_pembayaran">
                        <option value="belum_lunas">Belum Lunas</option>
                        <option value="lunas">Lunas</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Peruntukan Sewa (Poin D) <span style="color:#e63946">*</span></label>
                <textarea class="form-input" name="tujuan_penggunaan" rows="2" required placeholder="Contoh: Pelaksanaan Kegiatan Monitoring dan Evaluasi ... Tahun 2026"></textarea>
            </div>

            <div class="form-group">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <label class="form-label" style="margin-bottom:0;">Jenis & Jumlah BMN yang Disewakan (Tabel A) <span style="color:#e63946">*</span></label>
                    <button type="button" onclick="addBmnRow('createItemsSewaBody')" style="padding:5px 12px; border-radius:8px; border:1px solid var(--primary); background:var(--primary-light); color:var(--primary); font-size:12px; font-weight:600; cursor:pointer;">+ Tambah Baris</button>
                </div>
                <table style="width:100%; border-collapse:collapse; min-width:unset;">
                    <thead>
                        <tr>
                            <th style="width:36px; padding:8px;">No</th>
                            <th style="padding:8px;">Jenis BMN</th>
                            <th style="width:110px; padding:8px;">Jumlah BMN</th>
                            <th style="padding:8px;">Keterangan</th>
                            <th style="width:46px; padding:8px;"></th>
                        </tr>
                    </thead>
                    <tbody id="createItemsSewaBody"></tbody>
                </table>
            </div>

            <div class="form-group" style="background:#f8fafc; border:1px solid var(--border); padding:10px 14px; border-radius:10px;">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
                    <input type="checkbox" name="teruskan_kasubag" value="1" checked>
                    <span>Langsung teruskan ke Kasubag untuk persetujuan (TTD Kepala BPMP otomatis terpasang setelah disetujui Kasubag)</span>
                </label>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('createSuratModal')">Batal</button>
                <button type="submit" class="btn-primary">💾 Simpan Surat Perjanjian</button>
            </div>
        </form>
    </div>
</div>

<!-- ✅ MODAL KELOLA / UNDUH SURAT PERJANJIAN SEWA -->
<div class="modal-overlay" id="suratPerjanjianModal">
    <div class="modal modal-xl">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h3 class="modal-title" style="margin-bottom:0;">📑 Kelola Surat Perjanjian Sewa</h3>
            <button type="button" onclick="closeModal('suratPerjanjianModal')" style="background:none;border:none;font-size:22px;cursor:pointer;color:var(--text-secondary);">&times;</button>
        </div>

        <div id="suratApprovalBanner" style="padding:10px 14px; border-radius:10px; font-size:12.5px; font-weight:600; margin-bottom:16px;"></div>

        <form id="suratPerjanjianForm">
            <input type="hidden" id="suratPeminjamanId">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nomor Surat</label>
                    <input type="text" class="form-input" id="suratNomor" name="nomor_surat" placeholder="Kosongkan untuk nomor /C7.30/LK.01.02/{{ now()->year }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Surat</label>
                    <input type="date" class="form-input" id="suratTanggal" name="tanggal_surat">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Jabatan PIHAK KEDUA <span style="color:#e63946">*</span></label>
                    <input type="text" class="form-input" id="suratJabatanPihakKedua" name="jabatan_pihak_kedua" required placeholder="Contoh: Ketua Tim / Kepala Bidang">
                </div>
                <div class="form-group">
                    <label class="form-label">Perioditas Sewa</label>
                    <input type="text" class="form-input" id="suratPerioditas" name="perioditas_sewa" value="Per Hari">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tanggal Mulai Sewa <span style="color:#e63946">*</span></label>
                    <input type="date" class="form-input" id="suratTglPinjam" name="tanggal_pinjam" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Selesai Sewa <span style="color:#e63946">*</span></label>
                    <input type="date" class="form-input" id="suratTglKembali" name="tanggal_kembali" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Biaya Sewa (Rp) <span style="color:#e63946">*</span></label>
                <input type="number" class="form-input" id="suratTotalBayar" name="total_pembayaran" required min="0">
            </div>

            <div class="form-group">
                <label class="form-label">Peruntukan Sewa (Poin D) <span style="color:#e63946">*</span></label>
                <textarea class="form-input" id="suratTujuan" name="tujuan_penggunaan" rows="2" required></textarea>
            </div>

            <div class="form-group">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <label class="form-label" style="margin-bottom:0;">Jenis & Jumlah BMN yang Disewakan (Tabel A) <span style="color:#e63946">*</span></label>
                    <button type="button" onclick="addBmnRow('editItemsSewaBody')" style="padding:5px 12px; border-radius:8px; border:1px solid var(--primary); background:var(--primary-light); color:var(--primary); font-size:12px; font-weight:600; cursor:pointer;">+ Tambah Baris</button>
                </div>
                <table style="width:100%; border-collapse:collapse; min-width:unset;">
                    <thead>
                        <tr>
                            <th style="width:36px; padding:8px;">No</th>
                            <th style="padding:8px;">Jenis BMN</th>
                            <th style="width:110px; padding:8px;">Jumlah BMN</th>
                            <th style="padding:8px;">Keterangan</th>
                            <th style="width:46px; padding:8px;"></th>
                        </tr>
                    </thead>
                    <tbody id="editItemsSewaBody"></tbody>
                </table>
            </div>

            <div class="modal-footer" style="flex-wrap: wrap;">
                <button type="button" class="btn-cancel" onclick="closeModal('suratPerjanjianModal')">Tutup</button>
                <button type="submit" class="btn-primary" style="background: var(--primary);">💾 Simpan Data Surat</button>
                <button type="button" class="btn-primary" style="background: #0ea5e9;" onclick="saveAndOpenSuratPdf('preview')">👁️ Preview PDF</button>
                <button type="button" class="btn-primary" style="background: #10b981;" onclick="saveAndOpenSuratPdf('download')">⬇️ Unduh PDF</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    
    // Tab Filter Helper
    window.filterTab = function(status, element) {
        document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
        element.classList.add('active');
        
        const url = new URL(window.location);
        if (status !== 'semua') {
            url.searchParams.set('status', status);
        } else {
            url.searchParams.delete('status');
        }
        window.location.href = url;
    }

    // Modal Trigger Helpers
    window.openForwardModal = function(id) {
        document.getElementById('forwardId').value = id;
        document.getElementById('forwardModal').classList.add('open');
    }
    window.openRejectModal = function(id) {
        document.getElementById('rejectId').value = id;
        document.getElementById('rejectModal').classList.add('open');
    }
    
    // ✅ BUKA MODAL DETAIL DAN ISI DATA
    window.openDetailModal = function(btnElement) {
        const item = JSON.parse(btnElement.getAttribute('data-item'));
        
        document.getElementById('dtNama').innerText = item.nama_lengkap || '-';
        document.getElementById('dtNik').innerText = item.nip_nik || '-';
        document.getElementById('dtInstansi').innerText = item.instansi_lembaga || '-';
        document.getElementById('dtFasilitas').innerText = item.nama_fasilitas || item.fasilitas || '-';
        
        document.getElementById('dtTglPinjam').innerText = item.tanggal_pinjam ? item.tanggal_pinjam.substring(0, 10) : '-';
        document.getElementById('dtTglKembali').innerText = item.tanggal_kembali ? item.tanggal_kembali.substring(0, 10) : '-';
        document.getElementById('dtWaktu').innerText = (item.jam_mulai || '-') + ' s/d ' + (item.jam_selesai || '-');
        document.getElementById('dtTujuan').innerText = item.tujuan_penggunaan || '-';
        
        document.getElementById('dtTarif').innerText = parseInt(item.tarif_per_hari || 0).toLocaleString('id-ID');
        document.getElementById('dtTotal').innerText = parseInt(item.total_pembayaran || 0).toLocaleString('id-ID');
        document.getElementById('dtStatusBayar').innerText = item.status_pembayaran === 'lunas' ? 'Lunas' : 'Belum Lunas';
        document.getElementById('dtCaraBayar').innerText = (item.cara_pembayaran || 'E-Billing').toUpperCase();
        
        document.getElementById('dtStatus').innerText = item.status.replace(/_/g, ' ').toUpperCase();
        
        if (item.komentar) {
            document.getElementById('dtKomentar').innerText = item.komentar;
            document.getElementById('rowDtKomentar').style.display = 'table-row';
        } else {
            document.getElementById('rowDtKomentar').style.display = 'none';
        }
        
        document.getElementById('detailModal').classList.add('open');
    }

    // ✅ BUKA MODAL EDIT DAN ISI DATA
    window.openEditModal = function(btnElement) {
        const item = JSON.parse(btnElement.getAttribute('data-item'));
        
        document.getElementById('editId').value = item.id;
        document.getElementById('editNama').value = item.nama_lengkap;
        document.getElementById('editFasilitas').value = item.nama_fasilitas || item.fasilitas;
        
        document.getElementById('editTotalBayar').value = Math.floor(item.total_pembayaran);
        document.getElementById('editStatusPembayaran').value = item.status_pembayaran;
        document.getElementById('editStatus').value = item.status;
        
        document.getElementById('editModal').classList.add('open');
    }

    window.closeModal = function(modalId) {
        document.getElementById(modalId).classList.remove('open');
        if (modalId === 'forwardModal') document.getElementById('forwardForm').reset();
        if (modalId === 'rejectModal') document.getElementById('rejectForm').reset();
        if (modalId === 'editModal') document.getElementById('editForm').reset();
    }

    // ✅ EDIT FORM SUBMIT (Fetch API)
    document.getElementById('editForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('editId').value;
        const payload = {
            total_pembayaran: this.querySelector('input[name="total_pembayaran"]').value,
            status_pembayaran: this.querySelector('select[name="status_pembayaran"]').value,
            status: this.querySelector('select[name="status"]').value,
        };
        
        fetch(`/adminsarpras/peminjaman/${id}/update`, {
            method: 'PUT',
            headers: {
                'X-CSRF-TOKEN': token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Gagal menyimpan perubahan!');
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Terjadi kesalahan koneksi.');
        });
    });

    // ✅ FORWARD FORM - JSON
    document.getElementById('forwardForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('forwardId').value;
        const komentar = this.querySelector('textarea[name="komentar"]').value;
        
        fetch(`/adminsarpras/peminjaman/${id}/forward`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ komentar })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) { location.reload(); } 
            else { alert(data.message || 'Gagal meneruskan!'); }
        })
        .catch(err => { console.error('Error:', err); alert('Terjadi kesalahan.'); });
    });

    // ✅ REJECT FORM - JSON
    document.getElementById('rejectForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('rejectId').value;
        const komentar = this.querySelector('textarea[name="komentar"]').value;
        
        if (!komentar.trim()) {
            alert('Alasan penolakan wajib diisi!');
            return;
        }
        
        fetch(`/adminsarpras/peminjaman/${id}/reject`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ komentar })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) { location.reload(); } 
            else { alert(data.message || 'Gagal menolak!'); }
        })
        .catch(err => { console.error('Error:', err); alert('Terjadi kesalahan.'); });
    });

    // Auto hide toast
    setTimeout(() => {
        const toasts = document.querySelectorAll('#errorToast, #successToast');
        toasts.forEach(toast => toast.remove());
    }, 5000);

    // ✅ BUKA MODAL UPLOAD SURAT
    window.openUploadModal = function(id) {
        const form = document.getElementById('uploadForm');
        form.action = `/adminsarpras/peminjaman-gedung/${id}/upload-surat`; 
        document.getElementById('uploadModal').classList.add('open');
    }

    // ✅ HELPER MULTI-BARIS BMN UNTUK TABEL A SURAT PERJANJIAN SEWA
    function reindexBmnRows(tbodyId) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        const rows = tbody.querySelectorAll('tr');
        rows.forEach((tr, idx) => {
            tr.querySelector('.bmn-no').textContent = idx + 1;
            tr.querySelector('.bmn-jenis').name = `items_sewa[${idx}][jenis_bmn]`;
            tr.querySelector('.bmn-jumlah').name = `items_sewa[${idx}][jumlah_bmn]`;
            tr.querySelector('.bmn-ket').name = `items_sewa[${idx}][keterangan]`;
            const delBtn = tr.querySelector('.bmn-del');
            if (delBtn) {
                delBtn.disabled = rows.length <= 1;
                delBtn.style.opacity = rows.length <= 1 ? '0.4' : '1';
            }
        });
    }

    window.addBmnRow = function(tbodyId, rowData = {}) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="bmn-no" style="text-align:center; padding:6px 4px; font-weight:600;"></td>
            <td style="padding:6px 4px;"><input type="text" class="form-input bmn-jenis" required placeholder="Contoh: Ruang Kelas" value="${escapeAttr(rowData.jenis_bmn || '')}"></td>
            <td style="padding:6px 4px;"><input type="number" class="form-input bmn-jumlah" required min="1" value="${parseInt(rowData.jumlah_bmn || 1, 10) || 1}"></td>
            <td style="padding:6px 4px;"><input type="text" class="form-input bmn-ket" required placeholder="Contoh: Aula Kelas Tilango" value="${escapeAttr(rowData.keterangan || '')}"></td>
            <td style="text-align:center; padding:6px 4px;">
                <button type="button" class="bmn-del" style="width:28px;height:28px;border-radius:6px;border:none;background:#fee2e2;color:#dc2626;cursor:pointer;font-weight:700;" title="Hapus baris">&times;</button>
            </td>
        `;
        tr.querySelector('.bmn-del').addEventListener('click', () => {
            if (tbody.querySelectorAll('tr').length > 1) {
                tr.remove();
                reindexBmnRows(tbodyId);
            }
        });
        tbody.appendChild(tr);
        reindexBmnRows(tbodyId);
    };

    function escapeAttr(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    window.openCreateSuratModal = function() {
        const tbody = document.getElementById('createItemsSewaBody');
        tbody.innerHTML = '';
        addBmnRow('createItemsSewaBody', { jenis_bmn: '', jumlah_bmn: 1, keterangan: '' });
        document.getElementById('createSuratModal').classList.add('open');
    };

    window.onCreateGedungChange = function(sel) {
        const opt = sel.options[sel.selectedIndex];
        const tbody = document.getElementById('createItemsSewaBody');
        const firstRow = tbody.querySelector('tr');
        if (opt && opt.value && firstRow) {
            firstRow.querySelector('.bmn-jenis').value = opt.dataset.kategori || '';
            firstRow.querySelector('.bmn-ket').value = opt.dataset.nama || '';
        }
        recalcCreateTotal();
    };

    window.recalcCreateTotal = function() {
        const sel = document.getElementById('createGedungId');
        const opt = sel?.options[sel.selectedIndex];
        const tarif = parseFloat(opt?.dataset?.tarif || 0);
        if (!opt || !opt.value || tarif <= 0) return;

        const t1 = document.getElementById('createTglPinjam').value;
        const t2 = document.getElementById('createTglKembali').value;
        let days = 1;
        if (t1 && t2) {
            const diff = Math.round((new Date(t2) - new Date(t1)) / 86400000);
            days = diff >= 0 ? diff + 1 : 1;
        }
        document.getElementById('createTotalBayar').value = Math.round(tarif * days);
    };

    window.openSuratModal = function(btnElement) {
        const item = JSON.parse(btnElement.getAttribute('data-item'));
        const itemsSewa = JSON.parse(btnElement.getAttribute('data-items-sewa') || '[]');

        document.getElementById('suratPeminjamanId').value = item.id;
        document.getElementById('suratNomor').value = item.nomor_surat || '';
        document.getElementById('suratTanggal').value = item.tanggal_surat ? item.tanggal_surat.substring(0, 10) : '{{ now()->format("Y-m-d") }}';
        document.getElementById('suratJabatanPihakKedua').value = item.jabatan_pihak_kedua || '';
        document.getElementById('suratPerioditas').value = item.perioditas_sewa || 'Per Hari';
        document.getElementById('suratTglPinjam').value = item.tanggal_pinjam ? item.tanggal_pinjam.substring(0, 10) : '';
        document.getElementById('suratTglKembali').value = item.tanggal_kembali ? item.tanggal_kembali.substring(0, 10) : '';
        document.getElementById('suratTotalBayar').value = Math.floor(item.total_pembayaran || 0);
        document.getElementById('suratTujuan').value = item.tujuan_penggunaan || '';

        const banner = document.getElementById('suratApprovalBanner');
        const approved = ['disetujui_kasubag', 'disetujui', 'selesai', 'dipinjam'].includes(item.status);
        if (approved) {
            banner.style.background = '#ecfdf5';
            banner.style.color = '#065f46';
            banner.style.border = '1px solid #a7f3d0';
            banner.textContent = '✓ Sudah disetujui Kasubag — Tanda tangan digital Kepala BPMP otomatis terpasang di PDF Surat Perjanjian Sewa.';
        } else {
            banner.style.background = '#fffbeb';
            banner.style.color = '#92400e';
            banner.style.border = '1px solid #fde68a';
            banner.textContent = '⏳ Belum disetujui Kasubag — Pratinjau PDF draft belum menampilkan tanda tangan digital Kepala BPMP.';
        }

        const tbody = document.getElementById('editItemsSewaBody');
        tbody.innerHTML = '';
        if (Array.isArray(itemsSewa) && itemsSewa.length > 0) {
            itemsSewa.forEach(row => addBmnRow('editItemsSewaBody', row));
        } else {
            addBmnRow('editItemsSewaBody', { jenis_bmn: '', jumlah_bmn: 1, keterangan: '' });
        }

        document.getElementById('suratPerjanjianModal').classList.add('open');
    };

    function collectSuratPayload() {
        const rows = [];
        document.querySelectorAll('#editItemsSewaBody tr').forEach(tr => {
            rows.push({
                jenis_bmn: tr.querySelector('.bmn-jenis').value.trim(),
                jumlah_bmn: parseInt(tr.querySelector('.bmn-jumlah').value, 10) || 1,
                keterangan: tr.querySelector('.bmn-ket').value.trim(),
            });
        });

        return {
            nomor_surat: document.getElementById('suratNomor').value,
            tanggal_surat: document.getElementById('suratTanggal').value,
            jabatan_pihak_kedua: document.getElementById('suratJabatanPihakKedua').value,
            perioditas_sewa: document.getElementById('suratPerioditas').value,
            tanggal_pinjam: document.getElementById('suratTglPinjam').value,
            tanggal_kembali: document.getElementById('suratTglKembali').value,
            total_pembayaran: document.getElementById('suratTotalBayar').value,
            tujuan_penggunaan: document.getElementById('suratTujuan').value,
            items_sewa: rows,
        };
    }

    async function persistSuratData(id) {
        const payload = collectSuratPayload();
        const res = await fetch(`/adminsarpras/peminjaman-gedung/${id}/surat-perjanjian`, {
            method: 'PUT',
            headers: {
                'X-CSRF-TOKEN': token,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            const firstErr = data?.errors ? Object.values(data.errors)[0][0] : (data?.message || 'Gagal menyimpan data surat!');
            throw new Error(firstErr);
        }
        return data;
    }

    document.getElementById('suratPerjanjianForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const id = document.getElementById('suratPeminjamanId').value;
        try {
            await persistSuratData(id);
            location.reload();
        } catch (err) {
            alert(err.message || 'Gagal menyimpan data surat.');
        }
    });

    window.saveAndOpenSuratPdf = async function(mode) {
        const form = document.getElementById('suratPerjanjianForm');
        if (!form.reportValidity()) return;
        const id = document.getElementById('suratPeminjamanId').value;
        try {
            await persistSuratData(id);
            const tgl = document.getElementById('suratTanggal').value;
            const qs = new URLSearchParams();
            if (tgl) qs.set('tanggal_surat', tgl);
            if (mode === 'preview') qs.set('mode', 'preview');
            const targetUrl = `/adminsarpras/peminjaman-gedung/${id}/generate-surat?${qs.toString()}`;
            window.open(targetUrl, '_blank');
        } catch (err) {
            alert(err.message || 'Gagal menyimpan data surat.');
        }
    };
});
</script>
</body>
</html>
