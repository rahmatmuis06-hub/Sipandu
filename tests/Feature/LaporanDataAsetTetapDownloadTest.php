<?php

namespace Tests\Feature;

use App\Models\AssetTetap;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanDataAsetTetapDownloadTest extends TestCase
{
    use RefreshDatabase;

    private function seedAsetTetapDataset(): array
    {
        $laptopJan = AssetTetap::create([
            'tanggal_input'     => '2026-01-10',
            'kode_barang'       => '3050101001',
            'nup'               => '1',
            'nama_barang'       => 'Laptop Dell Januari',
            'merek'             => 'Dell Latitude',
            'kategori'          => 'Peralatan Elektronik',
            'tanggal_perolehan' => '2026-01-12',
            'nilai_perolehan'   => 15000000,
            'kondisi'           => 'baik',
            'lokasi'            => 'Ruang TU',
            'jumlah'            => 2,
            'status'            => 'Tersedia',
        ]);

        $printerFeb = AssetTetap::create([
            'tanggal_input'     => '2026-02-05',
            'kode_barang'       => '3050101002',
            'nup'               => '2',
            'nama_barang'       => 'Printer Epson Februari',
            'merek'             => 'Epson EcoTank',
            'kategori'          => 'Peralatan Elektronik',
            'tanggal_perolehan' => '2026-02-14',
            'nilai_perolehan'   => 4500000,
            'kondisi'           => 'rusak ringan',
            'lokasi'            => 'Ruang Rapat',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);

        $mobilMar = AssetTetap::create([
            'tanggal_input'     => '2026-03-08',
            'kode_barang'       => '3020101001',
            'nup'               => '1',
            'nama_barang'       => 'Kendaraan Operasional Maret',
            'merek'             => 'Toyota Innova',
            'kategori'          => 'Kendaraan Dinas',
            'tanggal_perolehan' => '2026-03-20',
            'nilai_perolehan'   => 320000000,
            'kondisi'           => 'baik',
            'lokasi'            => 'Garasi BPMP',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);

        $proyektorApr = AssetTetap::create([
            'tanggal_input'     => '2026-04-02',
            'kode_barang'       => '3050101009',
            'nup'               => '4',
            'nama_barang'       => 'Proyektor Aula April',
            'merek'             => 'BenQ',
            'kategori'          => 'Peralatan Elektronik',
            'tanggal_perolehan' => '2026-04-11',
            'nilai_perolehan'   => 8000000,
            'kondisi'           => 'rusak berat',
            'lokasi'            => 'Aula Utama',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);

        return compact('laptopJan', 'printerFeb', 'mobilMar', 'proyektorApr');
    }

    public function test_halaman_laporan_aset_tetap_hanya_diakses_role_berwenang_dan_tampil_tombol_unduh(): void
    {
        $adminAset = User::factory()->create(['role' => 'adminasettetap', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);
        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $adminPersediaan = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);

        $this->seedAsetTetapDataset();

        $report = $this->actingAs($adminAset)->get(route('adminasettetap.laporan-data-aset-tetap'));
        $report->assertOk();
        $report->assertSee('Laporan Data Aset Tetap');
        $report->assertSee(route('adminasettetap.laporan-data-aset-tetap'), false);
        $report->assertSee(route('adminasettetap.laporan-data-aset-tetap.pdf'), false);
        $report->assertSee(route('adminasettetap.laporan-data-aset-tetap.excel'), false);

        $dataPage = $this->actingAs($adminAset)->get(route('adminasettetap.data-aset-tetap', [
            'search'  => 'Dell',
            'kondisi' => 'Baik',
        ]));
        $dataPage->assertOk();
        $dataPage->assertSee(route('adminasettetap.laporan-data-aset-tetap.pdf'), false);
        $dataPage->assertSee(route('adminasettetap.laporan-data-aset-tetap.excel'), false);
        $dataPage->assertSee('id="modal-download-laporan"', false);
        $dataPage->assertSee('name="bulan_mulai"', false);
        $dataPage->assertSee('name="bulan_selesai"', false);
        $dataPage->assertSee('name="search" value="Dell"', false);
        $dataPage->assertSee('name="kondisi" value="Baik"', false);

        $analyticPage = $this->actingAs($adminAset)->get(route('adminasettetap.laporan'));
        $analyticPage->assertOk();
        $analyticPage->assertSee(route('adminasettetap.laporan-data-aset-tetap.pdf'), false);
        $analyticPage->assertSee(route('adminasettetap.laporan-data-aset-tetap.excel'), false);

        $this->actingAs($kasubag)->get(route('adminasettetap.laporan-data-aset-tetap'))->assertOk();
        $this->actingAs($superadmin)->get(route('adminasettetap.laporan-data-aset-tetap'))->assertOk();
        $this->actingAs($pegawai)->get(route('adminasettetap.laporan-data-aset-tetap'))->assertForbidden();
        $this->actingAs($adminPersediaan)->get(route('adminasettetap.laporan-data-aset-tetap'))->assertForbidden();
    }

    public function test_filter_rentang_bulan_tanggal_kategori_kondisi_search_dan_statistik(): void
    {
        $adminAset = User::factory()->create(['role' => 'adminasettetap', 'is_active' => true]);
        $this->seedAsetTetapDataset();

        // Filter rentang bulan Februari s.d. Maret 2026
        $monthRange = $this->actingAs($adminAset)->get(route('adminasettetap.laporan-data-aset-tetap', [
            'bulan_mulai'   => '2026-02',
            'bulan_selesai' => '2026-03',
        ]));
        $monthRange->assertOk();
        $monthRange->assertSee('Periode: Februari 2026 s.d. Maret 2026');
        $monthRange->assertSee('Rekap Bulan Februari 2026');
        $monthRange->assertSee('Rekap Bulan Maret 2026');
        $monthRange->assertSee('Printer Epson Februari');
        $monthRange->assertSee('Kendaraan Operasional Maret');
        $monthRange->assertDontSee('Laptop Dell Januari');
        $monthRange->assertDontSee('Proyektor Aula April');
        $monthRange->assertViewHas('stats', function (array $stats) {
            return $stats['total_bulan'] === 2
                && $stats['total_aset'] === 2
                && $stats['total_unit'] === 2
                && (int) $stats['total_nilai'] === 324500000
                && $stats['baik'] === 1
                && $stats['rusak_ringan'] === 1
                && $stats['rusak_berat'] === 0;
        });

        // Pastikan aset bulan Februari dan Maret tidak saling tercampur dalam monthlyRecaps
        $monthRange->assertViewHas('monthlyRecaps', function (array $recaps) {
            $feb = collect($recaps)->firstWhere('bulan', '2026-02');
            $mar = collect($recaps)->firstWhere('bulan', '2026-03');
            return $feb && $mar
                && $feb['total_aset'] === 1
                && $feb['items']->pluck('nama_barang')->all() === ['Printer Epson Februari']
                && $mar['total_aset'] === 1
                && $mar['items']->pluck('nama_barang')->all() === ['Kendaraan Operasional Maret'];
        });

        // Rentang terbalik otomatis ditukar
        $reversed = $this->actingAs($adminAset)->get(route('adminasettetap.laporan-data-aset-tetap', [
            'bulan_mulai'   => '2026-03',
            'bulan_selesai' => '2026-02',
        ]));
        $reversed->assertOk();
        $reversed->assertSee('Periode: Februari 2026 s.d. Maret 2026');
        $reversed->assertSee('Printer Epson Februari');
        $reversed->assertSee('Kendaraan Operasional Maret');

        // Batas terbuka (mulai April)
        $openStart = $this->actingAs($adminAset)->get(route('adminasettetap.laporan-data-aset-tetap', [
            'bulan_mulai' => '2026-04',
        ]));
        $openStart->assertOk();
        $openStart->assertSee('Periode: Mulai April 2026');
        $openStart->assertSee('Proyektor Aula April');
        $openStart->assertDontSee('Kendaraan Operasional Maret');

        // Fallback start_date & end_date (dari Ringkasan & Analitik)
        $dateFallback = $this->actingAs($adminAset)->get(route('adminasettetap.laporan-data-aset-tetap', [
            'start_date' => '2026-01-01',
            'end_date'   => '2026-01-31',
        ]));
        $dateFallback->assertOk();
        $dateFallback->assertSee('Periode: 01/01/2026 s.d. 31/01/2026');
        $dateFallback->assertSee('Laptop Dell Januari');
        $dateFallback->assertDontSee('Printer Epson Februari');

        // Filter kategori + kondisi + search
        $filtered = $this->actingAs($adminAset)->get(route('adminasettetap.laporan-data-aset-tetap', [
            'kategori' => 'Peralatan Elektronik',
            'kondisi'  => 'Rusak Berat',
            'search'   => 'Aula',
        ]));
        $filtered->assertOk();
        $filtered->assertSee('Proyektor Aula April');
        $filtered->assertDontSee('Laptop Dell Januari');
        $filtered->assertDontSee('Printer Epson Februari');
    }

    public function test_download_pdf_dan_excel_laporan_data_aset_tetap(): void
    {
        $adminAset = User::factory()->create(['role' => 'adminasettetap', 'is_active' => true]);
        $this->seedAsetTetapDataset();

        $pdfResponse = $this->actingAs($adminAset)->get(route('adminasettetap.laporan-data-aset-tetap.pdf', [
            'bulan_mulai'   => '2026-02',
            'bulan_selesai' => '2026-03',
        ]));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $pdfDisposition = (string) $pdfResponse->headers->get('content-disposition');
        $this->assertStringContainsString('Laporan_Data_Aset_Tetap_2026-02_sd_2026-03.pdf', $pdfDisposition);

        $excelResponse = $this->actingAs($adminAset)->get(route('adminasettetap.laporan-data-aset-tetap.excel', [
            'bulan_mulai'   => '2026-02',
            'bulan_selesai' => '2026-03',
        ]));
        $excelResponse->assertOk();
        $excelDisposition = (string) $excelResponse->headers->get('content-disposition');
        $this->assertStringContainsString('Laporan_Data_Aset_Tetap_2026-02_sd_2026-03.xlsx', $excelDisposition);

        $spreadsheet = IOFactory::load($excelResponse->baseResponse->getFile()->getPathname());
        $this->assertSame(['Rekap Per Bulan', 'Februari 2026', 'Maret 2026'], $spreadsheet->getSheetNames());
        $summarySheet = $spreadsheet->getSheetByName('Rekap Per Bulan');
        $this->assertSame('"Rp "#,##0', $summarySheet->getCell('K2')->getStyle()->getNumberFormat()->getFormatCode());
        $this->assertStringStartsWith('Rp ', $summarySheet->getCell('K2')->getFormattedValue());

        $febSheet = $spreadsheet->getSheetByName('Februari 2026');
        $febJson = json_encode($febSheet->toArray());
        $this->assertStringContainsString('Printer Epson Februari', $febJson);
        $this->assertStringNotContainsString('Kendaraan Operasional Maret', $febJson);
        $this->assertSame('"Rp "#,##0', $febSheet->getCell('L2')->getStyle()->getNumberFormat()->getFormatCode());
        $this->assertStringStartsWith('Rp ', $febSheet->getCell('L2')->getFormattedValue());

        $singleExcel = $this->actingAs($adminAset)->get(route('adminasettetap.laporan-data-aset-tetap.excel', [
            'bulan_mulai'   => '2026-02',
            'bulan_selesai' => '2026-02',
        ]));
        $singleExcel->assertOk();
        $singleSpreadsheet = IOFactory::load($singleExcel->baseResponse->getFile()->getPathname());
        $this->assertSame(['Februari 2026'], $singleSpreadsheet->getSheetNames());
    }

    public function test_menu_data_bmn_keseluruhan_ekspor_semua_tahun_tanpa_rekap_periode(): void
    {
        $adminAset = User::factory()->create(['role' => 'adminasettetap', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);
        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $adminPersediaan = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);

        AssetTetap::create([
            'tanggal_input'     => '2026-01-10',
            'kode_barang'       => '3050101001',
            'nup'               => '1',
            'nama_barang'       => 'Lemari Arsip 2015',
            'merek'             => 'Brother',
            'kategori'          => 'Peralatan Kantor',
            'tanggal_perolehan' => '2015-05-10',
            'nilai_perolehan'   => 2500000,
            'kondisi'           => 'baik',
            'lokasi'            => 'Gudang Arsip',
            'jumlah'            => 2,
            'status'            => 'Tersedia',
        ]);

        AssetTetap::create([
            'tanggal_input'     => '2026-01-11',
            'kode_barang'       => '3020101001',
            'nup'               => '1',
            'nama_barang'       => 'Mobil Dinas 2020',
            'merek'             => 'Toyota Hilux',
            'kategori'          => 'Kendaraan Dinas',
            'tanggal_perolehan' => '2020-08-15',
            'nilai_perolehan'   => 310000000,
            'kondisi'           => 'rusak berat',
            'lokasi'            => 'Garasi BPMP',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);

        AssetTetap::create([
            'tanggal_input'     => '2026-01-12',
            'kode_barang'       => '3050101002',
            'nup'               => '3',
            'nama_barang'       => 'Laptop Staff 2026',
            'merek'             => 'Asus',
            'kategori'          => 'Peralatan Elektronik',
            'tanggal_perolehan' => '2026-01-12',
            'nilai_perolehan'   => 12000000,
            'kondisi'           => 'baik',
            'lokasi'            => 'Ruang Kerja',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);

        // Kontrol akses per role
        $web = $this->actingAs($adminAset)->get(route('adminasettetap.data-bmn-keseluruhan'));
        $web->assertOk();
        $web->assertSee('Unduh Data BMN Keseluruhan');
        $web->assertSee(route('adminasettetap.data-bmn-keseluruhan.print'), false);
        $web->assertSee(route('adminasettetap.data-bmn-keseluruhan.excel'), false);
        $web->assertDontSee('Unduh PDF Keseluruhan');
        $web->assertDontSee('Ringkasan Rekap Per Bulan');
        $web->assertSee('Lemari Arsip 2015');
        $web->assertSee('Mobil Dinas 2020');
        $web->assertSee('Laptop Staff 2026');
        $web->assertSee('3 Item');
        $web->assertSee('4 total unit');
        $web->assertSee('Rp 324.500.000');

        $dataPageLinks = $this->actingAs($adminAset)->get(route('adminasettetap.data-aset-tetap'));
        $dataPageLinks->assertOk();
        $dataPageLinks->assertSee(route('adminasettetap.data-bmn-keseluruhan.print'), false);
        $dataPageLinks->assertSee(route('adminasettetap.data-bmn-keseluruhan.excel'), false);

        $this->actingAs($kasubag)->get(route('adminasettetap.data-bmn-keseluruhan'))->assertOk();
        $this->actingAs($superadmin)->get(route('adminasettetap.data-bmn-keseluruhan'))->assertOk();
        $this->actingAs($pegawai)->get(route('adminasettetap.data-bmn-keseluruhan'))->assertForbidden();
        $this->actingAs($adminPersediaan)->get(route('adminasettetap.data-bmn-keseluruhan'))->assertForbidden();

        // Excel 1-sheet keseluruhan berisi seluruh tahun (2015, 2020, 2026) + baris total
        $excelRes = $this->actingAs($adminAset)->get(route('adminasettetap.data-bmn-keseluruhan.excel'));
        $excelRes->assertOk();
        $excelDisp = (string) $excelRes->headers->get('content-disposition');
        $this->assertStringContainsString('Data_BMN_Keseluruhan_', $excelDisp);

        $spreadsheet = IOFactory::load($excelRes->baseResponse->getFile()->getPathname());
        $this->assertSame(['Data BMN Keseluruhan'], $spreadsheet->getSheetNames());
        $sheet = $spreadsheet->getSheetByName('Data BMN Keseluruhan');
        $sheetRows = $sheet->toArray();
        $serialized = json_encode($sheetRows);
        $this->assertStringContainsString('Lemari Arsip 2015', $serialized);
        $this->assertStringContainsString('Mobil Dinas 2020', $serialized);
        $this->assertStringContainsString('Laptop Staff 2026', $serialized);
        $this->assertStringContainsString('TOTAL KESELURUHAN (3 Item)', $serialized);
        $this->assertSame('"Rp "#,##0', $sheet->getCell('M2')->getStyle()->getNumberFormat()->getFormatCode());
        $this->assertStringStartsWith('Rp ', $sheet->getCell('M2')->getFormattedValue());

        // Route unduh PDF server dihapus agar tidak membebani server; mode Cetak/Print tersedia
        $this->actingAs($adminAset)->get('/adminasettetap/data-bmn-keseluruhan/pdf')->assertNotFound();

        $printRes = $this->actingAs($adminAset)->get(route('adminasettetap.data-bmn-keseluruhan.print'));
        $printRes->assertOk();
        $printRes->assertSee('Mode Cetak / Simpan PDF Lengkap');
        $printRes->assertSee('Lemari Arsip 2015');
        $printRes->assertSee('Mobil Dinas 2020');
        $printRes->assertSee('Laptop Staff 2026');

        // Filter atribut (jenis, kondisi, search)
        $filteredWeb = $this->actingAs($adminAset)->get(route('adminasettetap.data-bmn-keseluruhan', [
            'jenis'   => 'kendaraan',
            'kondisi' => 'Rusak Berat',
            'search'  => 'Hilux',
        ]));
        $filteredWeb->assertOk();
        $filteredWeb->assertSee('Mobil Dinas 2020');
        $filteredWeb->assertDontSee('Lemari Arsip 2015');
        $filteredWeb->assertDontSee('Laptop Staff 2026');

        $filteredExcel = $this->actingAs($adminAset)->get(route('adminasettetap.data-bmn-keseluruhan.excel', [
            'jenis'   => 'kendaraan',
            'kondisi' => 'Rusak Berat',
            'search'  => 'Hilux',
        ]));
        $filteredExcel->assertOk();
        $filteredSheet = IOFactory::load($filteredExcel->baseResponse->getFile()->getPathname())->getSheet(0);
        $filteredJson = json_encode($filteredSheet->toArray());
        $this->assertStringContainsString('Mobil Dinas 2020', $filteredJson);
        $this->assertStringNotContainsString('Lemari Arsip 2015', $filteredJson);
    }
}
