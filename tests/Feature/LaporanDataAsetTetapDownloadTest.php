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
}
