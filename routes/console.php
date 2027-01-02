<?php

use App\Services\ActivityLogger;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('activity-log:prune {--months=12 : Hapus log lebih lama dari N bulan}', function () {
    $months = max(1, (int) $this->option('months'));
    $deleted = ActivityLogger::pruneOlderThanMonths($months);

    $this->info("Berhasil menghapus {$deleted} baris log aktivitas yang lebih lama dari {$months} bulan.");
})->purpose('Bersihkan log aktivitas lama agar ukuran database tetap terkendali');
