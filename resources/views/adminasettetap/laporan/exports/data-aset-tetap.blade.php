<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Data Aset Tetap</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 15mm 12mm;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9pt;
            color: #1f2937;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #c2410c;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header .instansi {
            font-size: 10pt;
            font-weight: bold;
            color: #9a3412;
            letter-spacing: 0.5px;
        }
        .header .unit {
            font-size: 12pt;
            font-weight: bold;
            color: #111827;
            margin: 2px 0;
        }
        .header .judul {
            font-size: 13pt;
            font-weight: bold;
            color: #c2410c;
            margin-top: 6px;
            text-transform: uppercase;
        }
        .info-table {
            width: 100%;
            margin-bottom: 12px;
            font-size: 8.5pt;
        }
        .info-table td {
            padding: 2px 6px;
            vertical-align: top;
        }
        .info-table .label {
            width: 130px;
            font-weight: bold;
            color: #374151;
        }
        .summary-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .summary-box td {
            border: 1px solid #cbd5e1;
            background: #fff7ed;
            padding: 7px 10px;
            width: 25%;
        }
        .summary-label {
            font-size: 7.5pt;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
        }
        .summary-value {
            font-size: 10.5pt;
            font-weight: bold;
            color: #1e293b;
            margin-top: 2px;
        }
        .section-heading {
            font-size: 9.5pt;
            font-weight: bold;
            color: #9a3412;
            margin: 12px 0 6px;
            text-transform: uppercase;
        }
        .notice-box {
            background: #fef3c7;
            border: 1px solid #fcd34d;
            color: #92400e;
            padding: 6px 10px;
            font-size: 8pt;
            margin-bottom: 8px;
        }
        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .table-data th,
        .table-data td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            font-size: 7.8pt;
            vertical-align: middle;
        }
        .table-data thead th {
            background: #c2410c;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            text-transform: uppercase;
            font-size: 7.3pt;
        }
        .table-data tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .table-data tfoot td {
            background: #ffedd5;
            font-weight: bold;
            border-top: 2px solid #c2410c;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .text-green { color: #059669; font-weight: bold; }
        .text-amber { color: #d97706; font-weight: bold; }
        .text-red { color: #dc2626; font-weight: bold; }
        .mono { font-family: 'DejaVu Sans Mono', monospace; }
        .ttd-wrap {
            width: 100%;
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .ttd-box {
            float: right;
            width: 260px;
            text-align: center;
            font-size: 8.5pt;
        }
        .ttd-space {
            height: 60px;
            margin: 6px 0;
        }
        .ttd-space img {
            max-height: 58px;
            max-width: 180px;
        }
        .page-break {
            page-break-before: always;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="instansi">KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH</div>
        <div class="unit">BALAI PENJAMINAN MUTU PENDIDIKAN (BPMP) PROVINSI GORONTALO</div>
        <div class="judul">LAPORAN DATA ASET TETAP</div>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">Periode Laporan</td>
            <td>: <strong>{{ $periodeLabel ?? 'Semua Periode' }}</strong></td>
            <td class="label">Tanggal Cetak</td>
            <td>: {{ \Carbon\Carbon::now()->locale('id')->isoFormat('DD MMMM YYYY HH:mm') }}</td>
        </tr>
        <tr>
            <td class="label">Filter Kategori</td>
            <td>: {{ request('kategori') ?: 'Semua Kategori' }}</td>
            <td class="label">Filter Kondisi</td>
            <td>: {{ request('kondisi') ?: 'Semua Kondisi' }}</td>
        </tr>
        @if(request('search'))
        <tr>
            <td class="label">Kata Kunci</td>
            <td colspan="3">: {{ request('search') }}</td>
        </tr>
        @endif
    </table>

    <table class="summary-box">
        <tr>
            <td>
                <div class="summary-label">Total Item Aset</div>
                <div class="summary-value">{{ number_format($stats['total_aset'] ?? 0, 0, ',', '.') }} Item ({{ number_format($stats['total_unit'] ?? 0, 0, ',', '.') }} Unit)</div>
            </td>
            <td>
                <div class="summary-label">Kondisi Baik</div>
                <div class="summary-value text-green">{{ number_format($stats['baik'] ?? 0, 0, ',', '.') }} Item</div>
            </td>
            <td>
                <div class="summary-label">Rusak Ringan / Berat</div>
                <div class="summary-value">
                    <span class="text-amber">{{ number_format($stats['rusak_ringan'] ?? 0, 0, ',', '.') }}</span>
                    /
                    <span class="text-red">{{ number_format($stats['rusak_berat'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </td>
            <td>
                <div class="summary-label">Total Nilai Perolehan</div>
                <div class="summary-value">Rp {{ number_format($stats['total_nilai'] ?? 0, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    @if(count($monthlyRecaps) > 1)
    <div class="section-heading">Ringkasan Rekap Per Bulan</div>
    <table class="table-data">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th>Bulan</th>
                <th class="text-center" style="width: 70px;">Item Aset</th>
                <th class="text-center" style="width: 65px;">Unit</th>
                <th class="text-center" style="width: 60px;">Baik</th>
                <th class="text-center" style="width: 72px;">R. Ringan</th>
                <th class="text-center" style="width: 72px;">R. Berat</th>
                <th class="text-center" style="width: 85px;">Keluar / Mutasi</th>
                <th class="text-right" style="width: 120px;">Nilai Perolehan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($monthlyRecaps as $recap)
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td><strong>{{ $recap['label'] }}</strong></td>
                <td class="text-center">{{ number_format($recap['total_aset'], 0, ',', '.') }}</td>
                <td class="text-center">{{ number_format($recap['total_unit'], 0, ',', '.') }}</td>
                <td class="text-center text-green">{{ number_format($recap['baik'], 0, ',', '.') }}</td>
                <td class="text-center text-amber">{{ number_format($recap['rusak_ringan'], 0, ',', '.') }}</td>
                <td class="text-center text-red">{{ number_format($recap['rusak_berat'], 0, ',', '.') }}</td>
                <td class="text-center mono">{{ number_format($recap['keluar_bulan'], 0, ',', '.') }} / {{ number_format($recap['mutasi_bulan'], 0, ',', '.') }}</td>
                <td class="text-right mono">Rp {{ number_format($recap['total_nilai'], 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(!empty($kategoriSummary) && $kategoriSummary->isNotEmpty())
    <div class="section-heading">Rekapitulasi per Kategori</div>
    <table class="table-data">
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th>Kategori Aset</th>
                <th class="text-center" style="width: 75px;">Jumlah Item</th>
                <th class="text-center" style="width: 75px;">Total Unit</th>
                <th class="text-center" style="width: 65px;">Baik</th>
                <th class="text-center" style="width: 80px;">Rusak Ringan</th>
                <th class="text-center" style="width: 80px;">Rusak Berat</th>
                <th class="text-right" style="width: 130px;">Total Nilai</th>
            </tr>
        </thead>
        <tbody>
            @foreach($kategoriSummary as $kat)
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td>{{ $kat->kategori_label }}</td>
                <td class="text-center">{{ number_format($kat->total_item ?? 0, 0, ',', '.') }}</td>
                <td class="text-center">{{ number_format($kat->total_unit ?? 0, 0, ',', '.') }}</td>
                <td class="text-center text-green">{{ number_format($kat->baik ?? 0, 0, ',', '.') }}</td>
                <td class="text-center text-amber">{{ number_format($kat->rusak_ringan ?? 0, 0, ',', '.') }}</td>
                <td class="text-center text-red">{{ number_format($kat->rusak_berat ?? 0, 0, ',', '.') }}</td>
                <td class="text-right mono">Rp {{ number_format($kat->total_nilai ?? 0, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(!empty($isTruncated) && $isTruncated)
    <div class="notice-box">
        Catatan: Untuk menjaga performa cetak PDF, daftar rinci seluruh bulan dibatasi maksimal {{ number_format($pdfDetailLimit ?? 1000, 0, ',', '.') }} item pertama dari total {{ number_format($stats['total_aset'] ?? 0, 0, ',', '.') }} item sesuai filter. Gunakan tombol <strong>Unduh Excel</strong> untuk data lengkap seluruh baris per sheet bulan.
    </div>
    @endif

    @foreach($monthlyRecaps as $idx => $recap)
    @php
        $rows = $recap['pdf_items'] ?? $recap['items'];
    @endphp
    <div class="{{ ($idx > 0 || count($monthlyRecaps) > 1) ? 'page-break' : '' }}">
        <div class="section-heading">REKAP BULAN {{ strtoupper($recap['label']) }}</div>

        <table class="summary-box">
            <tr>
                <td>
                    <div class="summary-label">Item / Unit {{ $recap['label'] }}</div>
                    <div class="summary-value">{{ number_format($recap['total_aset'], 0, ',', '.') }} Item ({{ number_format($recap['total_unit'], 0, ',', '.') }} Unit)</div>
                </td>
                <td>
                    <div class="summary-label">Kondisi Baik</div>
                    <div class="summary-value text-green">{{ number_format($recap['baik'], 0, ',', '.') }} Item</div>
                </td>
                <td>
                    <div class="summary-label">Keluar / Mutasi {{ $recap['label'] }}</div>
                    <div class="summary-value">{{ number_format($recap['keluar_bulan'], 0, ',', '.') }} / {{ number_format($recap['mutasi_bulan'], 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="summary-label">Nilai {{ $recap['label'] }}</div>
                    <div class="summary-value">Rp {{ number_format($recap['total_nilai'], 0, ',', '.') }}</div>
                </td>
            </tr>
        </table>

        <table class="table-data">
            <thead>
                <tr>
                    <th class="text-center" style="width: 28px;">No</th>
                    <th style="width: 90px;">Kode / NUP</th>
                    <th>Nama Barang</th>
                    <th style="width: 85px;">Merek</th>
                    <th style="width: 115px;">Kategori</th>
                    <th style="width: 72px;">Tgl Perolehan</th>
                    <th class="text-center" style="width: 75px;">Kondisi</th>
                    <th style="width: 95px;">Lokasi</th>
                    <th class="text-center" style="width: 45px;">Jml</th>
                    <th class="text-right" style="width: 105px;">Nilai Perolehan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $item)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td class="mono">{{ $item->kode_barang ?? '-' }}{{ !empty($item->nup) ? ' / ' . $item->nup : '' }}</td>
                        <td>{{ $item->nama_barang ?? '-' }}</td>
                        <td>{{ $item->merek ?? '-' }}</td>
                        <td>{{ $item->kategori ?? '-' }}</td>
                        <td>{{ $item->tanggal_perolehan ? \Carbon\Carbon::parse($item->tanggal_perolehan)->format('d/m/Y') : '-' }}</td>
                        <td class="text-center">{{ $item->kondisi ?? '-' }}</td>
                        <td>{{ $item->lokasi ?? '-' }}</td>
                        <td class="text-center">{{ number_format($item->jumlah ?? 1, 0, ',', '.') }}</td>
                        <td class="text-right mono">Rp {{ number_format($item->nilai_perolehan ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center" style="padding: 18px;">
                            Tidak ada data aset tetap pada bulan {{ $recap['label'] }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($recap['items']->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="8" class="text-right">TOTAL {{ strtoupper($recap['label']) }}</td>
                    <td class="text-center">{{ number_format($recap['total_unit'], 0, ',', '.') }}</td>
                    <td class="text-right mono">Rp {{ number_format($recap['total_nilai'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
    @endforeach

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>Gorontalo, {{ \Carbon\Carbon::now()->locale('id')->isoFormat('DD MMMM YYYY') }}</div>
            <div>Admin Aset Tetap / Pengelola BMN</div>
            <div class="ttd-space">
                @if(!empty(auth()->user()?->signature_base64))
                    <img src="{{ auth()->user()->signature_base64 }}" alt="Tanda Tangan">
                @endif
            </div>
            <div><strong>{{ auth()->user()?->name ?? 'Admin Aset Tetap' }}</strong></div>
            <div>NIP. {{ !empty(auth()->user()?->nip) ? auth()->user()->nip : '........................................' }}</div>
        </div>
    </div>
</body>
</html>
