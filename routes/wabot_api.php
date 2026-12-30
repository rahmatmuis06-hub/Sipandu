<?php

use App\Http\Controllers\WaBot\WaBotWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware(['wabot.subdomain'])->group(function () {
    Route::get('/whatsapp/webhook', [WaBotWebhookController::class, 'verify'])->name('wabot.api.webhook.verify');
    Route::post('/whatsapp/webhook', [WaBotWebhookController::class, 'receive'])->name('wabot.api.webhook.receive');
    Route::get('/whatsapp/health', [WaBotWebhookController::class, 'health'])->name('wabot.api.health');
});
