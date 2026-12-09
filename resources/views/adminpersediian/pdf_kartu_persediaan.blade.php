<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Persediaan Barang - BPMP Provinsi Gorontalo</title>
    <style>
        @page {
            margin: 14mm 14mm 14mm 14mm;
            size: A4 portrait;
        }
        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #000000;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }
        .page-break {
            page-break-before: always;
        }
        .card-title {
            text-align: center;
            font-size: 10.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 14px;
            letter-spacing: 0.2px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 9pt;
        }
        .meta-table td {
            border: none;
            padding: 2px 0;
            vertical-align: top;
        }
        .kartu-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.3pt;
            table-layout: fixed;
        }
        .kartu-table th,
        .kartu-table td {
            border: 1px solid #000000;
            padding: 4px 5px;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .kartu-table thead th {
            text-align: center;
            font-weight: bold;
            background-color: #ffffff;
        }
        .col-num td {
            text-align: center;
            font-weight: bold;
            padding: 2px 4px;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .ttd-wrap {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
            font-size: 9pt;
            page-break-inside: avoid;
        }
        .ttd-wrap td {
            border: none;
            vertical-align: top;
            padding: 0;
        }
        .ttd-img-box {
            height: 62px;
            margin: 4px 0;
        }
        .ttd-img-box img {
            max-height: 58px;
            max-width: 170px;
        }
    </style>
</head>
<body>
@foreach($cards as $cardIndex => $card)
    @php
        $item = $card['persediaan'];
    @endphp
    <div class="{{ $cardIndex > 0 ? 'page-break' : '' }}">
        <div class="card-title">
            KARTU PERSEDIAAN BARANG BPMP PROVINSI GORONTALO {{ $card['tahun_heading'] }}
        </div>

        <table class="meta-table">
            <tr>
                <td style="width: 17%; font-weight: bold;">Nama Barang</td>
                <td style="width: 48%;">: <strong>{{ $item->nama_barang }}</strong></td>
                <td style="width: 35%; text-align: right; font-size: 8pt; color: #333333;">
                    Kode: {{ $item->kode_unik_barang }} | Satuan: {{ $item->satuan ?? '-' }}
                </td>
            </tr>
        </table>

        <table class="kartu-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 4%;">No</th>
                    <th rowspan="2" style="width: 9.5%;">Tanggal</th>
                    <th rowspan="2" style="width: 11.5%;">Uraian</th>
                    <th colspan="3" style="width: 18.5%;">Jumlah Barang yang<br>Diterima/Dikeluarkan/Sisa</th>
                    <th rowspan="2" style="width: 9.5%;">Harga<br>Satuan</th>
                    <th colspan="3" style="width: 28%;">Harga Barang yang<br>Diterima/Dikeluarkan/Sisa</th>
                    <th rowspan="2" style="width: 19%;">Ket</th>
                </tr>
                <tr>
                    <th style="width: 6%;">Masuk</th>
                    <th style="width: 6%;">Keluar</th>
                    <th style="width: 6.5%;">Sisa</th>
                    <th style="width: 9.5%;">Bertambah</th>
                    <th style="width: 9.5%;">Berkurang</th>
                    <th style="width: 9%;">Sisa</th>
                </tr>
                <tr class="col-num">
                    <td>1</td>
                    <td>2</td>
                    <td>3</td>
                    <td>4</td>
                    <td>5</td>
                    <td>6</td>
                    <td>7</td>
                    <td>8</td>
                    <td>9</td>
                    <td>10</td>
                    <td>11</td>
                </tr>
            </thead>
            <tbody>
                @forelse($card['rows'] as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td class="text-center">{{ $row['tanggal_display'] }}</td>
                        <td class="text-left">{{ $row['uraian'] }}</td>
                        <td class="text-center">{{ $row['masuk'] !== null ? number_format($row['masuk'], 0, ',', '.') : '' }}</td>
                        <td class="text-center">{{ $row['keluar'] !== null ? number_format($row['keluar'], 0, ',', '.') : '' }}</td>
                        <td class="text-center">{{ $row['sisa_qty'] > 0 ? number_format($row['sisa_qty'], 0, ',', '.') : '-' }}</td>
                        <td class="text-right">{{ number_format($row['harga_satuan'] ?? 0, 0, ',', '.') }}</td>
                        <td class="text-right">{{ $row['bertambah'] !== null ? number_format($row['bertambah'], 0, ',', '.') : '' }}</td>
                        <td class="text-right">{{ $row['berkurang'] !== null ? ($row['berkurang'] > 0 ? number_format($row['berkurang'], 0, ',', '.') : '-') : '-' }}</td>
                        <td class="text-right">{{ $row['sisa_nilai'] > 0 ? number_format($row['sisa_nilai'], 0, ',', '.') : '-' }}</td>
                        <td class="text-left" style="font-size: 7.5pt; line-height: 1.25;">{{ $row['ket'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center" style="padding: 16px;">
                            Belum ada transaksi mutasi persediaan untuk {{ $card['tahun_heading'] }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="ttd-wrap">
            <tr>
                <td style="width: 50%; padding-left: 24px;">
                    <div style="margin-bottom: 2px;">&nbsp;</div>
                    <div>Atasan Langsung</div>
                    <div class="ttd-img-box">
                        @if(!empty($signers['ttd_kasubag']))
                            <img src="{{ $signers['ttd_kasubag'] }}" alt="TTD Kasubag">
                        @endif
                    </div>
                    <div><strong>{{ $signers['kasubag']->name ?? '........................................' }}</strong></div>
                    <div>NIP. {{ !empty($signers['kasubag']?->nip) ? $signers['kasubag']->nip : '........................................' }}</div>
                </td>
                <td style="width: 50%; padding-left: 70px;">
                    <div style="margin-bottom: 2px;">{{ $card['tanggal_ttd'] }}</div>
                    <div>Pengelola Persediaan</div>
                    <div class="ttd-img-box">
                        @if(!empty($signers['ttd_pengelola']))
                            <img src="{{ $signers['ttd_pengelola'] }}" alt="TTD Pengelola Persediaan">
                        @endif
                    </div>
                    <div><strong>{{ $signers['pengelola']->name ?? '........................................' }}</strong></div>
                    <div>NIP. {{ !empty($signers['pengelola']?->nip) ? $signers['pengelola']->nip : '........................................' }}</div>
                </td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>
