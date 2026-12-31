<?php

namespace Tests\Feature;

use App\Models\DetailPermintaanPersediaan;
use App\Models\PermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\TransaksiKeluarPersediaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanPersediaanDateRangeTest extends TestCase
{
    use RefreshDatabase;

    private function seedKeluarData(User $admin): void
    {
        $p1 = Persediaan::create([
            'kode_barang'   => '001',
            'nama_barang'   => 'Kertas HVS A4',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'satuan'        => 'Rim',
            'jumlah'        => 50,
            'harga_satuan'  => 50000,
            'harga_total'   => 2500000,
            'tanggal_masuk' => '2026-10-01',
        ]);

        TransaksiKeluarPersediaan::create([
            'persediaan_id' => $p1->id,
            'tanggal_input' => '2026-11-02',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => '001',
            'nama_barang'   => 'Keluar Awal November',
            'jumlah_keluar' => 2,
            'harga'         => 50000,
            'total'         => 100000,
            'satuan'        => 'Rim',
            'user_id'       => $admin->id,
        ]);

        TransaksiKeluarPersediaan::create([
            'persediaan_id' => $p1->id,
            'tanggal_input' => '2026-11-12',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => '002',
            'nama_barang'   => 'Keluar Tengah November',
            'jumlah_keluar' => 3,
            'harga'         => 40000,
            'total'         => 120000,
            'satuan'        => 'Buah',
            'user_id'       => $admin->id,
        ]);

        TransaksiKeluarPersediaan::create([
            'persediaan_id' => $p1->id,
            'tanggal_input' => '2026-11-20',
            'kode_kategori' => 'BRT',
            'kategori'      => 'Bahan Rumah Tangga',
            'kode_barang'   => '003',
            'nama_barang'   => 'Keluar Dua Puluh',
            'jumlah_keluar' => 4,
            'harga'         => 25000,
            'total'         => 100000,
            'satuan'        => 'Pak',
            'user_id'       => $admin->id,
        ]);

        TransaksiKeluarPersediaan::create([
            'persediaan_id' => $p1->id,
            'tanggal_input' => '2026-11-29',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => '004',
            'nama_barang'   => 'Keluar Akhir November',
            'jumlah_keluar' => 1,
            'harga'         => 30000,
            'total'         => 30000,
            'satuan'        => 'Box',
            'user_id'       => $admin->id,
        ]);
    }

    private function seedPermintaanData(User $pegawai1, User $pegawai2): void
    {
        $persediaan = Persediaan::create([
            'kode_barang'   => '101',
            'nama_barang'   => 'Spidol Whiteboard',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'satuan'        => 'Buah',
            'jumlah'        => 100,
            'harga_satuan'  => 10000,
            'harga_total'   => 1000000,
            'tanggal_masuk' => '2026-10-01',
        ]);

        $r1 = PermintaanPersediaan::create([
            'kode_barang'        => '101',
            'nama_barang'        => 'Permintaan Awal Bulan',
            'persediaan_id'      => $persediaan->id,
            'user_id'            => $pegawai1->id,
            'jumlah_diminta'     => 2,
            'jumlah_disetujui'   => 2,
            'satuan'             => 'Buah',
            'tanggal_permintaan' => '2026-11-01',
            'tujuan_penggunaan'  => 'Rapat awal',
            'status'             => 'disetujui',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $r1->id,
            'persediaan_id'            => $persediaan->id,
            'kode_barang'              => '101',
            'nama_barang'              => 'Permintaan Awal Bulan',
            'satuan'                   => 'Buah',
            'jumlah_diminta'           => 2,
            'jumlah_disetujui'         => 2,
        ]);

        $r2 = PermintaanPersediaan::create([
            'kode_barang'        => '101',
            'nama_barang'        => 'Permintaan Tengah Disetujui',
            'persediaan_id'      => $persediaan->id,
            'user_id'            => $pegawai1->id,
            'jumlah_diminta'     => 5,
            'jumlah_disetujui'   => 4,
            'satuan'             => 'Buah',
            'tanggal_permintaan' => '2026-11-12',
            'tujuan_penggunaan'  => 'Workshop pertengahan',
            'status'             => 'disetujui',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $r2->id,
            'persediaan_id'            => $persediaan->id,
            'kode_barang'              => '101',
            'nama_barang'              => 'Permintaan Tengah Disetujui',
            'satuan'                   => 'Buah',
            'jumlah_diminta'           => 5,
            'jumlah_disetujui'         => 4,
        ]);

        $r3 = PermintaanPersediaan::create([
            'kode_barang'        => '101',
            'nama_barang'        => 'Permintaan Tengah Pending',
            'persediaan_id'      => $persediaan->id,
            'user_id'            => $pegawai2->id,
            'jumlah_diminta'     => 3,
            'satuan'             => 'Buah',
            'tanggal_permintaan' => '2026-11-18',
            'tujuan_penggunaan'  => 'Kunjungan tim',
            'status'             => 'diteruskan_kasubag',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $r3->id,
            'persediaan_id'            => $persediaan->id,
            'kode_barang'              => '101',
            'nama_barang'              => 'Permintaan Tengah Pending',
            'satuan'                   => 'Buah',
            'jumlah_diminta'           => 3,
        ]);

        $r4 = PermintaanPersediaan::create([
            'kode_barang'        => '101',
            'nama_barang'        => 'Permintaan Akhir Bulan',
            'persediaan_id'      => $persediaan->id,
            'user_id'            => $pegawai2->id,
            'jumlah_diminta'     => 6,
            'satuan'             => 'Buah',
            'tanggal_permintaan' => '2026-11-28',
            'tujuan_penggunaan'  => 'Evaluasi akhir',
            'status'             => 'ditolak',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $r4->id,
            'persediaan_id'            => $persediaan->id,
            'kode_barang'              => '101',
            'nama_barang'              => 'Permintaan Akhir Bulan',
            'satuan'                   => 'Buah',
            'jumlah_diminta'           => 6,
        ]);
    }

    public function test_laporan_transaksi_keluar_filters_by_date_range_and_downloads_pdf(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $this->seedKeluarData($admin);

        // Inclusive range
        $res = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-keluar', [
            'tanggal_mulai'   => '2026-11-10',
            'tanggal_selesai' => '2026-11-20',
        ]));

        $res->assertOk();
        $res->assertSee('Keluar Tengah November');
        $res->assertSee('Keluar Dua Puluh');
        $res->assertDontSee('Keluar Awal November');
        $res->assertDontSee('Keluar Akhir November');
        $res->assertSee('Periode: 10/11/2026 s/d 20/11/2026');
        $res->assertViewHas('totalTransaksi', 2);
        $res->assertViewHas('totalItem', 7);
        $res->assertViewHas('totalNilai', 220000);

        // Reversed dates auto-normalized
        $rev = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-keluar', [
            'tanggal_mulai'   => '2026-11-20',
            'tanggal_selesai' => '2026-11-10',
        ]));
        $rev->assertOk();
        $rev->assertSee('Keluar Tengah November');
        $rev->assertDontSee('Keluar Awal November');

        // PDF download
        $pdf = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-keluar.pdf', [
            'tanggal_mulai'   => '2026-11-10',
            'tanggal_selesai' => '2026-11-20',
        ]));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            'Laporan_Transaksi_Keluar_10-11-2026_sd_20-11-2026.pdf',
            (string) $pdf->headers->get('content-disposition')
        );
    }

    public function test_laporan_permintaan_persediaan_filters_by_date_range_status_search_and_downloads_pdf(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $pegawai1 = User::factory()->create(['role' => 'pegawai', 'name' => 'Andi Pemohon', 'is_active' => true]);
        $pegawai2 = User::factory()->create(['role' => 'pegawai', 'name' => 'Budi Pemohon', 'is_active' => true]);
        $this->seedPermintaanData($pegawai1, $pegawai2);

        // Date range filter on web view
        $res = $this->actingAs($admin)->get(route('adminpersediaan.laporan-permintaan-persediaan', [
            'tanggal_mulai'   => '2026-11-10',
            'tanggal_selesai' => '2026-11-20',
        ]));

        $res->assertOk();
        $res->assertSee('Permintaan Tengah Disetujui');
        $res->assertSee('Permintaan Tengah Pending');
        $res->assertDontSee('Permintaan Awal Bulan');
        $res->assertDontSee('Permintaan Akhir Bulan');
        $res->assertSee('Periode: 10/11/2026 s/d 20/11/2026');
        $res->assertViewHas('stats', function (array $stats) {
            return $stats['total'] === 2
                && $stats['disetujui'] === 1
                && $stats['diproses'] === 1
                && $stats['ditolak'] === 0;
        });

        // Combined date range + status + search (also verifies user.name search works without missing nama_lengkap column)
        $filtered = $this->actingAs($admin)->get(route('adminpersediaan.laporan-permintaan-persediaan', [
            'tanggal_mulai'   => '2026-11-10',
            'tanggal_selesai' => '2026-11-20',
            'status'          => 'disetujui',
            'search'          => 'Andi',
        ]));
        $filtered->assertOk();
        $filtered->assertSee('Permintaan Tengah Disetujui');
        $filtered->assertDontSee('Permintaan Tengah Pending');

        // PDF download with date range + search
        $pdf = $this->actingAs($admin)->get(route('adminpersediaan.laporan.download', [
            'tanggal_mulai'   => '2026-11-10',
            'tanggal_selesai' => '2026-11-20',
            'search'          => 'Andi',
        ]));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            'Laporan_Permintaan_Persediaan_10-11-2026_sd_20-11-2026.pdf',
            (string) $pdf->headers->get('content-disposition')
        );
    }

    public function test_laporan_permintaan_supports_tanggal_penerimaan_filter_and_displays_diminta_disetujui_comparison(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $defli = User::factory()->create(['role' => 'pegawai', 'name' => 'Defliani Adam', 'is_active' => true]);
        $agus = User::factory()->create(['role' => 'pegawai', 'name' => 'Agusmaniz', 'is_active' => true]);

        $pers = Persediaan::create([
            'kode_barang'   => 'ATK-010',
            'nama_barang'   => 'Pulpen Biasa',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'satuan'        => 'Buah',
            'jumlah'        => 100,
            'harga_satuan'  => 5000,
            'harga_total'   => 500000,
            'tanggal_masuk' => '2026-10-01',
        ]);

        // Diajukan akhir November (30/11), disetujui awal Desember (03/12) dengan jumlah disesuaikan 5 -> 3
        $reqCross = PermintaanPersediaan::create([
            'kode_barang'        => $pers->kode_barang,
            'nama_barang'        => $pers->nama_barang,
            'persediaan_id'      => $pers->id,
            'user_id'            => $defli->id,
            'jumlah_diminta'     => 5,
            'jumlah_disetujui'   => 3,
            'satuan'             => 'Buah',
            'tanggal_permintaan' => '2026-11-30',
            'tanggal_penerimaan' => '2026-12-03',
            'tujuan_penggunaan'  => 'Tim Kerja PAUD',
            'status'             => 'disetujui',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $reqCross->id,
            'persediaan_id'            => $pers->id,
            'kode_barang'              => $pers->kode_barang,
            'nama_barang'              => $pers->nama_barang,
            'satuan'                   => 'Buah',
            'jumlah_diminta'           => 5,
            'jumlah_disetujui'         => 3,
        ]);

        // Diajukan 04/12, disetujui 07/12 dengan penyesuaian naik 1 -> 6
        $reqDec = PermintaanPersediaan::create([
            'kode_barang'        => $pers->kode_barang,
            'nama_barang'        => $pers->nama_barang,
            'persediaan_id'      => $pers->id,
            'user_id'            => $agus->id,
            'jumlah_diminta'     => 1,
            'jumlah_disetujui'   => 6,
            'satuan'             => 'Buah',
            'tanggal_permintaan' => '2026-12-04',
            'tanggal_penerimaan' => '2026-12-07',
            'tujuan_penggunaan'  => 'Wawancara Magang',
            'status'             => 'disetujui',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $reqDec->id,
            'persediaan_id'            => $pers->id,
            'kode_barang'              => $pers->kode_barang,
            'nama_barang'              => $pers->nama_barang,
            'satuan'                   => 'Buah',
            'jumlah_diminta'           => 1,
            'jumlah_disetujui'         => 6,
        ]);

        // Default (berdasarkan tanggal_permintaan): hanya Agusmaniz yang tampil pada 01-31 Des
        $defaultRes = $this->actingAs($admin)->get(route('adminpersediaan.laporan-permintaan-persediaan', [
            'tanggal_mulai'   => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
        ]));
        $defaultRes->assertOk();
        $defaultRes->assertSee('Agusmaniz');
        $defaultRes->assertDontSee('Defliani Adam');

        // Filter tanggal_penerimaan: REQ akhir Nov yang disetujui 03 Des ikut tampil
        $approvedRes = $this->actingAs($admin)->get(route('adminpersediaan.laporan-permintaan-persediaan', [
            'tanggal_mulai'   => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'jenis_tanggal'   => 'tanggal_penerimaan',
        ]));
        $approvedRes->assertOk();
        $approvedRes->assertSee('Defliani Adam');
        $approvedRes->assertSee('30 Nov 2026');
        $approvedRes->assertSee('03 Dec 2026');
        $approvedRes->assertSee('Diminta: 5 Buah');
        $approvedRes->assertSee('Disetujui: 3 Buah');
        $approvedRes->assertSee('Agusmaniz');
        $approvedRes->assertSee('Diminta: 1 Buah');
        $approvedRes->assertSee('Disetujui: 6 Buah');

        // Verifikasi render template PDF memuat kolom Tgl Disetujui & Diminta/Disetujui
        $pdfHtml = view('adminpersediian.pdf_laporan_permintaan', [
            'permintaan'              => collect([$reqDec->load(['user', 'items']), $reqCross->load(['user', 'items'])]),
            'totalItemDisetujui'      => 9,
            'totalTransaksiDisetujui' => 2,
            'tanggalMulai'            => '2026-12-01',
            'tanggalSelesai'          => '2026-12-31',
            'tanggalInput'            => null,
            'jenisTanggal'            => 'tanggal_penerimaan',
        ])->render();
        $this->assertStringContainsString('30/11/2026', $pdfHtml);
        $this->assertStringContainsString('03/12/2026', $pdfHtml);
        $this->assertStringContainsString('Diminta:', $pdfHtml);
        $this->assertStringContainsString('Disetujui:', $pdfHtml);

        $pdfDownload = $this->actingAs($admin)->get(route('adminpersediaan.laporan.download', [
            'tanggal_mulai'   => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'jenis_tanggal'   => 'tanggal_penerimaan',
        ]));
        $pdfDownload->assertOk();
        $pdfDownload->assertHeader('content-type', 'application/pdf');
    }

    public function test_review_permintaan_persists_relation_and_keluar_reports_display_pemohon_detail_and_legacy_match(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'name' => 'Admin Imelda', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'name' => 'Kasubag Ardin', 'is_active' => true]);
        $defli = User::factory()->create(['role' => 'pegawai', 'name' => 'Defliani Adam', 'is_active' => true]);
        $budi = User::factory()->create(['role' => 'pegawai', 'name' => 'Budi Santoso', 'is_active' => true]);

        $pers = Persediaan::create([
            'kode_barang'   => '1010301001-000010',
            'nama_barang'   => 'Ballpoint Balliner Biru',
            'kode_kategori' => '1010301',
            'kategori'      => 'Alat Tulis Kantor',
            'satuan'        => 'Buah',
            'jumlah'        => 50,
            'harga_satuan'  => 10000,
            'harga_total'   => 500000,
            'tanggal_masuk' => '2026-10-01',
        ]);

        // 1. Skenario historis/legacy tanpa permintaan_persediaan_id dan keterangan null
        $reqLegacy = PermintaanPersediaan::create([
            'kode_barang'        => $pers->kode_barang,
            'nama_barang'        => $pers->nama_barang,
            'persediaan_id'      => $pers->id,
            'user_id'            => $defli->id,
            'jumlah_diminta'     => 9,
            'jumlah_disetujui'   => 7,
            'satuan'             => 'Buah',
            'tanggal_permintaan' => '2026-11-30',
            'tanggal_penerimaan' => '2026-12-03',
            'tujuan_penggunaan'  => 'Kebutuhan PAUD',
            'status'             => 'disetujui',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $reqLegacy->id,
            'persediaan_id'            => $pers->id,
            'kode_barang'              => $pers->kode_barang,
            'nama_barang'              => $pers->nama_barang,
            'satuan'                   => 'Buah',
            'jumlah_diminta'           => 9,
            'jumlah_disetujui'         => 7,
        ]);
        TransaksiKeluarPersediaan::create([
            'persediaan_id' => $pers->id,
            'tanggal_input' => '2026-12-03',
            'kode_kategori' => $pers->kode_kategori,
            'kategori'      => $pers->kategori,
            'kode_barang'   => $pers->kode_barang,
            'nama_barang'   => $pers->nama_barang,
            'jumlah_keluar' => 7,
            'harga'         => 10000,
            'total'         => 70000,
            'satuan'        => 'Buah',
            'user_id'       => $admin->id,
            'keterangan'    => null,
        ]);

        // 2. Skenario baru via AdminPersediaanController::reviewPermintaan (harus simpan permintaan_persediaan_id)
        $reqNew = PermintaanPersediaan::create([
            'kode_barang'        => $pers->kode_barang,
            'nama_barang'        => $pers->nama_barang,
            'persediaan_id'      => $pers->id,
            'user_id'            => $budi->id,
            'jumlah_diminta'     => 4,
            'satuan'             => 'Buah',
            'tanggal_permintaan' => '2026-12-05',
            'tujuan_penggunaan'  => 'Rapat Koordinasi',
            'status'             => 'pending',
        ]);
        $detailNew = DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $reqNew->id,
            'persediaan_id'            => $pers->id,
            'kode_barang'              => $pers->kode_barang,
            'nama_barang'              => $pers->nama_barang,
            'satuan'                   => 'Buah',
            'jumlah_diminta'           => 4,
        ]);

        try {
            \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 8, 10, 0, 0));
            $this->actingAs($admin)->post(route('adminpersediaan.review-permintaan', $reqNew->id), [
                'action'          => 'setuju',
                'items_disetujui' => [$detailNew->id => 2],
            ])->assertRedirect();
        } finally {
            \Carbon\Carbon::setTestNow();
        }

        $trxNew = TransaksiKeluarPersediaan::where('permintaan_persediaan_id', $reqNew->id)->first();
        $this->assertNotNull($trxNew);
        $this->assertSame(2, (int) $trxNew->jumlah_keluar);

        $legacyReqCode = 'REQ-' . str_pad((string) $reqLegacy->id, 4, '0', STR_PAD_LEFT);
        $newReqCode = 'REQ-' . str_pad((string) $reqNew->id, 4, '0', STR_PAD_LEFT);

        // Laporan Transaksi Keluar Admin Web
        $laporanWeb = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-keluar', [
            'tanggal_mulai'   => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
        ]));
        $laporanWeb->assertOk();
        $laporanWeb->assertSee($legacyReqCode);
        $laporanWeb->assertSee($newReqCode);
        $laporanWeb->assertSee('Defliani Adam');
        $laporanWeb->assertSee('Budi Santoso');
        $laporanWeb->assertSee('Kebutuhan PAUD');
        $laporanWeb->assertSee('Rapat Koordinasi');
        $laporanWeb->assertSee('Minta: 30/11/2026');
        $laporanWeb->assertSee('Diminta: 9 Buah');
        $laporanWeb->assertSee('openDetailKeluar(this)', false);

        // Pencarian berdasarkan nama pemohon dan ID REQ-xxxx tidak boleh error SQL (bug kolom nomor_transaksi)
        $searchByName = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-keluar', [
            'search' => 'Budi Santoso',
        ]));
        $searchByName->assertOk();
        $searchByName->assertSee('Rapat Koordinasi');
        $searchByName->assertDontSee('Kebutuhan PAUD');

        $searchByReq = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-keluar', [
            'search' => $newReqCode,
        ]));
        $searchByReq->assertOk();
        $searchByReq->assertSee('Budi Santoso');

        // PDF Admin Laporan Transaksi Keluar
        $laporanPdf = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-keluar.pdf', [
            'tanggal_mulai'   => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
        ]));
        $laporanPdf->assertOk();
        $laporanPdf->assertHeader('content-type', 'application/pdf');

        // Halaman Transaksi Keluar tetap tidak memiliki <th>Keterangan</th> namun membawa data detail pemohon
        $trxPage = $this->actingAs($admin)->get(route('adminpersediaan.transaksi-keluar'));
        $trxPage->assertOk();
        $trxPage->assertDontSee('<th>Keterangan</th>', false);
        $trxPage->assertSee('08/12/2026');
        $trxPage->assertDontSee('00:00:00');
        $trxPage->assertSee($newReqCode);
        $trxPage->assertSee('Budi Santoso');

        // Kasubag Laporan Transaksi Keluar mode=detail & PDF
        $kasubagWeb = $this->actingAs($kasubag)->get(route('kasubag.laporan-transaksi-keluar', [
            'mode'   => 'detail',
            'sumber' => 'persediaan',
        ]));
        $kasubagWeb->assertOk();
        $kasubagWeb->assertSee($newReqCode);
        $kasubagWeb->assertSee('Defliani Adam');

        $kasubagPdf = $this->actingAs($kasubag)->get(route('kasubag.laporan-transaksi-keluar.pdf', [
            'mode'   => 'detail',
            'sumber' => 'persediaan',
        ]));
        $kasubagPdf->assertOk();
        $kasubagPdf->assertHeader('content-type', 'application/pdf');
    }

    public function test_permintaan_management_and_detail_do_not_parse_null_tanggal_dibutuhkan_as_today(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $pegawai = User::factory()->create(['role' => 'pegawai', 'name' => 'Agusmaniz', 'is_active' => true]);

        $pers = Persediaan::create([
            'kode_barang'   => '000003',
            'nama_barang'   => 'Pulpen Biasa',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'satuan'        => 'Buah',
            'jumlah'        => 30,
            'harga_satuan'  => 3500,
            'harga_total'   => 105000,
            'tanggal_masuk' => '2026-10-01',
        ]);

        try {
            \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 4, 9, 0, 0));

            $req = PermintaanPersediaan::create([
                'kode_barang'        => $pers->kode_barang,
                'nama_barang'        => $pers->nama_barang,
                'persediaan_id'      => $pers->id,
                'user_id'            => $pegawai->id,
                'jumlah_diminta'     => 1,
                'jumlah_disetujui'   => 6,
                'satuan'             => 'Buah',
                'tanggal_permintaan' => '2026-12-04',
                'tanggal_penerimaan' => '2026-12-07',
                'tujuan_penggunaan'  => 'Wawancara Magang',
                'status'             => 'disetujui',
            ]);

            \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 31, 14, 0, 0));

            $listRes = $this->actingAs($admin)->get(route('adminpersediaan.permintaan-persediaan'));
            $listRes->assertOk();
            $listRes->assertSee('Tgl Disetujui');
            $listRes->assertSee('07 Dec 2026');
            $listRes->assertSee('Disetujui: 6');
            $listRes->assertDontSee('31 Dec 2026');

            $detailRes = $this->actingAs($admin)->get(route('adminpersediaan.permintaan.show', $req->id));
            $detailRes->assertOk();
            $detailRes->assertSee('Jumlah Disetujui: 6 Buah');
            $detailRes->assertSee('Disetujui: 07 Desember 2026');
            $detailRes->assertDontSee('31 December 2026');
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }
}
