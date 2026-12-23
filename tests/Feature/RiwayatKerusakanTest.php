<?php
namespace Tests\Feature;
use App\Models\{Kerusakan, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RiwayatKerusakanTest extends TestCase {
    use RefreshDatabase;
    public function test_history_and_repair_preserve_previous_condition(): void {
        $this->actingAs(User::factory()->create(['role'=>'adminsarpras','is_active'=>true]));
        $item=Kerusakan::create(['tanggal_input'=>today(),'nama_barang'=>'Kursi','kode_barang'=>'TEST-01','kondisi'=>'Rusak Berat','lokasi'=>'Aula','deskripsi'=>'Kaki patah']);
        $item->update(['lokasi'=>'Bengkel']);
        $this->assertCount(2,$item->riwayat()->get());
        $this->assertSame('Aula',$item->riwayat()->oldest('id')->reorder('id')->first()->data['lokasi']);
        $this->post(route('adminsarpras.kerusakan.perbaikan.store',$item),[
            'tanggal_perbaikan'=>today()->format('Y-m-d'),'status'=>'Selesai','tindakan'=>'Ganti kaki kursi','biaya'=>50000,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Baik',$item->fresh()->kondisi);
        $this->assertCount(3,$item->riwayat()->get());
        $this->get(route('adminsarpras.kerusakan.riwayat',$item))->assertOk()->assertSee('Ganti kaki kursi')->assertSee('Rusak Berat');
        $this->delete(route('adminsarpras.kerusakan.destroy',$item))->assertSessionHas('error');
        $this->assertDatabaseHas('kerusakan',['id'=>$item->id]);
    }
    public function test_multiple_kerusakan_can_have_same_kode_barang(): void {
        $admin = User::factory()->create(['role'=>'adminsarpras','is_active'=>true]);
        $this->actingAs($admin);

        // Tambah barang rusak pertama (misal Meja Lipat NUP 9)
        $response1 = $this->post(route('adminsarpras.kerusakan.store'), [
            'tanggal_input' => today()->format('Y-m-d'),
            'nama_barang' => 'Meja Lipat',
            'kode_barang' => '3050201039',
            'nup' => '9',
            'kondisi' => 'Rusak Ringan',
            'lokasi' => 'Gedung Arsip',
            'deskripsi' => 'Baut longgar',
        ]);
        $response1->assertSessionHasNoErrors()->assertRedirect(route('adminsarpras.data-kerusakan'));

        // Tambah barang rusak kedua dengan KODE BARANG YANG SAMA (misal Meja Lipat NUP 10)
        $response2 = $this->post(route('adminsarpras.kerusakan.store'), [
            'tanggal_input' => today()->format('Y-m-d'),
            'nama_barang' => 'Meja Lipat',
            'kode_barang' => '3050201039',
            'nup' => '10',
            'kondisi' => 'Rusak Ringan',
            'lokasi' => 'Ruang Kelas A',
            'deskripsi' => 'Engsel patah',
        ]);
        $response2->assertSessionHasNoErrors()->assertRedirect(route('adminsarpras.data-kerusakan'));

        $this->assertEquals(2, Kerusakan::where('kode_barang', '3050201039')->count());
    }

    public function test_store_kerusakan_records_and_displays_admin_sarpras_inputter(): void
    {
        $budi = User::factory()->create([
            'name' => 'Budi Sarpras',
            'role' => 'adminsarpras',
            'nip' => '199001012020011001',
            'is_active' => true,
        ]);
        $siti = User::factory()->create([
            'name' => 'Siti Sarpras',
            'role' => 'adminsarpras',
            'nip' => '199202022021012002',
            'is_active' => true,
        ]);

        $this->actingAs($budi)
            ->post(route('adminsarpras.kerusakan.store'), [
                'tanggal_input' => today()->format('Y-m-d'),
                'nama_barang' => 'Proyektor Aula',
                'kode_barang' => 'PRJ-010',
                'nup' => '5',
                'kondisi' => 'Rusak Ringan',
                'lokasi' => 'Aula Utama',
                'deskripsi' => 'Lampu redup',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('adminsarpras.data-kerusakan'));

        $kerusakan = Kerusakan::where('kode_barang', 'PRJ-010')->firstOrFail();
        $this->assertSame($budi->id, $kerusakan->user_id);

        $this->actingAs($budi)
            ->get(route('adminsarpras.data-kerusakan'))
            ->assertOk()
            ->assertSee('Diinput Oleh')
            ->assertSee('Budi Sarpras');

        $this->actingAs($budi)
            ->getJson(route('adminsarpras.kerusakan.show.json', $kerusakan->id))
            ->assertOk()
            ->assertJsonFragment([
                'nama_penginput' => 'Budi Sarpras',
                'penginput_role' => 'Admin Sarana Prasarana',
            ]);

        $this->actingAs($budi)
            ->getJson(route('adminsarpras.kerusakan.edit.json', $kerusakan->id))
            ->assertOk()
            ->assertJsonFragment([
                'nama_penginput' => 'Budi Sarpras',
            ]);

        // Admin Sarpras lain memperbarui data kerusakan; penginput awal harus tetap Budi Sarpras
        $this->actingAs($siti)
            ->post(route('adminsarpras.kerusakan.update.ajax', $kerusakan->id), [
                'tanggal_input' => today()->format('Y-m-d'),
                'nama_barang' => 'Proyektor Aula',
                'kode_barang' => 'PRJ-010',
                'nup' => '5',
                'kondisi' => 'Rusak Berat',
                'lokasi' => 'Gudang Sarpras',
                'deskripsi' => 'Mati total',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('adminsarpras.data-kerusakan'));

        $kerusakan->refresh();
        $this->assertSame($budi->id, $kerusakan->user_id);

        $latestRiwayat = $kerusakan->riwayat()->first();
        $this->assertNotNull($latestRiwayat);
        $this->assertSame($siti->id, $latestRiwayat->user_id);

        $this->actingAs($siti)
            ->get(route('adminsarpras.data-kerusakan'))
            ->assertOk()
            ->assertSee('Budi Sarpras')
            ->assertSee('Siti Sarpras');

        $this->actingAs($siti)
            ->get(route('adminsarpras.laporan-kerusakan'))
            ->assertOk()
            ->assertSee('Budi Sarpras');

        $this->actingAs($siti)
            ->get(route('adminsarpras.laporan.kerusakan.download'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($siti)
            ->get(route('adminsarpras.kerusakan.riwayat', $kerusakan))
            ->assertOk()
            ->assertSee('Budi Sarpras')
            ->assertSee('Siti Sarpras');
    }

    public function test_kerusakan_falls_back_to_initial_riwayat_when_user_id_is_null(): void
    {
        $adminLama = User::factory()->create([
            'name' => 'Admin Lama',
            'role' => 'adminsarpras',
            'is_active' => true,
        ]);

        $this->actingAs($adminLama);
        $item = Kerusakan::create([
            'tanggal_input' => today(),
            'nama_barang' => 'AC Split',
            'kode_barang' => 'AC-007',
            'nup' => '1',
            'kondisi' => 'Rusak Ringan',
            'lokasi' => 'Ruang Rapat',
            'deskripsi' => 'Kurang dingin',
        ]);

        DB::table('kerusakan')->where('id', $item->id)->update(['user_id' => null]);

        $reloaded = Kerusakan::with(['pencatat', 'riwayatAwal.pencatat'])->findOrFail($item->id);
        $this->assertSame('Admin Lama', $reloaded->nama_penginput);
    }
}
