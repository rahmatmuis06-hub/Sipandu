<?php

namespace Tests\Feature;

use App\Models\BarangLainnya;
use App\Models\BarangLainnyaUnit;
use App\Models\PeminjamanBarangLainnya;
use App\Models\PengembalianBarangLainnya;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengembalianBarangLainnyaFixTest extends TestCase
{
    use RefreshDatabase;

    private function createBarangWithUnit(): array
    {
        $barang = BarangLainnya::create([
            'kode_barang'   => 'BLN-101',
            'nama_barang'   => 'Kabel Roll 15M',
            'kategori'      => 'Barang Lainnya',
            'satuan'        => 'unit',
            'jumlah'        => 1,
            'harga_satuan'  => 75000,
            'harga_total'   => 75000,
            'tanggal_masuk' => now()->subDays(5)->toDateString(),
        ]);

        $unit = BarangLainnyaUnit::create([
            'barang_lainnya_id' => $barang->id,
            'kode_unit'         => 'KR-01',
            'status'            => 'tersedia',
            'keterangan'        => 'Gudang Umum',
        ]);

        return [$barang, $unit];
    }

    public function test_pegawai_can_submit_pengembalian_barang_lainnya_and_updates_status_to_proses_pengembalian(): void
    {
        Storage::fake('public');
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        [$barang, $unit] = $this->createBarangWithUnit();

        $pinjam = PeminjamanBarangLainnya::create([
            'user_id'           => $pegawai->id,
            'barang_lainnya_id' => $barang->id,
            'nama_barang'       => $barang->nama_barang,
            'kode_barang'       => $barang->kode_barang,
            'jumlah'            => 1,
            'unit_ids'          => [$unit->id],
            'kode_unit'         => $unit->kode_unit,
            'satuan'            => 'unit',
            'tanggal_pinjam'    => now()->subDay()->toDateString(),
            'tanggal_kembali'   => now()->toDateString(),
            'keperluan'         => 'Rapat Koordinasi',
            'status'            => 'disetujui',
        ]);

        $unit->update([
            'status'              => 'dipinjam',
            'peminjaman_aktif_id' => $pinjam->id,
        ]);

        $response = $this->actingAs($pegawai)->post(route('pegawai.pengembalian-barang-lainnya.store'), [
            'peminjaman_barang_lainnya_id' => $pinjam->id,
            'tanggal_pengembalian_aktual'  => now()->toDateString(),
            'jam_pengembalian'             => '14:35',
            'jumlah_dikembalikan'          => 1,
            'kondisi_barang'               => 'baik',
            'catatan'                      => 'Kabel lengkap dan bersih',
            'foto_sesudah'                 => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHasNoErrors();

        $this->assertSame('proses_pengembalian', $pinjam->fresh()->status);

        $pengembalian = PengembalianBarangLainnya::where('peminjaman_barang_lainnya_id', $pinjam->id)->first();
        $this->assertNotNull($pengembalian);
        $this->assertSame('pending', $pengembalian->status_verifikasi);
        $this->assertSame('lengkap', $pengembalian->status_pengembalian);
        $this->assertNotNull($pengembalian->foto_sesudah);
        Storage::disk('public')->assertExists($pengembalian->foto_sesudah);

        // Pastikan peminjaman yang sudah proses_pengembalian tidak muncul lagi di dropdown aktif
        $page = $this->actingAs($pegawai)->get(route('pegawai.pengembalian-barang-lainnya'));
        $page->assertOk();
        $page->assertDontSee('value="' . $pinjam->id . '"', false);
    }

    public function test_pegawai_cannot_double_submit_pengembalian_or_exceed_borrowed_quantity(): void
    {
        Storage::fake('public');
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        [$barang, $unit] = $this->createBarangWithUnit();

        $pinjam = PeminjamanBarangLainnya::create([
            'user_id'           => $pegawai->id,
            'barang_lainnya_id' => $barang->id,
            'nama_barang'       => $barang->nama_barang,
            'kode_barang'       => $barang->kode_barang,
            'jumlah'            => 1,
            'unit_ids'          => [$unit->id],
            'kode_unit'         => $unit->kode_unit,
            'satuan'            => 'unit',
            'tanggal_pinjam'    => now()->subDay()->toDateString(),
            'tanggal_kembali'   => now()->toDateString(),
            'keperluan'         => 'Workshop',
            'status'            => 'disetujui',
        ]);

        // Melebihi jumlah dipinjam harus gagal validasi dan tidak menyimpan file maupun record
        $overQty = $this->actingAs($pegawai)->post(route('pegawai.pengembalian-barang-lainnya.store'), [
            'peminjaman_barang_lainnya_id' => $pinjam->id,
            'tanggal_pengembalian_aktual'  => now()->toDateString(),
            'jam_pengembalian'             => '10:00',
            'jumlah_dikembalikan'          => 3,
            'kondisi_barang'               => 'baik',
            'foto_sesudah'                 => UploadedFile::fake()->image('over.jpg'),
        ]);
        $overQty->assertSessionHasErrors('jumlah_dikembalikan');
        $this->assertSame(0, PengembalianBarangLainnya::count());
        $this->assertSame([], Storage::disk('public')->allFiles('foto_pengembalian_lainnya'));

        // Submit valid pertama berhasil
        $first = $this->actingAs($pegawai)->post(route('pegawai.pengembalian-barang-lainnya.store'), [
            'peminjaman_barang_lainnya_id' => $pinjam->id,
            'tanggal_pengembalian_aktual'  => now()->toDateString(),
            'jumlah_dikembalikan'          => 1,
            'kondisi_barang'               => 'baik',
        ]);
        $first->assertSessionHas('success');
        $this->assertSame(1, PengembalianBarangLainnya::count());

        // Submit kedua pada pinjaman yang sudah proses_pengembalian harus ditolak
        $second = $this->actingAs($pegawai)->post(route('pegawai.pengembalian-barang-lainnya.store'), [
            'peminjaman_barang_lainnya_id' => $pinjam->id,
            'tanggal_pengembalian_aktual'  => now()->toDateString(),
            'jumlah_dikembalikan'          => 1,
            'kondisi_barang'               => 'baik',
        ]);
        $second->assertRedirect();
        $second->assertSessionHas('error');
        $this->assertSame(1, PengembalianBarangLainnya::count());
        $this->assertSame('proses_pengembalian', $pinjam->fresh()->status);
    }

    public function test_pegawai_can_cancel_pending_pengembalian_and_admin_can_verify_full_cycle(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        [$barang, $unit] = $this->createBarangWithUnit();

        $pinjam = PeminjamanBarangLainnya::create([
            'user_id'           => $pegawai->id,
            'barang_lainnya_id' => $barang->id,
            'nama_barang'       => $barang->nama_barang,
            'kode_barang'       => $barang->kode_barang,
            'jumlah'            => 1,
            'unit_ids'          => [$unit->id],
            'kode_unit'         => $unit->kode_unit,
            'satuan'            => 'unit',
            'tanggal_pinjam'    => now()->subDays(2)->toDateString(),
            'tanggal_kembali'   => now()->toDateString(),
            'keperluan'         => 'Acara Aula',
            'status'            => 'pending',
        ]);

        // Admin approve peminjaman terlebih dahulu sehingga unit berstatus dipinjam
        $this->actingAs($admin)
            ->post(route('adminpersediaan.barang-lainnya.peminjaman.approve', $pinjam->id))
            ->assertRedirect();
        $this->assertSame('disetujui', $pinjam->fresh()->status);
        $this->assertSame('dipinjam', $unit->fresh()->status);

        // Pegawai kirim pengembalian
        $this->actingAs($pegawai)->post(route('pegawai.pengembalian-barang-lainnya.store'), [
            'peminjaman_barang_lainnya_id' => $pinjam->id,
            'tanggal_pengembalian_aktual'  => now()->toDateString(),
            'jam_pengembalian'             => '09:15',
            'jumlah_dikembalikan'          => 1,
            'kondisi_barang'               => 'baik',
        ])->assertSessionHas('success');

        $pengembalian = PengembalianBarangLainnya::firstOrFail();
        $this->assertSame('proses_pengembalian', $pinjam->fresh()->status);

        // Pegawai batalkan pengembalian pending -> status induk kembali disetujui
        $this->actingAs($pegawai)
            ->delete(route('pegawai.pengembalian-barang-lainnya.cancel', $pengembalian->id))
            ->assertSessionHas('success');

        $this->assertSame('dibatalkan', $pengembalian->fresh()->status_verifikasi);
        $this->assertSame('disetujui', $pinjam->fresh()->status);

        // Pegawai kirim ulang pengembalian -> Admin Persediaan verifikasi diterima -> dikembalikan & unit tersedia
        $this->actingAs($pegawai)->post(route('pegawai.pengembalian-barang-lainnya.store'), [
            'peminjaman_barang_lainnya_id' => $pinjam->id,
            'tanggal_pengembalian_aktual'  => now()->toDateString(),
            'jam_pengembalian'             => '15:00',
            'jumlah_dikembalikan'          => 1,
            'kondisi_barang'               => 'baik',
        ])->assertSessionHas('success');

        $pengembalianBaru = PengembalianBarangLainnya::orderByDesc('id')->firstOrFail();

        $this->actingAs($admin)->post(route('adminpersediaan.pengembalian-barang-lainnya.verifikasi', $pengembalianBaru->id), [
            'status_verifikasi' => 'diterima',
            'komentar_admin'    => 'Kondisi baik dan lengkap',
        ])->assertSessionHas('success');

        $this->assertSame('diterima', $pengembalianBaru->fresh()->status_verifikasi);
        $this->assertSame('dikembalikan', $pinjam->fresh()->status);
        $this->assertSame('tersedia', $unit->fresh()->status);
        $this->assertNull($unit->fresh()->peminjaman_aktif_id);
    }
}
