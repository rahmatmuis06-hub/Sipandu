<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Data Persediaan</title>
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
            border-bottom: 3px double #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header .instansi {
            font-size: 10pt;
            font-weight: bold;
            color: #1e3a8a;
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
            color: #1e40af;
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
            background: #f8fafc;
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
        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .table-data th,
        .table-data td {
            border: 1px solid #cbd5e1;
            padding: 5px 7px;
            font-size: 8pt;
            vertical-align: middle;
        }
        .table-data thead th {
            background: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            text-transform: uppercase;
            font-size: 7.5pt;
        }
        .table-data tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .table-data tfoot td {
            background: #eff6ff;
            font-weight: bold;
            border-top: 2px solid #1e3a8a;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .text-green { color: #059669; font-weight: bold; }
        .text-red { color: #dc2626; font-weight: bold; }
        .mono { font-family: 'DejaVu Sans Mono', monospace; }
        .ttd-wrap {
            width: 100%;
            margin-top: 20px;
            page-break-inside: avoid;
        }
        .ttd-box {
            float: right;
            width: 250px;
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
        .section-heading {
            font-size: 9.5pt;
            font-weight: bold;
            color: #1e3a8a;
            margin: 10px 0 6px;
            text-transform: uppercase;
            border-bottom: 1.5px solid #bfdbfe;
            padding-bottom: 3px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="instansi">KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH</div>
        <div class="unit">BALAI PENJAMINAN MUTU PENDIDIKAN (BPMP) PROVINSI GORONTALO</div>
        <div class="judul">LAPORAN DATA PERSEDIAAN BARANG</div>
    </div>

    @php
        $stokFilterLabel = match (request('stok_status')) {
            'tersedia' => 'Tersedia (> 5)',
            'menipis' => 'Menipis (1 - 5)',
            'habis' => 'Habis (0)',
            default => 'Semua Status Stok',
        };
        $filterKategori = request('kode_kategori') ?: request('kategori');
    @endphp

    <table class="info-table">
        <tr>
            <td class="label">Periode Laporan</td>
            <td>: <strong>{{ $periodeLabel ?? 'Semua Periode' }}</strong></td>
            <td class="label">Tanggal Cetak</td>
            <td>: {{ \Carbon\Carbon::now()->locale('id')->isoFormat('DD MMMM YYYY HH:mm') }}</td>
        </tr>
        <tr>
            <td class="label">Filter Kategori</td>
            <td>: {{ $filterKategori ?: 'Semua Kategori' }}</td>
            <td class="label">Status Stok</td>
            <td>: {{ $stokFilterLabel }}</td>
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
                <div class="summary-label">Jumlah Bulan / Jenis</div>
                <div class="summary-value">{{ number_format($stats['total_bulan'] ?? count($monthlyRecaps), 0, ',', '.') }} Bln ({{ number_format($stats['total_jenis'] ?? 0, 0, ',', '.') }} Item)</div>
            </td>
            <td>
                <div class="summary-label">Stok Akhir Periode</div>
                <div class="summary-value">{{ number_format($stats['total_stok'] ?? 0, 0, ',', '.') }} Unit</div>
            </td>
            <td>
                <div class="summary-label">Total Mutasi Periode</div>
                <div class="summary-value">
                    <span class="text-green">+{{ number_format($stats['total_masuk_periode'] ?? 0, 0, ',', '.') }}</span>
                    /
                    <span class="text-red">-{{ number_format($stats['total_keluar_periode'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </td>
            <td>
                <div class="summary-label">Nilai Akhir Periode</div>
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
                <th class="text-center" style="width: 70px;">Jenis Item</th>
                <th class="text-center" style="width: 75px;">Saldo Awal</th>
                <th class="text-center" style="width: 70px;">Masuk</th>
                <th class="text-center" style="width: 70px;">Keluar</th>
                <th class="text-center" style="width: 75px;">Stok Akhir</th>
                <th class="text-right" style="width: 120px;">Nilai Akhir</th>
            </tr>
        </thead>
        <tbody>
            @foreach($monthlyRecaps as $recap)
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td><strong>{{ $recap['label'] }}</strong></td>
                <td class="text-center">{{ number_format($recap['total_jenis'], 0, ',', '.') }}</td>
                <td class="text-center mono">{{ number_format($recap['total_saldo_awal'], 0, ',', '.') }}</td>
                <td class="text-center text-green">+{{ number_format($recap['total_masuk'], 0, ',', '.') }}</td>
                <td class="text-center text-red">-{{ number_format($recap['total_keluar'], 0, ',', '.') }}</td>
                <td class="text-center"><strong>{{ number_format($recap['total_stok_akhir'], 0, ',', '.') }}</strong></td>
                <td class="text-right mono">Rp {{ number_format($recap['total_nilai_akhir'], 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" class="text-right">TOTAL PERIODE ({{ count($monthlyRecaps) }} BULAN)</td>
                <td class="text-center">{{ number_format($stats['total_jenis'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-center mono">{{ number_format($monthlyRecaps[0]['total_saldo_awal'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-center text-green">+{{ number_format($stats['total_masuk_periode'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-center text-red">-{{ number_format($stats['total_keluar_periode'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-center">{{ number_format($stats['total_stok'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right mono">Rp {{ number_format($stats['total_nilai'] ?? 0, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
    @endif

    @foreach($monthlyRecaps as $idx => $recap)
    <div class="{{ ($idx > 0 || count($monthlyRecaps) > 1) ? 'page-break' : '' }}">
        <div class="section-heading">REKAP BULAN {{ strtoupper($recap['label']) }}</div>

        <table class="summary-box">
            <tr>
                <td>
                    <div class="summary-label">Jenis Barang</div>
                    <div class="summary-value">{{ number_format($recap['total_jenis'], 0, ',', '.') }} Item</div>
                </td>
                <td>
                    <div class="summary-label">Saldo Awal / Akhir</div>
                    <div class="summary-value">{{ number_format($recap['total_saldo_awal'], 0, ',', '.') }} / {{ number_format($recap['total_stok_akhir'], 0, ',', '.') }} Unit</div>
                </td>
                <td>
                    <div class="summary-label">Mutasi {{ $recap['label'] }}</div>
                    <div class="summary-value">
                        <span class="text-green">+{{ number_format($recap['total_masuk'], 0, ',', '.') }}</span>
                        /
                        <span class="text-red">-{{ number_format($recap['total_keluar'], 0, ',', '.') }}</span>
                    </div>
                </td>
                <td>
                    <div class="summary-label">Nilai Akhir {{ $recap['label'] }}</div>
                    <div class="summary-value">Rp {{ number_format($recap['total_nilai_akhir'], 0, ',', '.') }}</div>
                </td>
            </tr>
        </table>

        <table class="table-data">
            <thead>
                <tr>
                    <th class="text-center" style="width: 28px;">No</th>
                    <th style="width: 85px;">Kode Barang</th>
                    <th>Nama Barang</th>
                    <th style="width: 115px;">Kategori</th>
                    <th style="width: 55px;">Satuan</th>
                    <th class="text-center" style="width: 60px;">Saldo Awal</th>
                    <th class="text-center" style="width: 55px;">Masuk</th>
                    <th class="text-center" style="width: 55px;">Keluar</th>
                    <th class="text-center" style="width: 60px;">Stok Akhir</th>
                    <th class="text-right" style="width: 88px;">Harga Satuan</th>
                    <th class="text-right" style="width: 98px;">Nilai Akhir</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recap['items'] as $item)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td class="mono">{{ $item->kode_unik_barang }}</td>
                        <td>{{ $item->nama_barang ?? '-' }}</td>
                        <td>{{ $item->kategori ?? '-' }}</td>
                        <td>{{ $item->satuan ?? '-' }}</td>
                        <td class="text-center mono">{{ number_format($item->saldo_awal ?? 0, 0, ',', '.') }}</td>
                        <td class="text-center text-green">+{{ number_format($item->masuk_periode ?? 0, 0, ',', '.') }}</td>
                        <td class="text-center text-red">-{{ number_format($item->keluar_periode ?? 0, 0, ',', '.') }}</td>
                        <td class="text-center"><strong>{{ number_format($item->stok_akhir ?? 0, 0, ',', '.') }}</strong></td>
                        <td class="text-right mono">Rp {{ number_format($item->harga_satuan ?? 0, 0, ',', '.') }}</td>
                        <td class="text-right mono"><strong>Rp {{ number_format($item->nilai_akhir ?? 0, 0, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center" style="padding: 18px;">
                            Tidak ada data persediaan pada bulan {{ $recap['label'] }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($recap['items']->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="5" class="text-right">TOTAL {{ strtoupper($recap['label']) }}</td>
                    <td class="text-center mono">{{ number_format($recap['total_saldo_awal'], 0, ',', '.') }}</td>
                    <td class="text-center text-green">+{{ number_format($recap['total_masuk'], 0, ',', '.') }}</td>
                    <td class="text-center text-red">-{{ number_format($recap['total_keluar'], 0, ',', '.') }}</td>
                    <td class="text-center">{{ number_format($recap['total_stok_akhir'], 0, ',', '.') }}</td>
                    <td class="text-right">-</td>
                    <td class="text-right mono">Rp {{ number_format($recap['total_nilai_akhir'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
    @endforeach

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>Gorontalo, {{ \Carbon\Carbon::now()->locale('id')->isoFormat('DD MMMM YYYY') }}</div>
            <div>Admin Persediaan</div>
            <div class="ttd-space">
                @if(!empty(auth()->user()?->signature_base64))
                    <img src="{{ auth()->user()->signature_base64 }}" alt="Tanda Tangan">
                @endif
            </div>
            <div><strong>{{ auth()->user()?->name ?? 'Admin Persediaan' }}</strong></div>
            <div>NIP. {{ !empty(auth()->user()?->nip) ? auth()->user()->nip : '........................................' }}</div>
        </div>
    </div>
</body>
</html>
