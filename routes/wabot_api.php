<?php

use App\Http\Controllers\WaBot\WaBotWebhookController;
use Illuminate\Support\Facades\Route;

$allowedHosts = (array) config('wabot.allowed_hosts', ['wa.sipandu.bpmpgorontalo.id', 'wa.sipandu.test', 'wa.localhost']);
$domainRegex = implode('|', array_map(static fn (string $h): string => preg_quote($h, '/'), $allowedHosts));

Route::domain('{wa_subdomain}')
    ->where(['wa_subdomain' => $domainRegex])
    ->middleware(['wabot.subdomain'])
    ->group(function () {
        Route::get('/whatsapp/webhook', [WaBotWebhookController::class, 'verify'])->name('wabot.api.webhook.verify');
        Route::post('/whatsapp/webhook', [WaBotWebhookController::class, 'receive'])->name('wabot.api.webhook.receive');
        Route::get('/whatsapp/health', [WaBotWebhookController::class, 'health'])->name('wabot.api.health');
    });
