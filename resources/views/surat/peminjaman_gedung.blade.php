<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Perjanjian Sewa - {{ $peminjaman->id }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.3cm 2.0cm 1.6cm 2.2cm;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', Times, serif;
            font-size: 10.5pt;
            line-height: 1.4;
            color: #000000;
        }

        .kop-surat {
            width: 100%;
            border-bottom: 1.5px solid #000000;
            padding-bottom: 6px;
            margin-bottom: 12px;
        }
        .kop-surat img {
            width: 100%;
            height: auto;
            display: block;
        }
        .kop-fallback {
            text-align: center;
            font-size: 11pt;
            line-height: 1.25;
        }

        .header-judul {
            text-align: center;
            margin-bottom: 14px;
        }
        .judul-surat {
            font-size: 11.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 0 0 2px 0;
        }
        .nomor-surat {
            font-size: 10.5pt;
            margin: 0;
        }

        .section-intro {
            margin: 0 0 4px 0;
            text-align: justify;
        }

        .party-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
        }
        .party-table td {
            vertical-align: top;
            padding: 1.5px 0;
        }
        .party-label {
            width: 130px;
        }
        .party-colon {
            width: 16px;
            text-align: center;
        }
        .party-role {
            margin: 2px 0 10px 0;
        }

        .clause-intro {
            margin: 6px 0 6px 0;
            text-align: justify;
        }

        .clause-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .clause-table > tbody > tr > td {
            vertical-align: top;
            padding: 2px 0;
        }
        .clause-letter {
            width: 22px;
            font-weight: normal;
        }

        .tabel-bmn {
            width: 100%;
            border-collapse: collapse;
            margin: 5px 0 6px 0;
        }
        .tabel-bmn th,
        .tabel-bmn td {
            border: 1px solid #000000;
            padding: 4px 7px;
            vertical-align: middle;
        }
        .tabel-bmn th {
            text-align: center;
            font-weight: bold;
            background-color: #ffffff;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-justify { text-align: justify; }

        .jangka-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }
        .jangka-table td {
            vertical-align: top;
            padding: 1.5px 0;
        }
        .jangka-label {
            width: 112px;
        }
        .jangka-colon {
            width: 16px;
            text-align: center;
        }

        .hak-list {
            margin: 3px 0 4px 0;
            padding-left: 18px;
        }
        .hak-list li {
            margin-bottom: 4px;
            text-align: justify;
        }

        .penutup {
            margin-top: 10px;
            margin-bottom: 14px;
            text-align: justify;
        }

        .ttd-wrap {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .ttd-wrap td {
            vertical-align: top;
            padding: 0;
        }
        .ttd-space {
            height: 70px;
            margin: 4px 0;
        }
        .ttd-space img {
            max-height: 66px;
            max-width: 170px;
        }
    </style>
</head>
<body>

    {{-- KOP SURAT TERBARU (KEMENDIKDASMEN) --}}
    <div class="kop-surat">
        @if(!empty($kopSuratSrc))
            <img src="{{ $kopSuratSrc }}" alt="Kop Surat BPMP Provinsi Gorontalo">
        @else
            <div class="kop-fallback">
                <strong>KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH</strong><br>
                <strong>BALAI PENJAMINAN MUTU PENDIDIKAN PROVINSI GORONTALO</strong><br>
                <span style="font-size: 9pt;">Jalan dr. Zainal Umar Sidiki, Tilongkabila, Bone Bolango, 96554 | Kotak Pos 1024 | www.kemendikdasmen.go.id</span>
            </div>
        @endif
    </div>

    <div class="header-judul">
        <div class="judul-surat">SURAT PERJANJIAN SEWA</div>
        <div class="nomor-surat">Nomor : {!! $nomorSuratHtml !!}</div>
    </div>

    <p class="section-intro">Yang bertandatangan di bawah ini:</p>

    <table class="party-table">
        <tr>
            <td class="party-label">Nama</td>
            <td class="party-colon">:</td>
            <td>{{ $kepala->name ?? '........................................' }}</td>
        </tr>
        <tr>
            <td class="party-label">NIP</td>
            <td class="party-colon">:</td>
            <td>{{ $kepala->nip ?? '........................................' }}</td>
        </tr>
        <tr>
            <td class="party-label">Jabatan</td>
            <td class="party-colon">:</td>
            <td>Kepala</td>
        </tr>
        <tr>
            <td class="party-label">Unit Kerja</td>
            <td class="party-colon">:</td>
            <td>Balai Penjaminan Mutu Pendidikan Provinsi Gorontalo</td>
        </tr>
        <tr>
            <td class="party-label">Alamat</td>
            <td class="party-colon">:</td>
            <td>Jl. Dr. Zainal Umar Sidiki Kecamatan Tilongkabila Kabupaten Bone Bolango Provinsi Gorontalo</td>
        </tr>
    </table>
    <div class="party-role">Selanjutnya disebut <strong>PIHAK PERTAMA</strong></div>

    <table class="party-table">
        <tr>
            <td class="party-label">Nama</td>
            <td class="party-colon">:</td>
            <td>{{ $peminjaman->nama_lengkap }}</td>
        </tr>
        <tr>
            <td class="party-label">{{ $nipLabelPihakKedua }}</td>
            <td class="party-colon">:</td>
            <td>{{ $peminjaman->nip_nik ?: '-' }}</td>
        </tr>
        <tr>
            <td class="party-label">Jabatan</td>
            <td class="party-colon">:</td>
            <td>{{ $jabatanPihakKedua }}</td>
        </tr>
        <tr>
            <td class="party-label">Unit Kerja</td>
            <td class="party-colon">:</td>
            <td>{{ $peminjaman->instansi_lembaga ?: '-' }}</td>
        </tr>
    </table>
    <div class="party-role">Selanjutnya disebut <strong>PIHAK KEDUA</strong></div>

    <p class="clause-intro">Dalam hal ini telah disetujui kesepakatan dengan ketentuan dan syarat-syarat sebagai berikut :</p>

    <table class="clause-table">
        <tr>
            <td class="clause-letter">A.</td>
            <td>
                <div>Jenis dan jumlah barang yang disewakan</div>
                <table class="tabel-bmn">
                    <thead>
                        <tr>
                            <th style="width: 8%;">No.</th>
                            <th style="width: 34%;">Jenis BMN</th>
                            <th style="width: 20%;">Jumlah BMN</th>
                            <th style="width: 38%;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($itemsSewa as $idx => $itemRow)
                            <tr>
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td class="text-left">{{ $itemRow['jenis_bmn'] }}</td>
                                <td class="text-center">{{ $itemRow['jumlah_bmn'] }}</td>
                                <td class="text-left">{{ $itemRow['keterangan'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
        <tr>
            <td class="clause-letter">B.</td>
            <td style="padding-bottom: 6px;">
                <div>Biaya Sewa</div>
                <div>Penyewaan dikenakan biaya sebesar {{ $biayaFormatted }}</div>
            </td>
        </tr>
        <tr>
            <td class="clause-letter">C.</td>
            <td style="padding-bottom: 6px;">
                <div>Besaran dan Jangka Waktu Sewa</div>
                <table class="jangka-table">
                    <tr>
                        <td class="jangka-label">Perioditas</td>
                        <td class="jangka-colon">:</td>
                        <td>{{ $perioditas }}</td>
                    </tr>
                    <tr>
                        <td class="jangka-label">Hari</td>
                        <td class="jangka-colon">:</td>
                        <td>{{ $hariDisplay }}</td>
                    </tr>
                    <tr>
                        <td class="jangka-label">Tanggal</td>
                        <td class="jangka-colon">:</td>
                        <td>{{ $tanggalSewaDisplay }}</td>
                    </tr>
                    <tr>
                        <td class="jangka-label">Jangka Waktu</td>
                        <td class="jangka-colon">:</td>
                        <td>{{ $jangkaWaktuDisplay }}</td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="clause-letter">D.</td>
            <td style="padding-bottom: 6px;">
                <div>Peruntukan Sewa :</div>
                <div class="text-justify">Penyewaan dilakukan dalam rangka {{ trim((string) ($peminjaman->tujuan_penggunaan ?? '-')) }}.</div>
            </td>
        </tr>
        <tr>
            <td class="clause-letter">E.</td>
            <td style="padding-bottom: 4px;">
                <div>Hak dan Kewajiban :</div>
                <ol class="hak-list">
                    <li>PIHAK PERTAMA menyewakan ruangan Balai Penjaminan Mutu Pendidikan (BPMP) Provinsi Gorontalo kepada PIHAK KEDUA dalam keadaan baik;</li>
                    <li>PIHAK KEDUA bertanggungjawab melakukan pembayaran sewa minimal 2 (dua) hari sebelum pelaksanaan kegiatan dan/atau sesuai dengan kesepakatan bersama;</li>
                    <li>PIHAK KEDUA bertanggungjawab mengganti kerugian yang disebabkan kerusakan dan kehilangan oleh PIHAK KEDUA selama jangka waktu sewa dan mengembalikan BMN yang disewa dalam kondisi baik dan lengkap</li>
                </ol>
            </td>
        </tr>
        <tr>
            <td class="clause-letter">F.</td>
            <td>
                <div>Hal lain</div>
                <div class="text-justify">Jika dalam perjanjian sewa/pinjam pakai ini terjadi perselisihan, maka kedua belah pihak sepakat untuk menyelesaikan secara kekeluargaan.</div>
            </td>
        </tr>
    </table>

    <p class="penutup">
        Surat Perjanjian Kerjasama ini kami buat dengan sebenar-benarnya, tanpa ada paksaan dari pihak manapun, dibuat rangkap dua yang mana masing-masing memiliki kekuatan hukum yang tetap.
    </p>

    <table class="ttd-wrap">
        <tr>
            <td style="width: 50%; padding-left: 16px;">
                <div>&nbsp;</div>
                <div>PIHAK KEDUA</div>
                <div class="ttd-space"></div>
                <div><strong>{{ $peminjaman->nama_lengkap }}</strong></div>
                <div>{{ $nipLabelPihakKedua }}. {{ $peminjaman->nip_nik ?: '........................................' }}</div>
            </td>
            <td style="width: 50%; padding-left: 36px;">
                <div>Gorontalo, {{ $tanggalSuratDisplay }}</div>
                <div>PIHAK PERTAMA</div>
                <div class="ttd-space">
                    @if(!empty($isApproved) && !empty($ttdKepala))
                        <img src="{{ $ttdKepala }}" alt="TTD Kepala BPMP">
                    @endif
                </div>
                <div><strong>{{ $kepala->name ?? '........................................' }}</strong></div>
                <div>NIP. {{ $kepala->nip ?? '........................................' }}</div>
            </td>
        </tr>
    </table>

</body>
</html>
