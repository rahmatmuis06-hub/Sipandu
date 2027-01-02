<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SIPANDU - Log Aktivitas Sistem</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --primary: #3b5bdb;
      --primary-dark: #2b44b5;
      --primary-light: #eef2ff;
      --text: #0f172a;
      --muted: #475569;
      --border: #e2e8f0;
      --card-bg: #ffffff;
      --bg: #f8fafc;
      --danger: #b91c1c;
      --danger-bg: #fee2e2;
      --success: #14532d;
      --success-bg: #dcfce7;
      --warning: #78350f;
      --warning-bg: #fef3c7;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: var(--bg);
      color: var(--text);
      display: flex;
      min-height: 100vh;
    }

    a[href], button, select, summary, label[for] {
      cursor: pointer;
    }

    button:disabled, select:disabled, input:disabled {
      cursor: not-allowed;
    }

    a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible {
      outline: 2px solid var(--primary);
      outline-offset: 2px;
    }

    .main {
      margin-left: 260px;
      flex: 1;
      padding: 0 32px 44px;
      min-width: 0;
    }

    .topbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      padding: 22px 0 20px;
      border-bottom: 1px solid var(--border);
      margin-bottom: 24px;
      flex-wrap: wrap;
    }

    .page-title {
      font-size: 24px;
      font-weight: 800;
      color: var(--text);
      line-height: 1.2;
    }

    .page-sub {
      font-size: 13.5px;
      color: var(--muted);
      margin-top: 4px;
      line-height: 1.45;
    }

    .topbar-actions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .btn-action-top {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 44px;
      padding: 10px 16px;
      border-radius: 10px;
      font-family: inherit;
      font-size: 13.5px;
      font-weight: 700;
      text-decoration: none;
      border: 1px solid transparent;
      transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .btn-export {
      background: #14532d;
      color: #ffffff;
    }

    .btn-export:hover {
      background: #166534;
    }

    .btn-prune {
      background: #ffffff;
      color: #991b1b;
      border-color: #fca5a5;
    }

    .btn-prune:hover {
      background: #fef2f2;
      border-color: #f87171;
    }

    .alert {
      padding: 14px 18px;
      border-radius: 12px;
      margin-bottom: 20px;
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      font-size: 13.5px;
      font-weight: 600;
      line-height: 1.45;
    }

    .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .alert-danger { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
    .alert-warning { background: #fffbeb; color: #78350f; border: 1px solid #fde68a; }

    .alert-close {
      background: none;
      border: none;
      color: inherit;
      font-size: 16px;
      font-weight: 700;
      padding: 4px 8px;
      line-height: 1;
      border-radius: 6px;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    .stat-card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 18px 20px;
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .stat-icon {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      display: grid;
      place-items: center;
      font-size: 18px;
      flex-shrink: 0;
    }

    .stat-value {
      font-size: 24px;
      font-weight: 800;
      line-height: 1.15;
      color: var(--text);
    }

    .stat-label {
      font-size: 12.5px;
      color: var(--muted);
      font-weight: 600;
      margin-top: 2px;
    }

    .filter-card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 18px 20px;
      margin-bottom: 20px;
    }

    .filter-grid {
      display: grid;
      grid-template-columns: 1.5fr repeat(3, 1fr);
      gap: 14px;
      margin-bottom: 14px;
    }

    .filter-grid-secondary {
      display: grid;
      grid-template-columns: 1.5fr 1fr 1fr auto;
      gap: 14px;
      align-items: end;
    }

    .field-group label {
      display: block;
      font-size: 12px;
      font-weight: 700;
      color: var(--text);
      margin-bottom: 6px;
    }

    .field-control {
      width: 100%;
      min-height: 44px;
      padding: 9px 12px;
      border: 1px solid #cbd5e1;
      border-radius: 9px;
      font-family: inherit;
      font-size: 13px;
      color: var(--text);
      background: #ffffff;
    }

    .field-control:focus {
      border-color: var(--primary);
    }

    .filter-buttons {
      display: flex;
      gap: 8px;
      align-items: center;
      flex-wrap: wrap;
    }

    .btn-filter {
      min-height: 44px;
      padding: 10px 18px;
      border-radius: 9px;
      border: none;
      background: var(--primary);
      color: #ffffff;
      font-family: inherit;
      font-size: 13px;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 7px;
    }

    .btn-filter:hover {
      background: var(--primary-dark);
    }

    .btn-reset {
      min-height: 44px;
      padding: 10px 16px;
      border-radius: 9px;
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: var(--text);
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .btn-reset:hover {
      background: #f1f5f9;
    }

    .table-card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: 14px;
      overflow: hidden;
    }

    .table-head-bar {
      padding: 14px 20px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }

    .table-head-title {
      font-size: 15px;
      font-weight: 700;
      color: var(--text);
    }

    .table-head-meta {
      font-size: 12.5px;
      color: var(--muted);
      font-weight: 600;
    }

    .sipandu-table-scroll {
      width: 100%;
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }

    table.log-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 920px;
    }

    .log-table thead th {
      text-align: left;
      padding: 12px 16px;
      font-size: 11.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      color: #334155;
      background: #f8fafc;
      border-bottom: 1px solid var(--border);
      white-space: nowrap;
    }

    .log-table tbody td {
      padding: 13px 16px;
      font-size: 13px;
      border-bottom: 1px solid var(--border);
      vertical-align: top;
      color: var(--text);
    }

    .log-table tbody tr:hover {
      background: #f8fafc;
    }

    .time-main {
      font-weight: 700;
      font-size: 13px;
      white-space: nowrap;
    }

    .time-sub {
      font-size: 11.5px;
      color: var(--muted);
      margin-top: 2px;
      white-space: nowrap;
    }

    .actor-name {
      font-weight: 700;
      font-size: 13px;
      color: var(--text);
    }

    .actor-sub {
      font-size: 12px;
      color: var(--muted);
      margin-top: 2px;
    }

    .module-tag {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 600;
      background: #f1f5f9;
      color: #1e293b;
      white-space: nowrap;
    }

    .action-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 700;
      white-space: nowrap;
    }

    .badge-created { background: #dbeafe; color: #1e3a8a; }
    .badge-updated { background: #fef3c7; color: #78350f; }
    .badge-deleted, .badge-login_failed, .badge-purged { background: #fee2e2; color: #991b1b; }
    .badge-approved, .badge-restored, .badge-login { background: #dcfce7; color: #14532d; }
    .badge-rejected, .badge-cancelled { background: #ffedd5; color: #9a3412; }
    .badge-imported, .badge-exported, .badge-backup { background: #ede9fe; color: #4c1d95; }
    .badge-logout { background: #f1f5f9; color: #334155; }

    .desc-main {
      font-weight: 600;
      color: var(--text);
      line-height: 1.4;
      word-break: break-word;
    }

    .desc-sub {
      margin-top: 3px;
      font-size: 12px;
      color: var(--muted);
      word-break: break-word;
    }

    .ip-cell {
      font-size: 12px;
      color: var(--muted);
      white-space: nowrap;
    }

    .btn-detail {
      min-height: 36px;
      padding: 6px 12px;
      border-radius: 8px;
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: var(--primary-dark);
      font-family: inherit;
      font-size: 12.5px;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      white-space: nowrap;
    }

    .btn-detail:hover {
      background: var(--primary-light);
      border-color: var(--primary);
    }

    .empty-state {
      padding: 44px 20px;
      text-align: center;
      color: var(--muted);
    }

    .empty-state i {
      font-size: 32px;
      color: #94a3b8;
      margin-bottom: 10px;
      display: block;
    }

    .empty-state h2 {
      font-size: 16px;
      font-weight: 700;
      color: var(--text);
      margin-bottom: 6px;
    }

    .empty-state p {
      font-size: 13.5px;
      margin-bottom: 14px;
    }

    .pagination-bar {
      padding: 14px 20px;
      border-top: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      background: #ffffff;
    }

    .pagination-summary {
      font-size: 12.5px;
      color: var(--muted);
      font-weight: 600;
    }

    .pagination-links {
      display: flex;
      align-items: center;
      gap: 6px;
      flex-wrap: wrap;
    }

    .page-link {
      min-width: 36px;
      min-height: 36px;
      padding: 6px 11px;
      border-radius: 8px;
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: var(--text);
      font-size: 12.5px;
      font-weight: 600;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .page-link:hover:not(.disabled):not(.active) {
      background: #f1f5f9;
      border-color: #94a3b8;
    }

    .page-link.active {
      background: var(--primary);
      border-color: var(--primary);
      color: #ffffff;
    }

    .page-link.disabled {
      opacity: 0.5;
      pointer-events: none;
    }

    .modal-overlay {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.55);
      z-index: 1200;
      align-items: center;
      justify-content: center;
      padding: 16px;
    }

    .modal-overlay.open {
      display: flex;
    }

    .modal-box {
      background: #ffffff;
      border-radius: 16px;
      width: 100%;
      max-width: 680px;
      max-height: 88vh;
      display: flex;
      flex-direction: column;
      border: 1px solid var(--border);
      box-shadow: 0 20px 44px rgba(15, 23, 42, 0.22);
      overflow: hidden;
    }

    .modal-box.modal-sm {
      max-width: 480px;
    }

    .modal-head {
      padding: 16px 22px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      background: #f8fafc;
    }

    .modal-head h2 {
      font-size: 16px;
      font-weight: 800;
      color: var(--text);
    }

    .modal-close-btn {
      width: 36px;
      height: 36px;
      border-radius: 8px;
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: var(--text);
      font-size: 15px;
      font-weight: 700;
      display: grid;
      place-items: center;
    }

    .modal-body {
      padding: 20px 22px;
      overflow-y: auto;
      font-size: 13.5px;
    }

    .modal-meta-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
      background: #f8fafc;
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 14px;
      margin-bottom: 16px;
    }

    .meta-item-label {
      font-size: 11.5px;
      font-weight: 700;
      color: var(--muted);
      text-transform: uppercase;
    }

    .meta-item-val {
      font-size: 13px;
      font-weight: 600;
      color: var(--text);
      margin-top: 2px;
      word-break: break-word;
    }

    .diff-table {
      width: 100%;
      border-collapse: collapse;
      border: 1px solid var(--border);
      border-radius: 10px;
      overflow: hidden;
    }

    .diff-table th {
      text-align: left;
      padding: 10px 12px;
      background: #f1f5f9;
      font-size: 12px;
      font-weight: 700;
      color: var(--text);
      border-bottom: 1px solid var(--border);
    }

    .diff-table td {
      padding: 10px 12px;
      font-size: 12.5px;
      border-bottom: 1px solid var(--border);
      vertical-align: top;
      word-break: break-word;
    }

    .val-old { color: #991b1b; background: #fef2f2; }
    .val-new { color: #14532d; background: #f0fdf4; }

    .modal-foot {
      padding: 14px 22px;
      border-top: 1px solid var(--border);
      background: #f8fafc;
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }

    .btn-modal-secondary {
      min-height: 44px;
      padding: 9px 16px;
      border-radius: 9px;
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: var(--text);
      font-family: inherit;
      font-size: 13px;
      font-weight: 600;
    }

    .btn-modal-danger {
      min-height: 44px;
      padding: 9px 18px;
      border-radius: 9px;
      border: none;
      background: #b91c1c;
      color: #ffffff;
      font-family: inherit;
      font-size: 13px;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 7px;
    }

    .btn-modal-danger:hover {
      background: #991b1b;
    }

    @media (max-width: 1024px) {
      .main {
        margin-left: 0;
        width: 100%;
        padding: 72px 18px 36px;
      }

      .stats-grid {
        grid-template-columns: repeat(2, 1fr);
      }

      .filter-grid,
      .filter-grid-secondary {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 768px) {
      .main {
        padding: 68px 14px 28px;
      }

      .page-title {
        font-size: 20px;
      }

      .stats-grid,
      .filter-grid,
      .filter-grid-secondary,
      .modal-meta-grid {
        grid-template-columns: 1fr;
      }

      .topbar-actions,
      .filter-buttons {
        width: 100%;
      }

      .btn-action-top,
      .btn-filter,
      .btn-reset {
        flex: 1;
        justify-content: center;
      }
    }
  </style>
</head>
<body>

@include('partials.sidebar')

<main class="main sipandu-main">
  <header class="topbar">
    <div>
      <h1 class="page-title">Log Aktivitas Sistem</h1>
      <p class="page-sub">Catatan audit aksi penting pengguna (login, perubahan data, persetujuan, ekspor, dan pengelolaan sistem) secara ringan.</p>
    </div>
    <div class="topbar-actions">
      <a href="{{ route('superadmin.log-aktivitas.export', request()->query()) }}" class="btn-action-top btn-export">
        <i class="fas fa-file-excel" aria-hidden="true"></i>
        <span>Unduh Excel</span>
      </a>
      <button type="button" class="btn-action-top btn-prune" id="openPruneBtn">
        <i class="fas fa-broom" aria-hidden="true"></i>
        <span>Bersihkan Log Lama</span>
      </button>
    </div>
  </header>

  @if(!empty($tableMissing))
    <div class="alert alert-warning" role="status">
      <div>Tabel <code>activity_logs</code> belum dibuat di database. Jalankan <code>php artisan migrate</code> agar pencatatan log aktif.</div>
    </div>
  @endif

  @if(session('success'))
    <div class="alert alert-success" role="status">
      <span><i class="fas fa-check-circle" aria-hidden="true"></i> {{ session('success') }}</span>
      <button type="button" class="alert-close" aria-label="Tutup notifikasi" onclick="this.parentElement.remove()">x</button>
    </div>
  @endif

  @if(session('error'))
    <div class="alert alert-danger" role="alert">
      <span><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> {{ session('error') }}</span>
      <button type="button" class="alert-close" aria-label="Tutup notifikasi" onclick="this.parentElement.remove()">x</button>
    </div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger" role="alert">
      <span>{{ $errors->first() }}</span>
      <button type="button" class="alert-close" aria-label="Tutup notifikasi" onclick="this.parentElement.remove()">x</button>
    </div>
  @endif

  <section class="stats-grid" aria-label="Ringkasan log aktivitas">
    <div class="stat-card">
      <div class="stat-icon" style="background:#eef2ff; color:#1e3a8a;"><i class="fas fa-database" aria-hidden="true"></i></div>
      <div>
        <div class="stat-value">{{ number_format($stats['total_logs']) }}</div>
        <div class="stat-label">Total Log Tersimpan</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:#dcfce7; color:#14532d;"><i class="fas fa-clock" aria-hidden="true"></i></div>
      <div>
        <div class="stat-value">{{ number_format($stats['today_logs']) }}</div>
        <div class="stat-label">Aktivitas Hari Ini</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:#fee2e2; color:#991b1b;"><i class="fas fa-shield-alt" aria-hidden="true"></i></div>
      <div>
        <div class="stat-value">{{ number_format($stats['failed_logins_7d']) }}</div>
        <div class="stat-label">Login Gagal (7 Hari)</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:#f1f5f9; color:#334155;"><i class="fas fa-filter" aria-hidden="true"></i></div>
      <div>
        <div class="stat-value">{{ number_format($stats['filtered_total']) }}</div>
        <div class="stat-label">Hasil Filter Saat Ini</div>
      </div>
    </div>
  </section>

  <section class="filter-card" aria-label="Filter log aktivitas">
    <form method="GET" action="{{ route('superadmin.log-aktivitas') }}">
      <div class="filter-grid">
        <div class="field-group">
          <label for="filter-search">Pencarian (Deskripsi, Objek, Pengguna, IP)</label>
          <input
            type="text"
            id="filter-search"
            name="search"
            class="field-control"
            value="{{ $filters['search'] }}"
            placeholder="Contoh: PULPEN, REQ-001, budi, 127.0.0.1"
          />
        </div>
        <div class="field-group">
          <label for="filter-module">Modul</label>
          <select id="filter-module" name="module" class="field-control">
            <option value="">Semua Modul</option>
            @foreach($modules as $key => $label)
              <option value="{{ $key }}" @selected($filters['module'] === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="field-group">
          <label for="filter-action">Jenis Aksi</label>
          <select id="filter-action" name="action" class="field-control">
            <option value="">Semua Aksi</option>
            @foreach($actions as $key => $label)
              <option value="{{ $key }}" @selected($filters['action'] === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="field-group">
          <label for="filter-role">Peran Pengguna</label>
          <select id="filter-role" name="role" class="field-control">
            <option value="">Semua Peran</option>
            @foreach($roles as $key => $label)
              <option value="{{ $key }}" @selected($filters['role'] === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="filter-grid-secondary">
        <div class="field-group">
          <label for="filter-user">Pengguna Tertentu</label>
          <select id="filter-user" name="user_id" class="field-control">
            <option value="">Semua Pengguna</option>
            @foreach($users as $u)
              <option value="{{ $u->id }}" @selected($filters['user_id'] === (string) $u->id)>{{ $u->name }} ({{ $u->username }})</option>
            @endforeach
          </select>
        </div>
        <div class="field-group">
          <label for="filter-start">Tanggal Mulai</label>
          <input type="date" id="filter-start" name="tanggal_mulai" class="field-control" value="{{ $filters['tanggal_mulai'] }}" />
        </div>
        <div class="field-group">
          <label for="filter-end">Tanggal Selesai</label>
          <input type="date" id="filter-end" name="tanggal_selesai" class="field-control" value="{{ $filters['tanggal_selesai'] }}" />
        </div>
        <div class="filter-buttons">
          <button type="submit" class="btn-filter">
            <i class="fas fa-search" aria-hidden="true"></i>
            <span>Terapkan Filter</span>
          </button>
          @if($hasFilters)
            <a href="{{ route('superadmin.log-aktivitas') }}" class="btn-reset">
              <i class="fas fa-rotate-left" aria-hidden="true"></i>
              <span>Reset</span>
            </a>
          @endif
        </div>
      </div>
    </form>
  </section>

  <section class="table-card" aria-label="Daftar log aktivitas">
    <div class="table-head-bar">
      <div class="table-head-title">Riwayat Audit Aktivitas</div>
      <div class="table-head-meta">
        Menampilkan {{ $logs->count() }} dari {{ number_format($logs->total()) }} baris log (25 baris per halaman)
      </div>
    </div>

    <div class="sipandu-table-scroll">
      <table class="log-table">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Pengguna & Peran</th>
            <th>Modul</th>
            <th>Aksi</th>
            <th>Deskripsi & Objek</th>
            <th>IP Address</th>
            <th>Detail</th>
          </tr>
        </thead>
        <tbody>
          @forelse($logs as $log)
            @php
              $detailPayload = [
                  'waktu' => $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '-',
                  'pengguna' => $log->user_name ?: 'Tamu / Sistem',
                  'username' => $log->user_username ?: '-',
                  'peran' => $log->role_label,
                  'modul' => $log->module_label,
                  'aksi' => $log->action_label,
                  'objek' => $log->subject_label ?: '-',
                  'deskripsi' => $log->description,
                  'ip' => $log->ip_address ?: '-',
                  'request' => trim(($log->method ? $log->method . ' ' : '') . ($log->url ?: '')),
                  'changes' => $log->changes,
              ];
            @endphp
            <tr>
              <td>
                <div class="time-main">{{ $log->created_at ? $log->created_at->format('d/m/Y') : '-' }}</div>
                <div class="time-sub">{{ $log->created_at ? $log->created_at->format('H:i:s') : '' }}</div>
              </td>
              <td>
                <div class="actor-name">{{ $log->user_name ?: 'Tamu / Sistem' }}</div>
                <div class="actor-sub">
                  {{ $log->role_label }}@if($log->user_username) &middot; {{ $log->user_username }}@endif
                </div>
              </td>
              <td>
                <span class="module-tag">{{ $log->module_label }}</span>
              </td>
              <td>
                <span class="action-badge badge-{{ $log->action }}">{{ $log->action_label }}</span>
              </td>
              <td>
                <div class="desc-main">{{ $log->description }}</div>
                @if($log->subject_label)
                  <div class="desc-sub">Objek: {{ $log->subject_label }}</div>
                @endif
              </td>
              <td class="ip-cell">
                <div>{{ $log->ip_address ?: '-' }}</div>
                @if($log->method)
                  <div class="time-sub">{{ $log->method }}</div>
                @endif
              </td>
              <td>
                <button
                  type="button"
                  class="btn-detail"
                  data-log-detail="{{ e(json_encode($detailPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) }}"
                >
                  <i class="fas fa-eye" aria-hidden="true"></i>
                  <span>Detail</span>
                </button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7">
                <div class="empty-state">
                  <i class="fas fa-clipboard-list" aria-hidden="true"></i>
                  <h2>Belum ada log aktivitas yang sesuai</h2>
                  <p>
                    @if($hasFilters)
                      Tidak ditemukan catatan log untuk kombinasi filter yang dipilih.
                    @else
                      Aktivitas pengguna akan tercatat otomatis ketika terjadi login atau perubahan data penting.
                    @endif
                  </p>
                  @if($hasFilters)
                    <a href="{{ route('superadmin.log-aktivitas') }}" class="btn-reset">Tampilkan Semua Log</a>
                  @endif
                </div>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if($logs->total() > 0)
      <div class="pagination-bar">
        <div class="pagination-summary">
          Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }} ({{ $logs->firstItem() }} s.d. {{ $logs->lastItem() }} dari {{ number_format($logs->total()) }} data)
        </div>
        @if($logs->hasPages())
          <nav class="pagination-links" aria-label="Navigasi halaman log">
            <a href="{{ $logs->previousPageUrl() ?: '#' }}" class="page-link {{ $logs->onFirstPage() ? 'disabled' : '' }}">Sebelumnya</a>
            @php
              $startPage = max(1, $logs->currentPage() - 2);
              $endPage = min($logs->lastPage(), $logs->currentPage() + 2);
            @endphp
            @for($p = $startPage; $p <= $endPage; $p++)
              <a href="{{ $logs->url($p) }}" class="page-link {{ $p === $logs->currentPage() ? 'active' : '' }}">{{ $p }}</a>
            @endfor
            <a href="{{ $logs->nextPageUrl() ?: '#' }}" class="page-link {{ $logs->hasMorePages() ? '' : 'disabled' }}">Berikutnya</a>
          </nav>
        @endif
      </div>
    @endif
  </section>
</main>

<!-- MODAL DETAIL LOG -->
<div class="modal-overlay" id="modalDetailLog" role="dialog" aria-modal="true" aria-labelledby="detailModalTitle">
  <div class="modal-box">
    <div class="modal-head">
      <h2 id="detailModalTitle">Rincian Log Aktivitas</h2>
      <button type="button" class="modal-close-btn" aria-label="Tutup modal detail" data-close-modal="modalDetailLog">x</button>
    </div>
    <div class="modal-body" id="detailModalBody"></div>
    <div class="modal-foot">
      <button type="button" class="btn-modal-secondary" data-close-modal="modalDetailLog">Tutup</button>
    </div>
  </div>
</div>

<!-- MODAL BERSIHKAN LOG LAMA -->
<div class="modal-overlay" id="modalPruneLogs" role="dialog" aria-modal="true" aria-labelledby="pruneModalTitle">
  <div class="modal-box modal-sm">
    <div class="modal-head">
      <h2 id="pruneModalTitle">Bersihkan Log Aktivitas Lama</h2>
      <button type="button" class="modal-close-btn" aria-label="Tutup modal pembersihan log" data-close-modal="modalPruneLogs">x</button>
    </div>
    <form method="POST" action="{{ route('superadmin.log-aktivitas.prune') }}">
      @csrf
      <div class="modal-body">
        <div class="alert alert-warning" style="margin-bottom: 16px;">
          <span>Log yang lebih lama dari rentang waktu terpilih akan dihapus permanen agar ukuran database tetap ringan. Pastikan Anda sudah mengunduh Excel bila masih diperlukan untuk arsip.</span>
        </div>
        <div class="field-group" style="margin-bottom: 14px;">
          <label for="retentionMonths">Hapus log yang lebih lama dari</label>
          <select id="retentionMonths" name="retention_months" class="field-control" required>
            <option value="12" selected>12 Bulan (Simpan 1 tahun terakhir)</option>
            <option value="6">6 Bulan (Simpan 6 bulan terakhir)</option>
            <option value="3">3 Bulan (Simpan 3 bulan terakhir)</option>
            <option value="1">1 Bulan (Simpan 1 bulan terakhir)</option>
          </select>
        </div>
        <div class="field-group">
          <label for="prunePassword">Verifikasi Password Operator</label>
          <input
            type="password"
            id="prunePassword"
            name="password_operator"
            class="field-control"
            placeholder="Masukkan password akun Anda saat ini"
            required
          />
        </div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn-modal-secondary" data-close-modal="modalPruneLogs">Batal</button>
        <button type="submit" class="btn-modal-danger">
          <i class="fas fa-broom" aria-hidden="true"></i>
          <span>Hapus Log Lama</span>
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  (function () {
    const detailModal = document.getElementById('modalDetailLog');
    const detailBody = document.getElementById('detailModalBody');
    const pruneModal = document.getElementById('modalPruneLogs');
    const openPruneBtn = document.getElementById('openPruneBtn');

    function openModal(modal) {
      if (!modal) return;
      modal.classList.add('open');
    }

    function closeModal(modal) {
      if (!modal) return;
      modal.classList.remove('open');
    }

    function formatDisplayValue(val) {
      if (val === null || val === undefined || val === '') {
        return '(kosong)';
      }
      if (typeof val === 'boolean') {
        return val ? 'Ya' : 'Tidak';
      }
      if (typeof val === 'object') {
        return JSON.stringify(val);
      }
      return String(val);
    }

    function createMetaCell(label, value) {
      const box = document.createElement('div');
      const lbl = document.createElement('div');
      lbl.className = 'meta-item-label';
      lbl.textContent = label;

      const val = document.createElement('div');
      val.className = 'meta-item-val';
      val.textContent = value || '-';

      box.appendChild(lbl);
      box.appendChild(val);
      return box;
    }

    function renderDetailModal(payload) {
      detailBody.innerHTML = '';

      const metaGrid = document.createElement('div');
      metaGrid.className = 'modal-meta-grid';
      metaGrid.appendChild(createMetaCell('Waktu', payload.waktu));
      metaGrid.appendChild(createMetaCell('Pengguna', payload.pengguna + (payload.username && payload.username !== '-' ? ' (' + payload.username + ')' : '')));
      metaGrid.appendChild(createMetaCell('Peran', payload.peran));
      metaGrid.appendChild(createMetaCell('Modul & Aksi', payload.modul + ' / ' + payload.aksi));
      metaGrid.appendChild(createMetaCell('Objek', payload.objek));
      metaGrid.appendChild(createMetaCell('IP & Request', payload.ip + (payload.request ? ' (' + payload.request + ')' : '')));
      detailBody.appendChild(metaGrid);

      const descBlock = document.createElement('p');
      descBlock.style.marginBottom = '16px';
      descBlock.style.fontWeight = '600';
      descBlock.textContent = payload.deskripsi || '-';
      detailBody.appendChild(descBlock);

      const changes = payload.changes;
      if (!changes || typeof changes !== 'object') {
        const emptyNote = document.createElement('p');
        emptyNote.style.color = '#475569';
        emptyNote.textContent = 'Tidak ada rincian perubahan kolom tambahan untuk aktivitas ini.';
        detailBody.appendChild(emptyNote);
        return;
      }

      if (changes.diff && typeof changes.diff === 'object' && Object.keys(changes.diff).length > 0) {
        const table = document.createElement('table');
        table.className = 'diff-table';

        const thead = document.createElement('thead');
        const headRow = document.createElement('tr');
        ['Kolom', 'Nilai Lama', 'Nilai Baru'].forEach((title) => {
          const th = document.createElement('th');
          th.textContent = title;
          headRow.appendChild(th);
        });
        thead.appendChild(headRow);
        table.appendChild(thead);

        const tbody = document.createElement('tbody');
        Object.entries(changes.diff).forEach(([field, pair]) => {
          const tr = document.createElement('tr');

          const tdField = document.createElement('td');
          tdField.style.fontWeight = '700';
          tdField.textContent = field;

          const tdOld = document.createElement('td');
          tdOld.className = 'val-old';
          tdOld.textContent = formatDisplayValue(pair ? pair.old : null);

          const tdNew = document.createElement('td');
          tdNew.className = 'val-new';
          tdNew.textContent = formatDisplayValue(pair ? pair.new : null);

          tr.appendChild(tdField);
          tr.appendChild(tdOld);
          tr.appendChild(tdNew);
          tbody.appendChild(tr);
        });
        table.appendChild(tbody);
        detailBody.appendChild(table);
        return;
      }

      const sectionMap = [
        ['data', 'Ringkasan Data Baru'],
        ['deleted', 'Ringkasan Data yang Dihapus'],
        ['restored', 'Ringkasan Data yang Dipulihkan'],
        ['meta', 'Informasi Tambahan'],
      ];

      let renderedAny = false;
      sectionMap.forEach(([key, heading]) => {
        const block = changes[key];
        if (!block || typeof block !== 'object' || Object.keys(block).length === 0) {
          return;
        }
        renderedAny = true;

        const titleEl = document.createElement('div');
        titleEl.style.fontWeight = '700';
        titleEl.style.marginBottom = '8px';
        titleEl.textContent = heading;
        detailBody.appendChild(titleEl);

        const table = document.createElement('table');
        table.className = 'diff-table';
        const thead = document.createElement('thead');
        const hr = document.createElement('tr');
        ['Atribut', 'Nilai'].forEach((t) => {
          const th = document.createElement('th');
          th.textContent = t;
          hr.appendChild(th);
        });
        thead.appendChild(hr);
        table.appendChild(thead);

        const tbody = document.createElement('tbody');
        Object.entries(block).forEach(([attr, val]) => {
          const tr = document.createElement('tr');
          const tdAttr = document.createElement('td');
          tdAttr.style.fontWeight = '700';
          tdAttr.textContent = attr;
          const tdVal = document.createElement('td');
          tdVal.textContent = formatDisplayValue(val);
          tr.appendChild(tdAttr);
          tr.appendChild(tdVal);
          tbody.appendChild(tr);
        });
        table.appendChild(tbody);
        detailBody.appendChild(table);
      });

      if (!renderedAny) {
        const note = document.createElement('p');
        note.style.color = '#475569';
        note.textContent = 'Tidak ada rincian tambahan.';
        detailBody.appendChild(note);
      }
    }

    document.querySelectorAll('.btn-detail[data-log-detail]').forEach((btn) => {
      btn.addEventListener('click', function () {
        try {
          const payload = JSON.parse(this.getAttribute('data-log-detail') || '{}');
          renderDetailModal(payload);
          openModal(detailModal);
        } catch (_) {
          // Abaikan jika JSON gagal diurai
        }
      });
    });

    if (openPruneBtn) {
      openPruneBtn.addEventListener('click', function () {
        openModal(pruneModal);
        const pwd = document.getElementById('prunePassword');
        if (pwd) setTimeout(() => pwd.focus(), 100);
      });
    }

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
      btn.addEventListener('click', function () {
        closeModal(document.getElementById(this.getAttribute('data-close-modal')));
      });
    });

    [detailModal, pruneModal].forEach((modal) => {
      if (!modal) return;
      modal.addEventListener('click', function (e) {
        if (e.target === modal) {
          closeModal(modal);
        }
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeModal(detailModal);
        closeModal(pruneModal);
      }
    });
  })();
</script>

</body>
</html>
