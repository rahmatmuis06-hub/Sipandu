<?php

namespace Tests\Feature;

use App\Models\AssetTetap;
use App\Models\DetailKendaraan;
use App\Models\DetailPeminjamanBarang;
use App\Models\PeminjamanBarang;
use App\Models\PeminjamanKendaraan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KendaraanPeminjamanSeparationTest extends TestCase
{
    use RefreshDatabase;

    private function seedMixedAssets(): array
    {
        $proyektor = AssetTetap::create([
            'tanggal_input'     => now()->toDateString(),
            'kode_barang'       => 'TIK-001',
            'nup'               => '1',
            'nama_barang'       => 'Proyektor Epson EB-X500',
            'merek'             => 'Epson',
            'kategori'          => 'MESIN PERALATAN KHUSUS TIK',
            'tanggal_perolehan' => '2024-01-10',
            'nilai_perolehan'   => 7500000,
            'kondisi'           => 'baik',
            'lokasi'            => 'Ruang Rapat',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);

        // False-positive traps yang punya kata "Mobile" atau "Kendaraan" di merek/nama, tetapi bukan kategori kendaraan
        $teleponMobile = AssetTetap::create([
            'tanggal_input'     => now()->toDateString(),
            'kode_barang'       => '3060201004',
            'nup'               => '1',
            'nama_barang'       => 'Telephone Mobile',
            'merek'             => 'Samsung',
            'kategori'          => 'MESIN PERALATAN NON TIK',
            'tanggal_perolehan' => '2024-02-15',
            'nilai_perolehan'   => 2800000,
            'kondisi'           => 'baik',
            'lokasi'            => 'Lobby Kantor',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);

        $gedungGarasi = AssetTetap::create([
            'tanggal_input'     => now()->toDateString(),
            'kode_barang'       => '4010114001',
            'nup'               => '1',
            'nama_barang'       => 'Gedung Garasi Permanen',
            'merek'             => 'Shelter Kendaraan Bermotor',
            'kategori'          => 'BANGUNAN DAN GEDUNG',
            'tanggal_perolehan' => '2020-05-05',
            'nilai_perolehan'   => 208292500,
            'kondisi'           => 'baik',
            'lokasi'            => 'Halaman Belakang',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);

        $fortuner = AssetTetap::create([
            'tanggal_input'     => now()->toDateString(),
            'kode_barang'       => '3020101003',
            'nup'               => '1',
            'nama_barang'       => 'Station Wagon Fortuner',
            'merek'             => 'Toyota Fortuner',
            'kategori'          => 'ALAT ANGKUTAN BERMOTOR',
            'tanggal_perolehan' => '2020-09-29',
            'nilai_perolehan'   => 547000000,
            'kondisi'           => 'baik',
            'lokasi'            => 'Garasi Dinas',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);

        $avanza = AssetTetap::create([
            'tanggal_input'     => now()->toDateString(),
            'kode_barang'       => 'KND-002',
            'nup'               => '1',
            'nama_barang'       => 'Toyota Avanza Veloz',
            'merek'             => 'Toyota',
            'kategori'          => 'Kendaraan',
            'tanggal_perolehan' => '2022-03-10',
            'nilai_perolehan'   => 260000000,
            'kondisi'           => 'baik',
            'lokasi'            => 'Garasi Dinas',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);

        // Aset kategori umum namun memiliki relasi DetailKendaraan
        $customOperasional = AssetTetap::create([
            'tanggal_input'     => now()->toDateString(),
            'kode_barang'       => 'OPR-009',
            'nup'               => '1',
            'nama_barang'       => 'Operasional Hilux Double Cabin',
            'merek'             => 'Toyota',
            'kategori'          => 'Aset Operasional',
            'tanggal_perolehan' => '2023-07-01',
            'nilai_perolehan'   => 480000000,
            'kondisi'           => 'baik',
            'lokasi'            => 'Garasi Dinas',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);

        DetailKendaraan::create([
            'aset_tetap_id' => $customOperasional->id,
            'nomor_polisi'  => 'DM 1234 AA',
            'no_bpkb'       => 'BPKB-999',
            'nomor_rangka'  => 'RNG-999',
            'nomor_mesin'   => 'MSN-999',
        ]);

        return compact('proyektor', 'teleponMobile', 'gedungGarasi', 'fortuner', 'avanza', 'customOperasional');
    }

    public function test_pegawai_dropdowns_strictly_separate_kendaraan_and_non_kendaraan(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $this->seedMixedAssets();

        // Menu Peminjaman Barang hanya memuat aset non-kendaraan (dan menyertakan link Peminjaman Kendaraan)
        $barangPage = $this->actingAs($pegawai)->get(route('pegawai.peminjaman-barang'));
        $barangPage->assertOk();
        $barangPage->assertSee('Proyektor Epson EB-X500');
        $barangPage->assertSee('Telephone Mobile');
        $barangPage->assertSee('Gedung Garasi Permanen');
        $barangPage->assertDontSee('Station Wagon Fortuner');
        $barangPage->assertDontSee('Toyota Avanza Veloz');
        $barangPage->assertDontSee('Operasional Hilux Double Cabin');
        $barangPage->assertSee(route('pegawai.peminjaman-kendaraan'), false);

        // Menu Peminjaman Kendaraan hanya memuat kategori kendaraan / ber-DetailKendaraan
        $kendaraanPage = $this->actingAs($pegawai)->get(route('pegawai.peminjaman-kendaraan'));
        $kendaraanPage->assertOk();
        $kendaraanPage->assertSee('Station Wagon Fortuner');
        $kendaraanPage->assertSee('Toyota Avanza Veloz');
        $kendaraanPage->assertSee('Operasional Hilux Double Cabin');
        $kendaraanPage->assertDontSee('Proyektor Epson EB-X500');
        $kendaraanPage->assertDontSee('Telephone Mobile');
        $kendaraanPage->assertDontSee('Gedung Garasi Permanen');
    }

    public function test_store_peminjaman_barang_rejects_kendaraan_across_multi_and_single_item_payloads(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $assets = $this->seedMixedAssets();

        // 1. Multi-item payload berisi ALAT ANGKUTAN BERMOTOR -> wajib ditolak
        $multiRes = $this->actingAs($pegawai)->post(route('pegawai.peminjaman-barang.store'), [
            'items' => [
                [
                    'kode_barang' => $assets['fortuner']->kode_barang,
                    'nup'         => $assets['fortuner']->nup,
                    'jumlah'      => 1,
                ],
            ],
            'tanggal_peminjaman'   => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'deskripsi_peruntukan' => 'Coba pinjam mobil lewat peminjaman barang',
        ]);
        $multiRes->assertSessionHasErrors('items');
        $this->assertSame(0, PeminjamanBarang::count());

        // 2. Single-item legacy berisi kategori "Kendaraan" -> wajib ditolak
        $singleRes1 = $this->actingAs($pegawai)->post(route('pegawai.peminjaman-barang.store'), [
            'kode_barang'          => $assets['avanza']->kode_barang,
            'nup'                  => $assets['avanza']->nup,
            'jumlah'               => 1,
            'tanggal_peminjaman'   => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'deskripsi_peruntukan' => 'Coba pinjam Avanza lewat peminjaman barang',
        ]);
        $singleRes1->assertSessionHasErrors('kode_barang');
        $this->assertSame(0, PeminjamanBarang::count());

        // 3. Single-item legacy berisi aset dengan DetailKendaraan -> wajib ditolak
        $singleRes2 = $this->actingAs($pegawai)->post(route('pegawai.peminjaman-barang.store'), [
            'kode_barang'          => $assets['customOperasional']->kode_barang,
            'nup'                  => $assets['customOperasional']->nup,
            'jumlah'               => 1,
            'tanggal_peminjaman'   => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'deskripsi_peruntukan' => 'Coba pinjam Hilux lewat peminjaman barang',
        ]);
        $singleRes2->assertSessionHasErrors('kode_barang');
        $this->assertSame(0, PeminjamanBarang::count());

        // 4. False-positive trap (Telephone Mobile - MESIN PERALATAN NON TIK) tetap BOLEH dipinjam di Peminjaman Barang
        $validRes = $this->actingAs($pegawai)->post(route('pegawai.peminjaman-barang.store'), [
            'items' => [
                [
                    'kode_barang' => $assets['teleponMobile']->kode_barang,
                    'nup'         => $assets['teleponMobile']->nup,
                    'jumlah'      => 1,
                ],
            ],
            'tanggal_peminjaman'   => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'deskripsi_peruntukan' => 'Komunikasi panitia kegiatan',
        ]);
        $validRes->assertSessionHas('success');
        $this->assertSame(1, PeminjamanBarang::count());
    }

    public function test_store_peminjaman_kendaraan_rejects_non_kendaraan_and_accepts_bmn_angkutan_bermotor(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $assets = $this->seedMixedAssets();

        // Proyektor tidak boleh dipinjam lewat Peminjaman Kendaraan
        $invalidRes = $this->actingAs($pegawai)->post(route('pegawai.peminjaman-kendaraan.store'), [
            'kode_barang'          => $assets['proyektor']->kode_barang,
            'nup'                  => $assets['proyektor']->nup,
            'jumlah'               => 1,
            'tanggal_peminjaman'   => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'deskripsi_peruntukan' => 'Salah jalur pinjam',
        ]);
        $invalidRes->assertSessionHasErrors('kode_barang');
        $this->assertSame(0, PeminjamanKendaraan::count());

        // Fortuner (ALAT ANGKUTAN BERMOTOR) berhasil diajukan lewat Peminjaman Kendaraan
        $validRes = $this->actingAs($pegawai)->post(route('pegawai.peminjaman-kendaraan.store'), [
            'kode_barang'          => $assets['fortuner']->kode_barang,
            'nup'                  => $assets['fortuner']->nup,
            'jumlah'               => 1,
            'tanggal_peminjaman'   => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'deskripsi_peruntukan' => 'Kunjungan kerja lapangan',
        ]);
        $validRes->assertSessionHas('success');
        $this->assertSame(1, PeminjamanKendaraan::count());
    }

    public function test_admin_and_kasubag_block_forwarding_or_approving_kendaraan_in_peminjaman_barang_and_admin_can_filter_jenis(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $adminAset = User::factory()->create(['role' => 'adminasettetap', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);
        $assets = $this->seedMixedAssets();

        // Filter Data Aset Tetap: jenis=aset vs jenis=kendaraan
        $onlyAset = $this->actingAs($adminAset)->get(route('adminasettetap.data-aset-tetap', ['jenis' => 'aset']));
        $onlyAset->assertOk();
        $onlyAset->assertViewHas('asetTetap', function ($paginator) {
            $codes = $paginator->pluck('kode_barang')->sort()->values()->all();
            return $codes === ['3060201004', '4010114001', 'TIK-001'];
        });
        preg_match('/<tbody>(.*?)<\/tbody>/s', $onlyAset->getContent(), $asetTbody);
        $this->assertNotEmpty($asetTbody[1] ?? '');
        $this->assertStringContainsString('Proyektor Epson EB-X500', $asetTbody[1]);
        $this->assertStringContainsString('Telephone Mobile', $asetTbody[1]);
        $this->assertStringNotContainsString('Station Wagon Fortuner', $asetTbody[1]);
        $this->assertStringNotContainsString('Toyota Avanza Veloz', $asetTbody[1]);

        $onlyKendaraan = $this->actingAs($adminAset)->get(route('adminasettetap.data-aset-tetap', ['jenis' => 'kendaraan']));
        $onlyKendaraan->assertOk();
        $onlyKendaraan->assertViewHas('asetTetap', function ($paginator) {
            $codes = $paginator->pluck('kode_barang')->sort()->values()->all();
            return $codes === ['3020101003', 'KND-002', 'OPR-009'];
        });
        preg_match('/<tbody>(.*?)<\/tbody>/s', $onlyKendaraan->getContent(), $kendaraanTbody);
        $this->assertNotEmpty($kendaraanTbody[1] ?? '');
        $this->assertStringContainsString('Station Wagon Fortuner', $kendaraanTbody[1]);
        $this->assertStringContainsString('Toyota Avanza Veloz', $kendaraanTbody[1]);
        $this->assertStringContainsString('Operasional Hilux Double Cabin', $kendaraanTbody[1]);
        $this->assertStringContainsString('Khusus Peminjaman Kendaraan', $kendaraanTbody[1]);
        $this->assertStringNotContainsString('Proyektor Epson EB-X500', $kendaraanTbody[1]);

        // Legacy record PeminjamanBarang yang terlanjur berisi kendaraan
        $legacyPending = PeminjamanBarang::create([
            'user_id'              => $pegawai->id,
            'nama_barang'          => $assets['fortuner']->nama_barang,
            'kode_barang'          => $assets['fortuner']->kode_barang,
            'nup'                  => $assets['fortuner']->nup,
            'kategori'             => $assets['fortuner']->kategori,
            'merek'                => $assets['fortuner']->merek,
            'jumlah'               => 1,
            'deskripsi_peruntukan' => 'Data lama sebelum pemisahan',
            'request_date'         => now(),
            'tanggal_peminjaman'   => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'status'               => 'pending',
        ]);
        DetailPeminjamanBarang::create([
            'peminjaman_barang_id' => $legacyPending->id,
            'aset_tetap_id'        => $assets['fortuner']->id,
            'kode_barang'          => $assets['fortuner']->kode_barang,
            'nup'                  => $assets['fortuner']->nup,
            'nama_barang'          => $assets['fortuner']->nama_barang,
            'merek'                => $assets['fortuner']->merek,
            'kategori'             => $assets['fortuner']->kategori,
            'jumlah'               => 1,
            'kondisi'              => 'baik',
        ]);

        // Admin tidak bisa meneruskan pengajuan kendaraan lewat jalur Peminjaman Barang
        $forwardBlocked = $this->actingAs($adminAset)->post(route('adminasettetap.peminjaman-barang.review', $legacyPending->id), [
            'action' => 'teruskan',
        ]);
        $forwardBlocked->assertSessionHas('error');
        $this->assertSame('pending', $legacyPending->fresh()->status);

        // Tetapi Admin tetap bisa menolak pengajuan tersebut
        $rejectAllowed = $this->actingAs($adminAset)->post(route('adminasettetap.peminjaman-barang.review', $legacyPending->id), [
            'action'   => 'tolak',
            'komentar' => 'Gunakan menu Peminjaman Kendaraan',
        ]);
        $rejectAllowed->assertSessionHas('success');
        $this->assertSame('ditolak', $legacyPending->fresh()->status);

        // Legacy record yang sudah terlanjur berstatus diteruskan_kasubag
        $legacyForwarded = PeminjamanBarang::create([
            'user_id'              => $pegawai->id,
            'nama_barang'          => $assets['avanza']->nama_barang,
            'kode_barang'          => $assets['avanza']->kode_barang,
            'nup'                  => $assets['avanza']->nup,
            'kategori'             => $assets['avanza']->kategori,
            'merek'                => $assets['avanza']->merek,
            'jumlah'               => 1,
            'deskripsi_peruntukan' => 'Data lama sudah diteruskan',
            'request_date'         => now(),
            'tanggal_peminjaman'   => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'status'               => 'diteruskan_kasubag',
        ]);

        // Kasubag tidak bisa menyetujui pengajuan kendaraan lewat jalur Peminjaman Barang
        $approveBlocked = $this->actingAs($kasubag)->post(route('kasubag.peminjaman-barang.approve', $legacyForwarded->id), [
            'action' => 'setuju',
        ]);
        $approveBlocked->assertSessionHas('error');
        $this->assertSame('diteruskan_kasubag', $legacyForwarded->fresh()->status);

        // Kasubag tetap dapat menolak
        $kasubagReject = $this->actingAs($kasubag)->post(route('kasubag.peminjaman-barang.approve', $legacyForwarded->id), [
            'action'   => 'tolak',
            'komentar' => 'Silakan ajukan via Peminjaman Kendaraan',
        ]);
        $kasubagReject->assertSessionHas('success');
        $this->assertSame('ditolak', $legacyForwarded->fresh()->status);
    }
}
