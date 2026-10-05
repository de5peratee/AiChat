<?php

declare(strict_types=1);

use App\Http\Controllers\BroadcastAuthController;
use App\Http\Controllers\ProxyController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Публичные: регистрация/логин живут в auth-service, gateway только проксирует.
    Route::post('/register', [ProxyController::class, 'proxy'])->middleware('throttle:api');
    Route::post('/login', [ProxyController::class, 'proxy'])->middleware('throttle:api');

    // Публичная витрина мира по share-токену (TICKET-009) — без авторизации
    Route::get('/s/{token}', [ProxyController::class, 'proxy'])->middleware('throttle:api');

    // Публичная read-only лента чата (TICKET-009 follow-up)
    Route::get('/shared/chats/{token}', [ProxyController::class, 'proxy'])->middleware('throttle:api');

    // Отправка сообщений — отдельный строгий лимит 30/мин.
    Route::post('/chats/{chat}/messages', [ProxyController::class, 'proxy'])
        ->middleware(['auth.introspect', 'throttle:chat-send'])
        ->where('chat', '[0-9]+');

    // SSE-стриминг — потоковый прокси без буферизации
    Route::get('/chats/{chat}/stream', [ProxyController::class, 'streamProxy'])
        ->middleware(['auth.introspect', 'throttle:api'])
        ->where('chat', '[0-9]+');

    Route::post('/broadcasting/auth', [BroadcastAuthController::class, 'auth'])
        ->middleware(['auth.introspect', 'throttle:api']);

    // Всё остальное — за introspect + общий лимит 60/мин.
    Route::any('/{any}', [ProxyController::class, 'proxy'])
        ->middleware(['auth.introspect', 'throttle:api'])
        ->where('any', '.*');
});
