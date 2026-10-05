<?php

declare(strict_types=1);

use App\Http\Controllers\InternalLlmController;
use App\Http\Controllers\PublicAiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Пользовательские ручки (auth — на gateway): фиксированные промты сервера
    Route::post('/ai/lore-idea', [PublicAiController::class, 'loreIdea']);

    Route::middleware('internal.token')->prefix('internal')->group(function (): void {
        Route::post('/llm/stream', [InternalLlmController::class, 'stream']);
        Route::post('/llm/once', [InternalLlmController::class, 'once']);
        Route::post('/llm/classify-location', [InternalLlmController::class, 'classifyLocation']);
        Route::post('/llm/summarize', [InternalLlmController::class, 'summarize']);
        Route::post('/llm/rename', [InternalLlmController::class, 'rename']);
    });
});
