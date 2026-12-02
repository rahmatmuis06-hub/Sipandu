<?php

namespace Tests\Feature;

use App\Models\DetailPermintaanPersediaan;
use App\Models\Gedung;
use App\Models\PeminjamanBarang;
use App\Models\PeminjamanGedung;
use App\Models\PeminjamanKendaraan;
use App\Models\PengembalianKendaraan;
use App\Models\PermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\TransaksiKeluarPersediaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalSyncAndIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private function createPersediaan(int $jumlah = 20): Persediaan
    {
        return Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori' => 'Alat Tulis Kantor',
            'kode_barang' => 'ATK-001',
            'nama_barang' => 'Kertas HVS A4',
            'satuan' => 'Rim',
            'tanggal_masuk' => now()->subDays(5)->toDateString(),
            'harga_satuan' => 50000,
            'harga_total' => 50000 * $jumlah,
            'jumlah' => $jumlah,
        ]);
    }

    private function createGedung(): Gedung
    {
        return Gedung::create([
            'nama_gedung' => 'Aula Utama BPMP',
            'lokasi' => 'Lantai 1',
            'luas_bangunan' => 300,
            'tarif_sewa' => 500000,
            'kapasitas' => 150,
            'ketersediaan' => 'tersedia',
            'kategori' => 'ruang',
        ]);
    }

    private function createPeminjamanGedung(User $pegawai, Gedung $gedung, string $status = 'pending'): PeminjamanGedung
    {
        return PeminjamanGedung::create([
            'user_id' => $pegawai->id,
            'gedung_id' => $gedung->id,
            'nama_lengkap' => $pegawai->name,
            'nip_nik' => '199001012020011001',
            'instansi_lembaga' => 'BPMP Gorontalo',
            'kabupaten_kota' => 'Kota Gorontalo',
            'fasilitas' => 'Sound System, AC',
            'nama_fasilitas' => 'Aula Utama BPMP',
            'tarif_per_hari' => 500000,
            'tanggal_pinjam' => now()->addDays(2)->toDateString(),
            'tanggal_kembali' => now()->addDays(3)->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '16:00',
            'lama_peminjaman_hari' => 2,
            'jumlah_peserta' => 50,
            'total_pembayaran' => 1000000,
            'tujuan_penggunaan' => 'Rapat Koordinasi Tahunan',
            'status' => $status,
        ]);
    }

    public function test_duplicate_submission_token_prevents_double_pegawai_request_and_frees_on_validation_error(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $persediaan = $this->createPersediaan(20);
        $token = 'tok-pegawai-req-0001-unique';

        // 1. Validation error must NOT consume the submission token (user can fix and resubmit)
        $invalidResponse = $this->actingAs($pegawai)->post(route('pegawai.permintaan-persediaan.store'), [
            '_submission_token' => $token,
            'items' => [
                ['persediaan_id' => $persediaan->id, 'jumlah_diminta' => 2],
            ],
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => '',
        ]);
        $invalidResponse->assertSessionHasErrors('tujuan_penggunaan');
        $this->assertSame(0, PermintaanPersediaan::count());

        // 2. Valid submission with the same token succeeds
        $validPayload = [
            '_submission_token' => $token,
            'items' => [
                ['persediaan_id' => $persediaan->id, 'jumlah_diminta' => 3],
            ],
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => 'Kebutuhan cetak laporan kegiatan',
        ];
        $firstSuccess = $this->actingAs($pegawai)->post(route('pegawai.permintaan-persediaan.store'), $validPayload);
        $firstSuccess->assertRedirect();
        $firstSuccess->assertSessionHasNoErrors();
        $this->assertSame(1, PermintaanPersediaan::count());

        // 3. Network retry / double-submit with identical token is blocked cleanly
        $duplicateAttempt = $this->actingAs($pegawai)->post(route('pegawai.permintaan-persediaan.store'), $validPayload);
        $duplicateAttempt->assertRedirect();
        $duplicateAttempt->assertSessionHas('info');
        $this->assertSame(1, PermintaanPersediaan::count());
    }

    public function test_duplicate_idempotency_header_returns_409_for_ajax_json_requests(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $adminSarpras = User::factory()->create(['role' => 'adminsarpras', 'is_active' => true]);
        $gedung = $this->createGedung();
        $peminjaman = $this->createPeminjamanGedung($pegawai, $gedung, 'pending');

        $idempotencyKey = 'idem-sarpras-forward-001';

        $first = $this->actingAs($adminSarpras)
            ->withHeader('X-Idempotency-Key', $idempotencyKey)
            ->postJson("/adminsarpras/peminjaman/{$peminjaman->id}/forward", [
                'komentar' => 'Layak diteruskan ke Kasubag',
            ]);
        $first->assertOk()->assertJson(['success' => true]);
        $this->assertSame('diteruskan_kasubag', $peminjaman->fresh()->status);

        $second = $this->actingAs($adminSarpras)
            ->withHeader('X-Idempotency-Key', $idempotencyKey)
            ->postJson("/adminsarpras/peminjaman/{$peminjaman->id}/forward", [
                'komentar' => 'Layak diteruskan ke Kasubag',
            ]);
        $second->assertStatus(409)->assertJson([
            'success' => false,
            'duplicate' => true,
        ]);
    }

    public function test_admin_persediaan_and_kasubag_double_approval_cannot_deduct_stock_twice(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $adminPersediaan = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);
        $persediaan = $this->createPersediaan(20);

        // Scenario A: Admin Persediaan directly approves single-item permintaan twice (no token — tests DB lock guard directly)
        $permintaanA = PermintaanPersediaan::create([
            'user_id' => $pegawai->id,
            'persediaan_id' => $persediaan->id,
            'kode_barang' => $persediaan->kode_barang,
            'nama_barang' => $persediaan->nama_barang,
            'jumlah_diminta' => 5,
            'satuan' => $persediaan->satuan,
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => 'Rapat evaluasi',
            'status' => 'pending',
        ]);

        $approveA1 = $this->actingAs($adminPersediaan)->post(route('adminpersediaan.review-permintaan', $permintaanA->id), [
            'action' => 'setuju',
            'jumlah_disetujui' => 5,
        ]);
        $approveA1->assertRedirect();
        $approveA1->assertSessionHas('success');
        $this->assertSame('disetujui', $permintaanA->fresh()->status);
        $this->assertSame(15, (int) $persediaan->fresh()->jumlah);
        $this->assertSame(1, TransaksiKeluarPersediaan::count());

        // Second approval attempt on already-approved permintaan MUST fail & keep stock untouched
        $approveA2 = $this->actingAs($adminPersediaan)->post(route('adminpersediaan.review-permintaan', $permintaanA->id), [
            'action' => 'setuju',
            'jumlah_disetujui' => 5,
        ]);
        $approveA2->assertRedirect();
        $approveA2->assertSessionHas('error');
        $this->assertSame('disetujui', $permintaanA->fresh()->status);
        $this->assertSame(15, (int) $persediaan->fresh()->jumlah);
        $this->assertSame(1, TransaksiKeluarPersediaan::count());

        // Scenario B: Kasubag approves a diteruskan_kasubag multi-item permintaan twice
        $permintaanB = PermintaanPersediaan::create([
            'user_id' => $pegawai->id,
            'persediaan_id' => $persediaan->id,
            'kode_barang' => $persediaan->kode_barang,
            'nama_barang' => $persediaan->nama_barang,
            'jumlah_diminta' => 5,
            'satuan' => $persediaan->satuan,
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => 'Workshop',
            'status' => 'diteruskan_kasubag',
        ]);
        DetailPermintaanPersediaan::create([
            'permintaan_persediaan_id' => $permintaanB->id,
            'persediaan_id' => $persediaan->id,
            'kode_barang' => $persediaan->kode_barang,
            'nama_barang' => $persediaan->nama_barang,
            'satuan' => $persediaan->satuan,
            'jumlah_diminta' => 5,
            'jumlah_disetujui' => 4,
        ]);

        $approveB1 = $this->actingAs($kasubag)->post(route('kasubag.approve-permintaan', $permintaanB->id), [
            'action' => 'setuju',
            'tanggal_penerimaan' => now()->toDateString(),
        ]);
        $approveB1->assertRedirect();
        $approveB1->assertSessionHas('success');
        $this->assertSame('disetujui', $permintaanB->fresh()->status);
        $this->assertSame(11, (int) $persediaan->fresh()->jumlah);
        $this->assertSame(2, TransaksiKeluarPersediaan::count());

        // Second Kasubag approval attempt MUST NOT deduct stock again or create duplicate keluar
        $approveB2 = $this->actingAs($kasubag)->post(route('kasubag.approve-permintaan', $permintaanB->id), [
            'action' => 'setuju',
            'tanggal_penerimaan' => now()->toDateString(),
        ]);
        $approveB2->assertRedirect();
        $approveB2->assertSessionHas('error');
        $this->assertSame('disetujui', $permintaanB->fresh()->status);
        $this->assertSame(11, (int) $persediaan->fresh()->jumlah);
        $this->assertSame(2, TransaksiKeluarPersediaan::count());
    }

    public function test_admin_asettetap_and_kasubag_double_review_and_return_verification_are_blocked(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $adminAset = User::factory()->create(['role' => 'adminasettetap', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);

        $pinjamBarang = PeminjamanBarang::create([
            'user_id' => $pegawai->id,
            'nama_barang' => 'Proyektor Epson',
            'kode_barang' => 'BRG-010',
            'nup' => '1',
            'kategori' => 'Elektronik',
            'merek' => 'Epson',
            'jumlah' => 1,
            'deskripsi_peruntukan' => 'Rapat bidang',
            'request_date' => now(),
            'tanggal_peminjaman' => now()->addDay()->toDateString(),
            'tanggal_pengembalian' => now()->addDays(2)->toDateString(),
            'status' => 'pending',
        ]);

        // Admin forwards barang
        $res1 = $this->actingAs($adminAset)->post(route('adminasettetap.peminjaman-barang.review', $pinjamBarang->id), [
            'action' => 'teruskan',
        ]);
        $res1->assertRedirect();
        $this->assertSame('diteruskan_kasubag', $pinjamBarang->fresh()->status);

        // Stale retry trying to reject already-forwarded barang MUST be blocked
        $res2 = $this->actingAs($adminAset)->post(route('adminasettetap.peminjaman-barang.review', $pinjamBarang->id), [
            'action' => 'tolak',
            'komentar' => 'Klik ganda tertunda',
        ]);
        $res2->assertRedirect();
        $res2->assertSessionHas('error');
        $this->assertSame('diteruskan_kasubag', $pinjamBarang->fresh()->status);

        // Kasubag approves barang
        $k1 = $this->actingAs($kasubag)->post(route('kasubag.peminjaman-barang.approve', $pinjamBarang->id), [
            'action' => 'setuju',
        ]);
        $k1->assertRedirect();
        $this->assertSame('disetujui', $pinjamBarang->fresh()->status);

        // Kasubag stale retry trying to reject already-approved barang MUST be blocked
        $k2 = $this->actingAs($kasubag)->post(route('kasubag.peminjaman-barang.approve', $pinjamBarang->id), [
            'action' => 'tolak',
        ]);
        $k2->assertRedirect();
        $k2->assertSessionHas('error');
        $this->assertSame('disetujui', $pinjamBarang->fresh()->status);

        // Return verification double-submit check for kendaraan
        $pinjamKendaraan = PeminjamanKendaraan::create([
            'user_id' => $pegawai->id,
            'nama_barang' => 'Toyota Avanza',
            'kode_barang' => 'KND-201',
            'nup' => '1',
            'merek' => 'Toyota',
            'nomor_polisi_saat_pinjam' => 'DM 1111 AA',
            'jumlah' => 1,
            'deskripsi_peruntukan' => 'Dinas luar',
            'request_date' => now(),
            'tanggal_peminjaman' => now()->subDays(2)->toDateString(),
            'tanggal_pengembalian' => now()->toDateString(),
            'status' => 'proses_pengembalian',
        ]);
        $pengembalian = PengembalianKendaraan::create([
            'peminjaman_kendaraan_id' => $pinjamKendaraan->id,
            'user_id' => $pegawai->id,
            'tanggal_pengembalian_aktual' => now(),
            'kondisi_kendaraan' => 'baik',
            'catatan' => 'Bersih',
            'status_pengembalian' => 'lengkap',
            'status_verifikasi' => 'pending',
        ]);

        $v1 = $this->actingAs($adminAset)->post(route('adminasettetap.pengembalian-kendaraan.verifikasi', $pengembalian->id), [
            'status_verifikasi' => 'diterima',
            'komentar_admin' => 'Kondisi baik',
        ]);
        $v1->assertRedirect();
        $this->assertSame('diterima', $pengembalian->fresh()->status_verifikasi);
        $this->assertSame('dikembalikan', $pinjamKendaraan->fresh()->status);

        // Second verification attempt MUST be blocked and NOT overwrite diterima -> ditolak
        $v2 = $this->actingAs($adminAset)->post(route('adminasettetap.pengembalian-kendaraan.verifikasi', $pengembalian->id), [
            'status_verifikasi' => 'ditolak',
            'komentar_admin' => 'Retry jaringan',
        ]);
        $v2->assertRedirect();
        $v2->assertSessionHas('error');
        $this->assertSame('diterima', $pengembalian->fresh()->status_verifikasi);
        $this->assertSame('dikembalikan', $pinjamKendaraan->fresh()->status);
    }

    public function test_admin_sarpras_and_kasubag_gedung_cannot_overwrite_already_approved_loan(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $adminSarpras = User::factory()->create(['role' => 'adminsarpras', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);
        $gedung = $this->createGedung();
        $peminjaman = $this->createPeminjamanGedung($pegawai, $gedung, 'pending');

        // Forward once succeeds, second forward returns 400
        $this->actingAs($adminSarpras)
            ->postJson("/adminsarpras/peminjaman/{$peminjaman->id}/forward", ['komentar' => 'OK'])
            ->assertOk();
        $this->actingAs($adminSarpras)
            ->postJson("/adminsarpras/peminjaman/{$peminjaman->id}/forward", ['komentar' => 'Duplicate'])
            ->assertStatus(400);

        // Kasubag approves once succeeds
        $this->actingAs($kasubag)
            ->postJson("/kasubag/peminjaman-gedung/{$peminjaman->id}/approve", ['komentar' => 'Disetujui'])
            ->assertOk();
        $this->assertSame('disetujui_kasubag', $peminjaman->fresh()->status);

        // Neither Kasubag nor Admin Sarpras can overwrite an already-approved loan
        $this->actingAs($kasubag)
            ->postJson("/kasubag/peminjaman-gedung/{$peminjaman->id}/reject", ['komentar' => 'Klik ganda'])
            ->assertStatus(400);
        $this->actingAs($adminSarpras)
            ->postJson("/adminsarpras/peminjaman/{$peminjaman->id}/reject", ['komentar' => 'Halaman lama'])
            ->assertStatus(400);
        $this->assertSame('disetujui_kasubag', $peminjaman->fresh()->status);
    }

    public function test_authenticated_html_pages_return_no_store_cache_headers_and_sync_script(): void
    {
        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);

        $response = $this->actingAs($pegawai)->get(route('pegawai.permintaan-persediaan'));
        $response->assertOk();

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertSame('no-cache', strtolower((string) $response->headers->get('Pragma')));

        $response->assertSee('/api/sync/status-signature', false);
        $response->assertSee('_submission_token', false);
    }

    public function test_sync_status_signature_updates_immediately_for_both_pegawai_and_approvers_and_isolates_pegawai(): void
    {
        $pegawaiA = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $pegawaiB = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $adminPersediaan = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);
        $persediaan = $this->createPersediaan(20);

        $sigA0 = $this->actingAs($pegawaiA)->getJson(route('sync.status-signature'))->assertOk()->json('signature');
        $sigB0 = $this->actingAs($pegawaiB)->getJson(route('sync.status-signature'))->assertOk()->json('signature');
        $sigAdmin0 = $this->actingAs($adminPersediaan)->getJson(route('sync.status-signature'))->assertOk()->json('signature');
        $sigKasubag0 = $this->actingAs($kasubag)->getJson(route('sync.status-signature'))->assertOk()->json('signature');

        // Pegawai A creates a request
        $permintaan = PermintaanPersediaan::create([
            'user_id' => $pegawaiA->id,
            'persediaan_id' => $persediaan->id,
            'kode_barang' => $persediaan->kode_barang,
            'nama_barang' => $persediaan->nama_barang,
            'jumlah_diminta' => 2,
            'satuan' => $persediaan->satuan,
            'tanggal_permintaan' => now()->toDateString(),
            'tujuan_penggunaan' => 'Sinkronisasi real-time',
            'status' => 'pending',
        ]);

        $sigA1 = $this->actingAs($pegawaiA)->getJson(route('sync.status-signature'))->assertOk()->json('signature');
        $sigB1 = $this->actingAs($pegawaiB)->getJson(route('sync.status-signature'))->assertOk()->json('signature');
        $sigAdmin1 = $this->actingAs($adminPersediaan)->getJson(route('sync.status-signature'))->assertOk()->json('signature');
        $sigKasubag1 = $this->actingAs($kasubag)->getJson(route('sync.status-signature'))->assertOk()->json('signature');

        $this->assertNotSame($sigA0, $sigA1, 'Signature Pegawai A harus berubah saat pengajuan dibuat');
        $this->assertSame($sigB0, $sigB1, 'Signature Pegawai B tidak boleh terpengaruh pengajuan Pegawai A');
        $this->assertNotSame($sigAdmin0, $sigAdmin1, 'Signature Admin Persediaan harus berubah saat ada pengajuan baru');
        $this->assertNotSame($sigKasubag0, $sigKasubag1, 'Signature Kasubag harus berubah saat ada pengajuan baru');

        // Admin Persediaan approves Pegawai A's request (even within the same second!)
        $this->actingAs($adminPersediaan)->post(route('adminpersediaan.review-permintaan', $permintaan->id), [
            'action' => 'setuju',
            'jumlah_disetujui' => 2,
        ])->assertRedirect();

        $sigA2 = $this->actingAs($pegawaiA)->getJson(route('sync.status-signature'))->assertOk()->json('signature');
        $sigB2 = $this->actingAs($pegawaiB)->getJson(route('sync.status-signature'))->assertOk()->json('signature');
        $sigAdmin2 = $this->actingAs($adminPersediaan)->getJson(route('sync.status-signature'))->assertOk()->json('signature');
        $sigKasubag2 = $this->actingAs($kasubag)->getJson(route('sync.status-signature'))->assertOk()->json('signature');

        $this->assertNotSame($sigA1, $sigA2, 'Signature Pegawai A harus langsung berubah saat pengajuan disetujui');
        $this->assertSame($sigB1, $sigB2, 'Signature Pegawai B tetap tidak berubah');
        $this->assertNotSame($sigAdmin1, $sigAdmin2, 'Signature Admin Persediaan harus berubah agar tab approver lain ikut sinkron');
        $this->assertNotSame($sigKasubag1, $sigKasubag2, 'Signature Kasubag harus ikut berubah saat status berubah');
    }
}
