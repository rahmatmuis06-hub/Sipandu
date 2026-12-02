<?php

namespace Tests\Feature;

use App\Models\AssetTetap;
use App\Models\Gedung;
use App\Models\PeminjamanBarang;
use App\Models\PeminjamanGedung;
use App\Models\PermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\TransaksiKeluarPersediaan;
use App\Models\TransaksiMasukAssetTetap;
use App\Models\TransaksiMasukPersediaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinalAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_pegawai_cannot_cancel_approved_or_forwarded_peminjaman_barang_but_can_cancel_pending(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);

        $pending = PeminjamanBarang::create([
            'user_id' => $pegawai->id,
            'nama_barang' => 'Proyektor',
            'kode_barang' => 'BRG-001',
            'nup' => '1',
            'kategori' => 'Elektronik',
            'merek' => 'Epson',
            'jumlah' => 1,
            'deskripsi_peruntukan' => 'Rapat',
            'request_date' => now(),
            'tanggal_peminjaman' => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'status' => 'pending',
        ]);

        $approved = PeminjamanBarang::create([
            'user_id' => $pegawai->id,
            'nama_barang' => 'Kamera DSLR',
            'kode_barang' => 'BRG-002',
            'nup' => '2',
            'kategori' => 'Elektronik',
            'merek' => 'Canon',
            'jumlah' => 1,
            'deskripsi_peruntukan' => 'Dokumentasi',
            'request_date' => now(),
            'tanggal_peminjaman' => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'status' => 'disetujui',
        ]);

        $this->actingAs($pegawai)
            ->deleteJson(route('pegawai.peminjaman-barang.cancel', $approved->id))
            ->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertSame('disetujui', $approved->fresh()->status);

        $this->actingAs($pegawai)
            ->deleteJson(route('pegawai.peminjaman-barang.cancel', $pending->id))
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->assertSame('dibatalkan', $pending->fresh()->status);
    }

    public function test_api_ult_is_restricted_and_checks_lowercase_ketersediaan_and_diteruskan_kasubag_conflicts(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $adminSarpras = User::factory()->create(['role' => 'adminsarpras', 'is_active' => true]);
        $gedung = Gedung::create([
            'nama_gedung' => 'Aula BPMP',
            'lokasi' => 'Gedung A',
            'luas_bangunan' => 300,
            'tarif_sewa' => 500000,
            'kapasitas' => 120,
            'ketersediaan' => 'tersedia',
            'kategori' => 'ruang',
        ]);

        // Role pegawai dan role lain di luar sarpras/kasubag/superadmin ditolak 403
        $this->actingAs($pegawai)->getJson('/api/ult/ketersediaan-gedung')->assertStatus(403);
        $this->actingAs($pegawai)->postJson('/api/ult/permohonan-sarpras', [])->assertStatus(403);

        $start = now()->addDays(3)->toDateString();
        $end = now()->addDays(4)->toDateString();

        // Saat belum ada bentrok dan status lowercase 'tersedia', is_tersedia harus true
        $availResp = $this->actingAs($adminSarpras)
            ->getJson("/api/ult/ketersediaan-gedung?tanggal_mulai={$start}&tanggal_selesai={$end}")
            ->assertOk()
            ->json('data');
        $avail = collect($availResp)->firstWhere('id', $gedung->id);
        $this->assertNotNull($avail);
        $this->assertTrue($avail['is_tersedia']);

        // Ada peminjaman berstatus diteruskan_kasubag pada tanggal bentrok
        PeminjamanGedung::create([
            'user_id' => $pegawai->id,
            'gedung_id' => $gedung->id,
            'nama_lengkap' => $pegawai->name,
            'nip_nik' => '19900101',
            'instansi_lembaga' => 'BPMP',
            'kabupaten_kota' => 'Kota Gorontalo',
            'fasilitas' => 'AC',
            'nama_fasilitas' => $gedung->nama_gedung,
            'tarif_per_hari' => 500000,
            'tanggal_pinjam' => $start,
            'tanggal_kembali' => $end,
            'jam_mulai' => '08:00',
            'jam_selesai' => '17:00',
            'lama_peminjaman_hari' => 2,
            'jumlah_peserta' => 40,
            'total_pembayaran' => 1000000,
            'tujuan_penggunaan' => '[Tiket ULT: ULT-TEST-001] Workshop',
            'status' => 'diteruskan_kasubag',
        ]);

        $busyResp = $this->actingAs($adminSarpras)
            ->getJson("/api/ult/ketersediaan-gedung?tanggal_mulai={$start}&tanggal_selesai={$end}")
            ->assertOk()
            ->json('data');
        $busy = collect($busyResp)->firstWhere('id', $gedung->id);
        $this->assertNotNull($busy);
        $this->assertFalse($busy['is_tersedia']);

        // trackingLayanan mengenali status diteruskan_kasubag
        $this->actingAs($adminSarpras)
            ->getJson('/api/ult/tracking-layanan/ULT-TEST-001')
            ->assertOk()
            ->assertJson([
                'status' => 'diteruskan_kasubag',
                'status_label' => 'Diteruskan ke Kasubag / Sedang Ditinjau',
            ]);

        // storePermohonanSarpras menolak bentrok pada tanggal yang sama
        $this->actingAs($adminSarpras)
            ->postJson('/api/ult/permohonan-sarpras', [
                'nama_pemohon' => 'Pemohon ULT',
                'instansi_lembaga' => 'Dinas Pendidikan',
                'gedung_id' => $gedung->id,
                'tanggal_pinjam' => $start,
                'tanggal_kembali' => $end,
                'jumlah_peserta' => 30,
                'tujuan_penggunaan' => 'Bimtek',
            ])
            ->assertStatus(422);

        // Pada tanggal berbeda yang kosong berhasil dicatat
        $this->actingAs($adminSarpras)
            ->postJson('/api/ult/permohonan-sarpras', [
                'nama_pemohon' => 'Pemohon ULT',
                'instansi_lembaga' => 'Dinas Pendidikan',
                'gedung_id' => $gedung->id,
                'tanggal_pinjam' => now()->addDays(10)->toDateString(),
                'tanggal_kembali' => now()->addDays(11)->toDateString(),
                'jumlah_peserta' => 30,
                'tujuan_penggunaan' => 'Bimtek Kosong',
            ])
            ->assertStatus(201)
            ->assertJson(['success' => true]);
    }

    public function test_uploading_surat_perjanjian_gedung_preserves_applicant_surat_path_and_replaces_old_agreement(): void
    {
        Storage::fake('public');

        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $adminSarpras = User::factory()->create(['role' => 'adminsarpras', 'is_active' => true]);
        $gedung = Gedung::create([
            'nama_gedung' => 'Ruang Rapat',
            'lokasi' => 'Lantai 2',
            'luas_bangunan' => 100,
            'tarif_sewa' => 250000,
            'kapasitas' => 40,
            'ketersediaan' => 'tersedia',
            'kategori' => 'ruang',
        ]);

        Storage::disk('public')->put('peminjaman_surat/surat_pemohon_asli.pdf', 'pemohon');
        Storage::disk('public')->put('peminjaman_surat/perjanjian_lama.pdf', 'perjanjian-lama');

        $peminjaman = PeminjamanGedung::create([
            'user_id' => $pegawai->id,
            'gedung_id' => $gedung->id,
            'nama_lengkap' => $pegawai->name,
            'nip_nik' => '19900101',
            'instansi_lembaga' => 'BPMP',
            'kabupaten_kota' => 'Kota Gorontalo',
            'fasilitas' => 'AC',
            'nama_fasilitas' => $gedung->nama_gedung,
            'tarif_per_hari' => 250000,
            'tanggal_pinjam' => now()->addDays(2)->toDateString(),
            'tanggal_kembali' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'lama_peminjaman_hari' => 1,
            'jumlah_peserta' => 20,
            'total_pembayaran' => 250000,
            'tujuan_penggunaan' => 'Rapat Evaluasi',
            'surat_path' => 'peminjaman_surat/surat_pemohon_asli.pdf',
            'surat_perjanjian_path' => 'peminjaman_surat/perjanjian_lama.pdf',
            'status' => 'disetujui_kasubag',
        ]);

        $res = $this->actingAs($adminSarpras)->post(route('adminsarpras.peminjaman.upload-surat', $peminjaman->id), [
            'surat_bast' => UploadedFile::fake()->create('perjanjian_baru.pdf', 100, 'application/pdf'),
        ]);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        Storage::disk('public')->assertExists('peminjaman_surat/surat_pemohon_asli.pdf');
        Storage::disk('public')->assertMissing('peminjaman_surat/perjanjian_lama.pdf');
        $this->assertNotSame('peminjaman_surat/perjanjian_lama.pdf', $peminjaman->fresh()->surat_perjanjian_path);
        Storage::disk('public')->assertExists($peminjaman->fresh()->surat_perjanjian_path);
    }

    public function test_legacy_crud_get_routes_redirect_cleanly_without_missing_view_500(): void
    {
        $adminPersediaan = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $adminAset = User::factory()->create(['role' => 'adminasettetap', 'is_active' => true]);

        $persediaan = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori' => 'ATK',
            'kode_barang' => 'ATK-901',
            'nama_barang' => 'Kertas F4',
            'satuan' => 'Rim',
            'tanggal_masuk' => now()->toDateString(),
            'harga_satuan' => 50000,
            'harga_total' => 250000,
            'jumlah' => 5,
        ]);

        $trxMasuk = TransaksiMasukPersediaan::create([
            'tanggal_input' => now()->toDateString(),
            'kode_kategori' => 'ATK',
            'kategori' => 'ATK',
            'kode_barang' => 'ATK-901',
            'nama_barang' => 'Kertas F4',
            'jumlah_masuk' => 5,
            'satuan' => 'Rim',
            'harga_satuan' => 50000,
            'total' => 250000,
            'user_id' => $adminPersediaan->id,
        ]);

        $trxKeluar = TransaksiKeluarPersediaan::create([
            'persediaan_id' => $persediaan->id,
            'tanggal_input' => now()->toDateString(),
            'kode_kategori' => 'ATK',
            'kategori' => 'ATK',
            'kode_barang' => 'ATK-901',
            'nama_barang' => 'Kertas F4',
            'jumlah_keluar' => 1,
            'harga' => 50000,
            'total' => 50000,
            'satuan' => 'Rim',
            'user_id' => $adminPersediaan->id,
        ]);

        $this->actingAs($adminPersediaan)->get(route('adminpersediaan.data-persediaan.create'))->assertRedirect(route('adminpersediaan.data-persediaan'));
        $this->actingAs($adminPersediaan)->get(route('adminpersediaan.data-persediaan.show', $persediaan))->assertRedirect();
        $this->actingAs($adminPersediaan)->getJson(route('adminpersediaan.data-persediaan.show', $persediaan))->assertOk()->assertJsonFragment(['kode_barang' => 'ATK-901']);
        $this->actingAs($adminPersediaan)->get(route('adminpersediaan.data-persediaan.edit', $persediaan))->assertRedirect();
        $this->actingAs($adminPersediaan)->get(route('adminpersediaan.transaksi-keluar.create'))->assertRedirect(route('adminpersediaan.transaksi-keluar'));
        $this->actingAs($adminPersediaan)->get(route('adminpersediaan.transaksi-keluar.edit', $trxKeluar))->assertRedirect();
        $this->actingAs($adminPersediaan)->get(route('adminpersediaan.transaksi-masuk.create'))->assertRedirect(route('adminpersediaan.transaksi-masuk'));
        $this->actingAs($adminPersediaan)->get(route('adminpersediaan.transaksi-masuk.show', $trxMasuk))->assertRedirect();
        $this->actingAs($adminPersediaan)->getJson(route('adminpersediaan.transaksi-masuk.show', $trxMasuk))->assertOk()->assertJsonFragment(['kode_barang' => 'ATK-901']);
        $this->actingAs($adminPersediaan)->get(route('adminpersediaan.transaksi-masuk.edit', $trxMasuk))->assertRedirect();

        $aset = AssetTetap::create([
            'tanggal_input' => now()->toDateString(),
            'kode_barang' => 'AST-901',
            'nup' => '001',
            'nama_barang' => 'Printer Canon',
            'merek' => 'Canon',
            'kategori' => 'Elektronik',
            'tanggal_perolehan' => now()->toDateString(),
            'nilai_perolehan' => 3000000,
            'kondisi' => 'baik',
            'lokasi' => 'Ruang TU',
            'jumlah' => 1,
            'status' => 'Tersedia',
        ]);

        $trxMasukAset = TransaksiMasukAssetTetap::create([
            'aset_tetap_id' => $aset->id,
            'kode_barang' => 'AST-901',
            'nup' => '001',
            'nama_barang' => 'Printer Canon',
            'merek' => 'Canon',
            'kategori' => 'Elektronik',
            'tanggal_perolehan' => now()->toDateString(),
            'nilai_perolehan' => 3000000,
            'kondisi' => 'baik',
            'lokasi' => 'Ruang TU',
            'tanggal_input' => now()->toDateString(),
            'jumlah' => 1,
        ]);

        $this->actingAs($adminAset)->get(route('adminasettetap.data-aset-tetap.show', $aset))->assertRedirect();
        $this->actingAs($adminAset)->getJson(route('adminasettetap.data-aset-tetap.show', $aset))->assertOk()->assertJsonFragment(['kode_barang' => 'AST-901']);
        $this->actingAs($adminAset)->get(route('adminasettetap.data-aset-tetap.edit', $aset))->assertRedirect();
        $this->actingAs($adminAset)->get(route('adminasettetap.transaksi-masuk.create'))->assertRedirect(route('adminasettetap.transaksi-masuk'));
        $this->actingAs($adminAset)->get(route('adminasettetap.transaksi-masuk.show', $trxMasukAset))->assertRedirect();
        $this->actingAs($adminAset)->getJson(route('adminasettetap.transaksi-masuk.show', $trxMasukAset))->assertOk()->assertJsonFragment(['kode_barang' => 'AST-901']);
        $this->actingAs($adminAset)->get(route('adminasettetap.transaksi-masuk.edit', $trxMasukAset))->assertRedirect();
    }

    public function test_transaksi_keluar_persediaan_persists_keterangan_and_orphan_views_are_deleted(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'name' => 'Siti Aminah', 'is_active' => true]);
        $adminPersediaan = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);

        $persediaan = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori' => 'ATK',
            'kode_barang' => 'ATK-902',
            'nama_barang' => 'Pulpen Hitam',
            'satuan' => 'Pack',
            'tanggal_masuk' => now()->toDateString(),
            'harga_satuan' => 25000,
            'harga_total' => 250000,
            'jumlah' => 10,
        ]);

        $permintaan = PermintaanPersediaan::create([
            'user_id' => $pegawai->id,
            'persediaan_id' => $persediaan->id,
            'kode_barang' => $persediaan->kode_barang,
            'nama_barang' => $persediaan->nama_barang,
            'jumlah_diminta' => 2,
            'satuan' => 'Pack',
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => 'Rapat bidang',
            'status' => 'pending',
        ]);

        $this->actingAs($adminPersediaan)->post(route('adminpersediaan.review-permintaan', $permintaan->id), [
            'action' => 'setuju',
            'jumlah_disetujui' => 2,
        ])->assertRedirect();

        $keluar = TransaksiKeluarPersediaan::where('persediaan_id', $persediaan->id)->firstOrFail();
        $this->assertStringContainsString('Siti Aminah', (string) $keluar->keterangan);

        $this->assertFileDoesNotExist(resource_path('views/adminasettetap/pengaduan.blade.php'));
        $this->assertFileDoesNotExist(resource_path('views/adminasettetap/survey_kepuasan.blade.php'));
        $this->assertFileDoesNotExist(resource_path('views/landingpage.backupstyle'));
    }
}
