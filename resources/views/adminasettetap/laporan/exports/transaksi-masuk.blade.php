@extends('adminasettetap.laporan.exports.layout')

@section('content')
<div style="margin-bottom: 12px; font-size: 9.5pt;">
    <strong>Dasar Filter Tanggal :</strong> {{ $dasar_tanggal_label ?? 'Tanggal Input' }}
    &nbsp;|&nbsp;
    <strong>Total Transaksi :</strong> {{ number_format($total ?? $transaksi->count(), 0, ',', '.') }}
    &nbsp;|&nbsp;
    <strong>Total Unit :</strong> {{ number_format($total_unit ?? 0, 0, ',', '.') }}
</div>

<table class="data-table">
    <thead>
        <tr>
            <th style="width: 4%;">No</th>
            <th style="width: 8%;">Tgl Input</th>
            <th style="width: 8%;">Tgl Perolehan</th>
            <th style="width: 10%;">Kode Barang</th>
            <th style="width: 5%;">NUP</th>
            <th style="width: 18%;">Nama Barang</th>
            <th style="width: 10%;">Merek</th>
            <th style="width: 11%;">Kategori</th>
            <th style="width: 7%;">Kondisi</th>
            <th style="width: 9%;">Lokasi</th>
            <th style="width: 4%;">Jml</th>
            <th style="width: 11%;">Nilai Perolehan</th>
        </tr>
    </thead>
    <tbody>
        @forelse($transaksi as $index => $item)
        @php
            $tglInput = $item->tanggal_input ?? $item->created_at;
            $kondisiText = match ($item->kondisi ?? '') {
                'baik' => 'Baik',
                'rusak_ringan' => 'Rusak Ringan',
                'rusak_berat' => 'Rusak Berat',
                default => '-',
            };
        @endphp
        <tr>
            <td class="text-center">{{ $index + 1 }}</td>
            <td class="text-center">{{ $tglInput ? \Carbon\Carbon::parse($tglInput)->format('d/m/Y') : '-' }}</td>
            <td class="text-center">{{ $item->tanggal_perolehan ? \Carbon\Carbon::parse($item->tanggal_perolehan)->format('d/m/Y') : '-' }}</td>
            <td>{{ $item->kode_barang ?? '-' }}</td>
            <td class="text-center">{{ $item->nup ?? '-' }}</td>
            <td>{{ $item->nama_barang ?? '-' }}</td>
            <td>{{ $item->merek ?? '-' }}</td>
            <td>{{ $item->kategori ?? '-' }}</td>
            <td class="text-center">{{ $kondisiText }}</td>
            <td>{{ $item->lokasi ?? '-' }}</td>
            <td class="text-center">{{ number_format($item->jumlah ?? 1, 0, ',', '.') }}</td>
            <td class="text-right">Rp {{ number_format($item->nilai_perolehan ?? 0, 0, ',', '.') }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="12" class="text-center">Tidak ada data transaksi masuk pada filter/periode ini.</td>
        </tr>
        @endforelse
    </tbody>
    @if($transaksi->count() > 0)
    <tfoot>
        <tr style="background-color: #dcfce7; font-weight: bold;">
            <td colspan="10" class="text-right">TOTAL KESELURUHAN ({{ number_format($total ?? $transaksi->count(), 0, ',', '.') }} Transaksi)</td>
            <td class="text-center">{{ number_format($total_unit ?? 0, 0, ',', '.') }}</td>
            <td class="text-right">Rp {{ number_format($total_nilai ?? 0, 0, ',', '.') }}</td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection
