<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AssetTetap;
use App\Models\TransaksiMasukAssetTetap;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanTransaksiMasukAsetTetapTest extends TestCase
{
    use RefreshDatabase;

    private function seedDataset(): array
    {
        $aset1 = AssetTetap::create([
            'tanggal_input' => '2026-10-05',
            'kode_barang' => '3050101001',
            'nup' => '101',
            'nama_barang' => 'Laptop Dell Latitude 5440',
            'merek' => 'Dell',
            'kategori' => 'Peralatan Elektronik',
            'tanggal_perolehan' => '2026-01-15',
            'nilai_perolehan' => 15000000,
            'kondisi' => 'baik',
            'lokasi' => 'Ruang TU',
            'jumlah' => 2,
            'status' => 'Tersedia',
        ]);

        $tx1 = TransaksiMasukAssetTetap::create([
            'aset_tetap_id' => $aset1->id,
            'tanggal_input' => '2026-10-05',
            'kode_barang' => '3050101001',
            'nup' => '101',
            'nama_barang' => 'Laptop Dell Latitude 5440',
            'merek' => 'Dell',
            'kategori' => 'Peralatan Elektronik',
            'tanggal_perolehan' => '2026-01-15',
            'nilai_perolehan' => 15000000,
            'kondisi' => 'baik',
            'lokasi' => 'Ruang TU',
            'jumlah' => 2,
        ]);

        $aset2 = AssetTetap::create([
            'tanggal_input' => '2026-11-12',
            'kode_barang' => '3050201002',
            'nup' => '102',
            'nama_barang' => 'Meja Rapat Kayu Jati',
            'merek' => 'Olympic',
            'kategori' => 'Mebelair',
            'tanggal_perolehan' => '2026-03-20',
            'nilai_perolehan' => 4500000,
            'kondisi' => 'rusak ringan',
            'lokasi' => 'Aula Utama',
            'jumlah' => 3,
            'status' => 'Tersedia',
        ]);

        $tx2 = TransaksiMasukAssetTetap::create([
            'aset_tetap_id' => $aset2->id,
            'tanggal_input' => '2026-11-12',
            'kode_barang' => '3050201002',
            'nup' => '102',
            'nama_barang' => 'Meja Rapat Kayu Jati',
            'merek' => 'Olympic',
            'kategori' => 'Mebelair',
            'tanggal_perolehan' => '2026-03-20',
            'nilai_perolehan' => 4500000,
            'kondisi' => 'rusak_ringan',
            'lokasi' => 'Aula Utama',
            'jumlah' => 3,
        ]);

        $aset3 = AssetTetap::create([
            'tanggal_input' => '2026-12-02',
            'kode_barang' => '3050101003',
            'nup' => '103',
            'nama_barang' => 'Printer Epson L3210',
            'merek' => 'Epson',
            'kategori' => 'Peralatan Elektronik',
            'tanggal_perolehan' => '2026-02-10',
            'nilai_perolehan' => 3200000,
            'kondisi' => 'baik',
            'lokasi' => 'Ruang Keuangan',
            'jumlah' => 1,
            'status' => 'Tersedia',
        ]);

        $tx3 = TransaksiMasukAssetTetap::create([
            'aset_tetap_id' => $aset3->id,
            'tanggal_input' => '2026-12-02',
            'kode_barang' => '3050101003',
            'nup' => '103',
            'nama_barang' => 'Printer Epson L3210',
            'merek' => 'Epson',
            'kategori' => 'Peralatan Elektronik',
            'tanggal_perolehan' => '2026-02-10',
            'nilai_perolehan' => 3200000,
            'kondisi' => 'baik',
            'lokasi' => 'Ruang Keuangan',
            'jumlah' => 1,
        ]);

        return compact('tx1', 'tx2', 'tx3');
    }

    public function test_role_access_and_real_data_rendered_with_sidebar_menu(): void
    {
        $this->seedDataset();

        foreach (['adminasettetap', 'kasubag', 'superadmin'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);

            $this->actingAs($user)
                ->get(route('adminasettetap.laporan-transaksi-masuk'))
                ->assertOk()
                ->assertSee('Laporan Transaksi Masuk Aset Tetap')
                ->assertSee('Laptop Dell Latitude 5440')
                ->assertSee('Meja Rapat Kayu Jati')
                ->assertSee('Printer Epson L3210')
                ->assertSee(route('adminasettetap.laporan-transaksi-masuk'), false)
                ->assertDontSee('TM-001');
        }

        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $this->actingAs($pegawai)
            ->get(route('adminasettetap.laporan-transaksi-masuk'))
            ->assertForbidden();
    }

    public function test_filters_by_search_kategori_kondisi_and_date_basis_work_accurately(): void
    {
        $this->seedDataset();
        $admin = User::factory()->create(['role' => 'adminasettetap', 'is_active' => true]);

        // Search + kondisi
        $this->actingAs($admin)
            ->get(route('adminasettetap.laporan-transaksi-masuk', [
                'search' => 'Epson',
                'kondisi' => 'baik',
            ]))
            ->assertOk()
            ->assertSee('Printer Epson L3210')
            ->assertDontSee('Laptop Dell Latitude 5440')
            ->assertDontSee('Meja Rapat Kayu Jati')
            ->assertSee('Rp 3.200.000');

        // Kategori filter
        $this->actingAs($admin)
            ->get(route('adminasettetap.laporan-transaksi-masuk', [
                'kategori' => 'Mebelair',
            ]))
            ->assertOk()
            ->assertSee('Meja Rapat Kayu Jati')
            ->assertDontSee('Laptop Dell Latitude 5440')
            ->assertSee('Rp 4.500.000');

        // Date range based on tanggal_input
        $this->actingAs($admin)
            ->get(route('adminasettetap.laporan-transaksi-masuk', [
                'dasar_tanggal' => 'tanggal_input',
                'tanggal_mulai' => '2026-11-01',
                'tanggal_selesai' => '2026-11-30',
            ]))
            ->assertOk()
            ->assertSee('Meja Rapat Kayu Jati')
            ->assertDontSee('Laptop Dell Latitude 5440')
            ->assertDontSee('Printer Epson L3210');

        // Date range based on tanggal_perolehan
        $this->actingAs($admin)
            ->get(route('adminasettetap.laporan-transaksi-masuk', [
                'dasar_tanggal' => 'tanggal_perolehan',
                'tanggal_mulai' => '2026-01-01',
                'tanggal_selesai' => '2026-01-31',
            ]))
            ->assertOk()
            ->assertSee('Laptop Dell Latitude 5440')
            ->assertDontSee('Meja Rapat Kayu Jati')
            ->assertDontSee('Printer Epson L3210');
    }

    public function test_download_pdf_and_excel_respect_filters_and_log_activity(): void
    {
        $this->seedDataset();
        $admin = User::factory()->create(['role' => 'adminasettetap', 'is_active' => true]);

        // PDF download
        $pdfResponse = $this->actingAs($admin)
            ->get(route('adminasettetap.transaksi-masuk.download', [
                'format' => 'pdf',
                'kategori' => 'Peralatan Elektronik',
                'dasar_tanggal' => 'tanggal_input',
                'tanggal_mulai' => '2026-10-01',
                'tanggal_selesai' => '2026-10-31',
            ]));

        $pdfResponse->assertOk();
        $this->assertStringContainsString(
            'application/pdf',
            strtolower((string) $pdfResponse->headers->get('Content-Type'))
        );

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'exported',
            'module' => 'aset_tetap',
            'user_id' => $admin->id,
        ]);

        // Excel download
        $excelResponse = $this->actingAs($admin)
            ->get(route('adminasettetap.transaksi-masuk.download', [
                'format' => 'excel',
                'kategori' => 'Peralatan Elektronik',
            ]));

        $excelResponse->assertOk();
        $filePath = $excelResponse->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        // Header + 2 electronic items (Printer 2026-12-02, Laptop 2026-10-05) + TOTAL KESELURUHAN = 4 rows
        $this->assertSame('No', $rows[0][0]);
        $this->assertSame('Merek', $rows[0][6]);
        $this->assertSame('Nilai Perolehan', $rows[0][11]);
        $this->assertCount(4, $rows);

        $this->assertSame('Printer Epson L3210', $rows[1][5]);
        $this->assertSame('Epson', $rows[1][6]);
        $this->assertSame('Laptop Dell Latitude 5440', $rows[2][5]);
        $this->assertSame('Dell', $rows[2][6]);

        $this->assertStringContainsString('TOTAL KESELURUHAN (2 Transaksi)', (string) $rows[3][0]);
        $this->assertSame(3, (int) $rows[3][10]); // 1 + 2 unit
        $this->assertSame(18200000, (int) $sheet->getCell('L4')->getValue());

        $this->assertSame(2, ActivityLog::where('action', 'exported')->where('module', 'aset_tetap')->count());
    }
}
