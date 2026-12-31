<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi Keluar Persediaan</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11px;
            color: #333;
        }
        @page {
            size: A4 landscape;
            margin: 15mm 20mm;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }
        .header h2 { margin: 0; font-size: 16px; font-weight: bold; text-transform: uppercase; }
        .header p { margin: 5px 0 0; font-size: 12px; }
        
        .info-table {
            width: 100%;
            margin-bottom: 15px;
            font-size: 11px;
        }
        .info-table td {
            padding: 4px 0;
            vertical-align: top;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .table-data th, .table-data td {
            border: 1px solid #000;
            padding: 8px 4px;
            vertical-align: middle;
        }
        .table-data th {
            background-color: #f3f4f6; /* Abu-abu muda */
            text-align: center;
            font-weight: bold;
            font-size: 10px;
        }
        .table-data td { font-size: 10px; }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        
        .ttd-table {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
        }
        .ttd-table td { border: none; }
    </style>
</head>
<body>

    <!-- KOP SURAT -->
    <div class="header">
        <h2>BALAI PENJAMINAN MUTU PENDIDIKAN (BPMP) PROVINSI GORONTALO</h2>
        <p>Sistem Informasi Pendataan BMN Terpadu (SIPANDU)</p>
    </div>

    <!-- INFO LAPORAN -->
    <table class="info-table">
        <tr>
            <td style="width: 12%;"><strong>Jenis Laporan</strong></td>
            <td style="width: 2%;">:</td>
            <td style="width: 56%;">Data Transaksi Keluar Persediaan (Barang Habis Pakai)</td>
            <td style="width: 30%;" class="text-right"><strong>Tanggal Cetak:</strong> {{ now()->locale('id')->isoFormat('D MMMM YYYY') }}</td>
        </tr>
        <tr>
            <td><strong>Filter Data</strong></td>
            <td>:</td>
            <td colspan="2">
                @if(!empty($tanggalMulai) && !empty($tanggalSelesai))
                    Periode: {{ \Carbon\Carbon::parse($tanggalMulai)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}
                @elseif(!empty($tanggalMulai))
                    Mulai Tgl: {{ \Carbon\Carbon::parse($tanggalMulai)->format('d/m/Y') }}
                @elseif(!empty($tanggalSelesai))
                    Sampai Tgl: {{ \Carbon\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}
                @elseif(!empty($tanggalInput) || request('tanggal_input'))
                    Tgl: {{ \Carbon\Carbon::parse($tanggalInput ?? request('tanggal_input'))->format('d/m/Y') }}
                @else
                    Semua Periode
                @endif
                
                @if(request('kode_kategori'))
                    | Kategori: {{ request('kode_kategori') }}
                @endif

                @if(request('search'))
                    | Pencarian: "{{ request('search') }}"
                @endif
            </td>
        </tr>
    </table>

    <!-- TABEL DATA -->
    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 3%;">No</th>
                <th style="width: 8%;">ID Request</th>
                <th style="width: 8%;">Tgl Keluar</th>
                <th style="width: 16%;">Pemohon / Keterangan</th>
                <th style="width: 13%;">Kode Unik Barang</th>
                <th style="width: 11%;">Kategori</th>
                <th style="width: 15%;">Nama Barang</th>
                <th style="width: 7%;">Jml Keluar</th>
                <th style="width: 9%;">Harga</th>
                <th style="width: 10%;">Total</th>
            </tr>
        </thead>
        @php $fifoEnabled = $fifoEnabled ?? \App\Services\PersediaanBatchService::isFifoEnabled(); @endphp
        <tbody>
            @forelse($transaksi as $item)
            @php
                $tglKeluarFmt = $item->tanggal_input ? \Carbon\Carbon::parse($item->tanggal_input)->format('d/m/Y') : '-';
                $meta = ($keluarMetaMap[$item->id] ?? null) ?: [
                    'request_code'       => null,
                    'sumber'             => 'Pengeluaran Admin',
                    'pemohon'            => $item->user->name ?? 'Admin Persediaan',
                    'tujuan'             => trim((string) ($item->keterangan ?? '')),
                    'tanggal_permintaan' => null,
                    'jumlah_diminta'     => null,
                    'is_adjusted'        => false,
                    'satuan'             => $item->satuan ?? ($item->persediaan->satuan ?? 'Unit'),
                ];
                $satuanRow = $meta['satuan'] ?? ($item->satuan ?? ($item->persediaan->satuan ?? 'Unit'));
            @endphp
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td class="text-center"><b>{{ $meta['request_code'] ?? 'Manual' }}</b></td>
                <td class="text-center">
                    {{ $tglKeluarFmt }}
                    @if(!empty($meta['tanggal_permintaan']) && $meta['tanggal_permintaan'] !== $tglKeluarFmt)
                        <br><span style="font-size: 8px; color: #555;">Minta: {{ $meta['tanggal_permintaan'] }}</span>
                    @endif
                </td>
                <td class="text-left">
                    <b>{{ $meta['sumber'] === 'Permintaan Pegawai' ? $meta['pemohon'] : 'Admin: ' . $meta['pemohon'] }}</b>
                    @if(!empty($meta['tujuan']))
                        <br><span style="font-size: 8.5px; color: #444;">{{ \Illuminate\Support\Str::limit($meta['tujuan'], 75) }}</span>
                    @endif
                </td>
                <td class="text-center">{{ $item->kode_unik_barang }}</td>
                <td class="text-left">{{ $item->kategori ?? '-' }}</td>
                <td class="text-left">{{ $item->nama_barang ?? '-' }}</td>
                <td class="text-center">
                    <b>{{ number_format($item->jumlah_keluar ?? 0, 0, ',', '.') }}</b> {{ $satuanRow }}
                    @if(!empty($meta['is_adjusted']) && $meta['jumlah_diminta'] !== null)
                        <br><span style="font-size: 8px; color: #92400e;">(Minta: {{ number_format($meta['jumlah_diminta'], 0, ',', '.') }})</span>
                    @endif
                </td>
                <td class="text-right">@include('partials.fifo_harga_cell', ['item' => $item, 'fifoEnabled' => $fifoEnabled, 'column' => 'harga', 'mode' => 'pdf', 'satuan' => $satuanRow])</td>
                <td class="text-right">@include('partials.fifo_harga_cell', ['item' => $item, 'fifoEnabled' => $fifoEnabled, 'column' => 'total', 'mode' => 'pdf'])</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="text-center" style="padding: 20px;">Tidak ada data transaksi keluar persediaan pada filter/periode ini.</td>
            </tr>
            @endforelse
        </tbody>
        @if($transaksi->count() > 0)
        <tfoot>
            <tr>
                <td colspan="9" class="text-right"><strong>Total Keseluruhan:</strong></td>
                <td class="text-right"><strong>Rp {{ number_format($transaksi->sum('total'), 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td colspan="9" class="text-right"><strong>Total Item Keluar:</strong></td>
                <td class="text-right"><strong>{{ number_format($transaksi->sum('jumlah_keluar'), 0, ',', '.') }} Item</strong></td>
            </tr>
        </tfoot>
        @endif
    </table>

    <!-- TANDA TANGAN -->
    @php
        $signer = auth()->user();
        $ttdBase64 = $signer?->signature_base64;
    @endphp
    <table class="ttd-table">
        <tr>
            <td style="width: 70%;"></td>
            <td style="width: 30%; text-align: center;">
                Gorontalo, {{ now()->locale('id')->isoFormat('D MMMM YYYY') }}<br>
                Admin Persediaan
                @if($ttdBase64)
                    <div style="height: 70px; margin: 4px 0;">
                        <img src="{{ $ttdBase64 }}" alt="TTD Admin Persediaan" style="max-height: 66px; max-width: 180px;">
                    </div>
                @else
                    <br><br><br><br>
                @endif
                <b><u>{{ $signer->name ?? 'Administrator' }}</u></b><br>
                NIP. {{ !empty($signer?->nip) ? $signer->nip : '........................................' }}
            </td>
        </tr>
    </table>

</body>
</html>
