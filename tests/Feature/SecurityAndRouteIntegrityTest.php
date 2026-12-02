<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityAndRouteIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_registered_controller_routes_point_to_existing_methods(): void
    {
        $broken = [];

        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            if (!str_contains($action, '@')) {
                continue;
            }

            [$controller, $method] = explode('@', $action, 2);
            if (!class_exists($controller) || !method_exists($controller, $method)) {
                $broken[] = sprintf(
                    '%s /%s [%s] => %s',
                    implode('|', $route->methods()),
                    $route->uri(),
                    $route->getName() ?? '-',
                    $action
                );
            }
        }

        $this->assertSame([], $broken, 'Ditemukan route yatim yang mengarah ke method controller tidak ada: ' . implode('; ', $broken));
    }

    public function test_clear_cache_endpoint_is_restricted_strictly_to_superadmin(): void
    {
        // Guest harus diarahkan ke login
        $this->get('/clear-cache')->assertRedirect(route('login'));

        // Seluruh role selain superadmin wajib ditolak 403
        $nonSuperadminRoles = [
            'pegawai',
            'adminpersediaan',
            'adminasettetap',
            'adminsarpras',
            'kasubag',
            'kepalabpmp',
        ];

        foreach ($nonSuperadminRoles as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($user)
                ->get('/clear-cache')
                ->assertStatus(403);
        }

        // Pastikan definisi route memang memasang middleware auth & role:superadmin
        $route = collect(Route::getRoutes()->getRoutes())->first(fn ($r) => $r->uri() === 'clear-cache');
        $this->assertNotNull($route);
        $middlewares = $route->gatherMiddleware();
        $this->assertContains('auth', $middlewares);
        $this->assertContains('role:superadmin', $middlewares);
    }

    public function test_homepage_and_superadmin_user_management_render_cleanly_without_dead_routes_or_tamu_role(): void
    {
        $this->get('/')->assertOk();

        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $manajemen = $this->actingAs($superadmin)->get(route('superadmin.manajemen-user'));
        $manajemen->assertOk();
        $manajemen->assertDontSee('.role-tamu', false);
    }

    public function test_tamu_controller_is_removed_and_pegawai_pengaturan_akun_has_no_tamu_route_references(): void
    {
        $this->assertFileDoesNotExist(app_path('Http/Controllers/TamuController.php'));
        $this->assertFalse(class_exists(\App\Http\Controllers\TamuController::class));
        $this->assertFalse(Route::has('tamu.dashboard'));
        $this->assertFalse(Route::has('tamu.peminjaman-gedung'));

        $pegawai = User::factory()->create([
            'role' => 'pegawai',
            'name' => 'Budi Pegawai',
            'username' => 'budi_pegawai',
            'is_active' => true,
        ]);

        $this->actingAs($pegawai);
        $html = view('pegawai.pengaturan_akun', ['pegawai' => $pegawai])->render();

        $this->assertStringContainsString(route('pegawai.dashboard'), $html);
        $this->assertStringContainsString(route('pegawai.peminjaman-barang'), $html);
        $this->assertStringContainsString('Role: Pegawai', $html);
        $this->assertStringContainsString('Budi Pegawai', $html);
        $this->assertStringNotContainsString('Role: Tamu', $html);
        $this->assertStringNotContainsString('tamu.dashboard', $html);
    }
}
