<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('webhooks')->group(function () {
    Route::post('/email', [WebhookController::class, 'inboundEmail'])->name('webhooks.email');
    Route::get('/whatsapp', [WebhookController::class, 'verifyWhatsapp'])->name('webhooks.whatsapp.verify');
    Route::post('/whatsapp', [WebhookController::class, 'inboundWhatsapp'])->name('webhooks.whatsapp');
});
