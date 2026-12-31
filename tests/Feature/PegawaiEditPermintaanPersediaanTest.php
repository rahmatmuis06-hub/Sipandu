<?php

namespace Tests\Feature;

use App\Models\DetailPermintaanPersediaan;
use App\Models\PermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PegawaiEditPermintaanPersediaanTest extends TestCase
{
    use RefreshDatabase;

    private function createPersediaan(string $kode, string $nama, int $stok, string $satuan = 'Buah'): Persediaan
    {
        return Persediaan::create([
            'kode_barang'   => $kode,
            'nama_barang'   => $nama,
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'satuan'        => $satuan,
            'jumlah'        => $stok,
            'harga_satuan'  => 5000,
            'harga_total'   => $stok * 5000,
            'tanggal_masuk' => '2026-10-01',
        ]);
    }

    public function test_pegawai_can_edit_pending_permintaan_items_quantities_date_and_purpose(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $pulpen = $this->createPersediaan('000001', 'Pulpen Biasa', 20);
        $kertas = $this->createPersediaan('000002', 'Kertas HVS A4', 15, 'Rim');
        $map = $this->createPersediaan('000003', 'Map Batik', 30);

        $permintaan = PermintaanPersediaan::create([
            'kode_barang'        => $pulpen->kode_barang,
            'nama_barang'        => $pulpen->nama_barang,
            'persediaan_id'      => $pulpen->id,
            'user_id'            => $pegawai->id,
            'jumlah_diminta'     => 1,
            'satuan'             => 'Buah',
            'tanggal_permintaan' => '2026-12-04',
            'tujuan_penggunaan'  => 'Wawancara Magang',
            'status'             => 'pending',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $permintaan->id,
            'persediaan_id'            => $pulpen->id,
            'kode_barang'              => $pulpen->kode_barang,
            'nama_barang'              => $pulpen->nama_barang,
            'satuan'                   => 'Buah',
            'jumlah_diminta'           => 1,
        ]);

        // Edit: ubah pulpen menjadi 6, tambah kertas 2 & map 4 (lalu misal ganti barang ke kertas 2 & map 4, atau tetap pulpen + kertas)
        $res = $this->actingAs($pegawai)->put(route('pegawai.permintaan-persediaan.update', $permintaan->id), [
            'items' => [
                ['persediaan_id' => $pulpen->id, 'jumlah_diminta' => 6],
                ['persediaan_id' => $kertas->id, 'jumlah_diminta' => 2],
            ],
            'tanggal_permintaan' => '2026-12-05',
            'tujuan_penggunaan'  => 'Wawancara Magang (Revisi Jumlah)',
        ]);

        $res->assertRedirect(route('pegawai.permintaan-persediaan'));
        $res->assertSessionHas('success');

        $permintaan->refresh();
        $this->assertSame(8, (int) $permintaan->jumlah_diminta);
        $this->assertSame('Beragam', $permintaan->satuan);
        $this->assertSame('2026-12-05', $permintaan->tanggal_permintaan->format('Y-m-d'));
        $this->assertSame('Wawancara Magang (Revisi Jumlah)', $permintaan->tujuan_penggunaan);
        $this->assertSame('pending', $permintaan->status);

        $details = DetailPermintaanPersediaan::where('permintaan_persediaan_id', $permintaan->id)->get()->keyBy('persediaan_id');
        $this->assertCount(2, $details);
        $this->assertSame(6, (int) $details[$pulpen->id]->jumlah_diminta);
        $this->assertSame(2, (int) $details[$kertas->id]->jumlah_diminta);

        // Edit kedua: hapus pulpen & kertas, ganti ke map saja
        $res2 = $this->actingAs($pegawai)->put(route('pegawai.permintaan-persediaan.update', $permintaan->id), [
            'items' => [
                ['persediaan_id' => $map->id, 'jumlah_diminta' => 5],
            ],
            'tanggal_permintaan' => '2026-12-06',
            'tujuan_penggunaan'  => 'Diganti Map Saja',
        ]);
        $res2->assertRedirect(route('pegawai.permintaan-persediaan'));

        $permintaan->refresh();
        $this->assertSame($map->id, (int) $permintaan->persediaan_id);
        $this->assertSame(5, (int) $permintaan->jumlah_diminta);
        $this->assertSame('Buah', $permintaan->satuan);
        $detailsAfter = DetailPermintaanPersediaan::where('permintaan_persediaan_id', $permintaan->id)->get();
        $this->assertCount(1, $detailsAfter);
        $this->assertSame($map->id, (int) $detailsAfter->first()->persediaan_id);
        $this->assertSame(5, (int) $detailsAfter->first()->jumlah_diminta);
    }

    public function test_edit_permintaan_excludes_own_pending_qty_but_respects_other_pegawai_queue(): void
    {
        $pegawaiA = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $pegawaiB = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $barang = $this->createPersediaan('000010', 'Spidol', 10);

        // Pegawai A punya pengajuan pending 7 unit
        $reqA = PermintaanPersediaan::create([
            'kode_barang'        => $barang->kode_barang,
            'nama_barang'        => $barang->nama_barang,
            'persediaan_id'      => $barang->id,
            'user_id'            => $pegawaiA->id,
            'jumlah_diminta'     => 7,
            'satuan'             => 'Buah',
            'tanggal_permintaan' => '2026-12-04',
            'tujuan_penggunaan'  => 'Rapat A',
            'status'             => 'pending',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $reqA->id,
            'persediaan_id'            => $barang->id,
            'kode_barang'              => $barang->kode_barang,
            'nama_barang'              => $barang->nama_barang,
            'satuan'                   => 'Buah',
            'jumlah_diminta'           => 7,
        ]);

        // Pegawai B punya pengajuan pending 2 unit -> sisa hak edit maksimal Pegawai A = 10 - 2 = 8
        $reqB = PermintaanPersediaan::create([
            'kode_barang'        => $barang->kode_barang,
            'nama_barang'        => $barang->nama_barang,
            'persediaan_id'      => $barang->id,
            'user_id'            => $pegawaiB->id,
            'jumlah_diminta'     => 2,
            'satuan'             => 'Buah',
            'tanggal_permintaan' => '2026-12-04',
            'tujuan_penggunaan'  => 'Rapat B',
            'status'             => 'pending',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $reqB->id,
            'persediaan_id'            => $barang->id,
            'kode_barang'              => $barang->kode_barang,
            'nama_barang'              => $barang->nama_barang,
            'satuan'                   => 'Buah',
            'jumlah_diminta'           => 2,
        ]);

        // 8 unit harus berhasil (antrean sendiri 7 tidak dihitung ganda)
        $ok = $this->actingAs($pegawaiA)->put(route('pegawai.permintaan-persediaan.update', $reqA->id), [
            'items'              => [['persediaan_id' => $barang->id, 'jumlah_diminta' => 8]],
            'tanggal_permintaan' => '2026-12-04',
            'tujuan_penggunaan'  => 'Rapat A Updated',
        ]);
        $ok->assertRedirect(route('pegawai.permintaan-persediaan'));
        $this->assertSame(8, (int) $reqA->fresh()->jumlah_diminta);

        // 9 unit harus ditolak karena melebihi sisa kuota (10 - 2 antrean B = 8)
        $over = $this->actingAs($pegawaiA)->put(route('pegawai.permintaan-persediaan.update', $reqA->id), [
            'items'              => [['persediaan_id' => $barang->id, 'jumlah_diminta' => 9]],
            'tanggal_permintaan' => '2026-12-04',
            'tujuan_penggunaan'  => 'Rapat A Over',
        ]);
        $over->assertSessionHas('error');
        $this->assertSame(8, (int) $reqA->fresh()->jumlah_diminta);
    }

    public function test_pegawai_cannot_edit_non_pending_or_other_users_permintaan(): void
    {
        $owner = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $barang = $this->createPersediaan('000020', 'Binder Clips', 25);

        $pending = PermintaanPersediaan::create([
            'kode_barang'        => $barang->kode_barang,
            'nama_barang'        => $barang->nama_barang,
            'persediaan_id'      => $barang->id,
            'user_id'            => $owner->id,
            'jumlah_diminta'     => 3,
            'satuan'             => 'Dos',
            'tanggal_permintaan' => '2026-12-04',
            'tujuan_penggunaan'  => 'Awal',
            'status'             => 'pending',
        ]);

        // Orang lain mencoba edit -> 404
        $this->actingAs($other)->put(route('pegawai.permintaan-persediaan.update', $pending->id), [
            'items'              => [['persediaan_id' => $barang->id, 'jumlah_diminta' => 1]],
            'tanggal_permintaan' => '2026-12-05',
            'tujuan_penggunaan'  => 'Hack',
        ])->assertNotFound();

        foreach (['disetujui', 'diteruskan_kasubag', 'ditolak', 'dibatalkan'] as $status) {
            $nonPending = PermintaanPersediaan::create([
                'kode_barang'        => $barang->kode_barang,
                'nama_barang'        => $barang->nama_barang,
                'persediaan_id'      => $barang->id,
                'user_id'            => $owner->id,
                'jumlah_diminta'     => 2,
                'satuan'             => 'Dos',
                'tanggal_permintaan' => '2026-12-04',
                'tujuan_penggunaan'  => 'Sudah proses ' . $status,
                'status'             => $status,
            ]);

            $res = $this->actingAs($owner)->put(route('pegawai.permintaan-persediaan.update', $nonPending->id), [
                'items'              => [['persediaan_id' => $barang->id, 'jumlah_diminta' => 5]],
                'tanggal_permintaan' => '2026-12-06',
                'tujuan_penggunaan'  => 'Coba edit ' . $status,
            ]);
            $res->assertSessionHas('error');
            $this->assertSame(2, (int) $nonPending->fresh()->jumlah_diminta);
        }

        // Cek UI: tombol Edit tampil untuk pending, tidak untuk disetujui
        $approved = PermintaanPersediaan::create([
            'kode_barang'        => $barang->kode_barang,
            'nama_barang'        => $barang->nama_barang,
            'persediaan_id'      => $barang->id,
            'user_id'            => $owner->id,
            'jumlah_diminta'     => 4,
            'jumlah_disetujui'   => 4,
            'satuan'             => 'Dos',
            'tanggal_permintaan' => '2026-12-04',
            'tujuan_penggunaan'  => 'Approved Item',
            'status'             => 'disetujui',
        ]);

        $page = $this->actingAs($owner)->get(route('pegawai.permintaan-persediaan'));
        $page->assertOk();
        $page->assertSee('startEditPermintaan(this)', false);
        $page->assertSee(trim(json_encode(route('pegawai.permintaan-persediaan.update', $pending->id)), '"'), false);
        $page->assertDontSee(trim(json_encode(route('pegawai.permintaan-persediaan.update', $approved->id)), '"'), false);
    }
}
