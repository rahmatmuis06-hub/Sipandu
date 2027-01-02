<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileResponsiveViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_seven_roles_dashboards_and_key_pages_include_mobile_drawer_and_responsive_rules(): void
    {
        $cases = [
            ['pegawai', 'pegawai.dashboard'],
            ['pegawai', 'pegawai.peminjaman-barang'],
            ['pegawai', 'pegawai.permintaan-persediaan'],
            ['adminpersediaan', 'adminpersediaan.dashboard'],
            ['adminpersediaan', 'adminpersediaan.data-persediaan'],
            ['adminasettetap', 'adminasettetap.dashboard'],
            ['adminasettetap', 'adminasettetap.data-aset-tetap'],
            ['adminasettetap', 'adminasettetap.laporan-transaksi-masuk'],
            ['adminsarpras', 'adminsarpras.dashboard'],
            ['adminsarpras', 'adminsarpras.daftar-peminjaman'],
            ['kasubag', 'kasubag.dashboard'],
            ['kasubag', 'kasubag.monitoring-persediaan'],
            ['kepalabpmp', 'kepalabpmp.dashboard'],
            ['kepalabpmp', 'kepalabpmp.laporan'],
            ['superadmin', 'superadmin.dashboard'],
            ['superadmin', 'superadmin.manajemen-user'],
            ['superadmin', 'superadmin.log-aktivitas'],
        ];

        $users = [];

        foreach ($cases as [$role, $routeName]) {
            if (!isset($users[$role])) {
                $users[$role] = User::factory()->create(['role' => $role, 'is_active' => true]);
            }

            $response = $this->actingAs($users[$role])->get(route($routeName));
            $response->assertOk();

            $html = $response->getContent();
            $this->assertStringContainsString('<meta name="viewport"', $html, "Missing viewport on {$routeName}");
            $this->assertStringContainsString('id="mobileTopbar"', $html, "Missing mobileTopbar on {$routeName}");
            $this->assertStringContainsString('id="mobileMenuBtn"', $html, "Missing mobileMenuBtn on {$routeName}");
            $this->assertStringContainsString('<svg', $html, "Missing SVG icon on {$routeName}");
            $this->assertStringContainsString('@media (max-width: 1024px)', $html, "Missing 1024px breakpoint on {$routeName}");
            $this->assertStringContainsString('sipandu-table-scroll', $html, "Missing mobile table wrapper helper on {$routeName}");
        }
    }

    public function test_adminasettetap_laporan_has_single_sidebar_overlay_and_mobile_main_container(): void
    {
        $admin = User::factory()->create(['role' => 'adminasettetap', 'is_active' => true]);

        $response = $this->actingAs($admin)->get(route('adminasettetap.laporan'));
        $response->assertOk();

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'id="sidebarOverlay"'));
        $this->assertStringNotContainsString('id="sidebarToggle"', $html);
        $this->assertStringContainsString('sipandu-main', $html);
        $this->assertStringContainsString('sipandu-table-scroll', $html);
    }

    public function test_public_auth_and_standalone_pages_render_with_mobile_viewport_and_responsive_styles(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<meta name="viewport"', false)
            ->assertSee('overflow-x: hidden', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<meta name="viewport"', false)
            ->assertSee('overflow-x: hidden', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('<meta name="viewport"', false)
            ->assertSee('overflow-x: hidden', false);

        $adminPersediaan = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $this->actingAs($adminPersediaan)
            ->get(route('adminpersediaan.opname.index'))
            ->assertOk()
            ->assertSee('<meta name="viewport"', false)
            ->assertSee('html,body{overflow-x:hidden;max-width:100%}', false);

        $adminSarpras = User::factory()->create(['role' => 'adminsarpras', 'is_active' => true]);
        $this->actingAs($adminSarpras)
            ->get(route('adminsarpras.fasilitas-beranda.index'))
            ->assertOk()
            ->assertSee('<meta name="viewport"', false)
            ->assertSee('html,body{overflow-x:hidden;max-width:100%}', false);
    }
}
