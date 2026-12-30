<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>BAST Peminjaman Barang PJM-{{ $peminjaman->id }}</title>
  <style>
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111827; line-height: 1.45; }
    .hdr { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
    .hdr h2 { margin: 0; font-size: 15px; text-transform: uppercase; }
    .hdr p { margin: 3px 0 0 0; font-size: 11px; color: #475569; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #334155; padding: 6px 8px; text-align: left; }
    th { background: #f1f5f9; }
    .sig-grid { width: 100%; margin-top: 28px; border: 0; }
    .sig-grid td { border: 0; width: 50%; text-align: center; vertical-align: top; }
  </style>
</head>
<body>
  <div class="hdr">
    <h2>Balai Penjaminan Mutu Pendidikan (BPMP) Provinsi Gorontalo</h2>
    <p>Berita Acara Serah Terima (BAST) Peminjaman Barang Milik Negara — SIPANDU</p>
  </div>

  <p><b>Nomor Tiket:</b> PJM-{{ $peminjaman->id }}<br>
  <b>Nama Peminjam:</b> {{ $peminjaman->user?->name ?? '-' }} ({{ $peminjaman->user?->unitKerja?->nama_unit ?? 'BPMP Gorontalo' }})<br>
  <b>Tanggal Peminjaman:</b> {{ $peminjaman->tanggal_peminjaman?->format('d/m/Y') }} s.d. {{ $peminjaman->tanggal_pengembalian?->format('d/m/Y') }}<br>
  <b>Keperluan:</b> {{ $peminjaman->deskripsi_peruntukan }}<br>
  <b>Status Persetujuan:</b> {{ strtoupper($peminjaman->status) }}</p>

  <table>
    <thead>
      <tr><th>No</th><th>Kode Barang</th><th>NUP</th><th>Nama Barang</th><th>Merek</th><th>Jumlah</th></tr>
    </thead>
    <tbody>
      @forelse($peminjaman->items as $idx => $item)
        <tr>
          <td>{{ $idx + 1 }}</td>
          <td>{{ $item->kode_barang }}</td>
          <td>{{ $item->nup ?: '-' }}</td>
          <td>{{ $item->nama_barang }}</td>
          <td>{{ $item->merek ?: '-' }}</td>
          <td>{{ $item->jumlah }}</td>
        </tr>
      @empty
        <tr>
          <td>1</td>
          <td>{{ $peminjaman->kode_barang }}</td>
          <td>{{ $peminjaman->nup ?: '-' }}</td>
          <td>{{ $peminjaman->nama_barang }}</td>
          <td>{{ $peminjaman->merek ?: '-' }}</td>
          <td>{{ $peminjaman->jumlah }}</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <table class="sig-grid">
    <tr>
      <td>
        Pihak Peminjam,<br><br>
        @if($peminjaman->user?->signature_base64)
          <img src="{{ $peminjaman->user->signature_base64 }}" height="55"><br>
        @else
          <br><br>
        @endif
        <b>{{ $peminjaman->user?->name ?? '-' }}</b><br>
        NIP. {{ $peminjaman->user?->nip ?? '-' }}
      </td>
      <td>
        Menyetujui, Kasubag Umum<br><br>
        @if($peminjaman->approvedByKasubag?->signature_base64)
          <img src="{{ $peminjaman->approvedByKasubag->signature_base64 }}" height="55"><br>
        @else
          <br><br>
        @endif
        <b>{{ $peminjaman->approvedByKasubag?->name ?? 'Kasubag Umum BPMP' }}</b><br>
        NIP. {{ $peminjaman->approvedByKasubag?->nip ?? '-' }}
      </td>
    </tr>
  </table>
</body>
</html>
