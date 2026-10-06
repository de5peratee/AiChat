<?php

declare(strict_types=1);

use App\Http\Controllers\AdminUsageController;
use App\Http\Controllers\InternalAdminProviderController;
use App\Http\Controllers\InternalCreditsController;
use App\Http\Controllers\InternalLlmController;
use App\Http\Controllers\InternalProviderController;
use App\Http\Controllers\PublicAiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Пользовательские ручки (auth — на gateway): фиксированные промты сервера
    Route::post('/ai/lore-idea', [PublicAiController::class, 'loreIdea']);
    Route::post('/ai/world-idea', [PublicAiController::class, 'worldIdea']);
    Route::get('/ai/providers', [InternalProviderController::class, 'available']);

    Route::middleware('internal.token')->prefix('internal')->group(function (): void {
        Route::post('/credits/spend', [InternalCreditsController::class, 'spend']);
        Route::post('/llm/stream', [InternalLlmController::class, 'stream']);
        Route::post('/llm/once', [InternalLlmController::class, 'once']);
        Route::post('/llm/classify-location', [InternalLlmController::class, 'classifyLocation']);
        Route::post('/llm/summarize', [InternalLlmController::class, 'summarize']);
        Route::post('/llm/rename', [InternalLlmController::class, 'rename']);
        Route::get('/providers/available', [InternalProviderController::class, 'available']);

        // Реестр провайдеров (TICKET-025): управление из admin-service
        Route::prefix('admin/providers')->group(function (): void {
            Route::get('/', [InternalAdminProviderController::class, 'index']);
            Route::post('/', [InternalAdminProviderController::class, 'store']);
            Route::post('/cache/clear', [InternalAdminProviderController::class, 'clearCache']);
            Route::patch('/{provider}', [InternalAdminProviderController::class, 'update']);
            Route::delete('/{provider}', [InternalAdminProviderController::class, 'destroy']);
            Route::post('/{provider}/toggle', [InternalAdminProviderController::class, 'toggle']);
            Route::post('/{provider}/set-default', [InternalAdminProviderController::class, 'setDefault']);
            Route::post('/{provider}/ping', [InternalAdminProviderController::class, 'ping']);
        });
    });

    // Админ-аналитика: X-User-Is-Admin выставляет gateway; internal.token не даёт
    // обратиться напрямую в обход gateway (TICKET-073).
    Route::get('/admin/usage', [AdminUsageController::class, 'usage'])->middleware('internal.token');
});
