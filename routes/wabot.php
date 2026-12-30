<?php

use App\Http\Controllers\WaBot\WaBotAdminController;
use App\Http\Controllers\WaBot\WaBotPortalController;
use Illuminate\Support\Facades\Route;

$allowedHosts = (array) config('wabot.allowed_hosts', ['wa.sipandu.bpmpgorontalo.id', 'wa.sipandu.test', 'wa.localhost']);
$domainRegex = implode('|', array_map(static fn (string $h): string => preg_quote($h, '/'), $allowedHosts));

Route::domain('{wa_subdomain}')
    ->where(['wa_subdomain' => $domainRegex])
    ->middleware(['wabot.subdomain'])
    ->name('wabot.')
    ->group(function () {
        Route::get('/', [WaBotPortalController::class, 'index'])->name('index');
        Route::get('/login', [WaBotPortalController::class, 'index'])->name('login');
        Route::post('/login', [WaBotPortalController::class, 'login'])->name('login.post');

        Route::middleware('wabot.auth')->group(function () {
            Route::post('/logout', [WaBotPortalController::class, 'logout'])->name('logout');
            Route::get('/console', [WaBotPortalController::class, 'console'])->name('console');
            Route::post('/console/send', [WaBotPortalController::class, 'sendMessage'])->name('console.send');
            Route::post('/console/reset', [WaBotPortalController::class, 'resetSession'])->name('console.reset');
            Route::get('/console/feed', [WaBotPortalController::class, 'feed'])->name('console.feed');
            Route::get('/bast/{peminjaman}', [WaBotPortalController::class, 'downloadBast'])->name('bast.download');

            Route::middleware('role:superadmin,kasubag,adminasettetap,adminpersediaan,adminsarpras')->group(function () {
                Route::get('/admin', [WaBotAdminController::class, 'index'])->name('admin');
            });

            Route::middleware('role:superadmin')->group(function () {
                Route::post('/admin/config', [WaBotAdminController::class, 'saveConfig'])->name('admin.config');
                Route::post('/admin/test-webhook', [WaBotAdminController::class, 'testWebhook'])->name('admin.test-webhook');
                Route::delete('/admin/sessions/{session}', [WaBotAdminController::class, 'clearSession'])->name('admin.sessions.delete');
            });
        });

        Route::any('/{any}', [WaBotPortalController::class, 'fallback'])
            ->where('any', '.*')
            ->name('fallback');
    });
