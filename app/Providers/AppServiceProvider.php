<?php

namespace App\Providers;

use App\Models\AjuanMutasi;
use App\Models\AssetTetap;
use App\Models\BarangLainnya;
use App\Models\FasilitasBeranda;
use App\Models\Gedung;
use App\Models\Kerusakan;
use App\Models\MutasiBarang;
use App\Models\PeminjamanBarang;
use App\Models\PeminjamanBarangLainnya;
use App\Models\PeminjamanGedung;
use App\Models\PeminjamanKendaraan;
use App\Models\PengembalianBarang;
use App\Models\PengembalianBarangLainnya;
use App\Models\PengembalianGedung;
use App\Models\PengembalianKendaraan;
use App\Models\PerbaikanKerusakan;
use App\Models\PermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\StokOpname;
use App\Models\TransaksiKeluarAssetTetap;
use App\Models\TransaksiKeluarPersediaan;
use App\Models\TransaksiMasukAssetTetap;
use App\Models\TransaksiMasukPersediaan;
use App\Models\UnitKerja;
use App\Models\User;
use App\Observers\ModelActivityObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $auditedModels = [
            User::class,
            UnitKerja::class,
            AssetTetap::class,
            TransaksiMasukAssetTetap::class,
            TransaksiKeluarAssetTetap::class,
            Persediaan::class,
            TransaksiMasukPersediaan::class,
            TransaksiKeluarPersediaan::class,
            BarangLainnya::class,
            PermintaanPersediaan::class,
            PeminjamanBarang::class,
            PeminjamanKendaraan::class,
            PeminjamanGedung::class,
            PeminjamanBarangLainnya::class,
            PengembalianBarang::class,
            PengembalianKendaraan::class,
            PengembalianGedung::class,
            PengembalianBarangLainnya::class,
            Kerusakan::class,
            PerbaikanKerusakan::class,
            MutasiBarang::class,
            AjuanMutasi::class,
            Gedung::class,
            FasilitasBeranda::class,
            StokOpname::class,
        ];

        foreach ($auditedModels as $modelClass) {
            $modelClass::observe(ModelActivityObserver::class);
        }
    }
}
