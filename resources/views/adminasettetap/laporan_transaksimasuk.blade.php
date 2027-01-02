<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SIPANDU - Laporan Transaksi Masuk Aset Tetap</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />
  <style>
    *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

    :root {
      --green: #15803d;
      --green-dark: #14532d;
      --green-light: #dcfce7;
      --blue: #1d4ed8;
      --amber: #92400e;
      --amber-bg: #fef3c7;
      --danger: #991b1b;
      --danger-bg: #fee2e2;
      --bg: #f4f6fb;
      --surface: #ffffff;
      --text: #0f172a;
      --muted: #475569;
      --border: #cbd5e1;
      --border-strong: #64748b;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
    }

    a[href], button, select, label[for] {
      cursor: pointer;
    }

    a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible {
      outline: 2px solid var(--green);
      outline-offset: 2px;
    }

    .main {
      margin-left: 260px;
      flex: 1;
      min-width: 0;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }

    .topbar {
      background: var(--surface);
      border-bottom: 1px solid var(--border);
      padding: 0 28px;
      min-height: 58px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      position: sticky;
      top: 0;
      z-index: 40;
    }

    .topbar-title {
      font-size: 16px;
      font-weight: 700;
      color: var(--text);
    }

    .topbar-right {
      display: flex;
      align-items: center;
      gap: 14px;
      flex-wrap: wrap;
    }

    .date-text {
      font-size: 13px;
      color: var(--muted);
      font-weight: 600;
    }

    .btn-keluar {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      min-height: 44px;
      padding: 8px 14px;
      border-radius: 9px;
      border: 1px solid var(--border-strong);
      background: var(--surface);
      color: var(--text);
      font-size: 13px;
      font-weight: 700;
      font-family: inherit;
    }

    .btn-keluar:hover {
      background: #f1f5f9;
    }

    .content {
      padding: 26px 28px 40px;
      flex: 1;
    }

    .page-top {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 22px;
      flex-wrap: wrap;
    }

    .page-top h1 {
      font-size: 24px;
      font-weight: 800;
      color: var(--green-dark);
      margin-bottom: 4px;
      line-height: 1.2;
    }

    .page-top p {
      font-size: 13.5px;
      color: var(--muted);
      line-height: 1.45;
    }

    .download-actions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .btn-download {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 44px;
      padding: 10px 18px;
      border-radius: 10px;
      font-size: 13.5px;
      font-weight: 700;
      text-decoration: none;
      border: 1px solid transparent;
    }

    .btn-pdf {
      background: #b91c1c;
      color: #ffffff;
    }

    .btn-pdf:hover {
      background: #991b1b;
    }

    .btn-excel {
      background: #14532d;
      color: #ffffff;
    }

    .btn-excel:hover {
      background: #166534;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      margin-bottom: 22px;
    }

    .stat-card {
      background: var(--surface);
      border-radius: 14px;
      padding: 18px 20px;
      border: 1px solid var(--border);
    }

    .stat-label {
      font-size: 12.5px;
      font-weight: 700;
      color: var(--muted);
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .stat-value {
      font-size: 26px;
      font-weight: 800;
      color: var(--text);
      line-height: 1.2;
      word-break: break-word;
    }

    .stat-sub {
      font-size: 12px;
      color: var(--muted);
      margin-top: 4px;
    }

    .filter-card {
      background: var(--surface);
      border-radius: 14px;
      border: 1px solid var(--border);
      padding: 18px 20px;
      margin-bottom: 22px;
    }

    .filter-row-main {
      display: grid;
      grid-template-columns: 1.5fr 1fr 1fr;
      gap: 14px;
      margin-bottom: 14px;
    }

    .filter-row-dates {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr auto;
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
      border-radius: 9px;
      border: 1px solid var(--border-strong);
      background: #ffffff;
      font-family: inherit;
      font-size: 14px;
      color: var(--text);
    }

    .filter-actions {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .btn-submit {
      min-height: 44px;
      padding: 10px 18px;
      border-radius: 9px;
      border: none;
      background: var(--green);
      color: #ffffff;
      font-family: inherit;
      font-size: 13.5px;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 7px;
    }

    .btn-submit:hover {
      background: var(--green-dark);
    }

    .btn-reset {
      min-height: 44px;
      padding: 10px 16px;
      border-radius: 9px;
      border: 1px solid var(--border-strong);
      background: #ffffff;
      color: var(--text);
      font-size: 13.5px;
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
      background: var(--surface);
      border-radius: 14px;
      border: 1px solid var(--border);
      overflow: hidden;
    }

    .table-toolbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 14px 20px;
      border-bottom: 1px solid var(--border);
      flex-wrap: wrap;
    }

    .table-toolbar-title {
      font-size: 15px;
      font-weight: 700;
      color: var(--text);
    }

    .table-toolbar-meta {
      font-size: 12.5px;
      color: var(--muted);
      font-weight: 600;
    }

    .sipandu-table-scroll {
      width: 100%;
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }

    table.report-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 1060px;
    }

    .report-table thead th {
      padding: 12px 14px;
      text-align: left;
      font-size: 11.5px;
      font-weight: 700;
      color: var(--green-dark);
      background: #f0fdf4;
      border-bottom: 1.5px solid #86efac;
      text-transform: uppercase;
      white-space: nowrap;
    }

    .report-table tbody td {
      padding: 12px 14px;
      font-size: 13px;
      color: var(--text);
      border-bottom: 1px solid #e2e8f0;
      vertical-align: top;
    }

    .report-table tbody tr:hover {
      background: #f8fafc;
    }

    .font-mono {
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-size: 12.5px;
    }

    .text-right {
      text-align: right;
      white-space: nowrap;
    }

    .text-center {
      text-align: center;
    }

    .nilai-text {
      font-weight: 700;
      color: var(--green-dark);
    }

    .kondisi-badge {
      display: inline-flex;
      align-items: center;
      padding: 4px 10px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 700;
      white-space: nowrap;
    }

    .kondisi-baik { background: #dcfce7; color: #14532d; }
    .kondisi-rusak_ringan { background: #fef3c7; color: #78350f; }
    .kondisi-rusak_berat { background: #fee2e2; color: #991b1b; }

    .empty-state {
      padding: 48px 20px;
      text-align: center;
      color: var(--muted);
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
      min-width: 44px;
      min-height: 44px;
      padding: 8px 12px;
      border-radius: 8px;
      border: 1px solid var(--border-strong);
      background: #ffffff;
      color: var(--text);
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .page-link.active {
      background: var(--green);
      border-color: var(--green);
      color: #ffffff;
    }

    .page-link.disabled {
      opacity: 0.5;
      pointer-events: none;
    }

    @media (max-width: 1024px) {
      .main {
        margin-left: 0;
        width: 100%;
      }

      .stats-grid {
        grid-template-columns: repeat(2, 1fr);
      }

      .filter-row-main,
      .filter-row-dates {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 768px) {
      .main {
        padding-top: 64px;
      }

      .topbar {
        padding: 10px 16px;
        height: auto;
      }

      .content {
        padding: 16px 14px 32px;
      }

      .page-top h1 {
        font-size: 20px;
      }

      .stats-grid,
      .filter-row-main,
      .filter-row-dates {
        grid-template-columns: 1fr;
      }

      .field-control {
        font-size: 16px;
      }

      .download-actions,
      .filter-actions {
        width: 100%;
      }

      .btn-download,
      .btn-submit,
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
  <div class="topbar">
    <span class="topbar-title">Laporan Transaksi Masuk Aset Tetap</span>
    <div class="topbar-right">
      <span class="date-text">{{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, DD MMMM YYYY') }}</span>
      <form method="POST" action="{{ route('logout', [], false) }}" style="margin: 0;">
        @csrf
        <button type="submit" class="btn-keluar">Keluar</button>
      </form>
    </div>
  </div>

  <div class="content">
    <header class="page-top">
      <div>
        <h1>Laporan Transaksi Masuk Aset Tetap</h1>
        <p>Rekap data pemasukan aset tetap berdasarkan {{ strtolower($dasarTanggalLabel) }} ({{ $periodeLabel }}).</p>
      </div>
      <div class="download-actions">
        <a href="{{ route('adminasettetap.transaksi-masuk.download', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="btn-download btn-pdf" target="_blank">
          <i class="fas fa-file-pdf" aria-hidden="true"></i>
          <span>Unduh PDF</span>
        </a>
        <a href="{{ route('adminasettetap.transaksi-masuk.download', array_merge(request()->query(), ['format' => 'excel'])) }}" class="btn-download btn-excel">
          <i class="fas fa-file-excel" aria-hidden="true"></i>
          <span>Unduh Excel</span>
        </a>
      </div>
    </header>

    <section class="stats-grid" aria-label="Ringkasan statistik transaksi masuk">
      <div class="stat-card">
        <div class="stat-label">
          <i class="fas fa-arrow-circle-down" style="color: #15803d;" aria-hidden="true"></i>
          <span>Total Transaksi Masuk</span>
        </div>
        <div class="stat-value" style="color: #14532d;">{{ number_format($stats['total_transaksi'], 0, ',', '.') }}</div>
        <div class="stat-sub">Data sesuai filter aktif</div>
      </div>

      <div class="stat-card">
        <div class="stat-label">
          <i class="fas fa-boxes" style="color: #1d4ed8;" aria-hidden="true"></i>
          <span>Total Unit Masuk</span>
        </div>
        <div class="stat-value" style="color: #1d4ed8;">{{ number_format($stats['total_unit'], 0, ',', '.') }}</div>
        <div class="stat-sub">Akumulasi jumlah unit</div>
      </div>

      <div class="stat-card">
        <div class="stat-label">
          <i class="fas fa-check-double" style="color: #14532d;" aria-hidden="true"></i>
          <span>Kondisi Baik / Rusak</span>
        </div>
        <div class="stat-value">{{ number_format($stats['kondisi_baik'], 0, ',', '.') }} / {{ number_format($stats['kondisi_rusak'], 0, ',', '.') }}</div>
        <div class="stat-sub">Baik vs Rusak Ringan/Berat</div>
      </div>

      <div class="stat-card">
        <div class="stat-label">
          <i class="fas fa-coins" style="color: #92400e;" aria-hidden="true"></i>
          <span>Total Nilai Perolehan</span>
        </div>
        <div class="stat-value" style="font-size: 21px; color: #92400e;">Rp {{ number_format($stats['total_nilai'], 0, ',', '.') }}</div>
        <div class="stat-sub">Akumulasi nilai perolehan</div>
      </div>
    </section>

    <section class="filter-card" aria-label="Filter laporan transaksi masuk">
      <form method="GET" action="{{ route('adminasettetap.laporan-transaksi-masuk') }}">
        <div class="filter-row-main">
          <div class="field-group">
            <label for="filter-search">Cari Kode Barang, NUP, Nama Barang, Merek, atau Lokasi</label>
            <input
              type="text"
              id="filter-search"
              name="search"
              class="field-control"
              value="{{ $filters['search'] }}"
              placeholder="Contoh: 3050101001, Laptop Dell, Ruang TU"
            />
          </div>
          <div class="field-group">
            <label for="filter-kategori">Kategori</label>
            <select id="filter-kategori" name="kategori" class="field-control">
              <option value="">Semua Kategori</option>
              @foreach($kategoriOptions as $kat)
                <option value="{{ $kat }}" @selected($filters['kategori'] === $kat)>{{ $kat }}</option>
              @endforeach
            </select>
          </div>
          <div class="field-group">
            <label for="filter-kondisi">Kondisi</label>
            <select id="filter-kondisi" name="kondisi" class="field-control">
              <option value="">Semua Kondisi</option>
              @foreach($kondisiOptions as $key => $label)
                <option value="{{ $key }}" @selected($filters['kondisi'] === $key)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="filter-row-dates">
          <div class="field-group">
            <label for="filter-dasar-tanggal">Dasar Filter Tanggal</label>
            <select id="filter-dasar-tanggal" name="dasar_tanggal" class="field-control">
              <option value="tanggal_input" @selected($filters['dasar_tanggal'] === 'tanggal_input')>Tanggal Input</option>
              <option value="tanggal_perolehan" @selected($filters['dasar_tanggal'] === 'tanggal_perolehan')>Tanggal Perolehan</option>
            </select>
          </div>
          <div class="field-group">
            <label for="filter-tanggal-mulai">Tanggal Mulai</label>
            <input type="date" id="filter-tanggal-mulai" name="tanggal_mulai" class="field-control" value="{{ $filters['tanggal_mulai'] }}" />
          </div>
          <div class="field-group">
            <label for="filter-tanggal-selesai">Tanggal Selesai</label>
            <input type="date" id="filter-tanggal-selesai" name="tanggal_selesai" class="field-control" value="{{ $filters['tanggal_selesai'] }}" />
          </div>
          <div class="filter-actions">
            <button type="submit" class="btn-submit">
              <i class="fas fa-filter" aria-hidden="true"></i>
              <span>Terapkan</span>
            </button>
            @if($hasFilters || $filters['dasar_tanggal'] !== 'tanggal_input')
              <a href="{{ route('adminasettetap.laporan-transaksi-masuk') }}" class="btn-reset">
                <i class="fas fa-rotate-left" aria-hidden="true"></i>
                <span>Reset</span>
              </a>
            @endif
          </div>
        </div>
      </form>
    </section>

    <section class="table-card" aria-label="Tabel laporan transaksi masuk">
      <div class="table-toolbar">
        <div class="table-toolbar-title">Daftar Transaksi Masuk Aset Tetap</div>
        <div class="table-toolbar-meta">
          Periode: {{ $periodeLabel }} &middot; {{ number_format($laporanTransaksiMasuk->total(), 0, ',', '.') }} data ditemukan
        </div>
      </div>

      <div class="sipandu-table-scroll">
        <table class="report-table">
          <thead>
            <tr>
              <th>No</th>
              <th>Tgl Input</th>
              <th>Tgl Perolehan</th>
              <th>Kode Barang</th>
              <th>NUP</th>
              <th>Nama Barang</th>
              <th>Merek</th>
              <th>Kategori</th>
              <th>Kondisi</th>
              <th>Lokasi</th>
              <th class="text-center">Jumlah</th>
              <th class="text-right">Nilai Perolehan</th>
            </tr>
          </thead>
          <tbody>
            @forelse($laporanTransaksiMasuk as $item)
              @php
                $tglInputRaw = $item->tanggal_input ?? $item->created_at;
                $kondisiKey = in_array($item->kondisi, ['baik', 'rusak_ringan', 'rusak_berat'], true)
                    ? $item->kondisi
                    : 'baik';
                $kondisiText = $kondisiOptions[$kondisiKey] ?? ucfirst(str_replace('_', ' ', (string) $item->kondisi));
              @endphp
              <tr>
                <td>{{ ($laporanTransaksiMasuk->currentPage() - 1) * $laporanTransaksiMasuk->perPage() + $loop->iteration }}</td>
                <td>{{ $tglInputRaw ? \Carbon\Carbon::parse($tglInputRaw)->format('d/m/Y') : '-' }}</td>
                <td>{{ $item->tanggal_perolehan ? \Carbon\Carbon::parse($item->tanggal_perolehan)->format('d/m/Y') : '-' }}</td>
                <td class="font-mono"><strong>{{ $item->kode_barang ?? '-' }}</strong></td>
                <td class="font-mono">{{ $item->nup ?? '-' }}</td>
                <td><strong>{{ $item->nama_barang ?? '-' }}</strong></td>
                <td>{{ $item->merek ?? '-' }}</td>
                <td>{{ $item->kategori ?? '-' }}</td>
                <td>
                  <span class="kondisi-badge kondisi-{{ $kondisiKey }}">{{ $kondisiText }}</span>
                </td>
                <td>{{ $item->lokasi ?? '-' }}</td>
                <td class="text-center">{{ number_format($item->jumlah ?? 1, 0, ',', '.') }}</td>
                <td class="text-right nilai-text">Rp {{ number_format($item->nilai_perolehan ?? 0, 0, ',', '.') }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="12">
                  <div class="empty-state">
                    <h2>Belum ada data transaksi masuk yang sesuai</h2>
                    <p>
                      @if($hasFilters)
                        Tidak ada transaksi masuk yang cocok dengan kata kunci atau rentang tanggal yang dipilih.
                      @else
                        Belum ada data transaksi masuk aset tetap yang tercatat di sistem.
                      @endif
                    </p>
                    @if($hasFilters)
                      <a href="{{ route('adminasettetap.laporan-transaksi-masuk') }}" class="btn-reset">Tampilkan Semua Data</a>
                    @endif
                  </div>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($laporanTransaksiMasuk->total() > 0)
        <div class="pagination-bar">
          <div class="pagination-summary">
            Menampilkan {{ $laporanTransaksiMasuk->firstItem() }} s.d. {{ $laporanTransaksiMasuk->lastItem() }} dari {{ number_format($laporanTransaksiMasuk->total(), 0, ',', '.') }} data
          </div>
          @if($laporanTransaksiMasuk->hasPages())
            <nav class="pagination-links" aria-label="Navigasi halaman transaksi masuk">
              <a href="{{ $laporanTransaksiMasuk->previousPageUrl() ?: '#' }}" class="page-link {{ $laporanTransaksiMasuk->onFirstPage() ? 'disabled' : '' }}">Sebelumnya</a>
              @php
                $startPage = max(1, $laporanTransaksiMasuk->currentPage() - 2);
                $endPage = min($laporanTransaksiMasuk->lastPage(), $laporanTransaksiMasuk->currentPage() + 2);
              @endphp
              @for($p = $startPage; $p <= $endPage; $p++)
                <a href="{{ $laporanTransaksiMasuk->url($p) }}" class="page-link {{ $p === $laporanTransaksiMasuk->currentPage() ? 'active' : '' }}">{{ $p }}</a>
              @endfor
              <a href="{{ $laporanTransaksiMasuk->nextPageUrl() ?: '#' }}" class="page-link {{ $laporanTransaksiMasuk->hasMorePages() ? '' : 'disabled' }}">Berikutnya</a>
            </nav>
          @endif
        </div>
      @endif
    </section>
  </div>
</main>

</body>
</html>
