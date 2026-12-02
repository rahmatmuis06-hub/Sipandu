<?php

namespace Tests\Feature;

use App\Models\AssetTetap;
use App\Models\DetailPermintaanPersediaan;
use App\Models\PeminjamanKendaraan;
use App\Models\PermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\TransaksiKeluarPersediaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessLogicAndStockFixTest extends TestCase
{
    use RefreshDatabase;

    private function createKendaraan(string $kode = 'KND-777', string $nup = '001'): AssetTetap
    {
        return AssetTetap::create([
            'nama_barang' => 'Toyota Innova Zenix',
            'kode_barang' => $kode,
            'nup' => $nup,
            'merek' => 'Toyota',
            'kategori' => 'Kendaraan',
            'status' => 'Tersedia',
            'jumlah' => 1,
            'tanggal_input' => now()->toDateString(),
            'tanggal_perolehan' => now()->toDateString(),
            'nilai_perolehan' => 450000000,
            'kondisi' => 'baik',
            'lokasi' => 'Garasi BPMP',
        ]);
    }

    private function createPersediaan(int $jumlah = 6): Persediaan
    {
        return Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori' => 'Alat Tulis Kantor',
            'kode_barang' => 'ATK-777',
            'nama_barang' => 'Tinta Printer Hitam',
            'satuan' => 'Botol',
            'tanggal_masuk' => now()->subDays(3)->toDateString(),
            'harga_satuan' => 75000,
            'harga_total' => 75000 * $jumlah,
            'jumlah' => $jumlah,
        ]);
    }

    public function test_vehicle_forwarded_to_kasubag_blocks_double_booking_on_overlapping_and_future_dates(): void
    {
        $pegawaiA = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $pegawaiB = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $adminAset = User::factory()->create(['role' => 'adminasettetap', 'is_active' => true]);
        $aset = $this->createKendaraan();

        // Pegawai A mengajukan peminjaman H+1 s/d H+2
        $submitA = $this->actingAs($pegawaiA)->post(route('pegawai.peminjaman-kendaraan.store'), [
            'kode_barang' => $aset->kode_barang,
            'nup' => $aset->nup,
            'jumlah' => 1,
            'tanggal_peminjaman' => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'deskripsi_peruntukan' => 'Dinas luar daerah',
        ]);
        $submitA->assertSessionHas('success');
        $pinjamA = PeminjamanKendaraan::firstOrFail();

        // Admin Aset Tetap meneruskan pengajuan Pegawai A ke Kasubag -> status = diteruskan_kasubag
        $forward = $this->actingAs($adminAset)->post("/adminasettetap/peminjaman-kendaraan/{$pinjamA->id}/review", [
            'action' => 'teruskan',
        ]);
        $forward->assertRedirect();
        $this->assertSame('diteruskan_kasubag', $pinjamA->fresh()->status);

        // LAPIS 1: Pegawai B mencoba booking di tanggal bentrok (H+2 s/d H+3) -> HARUS DITOLAK
        $overlapAttempt = $this->actingAs($pegawaiB)->post(route('pegawai.peminjaman-kendaraan.store'), [
            'kode_barang' => $aset->kode_barang,
            'nup' => $aset->nup,
            'jumlah' => 1,
            'tanggal_peminjaman' => now()->addDays(2)->toDateString(),
            'tanggal_pengembalian' => now()->addDays(3)->toDateString(),
            'deskripsi_peruntukan' => 'Bentrok jadwal saat diteruskan ke Kasubag',
        ]);
        $overlapAttempt->assertSessionHasErrors('kode_barang');
        $this->assertSame(1, PeminjamanKendaraan::count());

        // LAPIS 2: Pegawai B mencoba booking setelah tanggal kembali (H+4 s/d H+5) saat pinjaman diteruskan_kasubag belum selesai -> HARUS DITOLAK
        $unreturnedAttempt = $this->actingAs($pegawaiB)->post(route('pegawai.peminjaman-kendaraan.store'), [
            'kode_barang' => $aset->kode_barang,
            'nup' => $aset->nup,
            'jumlah' => 1,
            'tanggal_peminjaman' => now()->addDays(4)->toDateString(),
            'tanggal_pengembalian' => now()->addDays(5)->toDateString(),
            'deskripsi_peruntukan' => 'Pinjaman sebelumnya masih aktif menunggu Kasubag',
        ]);
        $unreturnedAttempt->assertSessionHasErrors('kode_barang');
        $this->assertSame(1, PeminjamanKendaraan::count());

        // Jika pinjaman Pegawai A sudah dikembalikan atau ditolak, Pegawai B boleh meminjam
        $pinjamA->update(['status' => 'ditolak']);
        $allowedAttempt = $this->actingAs($pegawaiB)->post(route('pegawai.peminjaman-kendaraan.store'), [
            'kode_barang' => $aset->kode_barang,
            'nup' => $aset->nup,
            'jumlah' => 1,
            'tanggal_peminjaman' => now()->addDays(2)->toDateString(),
            'tanggal_pengembalian' => now()->addDays(3)->toDateString(),
            'deskripsi_peruntukan' => 'Pengajuan baru setelah sebelumnya ditolak',
        ]);
        $allowedAttempt->assertSessionHas('success');
        $this->assertSame(2, PeminjamanKendaraan::count());
    }

    public function test_kasubag_validates_stock_against_jumlah_disetujui_not_jumlah_diminta_for_multi_and_single_item(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);

        // 1. MULTI-ITEM: Stok 6, diminta 10, Admin menyesuaikan jumlah_disetujui = 5 -> Kasubag HARUS berhasil menyetujui
        $persMulti = $this->createPersediaan(6);
        $permintaanMulti = PermintaanPersediaan::create([
            'user_id' => $pegawai->id,
            'persediaan_id' => $persMulti->id,
            'kode_barang' => $persMulti->kode_barang,
            'nama_barang' => $persMulti->nama_barang,
            'jumlah_diminta' => 10,
            'jumlah_disetujui' => 5,
            'satuan' => $persMulti->satuan,
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => 'Cetak dokumen kegiatan',
            'status' => 'diteruskan_kasubag',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $permintaanMulti->id,
            'persediaan_id' => $persMulti->id,
            'kode_barang' => $persMulti->kode_barang,
            'nama_barang' => $persMulti->nama_barang,
            'satuan' => $persMulti->satuan,
            'jumlah_diminta' => 10,
            'jumlah_disetujui' => 5,
        ]);

        $resMulti = $this->actingAs($kasubag)->post(route('kasubag.approve-permintaan', $permintaanMulti->id), [
            'action' => 'setuju',
            'tanggal_penerimaan' => now()->toDateString(),
        ]);
        $resMulti->assertRedirect();
        $resMulti->assertSessionHas('success');
        $this->assertSame('disetujui', $permintaanMulti->fresh()->status);
        $this->assertSame(1, (int) $persMulti->fresh()->jumlah);
        $this->assertDatabaseHas('transaksi_keluar_persediaan', [
            'persediaan_id' => $persMulti->id,
            'jumlah_keluar' => 5,
        ]);

        // 2. SINGLE-ITEM: Stok 6, diminta 10, Admin menyesuaikan jumlah_disetujui = 5 -> Kasubag HARUS berhasil menyetujui
        $persSingle = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori' => 'Alat Tulis Kantor',
            'kode_barang' => 'ATK-778',
            'nama_barang' => 'Spidol Whiteboard',
            'satuan' => 'Pcs',
            'tanggal_masuk' => now()->subDays(2)->toDateString(),
            'harga_satuan' => 12000,
            'harga_total' => 72000,
            'jumlah' => 6,
        ]);
        $permintaanSingle = PermintaanPersediaan::create([
            'user_id' => $pegawai->id,
            'persediaan_id' => $persSingle->id,
            'kode_barang' => $persSingle->kode_barang,
            'nama_barang' => $persSingle->nama_barang,
            'jumlah_diminta' => 10,
            'jumlah_disetujui' => 5,
            'satuan' => $persSingle->satuan,
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => 'Pelatihan guru',
            'status' => 'diteruskan_kasubag',
        ]);

        $resSingle = $this->actingAs($kasubag)->post(route('kasubag.approve-permintaan', $permintaanSingle->id), [
            'action' => 'setuju',
            'tanggal_penerimaan' => now()->toDateString(),
        ]);
        $resSingle->assertRedirect();
        $resSingle->assertSessionHas('success');
        $this->assertSame('disetujui', $permintaanSingle->fresh()->status);
        $this->assertSame(1, (int) $persSingle->fresh()->jumlah);

        // 3. MULTI-ITEM DUPLIKAT BARIS: 2 detail menunjuk persediaan yang sama (4 + 4 = 8) saat stok 6 -> HARUS DITOLAK
        $persDup = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori' => 'Alat Tulis Kantor',
            'kode_barang' => 'ATK-779',
            'nama_barang' => 'Map Snelhecter',
            'satuan' => 'Buah',
            'tanggal_masuk' => now()->subDays(2)->toDateString(),
            'harga_satuan' => 5000,
            'harga_total' => 30000,
            'jumlah' => 6,
        ]);
        $permintaanDup = PermintaanPersediaan::create([
            'user_id' => $pegawai->id,
            'persediaan_id' => $persDup->id,
            'kode_barang' => $persDup->kode_barang,
            'nama_barang' => $persDup->nama_barang,
            'jumlah_diminta' => 8,
            'jumlah_disetujui' => 8,
            'satuan' => $persDup->satuan,
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => 'Arsip',
            'status' => 'diteruskan_kasubag',
        ]);
        for ($i = 0; $i < 2; $i++) {
            DetailPermintaanPersediaan::create([
                'permintaan_persediaan_id' => $permintaanDup->id,
                'persediaan_id' => $persDup->id,
                'kode_barang' => $persDup->kode_barang,
                'nama_barang' => $persDup->nama_barang,
                'satuan' => $persDup->satuan,
                'jumlah_diminta' => 4,
                'jumlah_disetujui' => 4,
            ]);
        }

        $keluarBefore = TransaksiKeluarPersediaan::count();
        $resDup = $this->actingAs($kasubag)->post(route('kasubag.approve-permintaan', $permintaanDup->id), [
            'action' => 'setuju',
            'tanggal_penerimaan' => now()->toDateString(),
        ]);
        $resDup->assertRedirect();
        $resDup->assertSessionHas('error');
        $this->assertSame('diteruskan_kasubag', $permintaanDup->fresh()->status);
        $this->assertSame(6, (int) $persDup->fresh()->jumlah);
        $this->assertSame($keluarBefore, TransaksiKeluarPersediaan::count());
    }

    public function test_pegawai_stock_queue_uses_jumlah_disetujui_when_adjusted_and_checks_duplicate_rows(): void
    {
        $pegawaiA = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $pegawaiB = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $pers = $this->createPersediaan(10);

        // Pegawai A meminta 9, Admin sudah menurunkan jumlah_disetujui menjadi 4 (diteruskan_kasubag)
        $permintaanA = PermintaanPersediaan::create([
            'user_id' => $pegawaiA->id,
            'persediaan_id' => $pers->id,
            'kode_barang' => $pers->kode_barang,
            'nama_barang' => $pers->nama_barang,
            'jumlah_diminta' => 9,
            'jumlah_disetujui' => 4,
            'satuan' => $pers->satuan,
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => 'Antrean A',
            'status' => 'diteruskan_kasubag',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $permintaanA->id,
            'persediaan_id' => $pers->id,
            'kode_barang' => $pers->kode_barang,
            'nama_barang' => $pers->nama_barang,
            'satuan' => $pers->satuan,
            'jumlah_diminta' => 9,
            'jumlah_disetujui' => 4,
        ]);

        // Sisa stok riil = 10 - 4 = 6. Memecah 4 + 3 = 7 dalam 1 permintaan HARUS ditolak
        $overSplit = $this->actingAs($pegawaiB)->post(route('pegawai.permintaan-persediaan.store'), [
            'items' => [
                ['persediaan_id' => $pers->id, 'jumlah_diminta' => 4],
                ['persediaan_id' => $pers->id, 'jumlah_diminta' => 3],
            ],
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => 'Melebihi sisa stok riil lewat split item',
        ]);
        $overSplit->assertSessionHasErrors('items');

        // Meminta 6 unit (sesuai sisa stok riil setelah jumlah_disetujui = 4) HARUS berhasil
        $validB = $this->actingAs($pegawaiB)->post(route('pegawai.permintaan-persediaan.store'), [
            'items' => [
                ['persediaan_id' => $pers->id, 'jumlah_diminta' => 6],
            ],
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => 'Sesuai sisa stok riil',
        ]);
        $validB->assertRedirect();
        $validB->assertSessionHasNoErrors();
        $this->assertSame(2, PermintaanPersediaan::count());
    }
}
