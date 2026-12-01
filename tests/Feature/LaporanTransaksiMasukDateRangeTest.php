<?php

namespace Tests\Feature;

use App\Models\TransaksiMasukPersediaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTransaksiMasukDateRangeTest extends TestCase
{
    use RefreshDatabase;

    private function seedSampleData(User $admin): void
    {
        TransaksiMasukPersediaan::create([
            'tanggal_input' => '2026-11-01',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => '001',
            'nama_barang'   => 'Pulpen Awal Bulan',
            'jumlah_masuk'  => 10,
            'satuan'        => 'Buah',
            'harga_satuan'  => 5000,
            'total'         => 50000,
            'user_id'       => $admin->id,
        ]);

        TransaksiMasukPersediaan::create([
            'tanggal_input' => '2026-11-10',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => '002',
            'nama_barang'   => 'Kertas Tengah Bulan',
            'jumlah_masuk'  => 5,
            'satuan'        => 'Rim',
            'harga_satuan'  => 60000,
            'total'         => 300000,
            'user_id'       => $admin->id,
        ]);

        TransaksiMasukPersediaan::create([
            'tanggal_input' => '2026-11-15',
            'kode_kategori' => 'BRT',
            'kategori'      => 'Bahan Rumah Tangga',
            'kode_barang'   => '003',
            'nama_barang'   => 'Tisu Pertengahan',
            'jumlah_masuk'  => 8,
            'satuan'        => 'Pak',
            'harga_satuan'  => 15000,
            'total'         => 120000,
            'user_id'       => $admin->id,
        ]);

        TransaksiMasukPersediaan::create([
            'tanggal_input' => '2026-11-28',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => '004',
            'nama_barang'   => 'Spidol Akhir Bulan',
            'jumlah_masuk'  => 4,
            'satuan'        => 'Buah',
            'harga_satuan'  => 10000,
            'total'         => 40000,
            'user_id'       => $admin->id,
        ]);
    }

    public function test_laporan_transaksi_masuk_filters_by_inclusive_date_range_and_updates_stats(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $this->seedSampleData($admin);

        $response = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-masuk', [
            'tanggal_mulai'   => '2026-11-05',
            'tanggal_selesai' => '2026-11-15',
        ]));

        $response->assertOk();
        $response->assertSee('Kertas Tengah Bulan');
        $response->assertSee('Tisu Pertengahan');
        $response->assertDontSee('Pulpen Awal Bulan');
        $response->assertDontSee('Spidol Akhir Bulan');
        $response->assertSee('Periode: 05/11/2026 s/d 15/11/2026');
        $response->assertViewHas('stats', function (array $stats) {
            return $stats['total_transaksi'] === 2
                && $stats['total_item'] === 13
                && (int) $stats['total_nilai'] === 420000;
        });
    }

    public function test_reversed_date_range_and_open_ended_and_legacy_single_date_work_properly(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $this->seedSampleData($admin);

        // Reversed range: tanggal_mulai > tanggal_selesai automatically normalized
        $reversed = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-masuk', [
            'tanggal_mulai'   => '2026-11-15',
            'tanggal_selesai' => '2026-11-05',
        ]));
        $reversed->assertOk();
        $reversed->assertSee('Kertas Tengah Bulan');
        $reversed->assertSee('Tisu Pertengahan');
        $reversed->assertDontSee('Pulpen Awal Bulan');

        // Only tanggal_mulai
        $onlyStart = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-masuk', [
            'tanggal_mulai' => '2026-11-15',
        ]));
        $onlyStart->assertOk();
        $onlyStart->assertSee('Tisu Pertengahan');
        $onlyStart->assertSee('Spidol Akhir Bulan');
        $onlyStart->assertDontSee('Kertas Tengah Bulan');

        // Only tanggal_selesai + kategori
        $onlyEnd = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-masuk', [
            'tanggal_selesai' => '2026-11-15',
            'kode_kategori'   => 'ATK',
        ]));
        $onlyEnd->assertOk();
        $onlyEnd->assertSee('Pulpen Awal Bulan');
        $onlyEnd->assertSee('Kertas Tengah Bulan');
        $onlyEnd->assertDontSee('Tisu Pertengahan');

        // Legacy tanggal_input compatibility
        $legacy = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-masuk', [
            'tanggal_input' => '2026-11-01',
        ]));
        $legacy->assertOk();
        $legacy->assertSee('Pulpen Awal Bulan');
        $legacy->assertDontSee('Kertas Tengah Bulan');
    }

    public function test_download_laporan_transaksi_masuk_pdf_supports_date_range(): void
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $this->seedSampleData($admin);

        $response = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-masuk.pdf', [
            'tanggal_mulai'   => '2026-11-05',
            'tanggal_selesai' => '2026-11-15',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('Laporan_Transaksi_Masuk_05-11-2026_sd_15-11-2026.pdf', $disposition);
    }
}
