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
}
