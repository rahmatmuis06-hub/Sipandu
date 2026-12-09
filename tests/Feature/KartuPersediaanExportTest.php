<?php

namespace Tests\Feature;

use App\Models\Persediaan;
use App\Models\TransaksiMasukPersediaan;
use App\Models\User;
use App\Services\KartuPersediaanService;
use App\Services\PersediaanBatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class KartuPersediaanExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_kartu_persediaan_single_item_pdf_and_excel_match_format_and_kasubag_signature(): void
    {
        $kasubag = User::factory()->create([
            'name'      => 'Ardin, S.E,M.E',
            'nip'       => '197810242002121001',
            'role'      => 'kasubag',
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'name'      => 'Imelda Zainudin',
            'nip'       => '197703232003122003',
            'role'      => 'adminpersediaan',
            'is_active' => true,
        ]);

        $spidol = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => 'ATK-010',
            'nama_barang'   => 'Spidol Permanen Hitam',
            'satuan'        => 'Buah',
            'tanggal_masuk' => '2025-06-02',
            'harga_satuan'  => 8250,
            'harga_total'   => 99000,
            'jumlah'        => 12,
        ]);
        PersediaanBatchService::recordInitialBatch($spidol, 'import', 'Pembelian Awal');

        $this->actingAs($admin)->post(route('adminpersediaan.transaksi-keluar.store'), [
            'tanggal_input' => '2025-06-03',
            'persediaan_id' => $spidol->id,
            'jumlah_keluar' => 1,
            'harga'         => 8250,
            'keterangan'    => 'Disetujui otomatis dari Permintaan Pegawai: Isma',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('adminpersediaan.transaksi-keluar.store'), [
            'tanggal_input' => '2025-07-01',
            'persediaan_id' => $spidol->id,
            'jumlah_keluar' => 11,
            'harga'         => 8250,
            'keterangan'    => 'Kearsipan',
        ])->assertRedirect();

        $card = KartuPersediaanService::buildCardForItem($spidol->fresh(), 2025);
        $this->assertSame('TAHUN 2025', $card['tahun_heading']);
        $this->assertCount(3, $card['rows']);

        // Baris 1: Masuk 12 @ 8.250 = 99.000
        $this->assertSame(12, $card['rows'][0]['masuk']);
        $this->assertSame(12, $card['rows'][0]['sisa_qty']);
        $this->assertEqualsWithDelta(99000.0, $card['rows'][0]['bertambah'], 0.01);
        $this->assertEqualsWithDelta(99000.0, $card['rows'][0]['sisa_nilai'], 0.01);

        // Baris 2: Keluar 1 -> Sisa 11 (90.750), Ket: Isma
        $this->assertSame(1, $card['rows'][1]['keluar']);
        $this->assertSame(11, $card['rows'][1]['sisa_qty']);
        $this->assertEqualsWithDelta(8250.0, $card['rows'][1]['berkurang'], 0.01);
        $this->assertEqualsWithDelta(90750.0, $card['rows'][1]['sisa_nilai'], 0.01);
        $this->assertSame('Isma', $card['rows'][1]['ket']);

        // Baris 3: Keluar 11 -> Sisa 0 (-), Ket: Kearsipan
        $this->assertSame(11, $card['rows'][2]['keluar']);
        $this->assertSame(0, $card['rows'][2]['sisa_qty']);
        $this->assertEqualsWithDelta(90750.0, $card['rows'][2]['berkurang'], 0.01);
        $this->assertEqualsWithDelta(0.0, $card['rows'][2]['sisa_nilai'], 0.01);
        $this->assertSame('Kearsipan', $card['rows'][2]['ket']);

        // Cek UI: ada di Laporan Data Persediaan, TIDAK menumpuk di kolom Aksi Data Persediaan
        $laporanPage = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan'));
        $laporanPage->assertOk();
        $laporanPage->assertSee('Kartu Persediaan');
        $laporanPage->assertSee('Semua Tahun');
        $laporanPage->assertSee('Tahun 2025');
        $laporanPage->assertSee(route('adminpersediaan.kartu-persediaan.pdf'), false);
        $laporanPage->assertSee(route('adminpersediaan.kartu-persediaan.excel'), false);
        $laporanPage->assertSee('openKartuPersediaanModal', false);

        $dataPage = $this->actingAs($admin)->get(route('adminpersediaan.data-persediaan'));
        $dataPage->assertOk();
        $dataPage->assertDontSee('openKartuPersediaanModal', false);

        // Download PDF per barang Tahun 2025
        $pdfRes = $this->actingAs($admin)->get(route('adminpersediaan.kartu-persediaan.pdf', [
            'persediaan_id' => $spidol->id,
            'tahun'         => '2025',
        ]));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // Download Excel per barang Tahun 2025 & inspeksi seluruh isi spreadsheet
        $excelRes = $this->actingAs($admin)->get(route('adminpersediaan.kartu-persediaan.excel', [
            'persediaan_id' => $spidol->id,
            'tahun'         => '2025',
        ]));
        $excelRes->assertOk();
        $spreadsheet = IOFactory::load($excelRes->baseResponse->getFile()->getPathname());
        $this->assertCount(1, $spreadsheet->getSheetNames());

        $rows = $spreadsheet->getSheet(0)->toArray(null, true, false);
        $serialized = json_encode($rows, JSON_UNESCAPED_UNICODE);

        $this->assertStringContainsString('KARTU PERSEDIAAN BARANG BPMP PROVINSI GORONTALO TAHUN 2025', $rows[0][0]);
        $this->assertSame(': Spidol Permanen Hitam', $rows[2][2]);
        $this->assertSame([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11], array_map('intval', $rows[6]));
        $this->assertSame('Isma', $rows[8][10]);
        $this->assertSame('Kearsipan', $rows[9][10]);
        $this->assertStringContainsString('Atasan Langsung', $serialized);
        $this->assertStringContainsString($kasubag->name, $serialized);
        $this->assertStringContainsString($kasubag->nip, $serialized);
        $this->assertStringContainsString('Pengelola Persediaan', $serialized);
        $this->assertStringContainsString($admin->name, $serialized);
        $this->assertStringContainsString($admin->nip, $serialized);
    }

    public function test_kartu_persediaan_supports_year_carry_over_and_all_years_filter(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);

        $kertas = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => 'ATK-020',
            'nama_barang'   => 'Kertas F4 70gr',
            'satuan'        => 'Rim',
            'tanggal_masuk' => '2025-11-10',
            'harga_satuan'  => 10000,
            'harga_total'   => 100000,
            'jumlah'        => 10,
        ]);
        PersediaanBatchService::recordInitialBatch($kertas);

        $this->actingAs($admin)->post(route('adminpersediaan.transaksi-keluar.store'), [
            'tanggal_input' => '2025-12-05',
            'persediaan_id' => $kertas->id,
            'jumlah_keluar' => 4,
            'harga'         => 10000,
            'keterangan'    => 'Pemakaian 2025',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('adminpersediaan.transaksi-keluar.store'), [
            'tanggal_input' => '2026-02-15',
            'persediaan_id' => $kertas->id,
            'jumlah_keluar' => 3,
            'harga'         => 10000,
            'keterangan'    => 'Pemakaian 2026',
        ])->assertRedirect();

        // Filter Tahun 2026 -> membawa Saldo Awal Tahun 2026 = 6 unit / 60.000
        $card2026 = KartuPersediaanService::buildCardForItem($kertas->fresh(), 2026);
        $this->assertSame('TAHUN 2026', $card2026['tahun_heading']);
        $this->assertCount(2, $card2026['rows']);
        $this->assertSame('Saldo Awal Tahun 2026', $card2026['rows'][0]['uraian']);
        $this->assertSame(6, $card2026['rows'][0]['sisa_qty']);
        $this->assertEqualsWithDelta(60000.0, $card2026['rows'][0]['sisa_nilai'], 0.01);
        $this->assertSame(3, $card2026['rows'][1]['keluar']);
        $this->assertSame(3, $card2026['rows'][1]['sisa_qty']);
        $this->assertEqualsWithDelta(30000.0, $card2026['rows'][1]['sisa_nilai'], 0.01);

        // Semua Tahun -> menampilkan 3 mutasi utuh secara kronologis (10 -> 6 -> 3)
        $cardAll = KartuPersediaanService::buildCardForItem($kertas->fresh(), null);
        $this->assertSame('SEMUA TAHUN', $cardAll['tahun_heading']);
        $this->assertCount(3, $cardAll['rows']);
        $this->assertSame(10, $cardAll['rows'][0]['sisa_qty']);
        $this->assertSame(6, $cardAll['rows'][1]['sisa_qty']);
        $this->assertSame(3, $cardAll['rows'][2]['sisa_qty']);

        $allYearsExcel = $this->actingAs($admin)->get(route('adminpersediaan.kartu-persediaan.excel', [
            'persediaan_id' => $kertas->id,
            'tahun'         => 'all',
        ]));
        $allYearsExcel->assertOk();
        $sheetRows = IOFactory::load($allYearsExcel->baseResponse->getFile()->getPathname())->getSheet(0)->toArray(null, true, false);
        $this->assertStringContainsString('SEMUA TAHUN', $sheetRows[0][0]);
    }

    public function test_kartu_persediaan_splits_fifo_multi_price_and_exports_all_items_multisheet(): void
    {
        PersediaanBatchService::setFifoEnabled(true);

        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);

        $itemA = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => 'FIFO-A',
            'nama_barang'   => 'Kertas HVS FIFO',
            'satuan'        => 'Rim',
            'tanggal_masuk' => '2026-01-10',
            'harga_satuan'  => 50000,
            'harga_total'   => 250000,
            'jumlah'        => 5,
        ]);
        PersediaanBatchService::recordInitialBatch($itemA);

        $masuk = TransaksiMasukPersediaan::create([
            'tanggal_input' => '2026-02-10',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => 'FIFO-A',
            'nama_barang'   => 'Kertas HVS FIFO',
            'jumlah_masuk'  => 5,
            'satuan'        => 'Rim',
            'harga_satuan'  => 60000,
            'total'         => 300000,
            'user_id'       => $admin->id,
        ]);
        PersediaanBatchService::recordTransaksiMasuk($masuk);
        PersediaanBatchService::recalculatePersediaan($itemA->fresh());

        $this->actingAs($admin)->post(route('adminpersediaan.transaksi-keluar.store'), [
            'tanggal_input' => '2026-03-01',
            'persediaan_id' => $itemA->id,
            'jumlah_keluar' => 8,
            'harga'         => 53750,
            'keterangan'    => 'Disetujui otomatis dari Permintaan Pegawai: Budi',
        ])->assertRedirect();

        $itemB = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => 'STK-B',
            'nama_barang'   => 'Map Kertas',
            'satuan'        => 'Pak',
            'tanggal_masuk' => '2026-01-15',
            'harga_satuan'  => 15000,
            'harga_total'   => 45000,
            'jumlah'        => 3,
        ]);
        PersediaanBatchService::recordInitialBatch($itemB);

        // Verifikasi pemecahan baris FIFO pada Kartu Persediaan itemA
        $cardA = KartuPersediaanService::buildCardForItem($itemA->fresh(), 2026);
        $this->assertCount(4, $cardA['rows']); // Stok Awal + Pembelian + Keluar batch1 (5@50k) + Keluar batch2 (3@60k)
        $this->assertSame(5, $cardA['rows'][2]['keluar']);
        $this->assertEqualsWithDelta(50000.0, $cardA['rows'][2]['harga_satuan'], 0.01);
        $this->assertEqualsWithDelta(300000.0, $cardA['rows'][2]['sisa_nilai'], 0.01);
        $this->assertSame('Budi', $cardA['rows'][2]['ket']);

        $this->assertSame(3, $cardA['rows'][3]['keluar']);
        $this->assertEqualsWithDelta(60000.0, $cardA['rows'][3]['harga_satuan'], 0.01);
        $this->assertSame(2, $cardA['rows'][3]['sisa_qty']);
        $this->assertEqualsWithDelta(120000.0, $cardA['rows'][3]['sisa_nilai'], 0.01);
        $this->assertSame('Budi', $cardA['rows'][3]['ket']);

        // Export Semua Barang -> 2 sheets pada Excel & PDF multi-halaman berhasil diunduh
        $allExcel = $this->actingAs($admin)->get(route('adminpersediaan.kartu-persediaan.excel', [
            'persediaan_id' => 'all',
            'tahun'         => 'all',
        ]));
        $allExcel->assertOk();
        $spreadsheet = IOFactory::load($allExcel->baseResponse->getFile()->getPathname());
        $this->assertSame(['Kertas HVS FIFO', 'Map Kertas'], $spreadsheet->getSheetNames());

        $allPdf = $this->actingAs($kasubag)->get(route('adminpersediaan.kartu-persediaan.pdf', [
            'persediaan_id' => 'all',
            'tahun'         => 'all',
        ]));
        $allPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $allPdf->headers->get('content-type'));
    }

    public function test_pegawai_is_forbidden_from_downloading_kartu_persediaan(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $item = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => 'ATK-099',
            'nama_barang'   => 'Buku Catatan',
            'satuan'        => 'Buah',
            'tanggal_masuk' => '2026-01-01',
            'harga_satuan'  => 10000,
            'harga_total'   => 10000,
            'jumlah'        => 1,
        ]);

        $this->actingAs($pegawai)->get(route('adminpersediaan.kartu-persediaan.pdf', ['persediaan_id' => $item->id]))->assertForbidden();
        $this->actingAs($pegawai)->get(route('adminpersediaan.kartu-persediaan.excel', ['persediaan_id' => $item->id]))->assertForbidden();
    }
}
