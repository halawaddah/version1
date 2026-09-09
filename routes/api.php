<?php

use App\Http\Controllers\TaigaWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/taiga', [TaigaWebhookController::class, 'handle']);
