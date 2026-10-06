<?php

use App\Http\Controllers\HealthController;
use Dedoc\Scramble\Scramble;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/health', function () {
    return response()->json(['status' => 'ok', 'service' => 'gateway']);
});

// OpenAPI-документация (TICKET-002): UI на /docs, JSON-спека на /docs/api.json.
Scramble::registerUiRoute('docs');

Route::get('/health/deep', [HealthController::class, 'deep'])->middleware('throttle:api');
