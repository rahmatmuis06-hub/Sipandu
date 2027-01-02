<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AssetTetap;
use App\Models\PermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_login_success_failed_inactive_and_logout_are_logged(): void
    {
        $activeUser = User::factory()->create([
            'name' => 'Operator Uji',
            'username' => 'operator.uji',
            'password' => Hash::make('Rahasia123!'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        $inactiveUser = User::factory()->create([
            'name' => 'Pegawai Nonaktif',
            'username' => 'nonaktif.uji',
            'password' => Hash::make('Rahasia123!'),
            'role' => 'pegawai',
            'is_active' => false,
        ]);

        // 1. Wrong password
        $this->post('/login', [
            'username' => 'operator.uji',
            'password' => 'SalahPassword',
        ])->assertSessionHasErrors('username');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'login_failed',
            'module' => 'auth',
            'user_username' => 'operator.uji',
        ]);

        // 2. Inactive account
        $this->post('/login', [
            'username' => 'nonaktif.uji',
            'password' => 'Rahasia123!',
        ])->assertSessionHasErrors('username');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'login_failed',
            'module' => 'auth',
            'user_id' => $inactiveUser->id,
        ]);

        // 3. Successful login
        $this->post('/login', [
            'username' => 'operator.uji',
            'password' => 'Rahasia123!',
        ])->assertRedirect(route('superadmin.dashboard'));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'login',
            'module' => 'auth',
            'user_id' => $activeUser->id,
            'user_role' => 'superadmin',
        ]);

        // 4. Logout
        $this->post('/logout')->assertRedirect('/login');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'logout',
            'module' => 'auth',
            'user_id' => $activeUser->id,
        ]);
    }

    public function test_model_crud_diff_semantic_action_and_password_masking(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Aset',
            'username' => 'admin.aset',
            'role' => 'adminasettetap',
            'is_active' => true,
        ]);

        $pegawai = User::factory()->create([
            'name' => 'Pegawai Pemohon',
            'username' => 'pegawai.pemohon',
            'role' => 'pegawai',
            'password' => Hash::make('Lama12345'),
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        // Create AssetTetap
        $aset = AssetTetap::create([
            'tanggal_input' => '2026-12-01',
            'kode_barang' => '3050101001',
            'nup' => '1',
            'nama_barang' => 'Laptop Auditor',
            'merek' => 'ThinkPad',
            'kategori' => 'Peralatan Elektronik',
            'tanggal_perolehan' => '2026-01-10',
            'nilai_perolehan' => 12500000,
            'kondisi' => 'baik',
            'lokasi' => 'Ruang TU',
            'jumlah' => 1,
            'status' => 'Tersedia',
        ]);

        $createdLog = ActivityLog::where('action', 'created')
            ->where('module', 'aset_tetap')
            ->where('subject_id', $aset->id)
            ->first();

        $this->assertNotNull($createdLog);
        $this->assertStringContainsString('Laptop Auditor', $createdLog->description);
        $this->assertSame('Ruang TU', $createdLog->changes['data']['lokasi'] ?? null);

        // Update only lokasi
        $aset->update(['lokasi' => 'Ruang Arsip']);

        $updatedLog = ActivityLog::where('action', 'updated')
            ->where('module', 'aset_tetap')
            ->where('subject_id', $aset->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($updatedLog);
        $this->assertArrayHasKey('lokasi', $updatedLog->changes['diff'] ?? []);
        $this->assertSame('Ruang TU', $updatedLog->changes['diff']['lokasi']['old']);
        $this->assertSame('Ruang Arsip', $updatedLog->changes['diff']['lokasi']['new']);
        $this->assertArrayNotHasKey('nama_barang', $updatedLog->changes['diff'] ?? []);

        // No-op save should not produce a log
        $countBefore = ActivityLog::count();
        $aset->save();
        $this->assertSame($countBefore, ActivityLog::count());

        // Semantic action: PermintaanPersediaan -> approved
        $persediaan = Persediaan::create([
            'kode_kategori' => 'ATK',
            'kategori' => 'Alat Tulis',
            'kode_barang' => '1010301001',
            'nama_barang' => 'Pulpen Uji',
            'satuan' => 'Buah',
            'tanggal_masuk' => '2026-12-01',
            'harga_satuan' => 5000,
            'harga_total' => 50000,
            'jumlah' => 10,
        ]);

        $permintaan = PermintaanPersediaan::create([
            'kode_barang' => '1010301001',
            'nama_barang' => 'Pulpen Uji',
            'persediaan_id' => $persediaan->id,
            'user_id' => $pegawai->id,
            'jumlah_diminta' => 2,
            'satuan' => 'Buah',
            'tanggal_permintaan' => '2026-12-05',
            'status' => 'pending',
        ]);

        $permintaan->update(['status' => 'disetujui', 'jumlah_disetujui' => 2]);

        $approvedLog = ActivityLog::where('action', 'approved')
            ->where('module', 'permintaan_persediaan')
            ->where('subject_id', $permintaan->id)
            ->first();

        $this->assertNotNull($approvedLog);
        $this->assertSame('disetujui', $approvedLog->changes['diff']['status']['new'] ?? null);

        // Password change masking
        $pegawai->update(['password' => Hash::make('RahasiaBaru999!')]);
        $userLog = ActivityLog::where('module', 'pengguna')
            ->where('subject_id', $pegawai->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($userLog);
        $this->assertSame('(terenkripsi)', $userLog->changes['diff']['password']['old'] ?? null);
        $this->assertSame('(diperbarui)', $userLog->changes['diff']['password']['new'] ?? null);
        $this->assertStringNotContainsString('RahasiaBaru999!', json_encode($userLog->changes));

        // Delete AssetTetap
        $asetId = $aset->id;
        $aset->delete();

        $deletedLog = ActivityLog::where('action', 'deleted')
            ->where('module', 'aset_tetap')
            ->where('subject_id', $asetId)
            ->first();

        $this->assertNotNull($deletedLog);
        $this->assertSame('Laptop Auditor', $deletedLog->changes['deleted']['nama_barang'] ?? null);
    }

    public function test_bulk_import_suppresses_per_row_logs_and_records_single_summary(): void
    {
        $admin = User::factory()->create([
            'role' => 'adminasettetap',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        // Direct withoutLogging check
        ActivityLogger::withoutLogging(function () {
            for ($i = 1; $i <= 3; $i++) {
                AssetTetap::create([
                    'tanggal_input' => '2026-12-01',
                    'kode_barang' => '305010109' . $i,
                    'nup' => (string) $i,
                    'nama_barang' => 'Silent Aset ' . $i,
                    'kategori' => 'Peralatan Elektronik',
                    'tanggal_perolehan' => '2026-01-10',
                    'nilai_perolehan' => 1000000,
                    'kondisi' => 'baik',
                    'lokasi' => 'Gudang',
                    'jumlah' => 1,
                    'status' => 'Tersedia',
                ]);
            }
        });

        $this->assertSame(0, ActivityLog::where('action', 'created')->count());

        // Real Excel import through AdminAsettetapController::importAset
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['kode_barang', 'nup', 'nama_barang', 'kategori', 'tanggal_perolehan', 'nilai_perolehan', 'kondisi', 'lokasi', 'jumlah', 'status'],
            ['3050102001', '1', 'Proyektor Import 1', 'Peralatan', '2026-02-01', 7500000, 'baik', 'Aula', 1, 'Tersedia'],
            ['3050102002', '2', 'Proyektor Import 2', 'Peralatan', '2026-02-01', 8000000, 'baik', 'Rapat', 1, 'Tersedia'],
        ]);

        $tempPath = tempnam(sys_get_temp_dir(), 'sipandu_import_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath);

        $uploadedFile = new UploadedFile(
            $tempPath,
            'import_aset_uji.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        try {
            $this->post(route('adminasettetap.data-aset-tetap.import'), [
                'file_excel' => $uploadedFile,
            ])->assertRedirect(route('adminasettetap.data-aset-tetap'));
        } finally {
            @unlink($tempPath);
        }

        $this->assertSame(0, ActivityLog::where('action', 'created')->count());
        $importLogs = ActivityLog::where('action', 'imported')->where('module', 'aset_tetap')->get();
        $this->assertCount(1, $importLogs);
        $this->assertSame(2, $importLogs->first()->changes['meta']['total_diproses'] ?? null);
    }

    public function test_export_middleware_logs_attachments_without_duplication_or_html_noise(): void
    {
        $superadmin = User::factory()->create([
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        $this->actingAs($superadmin);

        // Normal HTML page visit must NOT create any log
        $this->get(route('superadmin.kelola-data'))->assertOk();
        $this->assertSame(0, ActivityLog::count());

        // Backup JSON triggers explicit backup log & suppresses middleware duplicate
        $backupResp = $this->post(route('superadmin.kelola-data.backup'), [
            'kategori' => 'aset',
            'format' => 'json',
        ]);
        $backupResp->assertOk();

        $this->assertSame(1, ActivityLog::count());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'backup',
            'module' => 'sistem',
        ]);

        // Excel report download caught automatically once by LogExportActivity middleware
        $excelResp = $this->get(route('adminasettetap.data-bmn-keseluruhan.excel'));
        $excelResp->assertOk();

        $this->assertSame(2, ActivityLog::count());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'exported',
            'module' => 'aset_tetap',
        ]);
    }

    public function test_superadmin_can_filter_and_export_logs_while_other_roles_are_forbidden(): void
    {
        $superadmin = User::factory()->create([
            'name' => 'Super Admin Utama',
            'username' => 'super.utama',
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        $pegawai = User::factory()->create([
            'name' => 'Pegawai Biasa',
            'username' => 'pegawai.biasa',
            'role' => 'pegawai',
            'is_active' => true,
        ]);

        ActivityLog::create([
            'user_id' => $superadmin->id,
            'user_name' => $superadmin->name,
            'user_username' => $superadmin->username,
            'user_role' => 'superadmin',
            'action' => 'created',
            'module' => 'aset_tetap',
            'subject_label' => 'Laptop Dell Audit',
            'description' => 'Menambah Aset Tetap: Laptop Dell Audit',
            'ip_address' => '127.0.0.1',
            'created_at' => now()->subDay(),
        ]);

        ActivityLog::create([
            'user_id' => $pegawai->id,
            'user_name' => $pegawai->name,
            'user_username' => $pegawai->username,
            'user_role' => 'pegawai',
            'action' => 'login_failed',
            'module' => 'auth',
            'subject_label' => 'pegawai.biasa',
            'description' => 'Login gagal untuk username: pegawai.biasa',
            'ip_address' => '10.0.0.5',
            'created_at' => now(),
        ]);

        // Non-superadmin forbidden
        $this->actingAs($pegawai)
            ->get(route('superadmin.log-aktivitas'))
            ->assertForbidden();

        $this->actingAs($pegawai)
            ->get(route('superadmin.log-aktivitas.export'))
            ->assertForbidden();

        // Superadmin can view & filter
        $this->actingAs($superadmin)
            ->get(route('superadmin.log-aktivitas', [
                'module' => 'aset_tetap',
                'search' => 'Laptop Dell Audit',
            ]))
            ->assertOk()
            ->assertSee('Laptop Dell Audit')
            ->assertDontSee('Login gagal untuk username: pegawai.biasa');

        // Date range filter
        $today = now()->format('Y-m-d');
        $this->actingAs($superadmin)
            ->get(route('superadmin.log-aktivitas', [
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $today,
            ]))
            ->assertOk()
            ->assertSee('Login gagal untuk username: pegawai.biasa')
            ->assertDontSee('Laptop Dell Audit');

        // Export Excel
        $exportResponse = $this->actingAs($superadmin)
            ->get(route('superadmin.log-aktivitas.export', ['module' => 'aset_tetap']));

        $exportResponse->assertOk();
        $filePath = $exportResponse->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($filePath);
        $rows = $spreadsheet->getActiveSheet()->toArray();

        $this->assertSame('No', $rows[0][0]);
        $this->assertSame('Pengguna', $rows[0][2]);
        $this->assertCount(2, $rows); // Header + 1 filtered row
        $this->assertSame('Laptop Dell Audit', $rows[1][7]);

        // Exactly 1 export log added
        $this->assertSame(1, ActivityLog::where('action', 'exported')->where('module', 'sistem')->count());
    }

    public function test_prune_endpoint_and_artisan_command_remove_only_older_logs(): void
    {
        $superadmin = User::factory()->create([
            'password' => Hash::make('OperatorPass123!'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        ActivityLog::create([
            'user_id' => $superadmin->id,
            'user_name' => $superadmin->name,
            'user_role' => 'superadmin',
            'action' => 'login',
            'module' => 'auth',
            'description' => 'Log lama 8 bulan',
            'created_at' => now()->subMonths(8),
        ]);

        ActivityLog::create([
            'user_id' => $superadmin->id,
            'user_name' => $superadmin->name,
            'user_role' => 'superadmin',
            'action' => 'login',
            'module' => 'auth',
            'description' => 'Log baru 10 hari',
            'created_at' => now()->subDays(10),
        ]);

        // Wrong operator password rejected
        $this->actingAs($superadmin)
            ->post(route('superadmin.log-aktivitas.prune'), [
                'retention_months' => 6,
                'password_operator' => 'SalahPassword!',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('activity_logs', ['description' => 'Log lama 8 bulan']);

        // Valid operator password prunes logs > 6 months
        $this->actingAs($superadmin)
            ->post(route('superadmin.log-aktivitas.prune'), [
                'retention_months' => 6,
                'password_operator' => 'OperatorPass123!',
            ])
            ->assertRedirect(route('superadmin.log-aktivitas'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('activity_logs', ['description' => 'Log lama 8 bulan']);
        $this->assertDatabaseHas('activity_logs', ['description' => 'Log baru 10 hari']);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'purged',
            'module' => 'sistem',
        ]);

        // Artisan command activity-log:prune
        ActivityLog::create([
            'user_id' => $superadmin->id,
            'user_name' => $superadmin->name,
            'user_role' => 'superadmin',
            'action' => 'login',
            'module' => 'auth',
            'description' => 'Log artisan 9 bulan',
            'created_at' => now()->subMonths(9),
        ]);

        $this->artisan('activity-log:prune', ['--months' => 6])
            ->assertExitCode(0);

        $this->assertDatabaseMissing('activity_logs', ['description' => 'Log artisan 9 bulan']);
        $this->assertDatabaseHas('activity_logs', ['description' => 'Log baru 10 hari']);
    }
}
