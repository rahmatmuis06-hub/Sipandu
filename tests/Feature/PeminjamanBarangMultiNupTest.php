<?php

namespace Tests\Feature;

use App\Models\AssetTetap;
use App\Models\DetailPeminjamanBarang;
use App\Models\PeminjamanBarang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeminjamanBarangMultiNupTest extends TestCase
{
    use RefreshDatabase;

    private function seedGroupedAssets(): void
    {
        foreach (['1', '2', '3'] as $nup) {
            AssetTetap::create([
                'tanggal_input'     => now()->toDateString(),
                'kode_barang'       => '3050204002',
                'nup'               => $nup,
                'nama_barang'       => 'Kursi Rapat',
                'merek'             => 'Futura',
                'kategori'          => 'MESIN PERALATAN NON TIK',
                'tanggal_perolehan' => '2023-05-10',
                'nilai_perolehan'   => 950000,
                'kondisi'           => 'baik',
                'lokasi'            => "Aula Lantai {$nup}",
                'jumlah'            => 1,
                'status'            => 'Tersedia',
            ]);
        }

        AssetTetap::create([
            'tanggal_input'     => now()->toDateString(),
            'kode_barang'       => 'TIK-005',
            'nup'               => '1',
            'nama_barang'       => 'Proyektor',
            'merek'             => 'Epson',
            'kategori'          => 'MESIN PERALATAN KHUSUS TIK',
            'tanggal_perolehan' => '2024-02-01',
            'nilai_perolehan'   => 8500000,
            'kondisi'           => 'baik',
            'lokasi'            => 'Ruang TIK',
            'jumlah'            => 1,
            'status'            => 'Tersedia',
        ]);
    }

    public function test_peminjaman_barang_groups_same_kode_barang_and_exposes_nup_picker(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $this->seedGroupedAssets();

        $res = $this->actingAs($pegawai)->get(route('pegawai.peminjaman-barang'));
        $res->assertOk();
        $res->assertSee('Tersedia: 3 NUP');
        $res->assertSee('nupPickerBox', false);
        $res->assertViewHas('groupedAsetTetap', function (array $groups) {
            if (count($groups) !== 2) {
                return false;
            }

            $byKode = collect($groups)->keyBy('kode_barang');
            $kursi = $byKode->get('3050204002');
            $proyektor = $byKode->get('TIK-005');

            if (!$kursi || !$proyektor) {
                return false;
            }

            $kursiNups = collect($kursi['units'])->pluck('nup')->all();

            return $kursi['total_nup'] === 3
                && $kursiNups === ['1', '2', '3']
                && $proyektor['total_nup'] === 1;
        });
    }

    public function test_pegawai_can_borrow_specific_nups_from_same_item_without_blocking_other_nup(): void
    {
        $pegawaiA = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $pegawaiB = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $this->seedGroupedAssets();

        $tglPinjam = now()->addDay()->toDateString();
        $tglKembali = now()->addDays(2)->toDateString();

        // Pegawai A memilih 2 unit Kursi Rapat spesifik: NUP 1 dan NUP 3
        $resA = $this->actingAs($pegawaiA)->post(route('pegawai.peminjaman-barang.store'), [
            'items' => [
                ['kode_barang' => '3050204002', 'nup' => '1', 'jumlah' => 1],
                ['kode_barang' => '3050204002', 'nup' => '3', 'jumlah' => 1],
            ],
            'tanggal_peminjaman'   => $tglPinjam,
            'tanggal_pengembalian' => $tglKembali,
            'deskripsi_peruntukan' => 'Rapat evaluasi',
        ]);

        $resA->assertSessionHas('success');
        $this->assertSame(1, PeminjamanBarang::count());
        $parent = PeminjamanBarang::firstOrFail();

        $this->assertSame(2, (int) $parent->jumlah);
        $this->assertSame('1, 3', $parent->nup);
        $this->assertSame('Kursi Rapat (2 Unit)', $parent->nama_barang);

        $detailNups = DetailPeminjamanBarang::where('peminjaman_barang_id', $parent->id)
            ->orderBy('nup')
            ->pluck('nup')
            ->all();
        $this->assertSame(['1', '3'], $detailNups);

        // Pegawai B masih BOLEH meminjam NUP 2 pada tanggal yang sama
        $resNup2 = $this->actingAs($pegawaiB)->post(route('pegawai.peminjaman-barang.store'), [
            'items' => [
                ['kode_barang' => '3050204002', 'nup' => '2', 'jumlah' => 1],
            ],
            'tanggal_peminjaman'   => $tglPinjam,
            'tanggal_pengembalian' => $tglKembali,
            'deskripsi_peruntukan' => 'Pelatihan guru',
        ]);
        $resNup2->assertSessionHas('success');
        $this->assertSame(2, PeminjamanBarang::count());

        // Pegawai B TIDAK BOLEH meminjam NUP 1 pada tanggal yang sama (bentrok)
        $resNup1 = $this->actingAs($pegawaiB)->post(route('pegawai.peminjaman-barang.store'), [
            'items' => [
                ['kode_barang' => '3050204002', 'nup' => '1', 'jumlah' => 1],
            ],
            'tanggal_peminjaman'   => $tglPinjam,
            'tanggal_pengembalian' => $tglKembali,
            'deskripsi_peruntukan' => 'Mencoba NUP yang sudah terpakai',
        ]);
        $resNup1->assertSessionHasErrors('items');
        $this->assertSame(2, PeminjamanBarang::count());
    }

    public function test_store_peminjaman_barang_rejects_duplicate_nup_or_qty_exceeding_nup_stock(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $this->seedGroupedAssets();

        $tglPinjam = now()->addDay()->toDateString();
        $tglKembali = now()->addDays(2)->toDateString();

        // 1. Duplikasi NUP 1 pada barang yang sama dalam 1 submit -> ditolak
        $dupRes = $this->actingAs($pegawai)->post(route('pegawai.peminjaman-barang.store'), [
            'items' => [
                ['kode_barang' => '3050204002', 'nup' => '1', 'jumlah' => 1],
                ['kode_barang' => '3050204002', 'nup' => '1', 'jumlah' => 1],
            ],
            'tanggal_peminjaman'   => $tglPinjam,
            'tanggal_pengembalian' => $tglKembali,
            'deskripsi_peruntukan' => 'Duplikasi NUP',
        ]);
        $dupRes->assertSessionHasErrors('items');
        $this->assertSame(0, PeminjamanBarang::count());

        // 2. Multi-item meminjam 3 unit pada 1 NUP (padahal stok NUP 1 hanya 1) -> ditolak
        $overMultiRes = $this->actingAs($pegawai)->post(route('pegawai.peminjaman-barang.store'), [
            'items' => [
                ['kode_barang' => '3050204002', 'nup' => '1', 'jumlah' => 3],
            ],
            'tanggal_peminjaman'   => $tglPinjam,
            'tanggal_pengembalian' => $tglKembali,
            'deskripsi_peruntukan' => 'Stok NUP kurang',
        ]);
        $overMultiRes->assertSessionHasErrors('items');
        $this->assertSame(0, PeminjamanBarang::count());

        // 3. Single-item legacy dengan jumlah 3 pada 1 NUP -> ditolak pada key 'jumlah'
        $overLegacyRes = $this->actingAs($pegawai)->post(route('pegawai.peminjaman-barang.store'), [
            'kode_barang'          => '3050204002',
            'nup'                  => '1',
            'jumlah'               => 3,
            'tanggal_peminjaman'   => $tglPinjam,
            'tanggal_pengembalian' => $tglKembali,
            'deskripsi_peruntukan' => 'Legacy over stock',
        ]);
        $overLegacyRes->assertSessionHasErrors('jumlah');
        $this->assertSame(0, PeminjamanBarang::count());
    }
}
