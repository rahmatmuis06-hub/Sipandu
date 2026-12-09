<?php

namespace Tests\Feature;

use App\Models\Gedung;
use App\Models\PeminjamanGedung;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanDanPersetujuanGedungTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleGedung(): Gedung
    {
        return Gedung::create([
            'nama_gedung'   => 'Aula Utama BPMP',
            'lokasi'        => 'Tilongkabila',
            'luas_bangunan' => '250 m2',
            'tarif_sewa'    => 1000000,
            'kapasitas'     => 100,
            'ketersediaan'  => 'Tersedia',
            'kategori'      => 'ruang',
        ]);
    }

    private function createPeminjaman(Gedung $gedung, array $overrides = []): PeminjamanGedung
    {
        return PeminjamanGedung::create(array_merge([
            'gedung_id'            => $gedung->id,
            'nama_lengkap'         => 'Pemohon Default',
            'nip_nik'              => '198501012010011001',
            'jabatan_pihak_kedua'  => 'Ketua Panitia',
            'instansi_lembaga'     => 'Dinas Pendidikan',
            'kabupaten_kota'       => 'Bone Bolango',
            'fasilitas'            => 'ruang',
            'nama_fasilitas'       => $gedung->nama_gedung,
            'tarif_per_hari'       => 1000000,
            'tanggal_pinjam'       => '2026-11-15',
            'tanggal_kembali'      => '2026-11-15',
            'jam_mulai'            => '08:00',
            'jam_selesai'          => '17:00',
            'lama_peminjaman_hari' => 1,
            'total_pembayaran'     => 1000000,
            'status_pembayaran'    => 'belum_lunas',
            'cara_pembayaran'      => 'e-billing',
            'tujuan_penggunaan'    => 'Rapat koordinasi',
            'status'               => 'diteruskan_kasubag',
        ], $overrides));
    }

    public function test_kasubag_can_approve_and_reject_gedung_for_diteruskan_kasubag_and_dalam_review(): void
    {
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);
        $gedung = $this->createSampleGedung();

        $pForwarded = $this->createPeminjaman($gedung, [
            'nama_lengkap' => 'Pemohon Diteruskan',
            'status'       => 'diteruskan_kasubag',
        ]);
        $pInReview = $this->createPeminjaman($gedung, [
            'nama_lengkap' => 'Pemohon Dalam Review',
            'status'       => 'dalam_review',
        ]);
        $pToReject = $this->createPeminjaman($gedung, [
            'nama_lengkap' => 'Pemohon Ditolak',
            'status'       => 'dalam_review',
        ]);

        // Halaman Kasubag memuat meta csrf-token di head, modal keputusan, dan daftar diteruskan_kasubag + dalam_review
        $page = $this->actingAs($kasubag)->get(route('kasubag.persetujuan-peminjaman-gedung'));
        $page->assertOk();
        $page->assertSee('<meta name="csrf-token"', false);
        $page->assertSee('id="kasubagDecisionModal"', false);
        $page->assertSee('Pemohon Diteruskan');
        $page->assertSee('Pemohon Dalam Review');

        // Setujui status diteruskan_kasubag
        $res1 = $this->actingAs($kasubag)->postJson("/kasubag/peminjaman-gedung/{$pForwarded->id}/approve", [
            'komentar' => 'Silakan diproses surat perjanjian',
        ]);
        $res1->assertOk()->assertJson(['success' => true]);
        $pForwarded->refresh();
        $this->assertSame('disetujui_kasubag', $pForwarded->status);
        $this->assertSame($kasubag->id, $pForwarded->approved_by_kasubag_id);
        $this->assertNotNull($pForwarded->tanggal_approval);

        // Setujui status dalam_review
        $res2 = $this->actingAs($kasubag)->postJson("/kasubag/peminjaman-gedung/{$pInReview->id}/approve", [
            'komentar' => '',
        ]);
        $res2->assertOk()->assertJson(['success' => true]);
        $this->assertSame('disetujui_kasubag', $pInReview->fresh()->status);

        // Tolak status dalam_review
        $res3 = $this->actingAs($kasubag)->postJson("/kasubag/peminjaman-gedung/{$pToReject->id}/reject", [
            'komentar' => 'Jadwal bentrok dengan agenda BPMP',
        ]);
        $res3->assertOk()->assertJson(['success' => true]);
        $pToReject->refresh();
        $this->assertSame('ditolak', $pToReject->status);
        $this->assertSame('Jadwal bentrok dengan agenda BPMP', $pToReject->komentar);
    }

    public function test_laporan_peminjaman_gedung_date_range_accessible_by_adminsarpras_kasubag_and_kepala_bpmp(): void
    {
        $adminSarpras = User::factory()->create(['role' => 'adminsarpras', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);
        $kepala = User::factory()->create(['role' => 'kepalabpmp', 'is_active' => true]);
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $gedung = $this->createSampleGedung();

        // Di luar rentang (Oktober)
        $this->createPeminjaman($gedung, [
            'nama_lengkap'      => 'Pemohon Oktober',
            'tanggal_pinjam'    => '2026-10-15',
            'tanggal_kembali'   => '2026-10-15',
            'total_pembayaran'  => 500000,
            'status'            => 'disetujui_kasubag',
            'status_pembayaran' => 'lunas',
        ]);

        // Di dalam rentang #1 (November - disetujui_kasubag, Lunas)
        $this->createPeminjaman($gedung, [
            'nama_lengkap'      => 'Pemohon November Satu',
            'tanggal_pinjam'    => '2026-11-10',
            'tanggal_kembali'   => '2026-11-10',
            'total_pembayaran'  => 1500000,
            'status'            => 'disetujui_kasubag',
            'status_pembayaran' => 'lunas',
        ]);

        // Di dalam rentang #2 (November - selesai, Belum Lunas)
        $this->createPeminjaman($gedung, [
            'nama_lengkap'      => 'Pemohon November Dua',
            'tanggal_pinjam'    => '2026-11-20',
            'tanggal_kembali'   => '2026-11-21',
            'total_pembayaran'  => 1000000,
            'status'            => 'selesai',
            'status_pembayaran' => 'belum_lunas',
        ]);

        // Di luar rentang (Desember)
        $this->createPeminjaman($gedung, [
            'nama_lengkap'      => 'Pemohon Desember',
            'tanggal_pinjam'    => '2026-12-05',
            'tanggal_kembali'   => '2026-12-05',
            'total_pembayaran'  => 750000,
            'status'            => 'disetujui',
            'status_pembayaran' => 'lunas',
        ]);

        $rangeParams = [
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-30',
        ];

        $roleCases = [
            [$adminSarpras, 'adminsarpras.laporan-peminjaman-gedung', 'adminsarpras.laporan.peminjaman.download'],
            [$kasubag, 'kasubag.laporan-peminjaman-gedung', 'kasubag.laporan-peminjaman-gedung.download'],
            [$kepala, 'kepalabpmp.laporan-peminjaman-gedung', 'kepalabpmp.laporan-peminjaman-gedung.download'],
        ];

        foreach ($roleCases as [$user, $viewRoute, $dlRoute]) {
            $res = $this->actingAs($user)->get(route($viewRoute, $rangeParams));
            $res->assertOk();
            $res->assertSee('01/11/2026 s/d 30/11/2026');
            $res->assertSee('Pemohon November Satu');
            $res->assertSee('Pemohon November Dua');
            $res->assertDontSee('Pemohon Oktober');
            $res->assertDontSee('Pemohon Desember');
            $res->assertSee('Rp 2.500.000');
            $res->assertSee('Lunas: Rp 1.500.000');
            $res->assertSee('Belum Lunas: Rp 1.000.000');
            $res->assertSee(route($viewRoute), false);

            $pdf = $this->actingAs($user)->get(route($dlRoute, $rangeParams));
            $pdf->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
            $this->assertStringContainsString(
                'Laporan_Peminjaman_Gedung_01-11-2026_sd_30-11-2026.pdf',
                (string) $pdf->headers->get('content-disposition')
            );
        }

        // Uji tanggal terbalik otomatis ditukar & filter pembayaran Lunas
        $swapped = $this->actingAs($kasubag)->get(route('kasubag.laporan-peminjaman-gedung', [
            'tanggal_mulai'     => '2026-11-30',
            'tanggal_akhir'     => '2026-11-01',
            'status_pembayaran' => 'lunas',
        ]));
        $swapped->assertOk();
        $swapped->assertSee('01/11/2026 s/d 30/11/2026');
        $swapped->assertSee('Pemohon November Satu');
        $swapped->assertDontSee('Pemohon November Dua');

        // Halaman laporan Kepala BPMP juga memuat link download laporan peminjaman gedung
        $kepalaMainReport = $this->actingAs($kepala)->get(route('kepalabpmp.laporan'));
        $kepalaMainReport->assertOk();
        $kepalaMainReport->assertSee(route('kepalabpmp.laporan-peminjaman-gedung.download'), false);

        // Pegawai ditolak pada seluruh endpoint laporan gedung
        foreach ($roleCases as [, $viewRoute, $dlRoute]) {
            $this->actingAs($pegawai)->get(route($viewRoute))->assertForbidden();
            $this->actingAs($pegawai)->get(route($dlRoute))->assertForbidden();
        }
    }
}
