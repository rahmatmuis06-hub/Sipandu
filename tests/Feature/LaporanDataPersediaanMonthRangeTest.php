<?php

namespace Tests\Feature;

use App\Models\Persediaan;
use App\Models\TransaksiKeluarPersediaan;
use App\Models\TransaksiMasukPersediaan;
use App\Models\User;
use App\Services\PersediaanBatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanDataPersediaanMonthRangeTest extends TestCase
{
    use RefreshDatabase;

    private function seedInventoryDataset(User $admin): array
    {
        // Item 1: Stok awal Januari, memiliki mutasi masuk & keluar di Februari, serta mutasi keluar di April
        $kertas = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => '001',
            'nama_barang'   => 'Kertas A4 80gr',
            'satuan'        => 'Rim',
            'tanggal_masuk' => '2026-01-10',
            'harga_satuan'  => 50000,
            'harga_total'   => 600000,
            'jumlah'        => 12,
        ]);
        PersediaanBatchService::recordInitialBatch($kertas);

        TransaksiMasukPersediaan::create([
            'tanggal_input' => '2026-02-12',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => '001',
            'nama_barang'   => 'Kertas A4 80gr',
            'jumlah_masuk'  => 5,
            'satuan'        => 'Rim',
            'harga_satuan'  => 50000,
            'total'         => 250000,
            'user_id'       => $admin->id,
        ]);

        TransaksiKeluarPersediaan::create([
            'persediaan_id' => $kertas->id,
            'tanggal_input' => '2026-02-18',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => '001',
            'nama_barang'   => 'Kertas A4 80gr',
            'jumlah_keluar' => 3,
            'harga'         => 50000,
            'total'         => 150000,
            'satuan'        => 'Rim',
            'user_id'       => $admin->id,
        ]);

        TransaksiKeluarPersediaan::create([
            'persediaan_id' => $kertas->id,
            'tanggal_input' => '2026-04-05',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => '001',
            'nama_barang'   => 'Kertas A4 80gr',
            'jumlah_keluar' => 2,
            'harga'         => 50000,
            'total'         => 100000,
            'satuan'        => 'Rim',
            'user_id'       => $admin->id,
        ]);

        // Item 2: Barang baru Maret (stok menipis: 4)
        $tinta = Persediaan::create([
            'kode_kategori' => 'CTR',
            'kategori'      => 'Perlengkapan Cetak',
            'kode_barang'   => '002',
            'nama_barang'   => 'Tinta Printer Hitam',
            'satuan'        => 'Botol',
            'tanggal_masuk' => '2026-03-05',
            'harga_satuan'  => 100000,
            'harga_total'   => 400000,
            'jumlah'        => 4,
        ]);

        TransaksiMasukPersediaan::create([
            'tanggal_input' => '2026-03-05',
            'kode_kategori' => 'CTR',
            'kategori'      => 'Perlengkapan Cetak',
            'kode_barang'   => '002',
            'nama_barang'   => 'Tinta Printer Hitam',
            'jumlah_masuk'  => 4,
            'satuan'        => 'Botol',
            'harga_satuan'  => 100000,
            'total'         => 400000,
            'user_id'       => $admin->id,
        ]);

        // Item 3: Barang Januari stok habis tanpa transaksi di Feb-Mar
        $spidol = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => '003',
            'nama_barang'   => 'Spidol Papan Tulis Lama',
            'satuan'        => 'Buah',
            'tanggal_masuk' => '2026-01-05',
            'harga_satuan'  => 10000,
            'harga_total'   => 0,
            'jumlah'        => 0,
        ]);

        // Item 4: Kategori BLN harus selalu dikecualikan
        Persediaan::create([
            'kode_kategori' => 'BLN',
            'kategori'      => 'Barang Lainnya',
            'kode_barang'   => '004',
            'nama_barang'   => 'Proyektor Pinjam BLN',
            'satuan'        => 'Unit',
            'tanggal_masuk' => '2026-02-10',
            'harga_satuan'  => 5000000,
            'harga_total'   => 15000000,
            'jumlah'        => 3,
        ]);

        return [
            'kertas' => $kertas,
            'tinta'  => $tinta,
            'spidol' => $spidol,
        ];
    }

    public function test_laporan_data_persediaan_hanya_bisa_diakses_role_berwenang_dan_tampil_di_sidebar(): void
    {
        $adminPersediaan = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);
        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);

        $respAdmin = $this->actingAs($adminPersediaan)->get(route('adminpersediaan.laporan-data-persediaan'));
        $respAdmin->assertOk();
        $respAdmin->assertSee('Laporan Data Persediaan');
        $respAdmin->assertSee(route('adminpersediaan.laporan-data-persediaan'), false);

        $this->actingAs($kasubag)->get(route('adminpersediaan.laporan-data-persediaan'))->assertOk();
        $this->actingAs($superadmin)->get(route('adminpersediaan.laporan-data-persediaan'))->assertOk();
        $this->actingAs($pegawai)->get(route('adminpersediaan.laporan-data-persediaan'))->assertForbidden();
    }

    public function test_laporan_data_persediaan_filter_rentang_bulan_dan_hitung_mutasi_periode(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $items = $this->seedInventoryDataset($admin);

        $response = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan', [
            'bulan_mulai'   => '2026-02',
            'bulan_selesai' => '2026-03',
        ]));

        $response->assertOk();
        $response->assertSee('Rekap Bulan Februari 2026');
        $response->assertSee('Rekap Bulan Maret 2026');
        $response->assertSee('TOTAL PERIODE (2 BULAN)');
        $response->assertSee('Kertas A4 80gr');
        $response->assertSee('Tinta Printer Hitam');
        $response->assertDontSee('Spidol Papan Tulis Lama');
        $response->assertDontSee('Proyektor Pinjam BLN');
        $response->assertSee('Periode: Februari 2026 s.d. Maret 2026');

        // Cut-off historis akhir Maret: Kertas=14 (sebelum keluar -2 di April) + Tinta=4 => 18 unit, nilai 1.100.000
        $response->assertViewHas('stats', function (array $stats) {
            return $stats['total_bulan'] === 2
                && $stats['total_jenis'] === 2
                && $stats['total_stok'] === 18
                && $stats['total_masuk_periode'] === 9
                && $stats['total_keluar_periode'] === 3
                && (int) $stats['total_nilai'] === 1100000
                && $stats['stok_menipis'] === 1
                && $stats['stok_habis'] === 0;
        });

        // Pastikan tiap bulan terisolasi penuh (Februari tidak kemasukan Tinta Maret maupun keluar April)
        $response->assertViewHas('monthlyRecaps', function (array $recaps) use ($items) {
            $feb = collect($recaps)->firstWhere('bulan', '2026-02');
            $mar = collect($recaps)->firstWhere('bulan', '2026-03');
            if (!$feb || !$mar) {
                return false;
            }

            $kertasFeb = $feb['items']->firstWhere('id', $items['kertas']->id);
            $tintaFeb = $feb['items']->firstWhere('id', $items['tinta']->id);
            $kertasMar = $mar['items']->firstWhere('id', $items['kertas']->id);
            $tintaMar = $mar['items']->firstWhere('id', $items['tinta']->id);

            return $kertasFeb !== null
                && $tintaFeb === null
                && (int) $kertasFeb->saldo_awal === 12
                && (int) $kertasFeb->masuk_periode === 5
                && (int) $kertasFeb->keluar_periode === 3
                && (int) $kertasFeb->stok_akhir === 14
                && (int) $kertasFeb->nilai_akhir === 700000
                && $kertasMar !== null
                && $tintaMar !== null
                && (int) $kertasMar->saldo_awal === 14
                && (int) $kertasMar->masuk_periode === 0
                && (int) $kertasMar->keluar_periode === 0
                && (int) $kertasMar->stok_akhir === 14
                && (int) $tintaMar->saldo_awal === 0
                && (int) $tintaMar->masuk_periode === 4
                && (int) $tintaMar->stok_akhir === 4;
        });

        // Rekap bulan April menunjukkan saldo_awal=14 dan keluar=2 -> stok_akhir=12
        $aprilResp = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan', [
            'bulan_mulai'   => '2026-04',
            'bulan_selesai' => '2026-04',
        ]));
        $aprilResp->assertOk();
        $aprilResp->assertViewHas('monthlyRecaps', function (array $recaps) use ($items) {
            $apr = collect($recaps)->firstWhere('bulan', '2026-04');
            $kertasApr = $apr ? $apr['items']->firstWhere('id', $items['kertas']->id) : null;
            return $kertasApr !== null
                && (int) $kertasApr->saldo_awal === 14
                && (int) $kertasApr->keluar_periode === 2
                && (int) $kertasApr->stok_akhir === 12
                && (int) $kertasApr->nilai_akhir === 600000;
        });
    }

    public function test_rentang_bulan_terbalik_batas_terbuka_dan_filter_tambahan(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $this->seedInventoryDataset($admin);

        // Rentang terbalik otomatis ditukar menjadi Februari 2026 s.d. Maret 2026
        $reversed = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan', [
            'bulan_mulai'   => '2026-03',
            'bulan_selesai' => '2026-02',
        ]));
        $reversed->assertOk();
        $reversed->assertSee('Periode: Februari 2026 s.d. Maret 2026');
        $reversed->assertSee('Kertas A4 80gr');
        $reversed->assertSee('Tinta Printer Hitam');
        $reversed->assertDontSee('Spidol Papan Tulis Lama');

        // Hanya bulan_mulai >= 2026-03 (terdapat rekap Maret dan April)
        $onlyStart = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan', [
            'bulan_mulai' => '2026-03',
        ]));
        $onlyStart->assertOk();
        $onlyStart->assertSee('Periode: Mulai Maret 2026');
        $onlyStart->assertSee('Rekap Bulan Maret 2026');
        $onlyStart->assertSee('Rekap Bulan April 2026');
        $onlyStart->assertDontSee('Rekap Bulan Januari 2026');
        $onlyStart->assertDontSee('Spidol Papan Tulis Lama');

        // Hanya bulan_selesai <= 2026-01
        $onlyEnd = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan', [
            'bulan_selesai' => '2026-01',
        ]));
        $onlyEnd->assertOk();
        $onlyEnd->assertSee('Periode: Sampai Januari 2026');
        $onlyEnd->assertSee('Kertas A4 80gr');
        $onlyEnd->assertSee('Spidol Papan Tulis Lama');
        $onlyEnd->assertDontSee('Tinta Printer Hitam');

        // Filter status stok menipis, habis, dan tersedia
        $menipis = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan', [
            'stok_status' => 'menipis',
        ]));
        $menipis->assertOk();
        $menipis->assertSee('Tinta Printer Hitam');
        $menipis->assertDontSee('Kertas A4 80gr');
        $menipis->assertDontSee('Spidol Papan Tulis Lama');

        $habis = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan', [
            'stok_status' => 'habis',
        ]));
        $habis->assertOk();
        $habis->assertSee('Spidol Papan Tulis Lama');
        $habis->assertDontSee('Tinta Printer Hitam');

        // Filter kategori + search
        $filtered = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan', [
            'kode_kategori' => 'CTR',
            'search'        => 'Tinta',
        ]));
        $filtered->assertOk();
        $filtered->assertSee('Tinta Printer Hitam');
        $filtered->assertDontSee('Kertas A4 80gr');
        $filtered->assertDontSee('Proyektor Pinjam BLN');
    }

    public function test_download_pdf_laporan_data_persediaan_mendukung_rentang_bulan(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $this->seedInventoryDataset($admin);

        $response = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan.pdf', [
            'bulan_mulai'   => '2026-02',
            'bulan_selesai' => '2026-03',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('Laporan_Data_Persediaan_2026-02_sd_2026-03.pdf', $disposition);

        $allPeriods = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan.pdf'));
        $allPeriods->assertOk();
        $allPeriods->assertHeader('content-type', 'application/pdf');
    }

    public function test_download_excel_alias_kategori_dan_tombol_unduh_di_halaman_persediaan(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $this->seedInventoryDataset($admin);

        // Tombol & modal pemilih rentang bulan Unduh PDF/Excel muncul di Data Persediaan serta meneruskan filter aktif
        $dataPage = $this->actingAs($admin)->get(route('adminpersediaan.data-persediaan', [
            'search'   => 'Tinta',
            'kategori' => 'CTR',
        ]));
        $dataPage->assertOk();
        $dataPage->assertSee(route('adminpersediaan.laporan-data-persediaan.pdf'), false);
        $dataPage->assertSee(route('adminpersediaan.laporan-data-persediaan.excel'), false);
        $dataPage->assertSee('id="downloadLaporanModal"', false);
        $dataPage->assertSee('name="bulan_mulai"', false);
        $dataPage->assertSee('name="bulan_selesai"', false);
        $dataPage->assertSee('name="search" value="Tinta"', false);
        $dataPage->assertSee('name="kode_kategori" value="CTR"', false);

        $reportPage = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan'));
        $reportPage->assertOk();
        $reportPage->assertDontSee('Harga Satuan');
        $reportPage->assertSee(route('adminpersediaan.laporan-data-persediaan.pdf'), false);
        $reportPage->assertSee(route('adminpersediaan.laporan-data-persediaan.excel'), false);

        // Parameter alias 'kategori' dari halaman Data Persediaan didukung
        $aliased = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan', [
            'kategori' => 'CTR',
        ]));
        $aliased->assertOk();
        $aliased->assertSee('Tinta Printer Hitam');
        $aliased->assertDontSee('Kertas A4 80gr');

        // Download Excel rentang multi-bulan -> worksheet terpisah per bulan + summary
        $excel = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan.excel', [
            'bulan_mulai'   => '2026-02',
            'bulan_selesai' => '2026-03',
        ]));
        $excel->assertOk();
        $disposition = (string) $excel->headers->get('content-disposition');
        $this->assertStringContainsString('Laporan_Data_Persediaan_2026-02_sd_2026-03.xlsx', $disposition);

        $spreadsheet = IOFactory::load($excel->baseResponse->getFile()->getPathname());
        $this->assertSame(['Rekap Per Bulan', 'Februari 2026', 'Maret 2026'], $spreadsheet->getSheetNames());
        $summarySheet = $spreadsheet->getSheetByName('Rekap Per Bulan');
        $summaryRows = $summarySheet->toArray(null, true, false);
        $summaryLastRowIdx = count($summaryRows);
        $summaryLastRow = end($summaryRows);
        $this->assertSame('TOTAL PERIODE (2 BULAN)', $summaryLastRow[1]);
        $this->assertSame(18, (int) $summaryLastRow[7]);
        $this->assertSame(1100000, (int) $summaryLastRow[10]);
        $this->assertSame('"Rp "#,##0', $summarySheet->getCell('K2')->getStyle()->getNumberFormat()->getFormatCode());
        $this->assertStringStartsWith('Rp ', $summarySheet->getCell('K2')->getFormattedValue());
        $this->assertStringStartsWith('Rp ', $summarySheet->getCell('K' . $summaryLastRowIdx)->getFormattedValue());

        $febSheet = $spreadsheet->getSheetByName('Februari 2026');
        $febSheetRows = $febSheet->toArray(null, true, false);
        $febLastRowIdx = count($febSheetRows);
        $febSerialized = json_encode($febSheetRows);
        $this->assertNotContains('Harga Satuan', $febSheetRows[0]);
        $this->assertStringContainsString('Kertas A4 80gr', $febSerialized);
        $this->assertStringNotContainsString('Tinta Printer Hitam', $febSerialized);
        $febLastRow = end($febSheetRows);
        $this->assertSame('TOTAL FEBRUARI 2026', $febLastRow[2]);
        $this->assertSame(14, (int) $febLastRow[8]);
        $this->assertSame(700000, (int) $febLastRow[10]);
        $this->assertSame('"Rp "#,##0', $febSheet->getCell('K2')->getStyle()->getNumberFormat()->getFormatCode());
        $this->assertSame('"Rp "#,##0', $febSheet->getCell('K' . $febLastRowIdx)->getStyle()->getNumberFormat()->getFormatCode());
        $this->assertStringStartsWith('Rp ', $febSheet->getCell('K2')->getFormattedValue());
        $this->assertStringStartsWith('Rp ', $febSheet->getCell('K' . $febLastRowIdx)->getFormattedValue());
        $this->assertSame('Februari 2026', $febSheet->getCell('L2')->getValue());

        // Verifikasi ringkasan & baris total pada halaman Data Persediaan (tanpa dan dengan filter kategori)
        $masterAll = $this->actingAs($admin)->get(route('adminpersediaan.data-persediaan'));
        $masterAll->assertOk();
        $masterAll->assertDontSee('<th>Harga Satuan</th>', false);
        $masterAll->assertSee('Rp 600.000');
        $masterAll->assertSee('TOTAL KESELURUHAN (3 Barang)');
        $masterAll->assertSee('Rp 1.000.000');
        $masterAll->assertViewHas('totals', function (array $totals) {
            return $totals['total_jenis'] === 3
                && $totals['total_jumlah'] === 16
                && (int) $totals['total_nilai'] === 1000000;
        });

        $masterFiltered = $this->actingAs($admin)->get(route('adminpersediaan.data-persediaan', [
            'kategori' => 'CTR',
        ]));
        $masterFiltered->assertOk();
        $masterFiltered->assertSee('TOTAL KESELURUHAN (1 Barang)');
        $masterFiltered->assertViewHas('totals', function (array $totals) {
            return $totals['total_jenis'] === 1
                && $totals['total_jumlah'] === 4
                && (int) $totals['total_nilai'] === 400000;
        });

        // Download Excel single-bulan -> hanya 1 worksheet bulan terkait
        $singleExcel = $this->actingAs($admin)->get(route('adminpersediaan.laporan-data-persediaan.excel', [
            'bulan_mulai'   => '2026-02',
            'bulan_selesai' => '2026-02',
        ]));
        $singleExcel->assertOk();
        $singleSpreadsheet = IOFactory::load($singleExcel->baseResponse->getFile()->getPathname());
        $this->assertSame(['Februari 2026'], $singleSpreadsheet->getSheetNames());
    }
}
