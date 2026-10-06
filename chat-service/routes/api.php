<?php

declare(strict_types=1);

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatLocationController;
use App\Http\Controllers\ChatManageController;
use App\Http\Controllers\ChatMemoryController;
use App\Http\Controllers\ChatOperationController;
use App\Http\Controllers\ChatShareController;
use App\Http\Controllers\InternalChatController;
use App\Http\Controllers\InternalProviderResetController;
use App\Http\Controllers\InternalUserCacheController;
use App\Http\Controllers\InternalWorldCacheController;
use App\Http\Controllers\InternalWorldChatsController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ModerationAdminController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StreamController;
use App\Http\Controllers\UsageController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Внутренние ручки для сервисов (realtime) — X-Internal-Token
    Route::middleware('internal.token')->prefix('internal')->group(function (): void {
        Route::get('/chats/{chat}/members', [InternalChatController::class, 'members']);
        Route::post('/reports/{report}/moderate', [ReportController::class, 'internalModerate']);
        Route::delete('/users/{user}/cache', [InternalUserCacheController::class, 'forget']);
        Route::delete('/worlds/{world}/cache', [InternalWorldCacheController::class, 'forget']);
        Route::get('/worlds/{world}/chats-count', [InternalWorldChatsController::class, 'count']);
        Route::delete('/worlds/{world}/chats', [InternalWorldChatsController::class, 'destroy']);
        Route::post('/providers/reset', [InternalProviderResetController::class, 'reset']);
    });

    // Публичная read-only лента диалога — без авторизации
    Route::get('/shared/chats/{token}', [ChatShareController::class, 'show'])->middleware('throttle:60,1');

    // Чаты пользователя
    Route::get('/chats', [ChatController::class, 'index']);
    Route::post('/chats', [ChatController::class, 'store']);

    // Статические сегменты — до {chat}, иначе model binding съест 'search'/'import'
    Route::get('/chats/search', [ChatManageController::class, 'search']);
    Route::post('/chats/import', [ChatManageController::class, 'import'])->middleware('throttle:10,1');
    Route::get('/chats/usage', [UsageController::class, 'show']);

    Route::get('/chats/{chat}', [ChatController::class, 'show']);
    Route::patch('/chats/{chat}', [ChatController::class, 'update']);
    Route::delete('/chats/{chat}', [ChatController::class, 'destroy']);

    // Управление диалогом (TICKET-013)
    Route::post('/chats/{chat}/rename-auto', [ChatManageController::class, 'renameAuto'])->middleware('throttle:20,1');
    Route::post('/chats/{chat}/pin', [ChatManageController::class, 'togglePin']);
    Route::post('/chats/{chat}/archive', [ChatManageController::class, 'toggleArchive']);
    Route::get('/chats/{chat}/export', [ChatManageController::class, 'export']);
    Route::post('/messages/{message}/regenerate', [ChatManageController::class, 'regenerate'])->middleware('throttle:20,1');
    Route::post('/messages/{message}/fork', [ChatManageController::class, 'forkFromMessage'])->middleware('throttle:20,1');

    // Жалобы и админ-модерация (TICKET-023)
    Route::post('/reports', [ReportController::class, 'store']);
    Route::get('/moderations', [ModerationAdminController::class, 'index']);
    Route::get('/admin/reports', [ReportController::class, 'adminIndex']);
    Route::patch('/admin/reports/{report}', [ReportController::class, 'moderate']);

    Route::post('/chats/{chat}/share', [ChatShareController::class, 'store']);
    Route::delete('/chats/{chat}/share', [ChatShareController::class, 'destroy']);

    // Сообщения (лимит 30/мин дублируется на gateway)
    Route::get('/chats/{chat}/messages', [MessageController::class, 'index']);
    Route::post('/chats/{chat}/messages', [MessageController::class, 'store'])->middleware('throttle:30,1');
    Route::get('/chats/{chat}/stream', [StreamController::class, 'stream']);
    Route::post('/chats/{chat}/stop', [MessageController::class, 'stop']);
    Route::post('/chats/{chat}/move', [ChatLocationController::class, 'move']);
    Route::get('/chats/{chat}/location-history', [ChatLocationController::class, 'history']);

    // Память: ручное саммари + пины
    Route::get('/chats/{chat}/operations', [ChatOperationController::class, 'index']);
    Route::get('/chats/{chat}/operations/{operation}', [ChatOperationController::class, 'show']);

    Route::get('/chats/{chat}/summary', [ChatMemoryController::class, 'summary']);
    Route::patch('/chats/{chat}/summary', [ChatMemoryController::class, 'updateSummary']);
    Route::get('/chats/{chat}/pins', [ChatMemoryController::class, 'indexPins']);
    Route::post('/chats/{chat}/pins', [ChatMemoryController::class, 'storePin']);
    Route::delete('/chats/{chat}/pins/{pin}', [ChatMemoryController::class, 'destroyPin']);
    Route::post('/messages/{message}/edit', [MessageController::class, 'edit']);
    Route::get('/messages/{message}/variants', [MessageController::class, 'variants']);
    Route::post('/messages/{message}/select-variant', [MessageController::class, 'activateVariant']);
    Route::post('/messages/{message}/rate', [MessageController::class, 'rate']);
    Route::delete('/messages/{message}/rate', [MessageController::class, 'unrate']);
    Route::delete('/messages/{message}', [MessageController::class, 'destroy']);
});
