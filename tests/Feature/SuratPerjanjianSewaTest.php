<?php

namespace Tests\Feature;

use App\Models\Gedung;
use App\Models\PeminjamanGedung;
use App\Models\User;
use App\Services\SuratPerjanjianSewaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuratPerjanjianSewaTest extends TestCase
{
    use RefreshDatabase;

    private const SAMPLE_PNG_BASE64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    public function test_service_formats_terbilang_dates_days_and_duration_accurately(): void
    {
        $this->assertSame('nol', SuratPerjanjianSewaService::terbilang(0));
        $this->assertSame('satu juta', SuratPerjanjianSewaService::terbilang(1000000));
        $this->assertSame('satu juta dua ratus lima puluh ribu', SuratPerjanjianSewaService::terbilang(1250000));
        $this->assertSame('Rp 1.000.000 (satu juta rupiah)', SuratPerjanjianSewaService::formatBiayaTerbilang(1000000));

        $mulai = Carbon::parse('2024-10-09');
        $selesai = Carbon::parse('2024-10-10');
        $this->assertSame('Rabu s/d Kamis', SuratPerjanjianSewaService::formatHariRentang($mulai, $selesai));
        $this->assertSame('9 s/d 10 Oktober 2024', SuratPerjanjianSewaService::formatTanggalRentang($mulai, $selesai));
        $this->assertSame('2 (dua) hari', SuratPerjanjianSewaService::formatJangkaWaktu(2, 'Per Hari'));
    }

    public function test_admin_sarpras_creates_surat_kasubag_approves_and_kepala_signature_auto_attaches(): void
    {
        $kepala = User::factory()->create([
            'name'      => 'Rudi Syaifullah, S.Si, M.M',
            'nip'       => '197606272003121002',
            'role'      => 'kepalabpmp',
            'is_active' => true,
            'signature' => self::SAMPLE_PNG_BASE64,
        ]);

        $adminSarpras = User::factory()->create([
            'name'      => 'Admin Sarpras BPMP',
            'role'      => 'adminsarpras',
            'is_active' => true,
        ]);

        $kasubag = User::factory()->create([
            'name'      => 'Kasubag TU',
            'role'      => 'kasubag',
            'is_active' => true,
        ]);

        $gedung = Gedung::create([
            'nama_gedung'   => 'Aula Kelas Tilango',
            'lokasi'        => 'Tilongkabila',
            'luas_bangunan' => '120 m2',
            'tarif_sewa'    => 500000,
            'kapasitas'     => 60,
            'ketersediaan'  => 'Tersedia',
            'kategori'      => 'kelas',
        ]);

        // 1. Admin Sarpras membuat Surat Perjanjian Sewa manual (multi-baris BMN) dan teruskan ke Kasubag
        $storeRes = $this->actingAs($adminSarpras)->post(route('adminsarpras.peminjaman.store'), [
            'gedung_id'           => $gedung->id,
            'nomor_surat'         => '015/C7.30/LK.01.02/2024',
            'tanggal_surat'       => '2024-10-09',
            'nama_lengkap'        => 'Andi Isna Arifandi, S.Si, A.Pt',
            'nip_nik'             => '198307202009011001',
            'jabatan_pihak_kedua' => 'Ketua Tim Pencegahan dan Pemberdayaan Masyarakat',
            'instansi_lembaga'    => 'BNN Kabupaten Bone Bolango',
            'perioditas_sewa'     => 'Per Hari',
            'tanggal_pinjam'      => '2024-10-09',
            'tanggal_kembali'     => '2024-10-10',
            'total_pembayaran'    => 1000000,
            'status_pembayaran'   => 'belum_lunas',
            'tujuan_penggunaan'   => 'Pelaksanaan Kegiatan Monitoring dan Evaluasi Pelaksanaan Desa Bersih dari Narkoba (BERSINAR) Tahun 2024',
            'items_sewa'          => [
                ['jenis_bmn' => 'Ruang Kelas', 'jumlah_bmn' => 1, 'keterangan' => 'Aula Kelas Tilango'],
                ['jenis_bmn' => 'Asrama / Mess', 'jumlah_bmn' => 2, 'keterangan' => 'Wisma Cempaka'],
            ],
            'teruskan_kasubag'    => '1',
        ]);
        $storeRes->assertRedirect(route('adminsarpras.daftar-peminjaman'));

        $peminjaman = PeminjamanGedung::firstOrFail();
        $this->assertSame('diteruskan_kasubag', $peminjaman->status);
        $this->assertSame(2, $peminjaman->lama_peminjaman_hari);
        $this->assertSame('Ketua Tim Pencegahan dan Pemberdayaan Masyarakat', $peminjaman->jabatan_pihak_kedua);
        $this->assertCount(2, $peminjaman->items_sewa);

        // Halaman Admin Sarpras & Kasubag tampil baik dan memuat tombol baru serta tautan sidebar
        $adminPage = $this->actingAs($adminSarpras)->get(route('adminsarpras.daftar-peminjaman'));
        $adminPage->assertOk();
        $adminPage->assertSee('Peminjaman & Surat Sewa');
        $adminPage->assertSee('Laporan Peminjaman Gedung');
        $adminPage->assertSee('+ Buat Surat Perjanjian Sewa');
        $adminPage->assertSee('Surat Sewa');

        $kasubagPage = $this->actingAs($kasubag)->get(route('kasubag.persetujuan-peminjaman-gedung'));
        $kasubagPage->assertOk();
        $kasubagPage->assertSee('Peminjaman Gedung');
        $kasubagPage->assertSee(route('kasubag.persetujuan-peminjaman-gedung'), false);
        $kasubagPage->assertSee('Preview Surat Sewa');
        $kasubagPage->assertSee('Andi Isna Arifandi');

        // 2. Sebelum disetujui Kasubag: PDF bisa dipratinjau, tetapi TTD digital Kepala BPMP BELUM terpasang
        $beforeData = SuratPerjanjianSewaService::buildPdfViewData($peminjaman->fresh());
        $this->assertFalse($beforeData['isApproved']);
        $this->assertNull($beforeData['ttdKepala']);

        $htmlBefore = view('surat.peminjaman_gedung', $beforeData)->render();
        $this->assertStringContainsString('SURAT PERJANJIAN SEWA', $htmlBefore);
        $this->assertStringContainsString('015/C7.30/LK.01.02/2024', $htmlBefore);
        $this->assertStringContainsString($kepala->name, $htmlBefore);
        $this->assertStringContainsString($kepala->nip, $htmlBefore);
        $this->assertStringContainsString('PIHAK PERTAMA', $htmlBefore);
        $this->assertStringContainsString('PIHAK KEDUA', $htmlBefore);
        $this->assertStringContainsString('Ketua Tim Pencegahan dan Pemberdayaan Masyarakat', $htmlBefore);
        $this->assertStringContainsString('Wisma Cempaka', $htmlBefore);
        $this->assertStringContainsString('Rp 1.000.000 (satu juta rupiah)', $htmlBefore);
        $this->assertStringContainsString('9 s/d 10 Oktober 2024', $htmlBefore);
        $this->assertStringContainsString('2 (dua) hari', $htmlBefore);
        $this->assertStringNotContainsString(self::SAMPLE_PNG_BASE64, $htmlBefore);

        $kasubagPreviewPdf = $this->actingAs($kasubag)->get(route('kasubag.peminjaman-gedung.surat-perjanjian', $peminjaman->id));
        $kasubagPreviewPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $kasubagPreviewPdf->headers->get('content-type'));

        // 3. Kasubag menyetujui peminjaman
        $approveRes = $this->actingAs($kasubag)->postJson("/kasubag/peminjaman-gedung/{$peminjaman->id}/approve", [
            'komentar' => 'Disetujui untuk diproses surat sewa',
        ]);
        $approveRes->assertOk()->assertJson(['success' => true]);

        $peminjaman->refresh();
        $this->assertSame('disetujui_kasubag', $peminjaman->status);

        // 4. Setelah disetujui Kasubag: TTD digital Kepala BPMP OTOMATIS terpasang di Surat Perjanjian Sewa
        $afterData = SuratPerjanjianSewaService::buildPdfViewData($peminjaman);
        $this->assertTrue($afterData['isApproved']);
        $this->assertSame(self::SAMPLE_PNG_BASE64, $afterData['ttdKepala']);

        $htmlAfter = view('surat.peminjaman_gedung', $afterData)->render();
        $this->assertStringContainsString(self::SAMPLE_PNG_BASE64, $htmlAfter);

        $finalPdf = $this->actingAs($adminSarpras)->get(route('adminsarpras.peminjaman.generate-surat', $peminjaman->id));
        $finalPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $finalPdf->headers->get('content-type'));
    }

    public function test_admin_sarpras_can_complete_surat_data_for_ult_submission_and_pegawai_is_forbidden(): void
    {
        $adminSarpras = User::factory()->create(['role' => 'adminsarpras', 'is_active' => true]);
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);

        $ultRow = PeminjamanGedung::create([
            'nama_lengkap'      => 'Pemohon ULT',
            'nip_nik'           => '7503010101900001',
            'instansi_lembaga'  => 'Dinas Sosial',
            'kabupaten_kota'    => 'Bone Bolango',
            'fasilitas'         => 'ruang',
            'nama_fasilitas'    => 'Aula Utama',
            'tarif_per_hari'    => 750000,
            'tanggal_pinjam'    => '2026-11-10',
            'tanggal_kembali'   => '2026-11-11',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '16:00',
            'lama_peminjaman_hari' => 2,
            'total_pembayaran'  => 1500000,
            'tujuan_penggunaan' => 'Rapat koordinasi sosial',
            'status'            => 'pending',
        ]);

        // Lengkapi metadata surat via endpoint PUT JSON
        $saveRes = $this->actingAs($adminSarpras)->putJson(route('adminsarpras.peminjaman.save-surat', $ultRow->id), [
            'nomor_surat'         => '',
            'tanggal_surat'       => '2026-11-08',
            'jabatan_pihak_kedua' => 'Kepala Bidang Pemberdayaan',
            'perioditas_sewa'     => 'Per Hari',
            'tanggal_pinjam'      => '2026-11-10',
            'tanggal_kembali'     => '2026-11-12',
            'total_pembayaran'    => 2250000,
            'tujuan_penggunaan'   => 'Rapat koordinasi lintas bidang',
            'items_sewa'          => [
                ['jenis_bmn' => 'Ruang Pertemuan', 'jumlah_bmn' => 1, 'keterangan' => 'Aula Utama'],
            ],
        ]);
        $saveRes->assertOk()->assertJson(['success' => true]);

        $ultRow->refresh();
        $this->assertNull($ultRow->nomor_surat);
        $this->assertSame('Kepala Bidang Pemberdayaan', $ultRow->jabatan_pihak_kedua);
        $this->assertSame(3, $ultRow->lama_peminjaman_hari);

        $data = SuratPerjanjianSewaService::buildPdfViewData($ultRow);
        $this->assertSame('NIK', $data['nipLabelPihakKedua']);
        $this->assertStringContainsString('/C7.30/LK.01.02/2026', $data['nomorSuratHtml']);

        // Pegawai tidak boleh mengakses endpoint Surat Perjanjian Sewa Admin Sarpras maupun Kasubag
        $this->actingAs($pegawai)->post(route('adminsarpras.peminjaman.store'), [])->assertForbidden();
        $this->actingAs($pegawai)->put(route('adminsarpras.peminjaman.save-surat', $ultRow->id), [])->assertForbidden();
        $this->actingAs($pegawai)->get(route('adminsarpras.peminjaman.generate-surat', $ultRow->id))->assertForbidden();
        $this->actingAs($pegawai)->get(route('kasubag.peminjaman-gedung.surat-perjanjian', $ultRow->id))->assertForbidden();
    }
}
