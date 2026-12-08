<?php

namespace Tests\Feature;

use App\Models\Persediaan;
use App\Models\PersediaanBatch;
use App\Models\TransaksiKeluarPersediaan;
use App\Models\TransaksiMasukPersediaan;
use App\Models\User;
use App\Services\PersediaanBatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiKeluarFifoMultiPriceTest extends TestCase
{
    use RefreshDatabase;

    private function seedTwoPriceBatches(float $harga1 = 50000, int $qty1 = 5, float $harga2 = 60000, int $qty2 = 5): Persediaan
    {
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);

        $persediaan = Persediaan::create([
            'kode_barang'   => 'FIFO-001',
            'nama_barang'   => 'Kertas HVS A4 FIFO',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'satuan'        => 'Rim',
            'jumlah'        => $qty1,
            'harga_satuan'  => $harga1,
            'harga_total'   => $qty1 * $harga1,
            'tanggal_masuk' => '2026-01-10',
        ]);

        PersediaanBatchService::recordInitialBatch($persediaan);

        $masuk = TransaksiMasukPersediaan::create([
            'tanggal_input' => '2026-02-10',
            'kode_kategori' => 'ATK',
            'kategori'      => 'Alat Tulis Kantor',
            'kode_barang'   => 'FIFO-001',
            'nama_barang'   => 'Kertas HVS A4 FIFO',
            'jumlah_masuk'  => $qty2,
            'satuan'        => 'Rim',
            'harga_satuan'  => $harga2,
            'total'         => $qty2 * $harga2,
            'user_id'       => $admin->id,
        ]);

        PersediaanBatchService::recordTransaksiMasuk($masuk);
        PersediaanBatchService::recalculatePersediaan($persediaan->fresh());

        return $persediaan->fresh();
    }

    public function test_fifo_enabled_transaksi_keluar_displays_multiple_prices_across_views_and_pdfs(): void
    {
        PersediaanBatchService::setFifoEnabled(true);

        $persediaan = $this->seedTwoPriceBatches(50000, 5, 60000, 5);
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);
        $kepala = User::factory()->create(['role' => 'kepalabpmp', 'is_active' => true]);

        $tglKeluar = now()->toDateString();

        $storeRes = $this->actingAs($admin)->post(route('adminpersediaan.transaksi-keluar.store'), [
            'tanggal_input' => $tglKeluar,
            'persediaan_id' => $persediaan->id,
            'jumlah_keluar' => 8,
            'harga'         => 53750,
            'keterangan'    => 'Distribusi rapat triwulan',
        ]);

        $storeRes->assertRedirect(route('adminpersediaan.transaksi-keluar'));
        $storeRes->assertSessionHasNoErrors();

        $this->assertSame(1, TransaksiKeluarPersediaan::count());
        $trx = TransaksiKeluarPersediaan::firstOrFail();

        $this->assertSame(8, (int) $trx->jumlah_keluar);
        $this->assertEqualsWithDelta(430000.0, (float) $trx->total, 0.01);
        $this->assertIsArray($trx->batch_alokasi);
        $this->assertCount(2, $trx->batch_alokasi);
        $this->assertArrayHasKey('tanggal_masuk', $trx->batch_alokasi[0]);
        $this->assertSame('2026-01-10', $trx->batch_alokasi[0]['tanggal_masuk']);
        $this->assertSame('2026-02-10', $trx->batch_alokasi[1]['tanggal_masuk']);

        $groups = $trx->getFifoPriceGroups();
        $this->assertCount(2, $groups);
        $this->assertTrue($trx->hasMultipleFifoPrices());
        $this->assertSame(5, $groups[0]['qty']);
        $this->assertEqualsWithDelta(50000.0, $groups[0]['harga_satuan'], 0.01);
        $this->assertEqualsWithDelta(250000.0, $groups[0]['subtotal'], 0.01);
        $this->assertSame(3, $groups[1]['qty']);
        $this->assertEqualsWithDelta(60000.0, $groups[1]['harga_satuan'], 0.01);
        $this->assertEqualsWithDelta(180000.0, $groups[1]['subtotal'], 0.01);

        // 1. Halaman Transaksi Keluar Admin Persediaan
        $indexRes = $this->actingAs($admin)->get(route('adminpersediaan.transaksi-keluar'));
        $indexRes->assertOk();
        $indexRes->assertSee('FIFO (2 Harga)');
        $indexRes->assertSee('Rp 50.000');
        $indexRes->assertSee('Rp 60.000');
        $indexRes->assertSee('Rp 250.000');
        $indexRes->assertSee('Rp 180.000');
        $indexRes->assertSee('Rp 430.000');

        // 2. Endpoint JSON Show Detail Transaksi Keluar
        $showRes = $this->actingAs($admin)->getJson(route('adminpersediaan.transaksi-keluar.show', $trx));
        $showRes->assertOk()
            ->assertJsonPath('fifo_enabled', true)
            ->assertJsonCount(2, 'fifo_price_groups');

        // 3. Laporan Transaksi Keluar Admin Persediaan (Web & PDF)
        $laporanRes = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-keluar'));
        $laporanRes->assertOk();
        $laporanRes->assertSee('FIFO (2 Harga)');
        $laporanRes->assertSee('Rp 50.000');
        $laporanRes->assertSee('Rp 60.000');
        $laporanRes->assertSee('Rp 250.000');
        $laporanRes->assertSee('Rp 180.000');

        $laporanPdfRes = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-keluar.pdf'));
        $laporanPdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $laporanPdfRes->headers->get('content-type'));

        // 4. Halaman Monitoring & Laporan Transaksi Keluar Kasubag (Web & PDF)
        $kasubagIdx = $this->actingAs($kasubag)->get(route('kasubag.transaksi-keluar', ['sumber' => 'persediaan']));
        $kasubagIdx->assertOk();
        $kasubagIdx->assertSee('FIFO (2 Harga)');
        $kasubagIdx->assertSee('Rp 50.000');
        $kasubagIdx->assertSee('Rp 60.000');

        $kasubagLap = $this->actingAs($kasubag)->get(route('kasubag.laporan-transaksi-keluar', [
            'mode'   => 'detail',
            'sumber' => 'persediaan',
        ]));
        $kasubagLap->assertOk();
        $kasubagLap->assertSee('FIFO (2 Harga)');
        $kasubagLap->assertSee('Rp 50.000');
        $kasubagLap->assertSee('Rp 60.000');

        $kasubagPdf = $this->actingAs($kasubag)->get(route('kasubag.laporan-transaksi-keluar.pdf', [
            'mode'   => 'detail',
            'sumber' => 'persediaan',
        ]));
        $kasubagPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $kasubagPdf->headers->get('content-type'));

        // 5. Laporan Persediaan Kepala BPMP (PDF)
        $kepalaPdf = $this->actingAs($kepala)->get(route('kepalabpmp.laporan.download-persediaan', [
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date'   => now()->endOfMonth()->toDateString(),
        ]));
        $kepalaPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $kepalaPdf->headers->get('content-type'));
    }

    public function test_updating_fifo_transaksi_keluar_from_two_prices_to_one_price_recalculates_groups_and_batches(): void
    {
        PersediaanBatchService::setFifoEnabled(true);

        $persediaan = $this->seedTwoPriceBatches(50000, 5, 60000, 5);
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);

        $this->actingAs($admin)->post(route('adminpersediaan.transaksi-keluar.store'), [
            'tanggal_input' => now()->toDateString(),
            'persediaan_id' => $persediaan->id,
            'jumlah_keluar' => 8,
            'harga'         => 53750,
        ])->assertRedirect();

        $trx = TransaksiKeluarPersediaan::firstOrFail();
        $this->assertTrue($trx->hasMultipleFifoPrices());

        $updateRes = $this->actingAs($admin)->put(route('adminpersediaan.transaksi-keluar.update', $trx), [
            'tanggal_input' => now()->toDateString(),
            'persediaan_id' => $persediaan->id,
            'jumlah_keluar' => 4,
            'harga'         => 50000,
        ]);

        $updateRes->assertRedirect(route('adminpersediaan.transaksi-keluar'));
        $updateRes->assertSessionHasNoErrors();

        $trx->refresh();
        $this->assertEqualsWithDelta(200000.0, (float) $trx->total, 0.01);
        $this->assertFalse($trx->hasMultipleFifoPrices());
        $this->assertCount(1, $trx->getFifoPriceGroups());

        $batches = PersediaanBatch::where('persediaan_id', $persediaan->id)
            ->orderBy('tanggal_masuk')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $batches);
        $this->assertSame(1, (int) $batches[0]->jumlah_sisa);
        $this->assertSame(5, (int) $batches[1]->jumlah_sisa);

        $indexRes = $this->actingAs($admin)->get(route('adminpersediaan.transaksi-keluar'));
        $indexRes->assertOk();
        $indexRes->assertDontSee('FIFO (2 Harga)');
        $indexRes->assertSee('Rp 50.000');
        $indexRes->assertSee('Rp 200.000');
    }

    public function test_fifo_disabled_hides_multi_price_fifo_breakdown_and_displays_single_price(): void
    {
        PersediaanBatchService::setFifoEnabled(true);

        $persediaan = $this->seedTwoPriceBatches(50000, 5, 60000, 5);
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);
        $kasubag = User::factory()->create(['role' => 'kasubag', 'is_active' => true]);

        $this->actingAs($admin)->post(route('adminpersediaan.transaksi-keluar.store'), [
            'tanggal_input' => now()->toDateString(),
            'persediaan_id' => $persediaan->id,
            'jumlah_keluar' => 8,
            'harga'         => 53750,
        ])->assertRedirect();

        // Matikan mode FIFO
        PersediaanBatchService::setFifoEnabled(false);

        $adminIdx = $this->actingAs($admin)->get(route('adminpersediaan.transaksi-keluar'));
        $adminIdx->assertOk();
        $adminIdx->assertDontSee('FIFO (2 Harga)');
        $adminIdx->assertSee('Rp 53.750');
        $adminIdx->assertSee('Rp 430.000');

        $adminLap = $this->actingAs($admin)->get(route('adminpersediaan.laporan-transaksi-keluar'));
        $adminLap->assertOk();
        $adminLap->assertDontSee('FIFO (2 Harga)');
        $adminLap->assertSee('Rp 53.750');

        $kasubagIdx = $this->actingAs($kasubag)->get(route('kasubag.transaksi-keluar', ['sumber' => 'persediaan']));
        $kasubagIdx->assertOk();
        $kasubagIdx->assertDontSee('FIFO (2 Harga)');

        $kasubagLap = $this->actingAs($kasubag)->get(route('kasubag.laporan-transaksi-keluar', [
            'mode'   => 'detail',
            'sumber' => 'persediaan',
        ]));
        $kasubagLap->assertOk();
        $kasubagLap->assertDontSee('FIFO (2 Harga)');
    }

    public function test_same_price_batches_merge_into_single_group_and_inconsistent_total_returns_empty(): void
    {
        PersediaanBatchService::setFifoEnabled(true);

        $persediaan = $this->seedTwoPriceBatches(50000, 5, 50000, 5);
        $admin = User::factory()->create(['role' => 'adminpersediaan', 'is_active' => true]);

        $this->actingAs($admin)->post(route('adminpersediaan.transaksi-keluar.store'), [
            'tanggal_input' => now()->toDateString(),
            'persediaan_id' => $persediaan->id,
            'jumlah_keluar' => 8,
            'harga'         => 50000,
        ])->assertRedirect();

        $trx = TransaksiKeluarPersediaan::firstOrFail();
        $groups = $trx->getFifoPriceGroups();

        $this->assertCount(1, $groups);
        $this->assertFalse($trx->hasMultipleFifoPrices());
        $this->assertSame(8, $groups[0]['qty']);
        $this->assertEqualsWithDelta(50000.0, $groups[0]['harga_satuan'], 0.01);
        $this->assertEqualsWithDelta(400000.0, $groups[0]['subtotal'], 0.01);

        // Simulasikan transaksi moving-average legacy yang totalnya berbeda dengan penjumlahan batch_alokasi
        $legacyTrx = new TransaksiKeluarPersediaan([
            'jumlah_keluar' => 8,
            'harga'         => 55000,
            'total'         => 440000,
            'batch_alokasi' => [
                ['batch_id' => 1, 'qty' => 5, 'harga_satuan' => 50000, 'subtotal' => 250000],
                ['batch_id' => 2, 'qty' => 3, 'harga_satuan' => 60000, 'subtotal' => 180000],
            ],
        ]);

        $this->assertSame([], $legacyTrx->getFifoPriceGroups());
        $this->assertFalse($legacyTrx->hasMultipleFifoPrices());
    }
}
