<?php

namespace Tests\Feature;

use App\Models\AjuanMutasi;
use App\Models\AssetTetap;
use App\Models\DetailPeminjamanBarang;
use App\Models\MutasiBarang;
use App\Models\PeminjamanBarang;
use App\Models\PermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\User;
use App\Models\WaBotConfig;
use App\Models\WaMessageLog;
use App\Models\WaSession;
use App\Services\WaBot\WaBotSchemaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WaBotSubdomainAndFlowsTest extends TestCase
{
    use RefreshDatabase;

    private function seedUsersAndAssets(): array
    {
        $pegawai = User::factory()->create([
            'name' => 'Rahmat Pegawai',
            'username' => 'rahmat_pegawai',
            'role' => 'pegawai',
            'nomor_telepon' => '081244108821',
            'is_active' => true,
        ]);

        $adminAset = User::factory()->create([
            'name' => 'Admin Aset Tetap',
            'username' => 'admin_aset',
            'role' => 'adminasettetap',
            'nomor_telepon' => '+6281355201190',
            'is_active' => true,
        ]);

        $adminPersediaan = User::factory()->create([
            'name' => 'Admin Persediaan',
            'username' => 'admin_persediaan',
            'role' => 'adminpersediaan',
            'nomor_telepon' => '6281344001122',
            'is_active' => true,
        ]);

        $kasubag = User::factory()->create([
            'name' => 'Kasubag Umum',
            'username' => 'kasubag_umum',
            'role' => 'kasubag',
            'nomor_telepon' => '08114310202',
            'is_active' => true,
        ]);

        $superadmin = User::factory()->create([
            'name' => 'Super Admin',
            'username' => 'superadmin_test',
            'role' => 'superadmin',
            'nomor_telepon' => '08114320900',
            'is_active' => true,
        ]);

        foreach (['1', '2'] as $nup) {
            AssetTetap::create([
                'tanggal_input' => now()->toDateString(),
                'kode_barang' => '3050105010',
                'nup' => $nup,
                'nama_barang' => 'Proyektor Epson EB-X500',
                'merek' => 'Epson',
                'kategori' => 'MESIN PERALATAN KHUSUS TIK',
                'tanggal_perolehan' => '2025-01-10',
                'nilai_perolehan' => 8500000,
                'kondisi' => 'baik',
                'lokasi' => 'Gudang BMN',
                'jumlah' => 1,
                'status' => 'Tersedia',
            ]);
        }

        AssetTetap::create([
            'tanggal_input' => now()->toDateString(),
            'kode_barang' => '3050105002',
            'nup' => '12',
            'nama_barang' => 'AC Split Daikin 2PK',
            'merek' => 'Daikin',
            'kategori' => 'MESIN PERALATAN NON TIK',
            'tanggal_perolehan' => '2024-06-01',
            'nilai_perolehan' => 6500000,
            'kondisi' => 'baik',
            'lokasi' => 'Ruang Rapat Bandayo Daa',
            'jumlah' => 1,
            'status' => 'Tersedia',
        ]);

        Persediaan::create([
            'kode_kategori' => '101',
            'kategori' => 'ATK',
            'kode_barang' => 'ATK-001',
            'nama_barang' => 'Kertas HVS A4 80gr',
            'satuan' => 'Rim',
            'tanggal_masuk' => now()->toDateString(),
            'harga_satuan' => 55000,
            'harga_total' => 2750000,
            'jumlah' => 50,
        ]);

        return compact('pegawai', 'adminAset', 'adminPersediaan', 'kasubag', 'superadmin');
    }

    private function sendWebhookText(string $from, string $text, ?string $secret = null)
    {
        $payload = [
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'id' => 'wamid.' . uniqid(),
                            'from' => $from,
                            'type' => 'text',
                            'text' => ['body' => $text],
                        ]],
                    ],
                ]],
            ]],
        ];

        $raw = json_encode($payload);
        $headers = ['CONTENT_TYPE' => 'application/json'];
        if ($secret !== null) {
            $headers['X-Hub-Signature-256'] = 'sha256=' . hash_hmac('sha256', $raw, $secret);
        }

        return $this->call(
            'POST',
            '/api/whatsapp/webhook',
            [],
            [],
            [],
            $this->transformHeadersToServerVars($headers),
            $raw
        );
    }

    private function sendWebhookButton(string $from, string $buttonId, string $title, ?string $secret = null)
    {
        $payload = [
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'id' => 'wamid.' . uniqid(),
                            'from' => $from,
                            'type' => 'interactive',
                            'interactive' => [
                                'type' => 'button_reply',
                                'button_reply' => ['id' => $buttonId, 'title' => $title],
                            ],
                        ]],
                    ],
                ]],
            ]],
        ];

        $raw = json_encode($payload);
        $headers = ['CONTENT_TYPE' => 'application/json'];
        if ($secret !== null) {
            $headers['X-Hub-Signature-256'] = 'sha256=' . hash_hmac('sha256', $raw, $secret);
        }

        return $this->call(
            'POST',
            '/api/whatsapp/webhook',
            [],
            [],
            [],
            $this->transformHeadersToServerVars($headers),
            $raw
        );
    }

    public function test_main_dashboard_and_sidebar_do_not_expose_wa_bot_links(): void
    {
        $resHome = $this->get('/');
        $resHome->assertOk();
        $resHome->assertDontSee('/wa-bot', false);
        $resHome->assertDontSee('/api/whatsapp/webhook', false);

        $pegawai = User::factory()->create(['role' => 'pegawai', 'is_active' => true]);
        $resDash = $this->actingAs($pegawai)->get(route('pegawai.dashboard'));
        $resDash->assertOk();
        $resDash->assertDontSee('/wa-bot', false);
    }

    public function test_wa_bot_link_prefix_works_on_main_domain_and_can_be_disabled(): void
    {
        WaBotConfig::current()->update([
            'verify_token' => 'secret-verify-token',
            'app_secret' => 'meta-app-secret-key',
        ]);

        $this->get('/wa-bot')->assertOk()->assertSee('SIPANDU WhatsApp Bot Engine');
        $this->get('/wa-bot/console')->assertRedirect('/wa-bot');
        $this->get('/api/whatsapp/health')->assertOk()->assertJson(['status' => 'ok', 'prefix' => 'wa-bot']);

        $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=salah&hub_challenge=12345')
            ->assertStatus(403);
        $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=secret-verify-token&hub_challenge=998877')
            ->assertOk()
            ->assertSee('998877');

        // HMAC invalid harus 403
        $this->sendWebhookText('6281244108821', 'Menu', 'wrong-secret')->assertStatus(403);
        // HMAC valid harus 200
        $this->sendWebhookText('6281244108821', 'Menu', 'meta-app-secret-key')->assertOk();

        // Saklar darurat WA_BOT_ENABLED=false otomatis mematikan akses (404)
        config(['wabot.enabled' => false]);
        $this->get('/wa-bot')->assertNotFound();
        $this->get('/api/whatsapp/health')->assertNotFound();
    }

    public function test_full_peminjaman_multi_nup_and_approval_flow_via_wa_bot(): void
    {
        $users = $this->seedUsersAndAssets();
        $tgl1 = now()->addDay()->format('d/m/Y');
        $tgl2 = now()->addDays(2)->format('d/m/Y');

        // Pegawai melakukan chat peminjaman multi-NUP (NUP 1 dan 2)
        $this->sendWebhookText('6281244108821', '1')->assertOk();
        $this->sendWebhookText('6281244108821', 'Proyektor')->assertOk();
        $this->sendWebhookText('6281244108821', '1, 2')->assertOk();
        $this->sendWebhookText('6281244108821', "{$tgl1} - {$tgl2}; Rapat Evaluasi Program Mutu")->assertOk();
        $this->sendWebhookButton('6281244108821', 'confirm_pinjam', 'Konfirmasi Ajukan')->assertOk();

        $this->assertSame(1, PeminjamanBarang::count());
        $pjm = PeminjamanBarang::firstOrFail();
        $this->assertSame($users['pegawai']->id, $pjm->user_id);
        $this->assertSame('pending', $pjm->status);
        $this->assertSame(2, (int) $pjm->jumlah);
        $this->assertSame(2, DetailPeminjamanBarang::where('peminjaman_barang_id', $pjm->id)->count());

        // Coba pinjam NUP 1 pada tanggal bentrok oleh user lain -> harus ditolak bot
        $this->sendWebhookText('628114320900', '1')->assertOk();
        $this->sendWebhookText('628114320900', 'Proyektor')->assertOk();
        $this->sendWebhookText('628114320900', '1')->assertOk();
        $this->sendWebhookText('628114320900', "{$tgl1} - {$tgl2}; Bentrok Test")->assertOk();
        $this->assertSame(1, PeminjamanBarang::count());

        // Admin Aset Tetap meneruskan lewat tombol WA
        $this->sendWebhookButton('6281355201190', "wa_forward_pinjam:{$pjm->id}", 'Teruskan Kasubag')->assertOk();
        $this->assertSame('diteruskan_kasubag', $pjm->fresh()->status);

        // Kasubag menyetujui lewat tombol WA
        $this->sendWebhookButton('628114310202', "wa_approve_pinjam:{$pjm->id}", 'Setujui & Terbit BAST')->assertOk();
        $this->assertSame('disetujui', $pjm->fresh()->status);

        // Pegawai bisa unduh BAST dari link /wa-bot/bast/{id}
        $bastRes = $this->actingAs($users['pegawai'])->get("/wa-bot/bast/{$pjm->id}");
        $bastRes->assertOk();
        $bastRes->assertHeader('content-type', 'application/pdf');
    }

    public function test_full_mutasi_barang_flow_and_auto_location_update_via_wa_bot(): void
    {
        $this->seedUsersAndAssets();

        // Pegawai mengajukan mutasi AC Split Daikin NUP 12 ke Ruang SNT Lantai 2
        $this->sendWebhookText('6281244108821', '2')->assertOk();
        $this->sendWebhookText('6281244108821', '3050105002 NUP 12')->assertOk();
        $this->sendWebhookText('6281244108821', 'Ruang SNT Lantai 2')->assertOk();
        $this->sendWebhookText('6281244108821', 'Penataan ruang kerja SNT')->assertOk();
        $this->sendWebhookButton('6281244108821', 'confirm_mutasi', 'Kirim Ajuan Mutasi')->assertOk();

        $this->assertSame(1, AjuanMutasi::count());
        $ajuan = AjuanMutasi::firstOrFail();
        $this->assertSame('Ruang Rapat Bandayo Daa', $ajuan->lokasi_awal);
        $this->assertSame('Ruang SNT Lantai 2', $ajuan->lokasi_akhir);

        // Admin Aset Tetap menyetujui mutasi lewat WhatsApp
        $this->sendWebhookButton('6281355201190', "wa_approve_mutasi:{$ajuan->id}", 'Setujui Mutasi')->assertOk();

        $this->assertSame(1, MutasiBarang::count());
        $aset = AssetTetap::where('kode_barang', '3050105002')->where('nup', '12')->firstOrFail();
        $this->assertSame('Ruang SNT Lantai 2', $aset->lokasi);
    }

    public function test_full_permintaan_persediaan_multi_item_flow_via_wa_bot(): void
    {
        $this->seedUsersAndAssets();

        $this->sendWebhookText('6281244108821', '3')->assertOk();
        $this->sendWebhookText('6281244108821', '1 x 5')->assertOk();
        $this->sendWebhookText('6281244108821', 'Kebutuhan rapat bulanan')->assertOk();
        $this->sendWebhookButton('6281244108821', 'confirm_persediaan', 'Kirim Permintaan')->assertOk();

        $this->assertSame(1, PermintaanPersediaan::count());
        $prm = PermintaanPersediaan::firstOrFail();
        $this->assertSame('pending', $prm->status);

        // Admin Persediaan menyetujui via tombol WA -> stok turun dari 50 jadi 45
        $this->sendWebhookButton('6281344001122', "wa_approve_persediaan:{$prm->id}", 'Setujui & Potong Stok')->assertOk();

        $this->assertSame('disetujui', $prm->fresh()->status);
        $pers = Persediaan::where('kode_barang', 'ATK-001')->firstOrFail();
        $this->assertSame(45, (int) $pers->jumlah);
    }

    public function test_console_and_admin_panel_rbac_on_wa_bot_link(): void
    {
        $users = $this->seedUsersAndAssets();

        // Pegawai bisa buka /wa-bot/console, tidak bisa buka /wa-bot/admin
        $this->actingAs($users['pegawai'])->get('/wa-bot/console')->assertOk();
        $this->actingAs($users['pegawai'])->get('/wa-bot/admin')->assertStatus(403);

        // Superadmin bisa buka /wa-bot/admin dan simpan konfigurasi
        $this->actingAs($users['superadmin'])->get('/wa-bot/admin')->assertOk();
        $this->actingAs($users['superadmin'])
            ->post('/wa-bot/admin/config', [
                'mode' => 'hybrid',
                'bot_display_number' => '+62 811-4320-900',
                'verify_token' => 'token-baru-2026',
                'session_timeout_min' => 45,
                'is_active' => 1,
                'feature_peminjaman' => 1,
                'feature_mutasi' => 1,
                'feature_persediaan' => 1,
                'feature_approval_wa' => 1,
                'auto_approval_notif' => 1,
            ])
            ->assertRedirect();

        $this->assertSame('token-baru-2026', WaBotConfig::current()->verify_token);
        $this->assertGreaterThan(0, WaMessageLog::count());
        $this->assertGreaterThanOrEqual(0, WaSession::count());
    }

    public function test_wa_bot_console_auto_creates_tables_when_migration_has_not_been_run(): void
    {
        $users = $this->seedUsersAndAssets();

        Schema::dropIfExists('wa_message_logs');
        Schema::dropIfExists('wa_sessions');
        Schema::dropIfExists('wa_bot_configs');
        WaBotSchemaService::resetCache();

        $this->assertFalse(Schema::hasTable('wa_bot_configs'));
        $this->assertFalse(Schema::hasTable('wa_sessions'));
        $this->assertFalse(Schema::hasTable('wa_message_logs'));

        $this->actingAs($users['pegawai'])
            ->get('/wa-bot/console')
            ->assertOk()
            ->assertSee('SIPANDU WhatsApp Bot Console');

        $this->assertTrue(Schema::hasTable('wa_bot_configs'));
        $this->assertTrue(Schema::hasTable('wa_sessions'));
        $this->assertTrue(Schema::hasTable('wa_message_logs'));
    }
}
