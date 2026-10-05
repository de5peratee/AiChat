<?php

declare(strict_types=1);

use App\Http\Controllers\ChatAdminController;
use App\Http\Controllers\CreditsAdminController;
use App\Http\Controllers\PlatformUserAdminController;
use App\Http\Controllers\ReportAdminController;
use App\Http\Controllers\SystemAdminController;
use App\Http\Controllers\WorldAdminController;
use Illuminate\Support\Facades\Route;
use MoonShine\Laravel\Http\Middleware\Authenticate;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/health', function () {
    return response()->json(['status' => 'ok', 'service' => 'admin-service']);
});

// Управление сущностями поверх MoonShine-каркаса (auth-guard moonshine).
Route::middleware(['web', Authenticate::class])->group(function (): void {
    // Жалобы
    Route::prefix('admin-moderation/reports/{report}')->group(function (): void {
        Route::post('/moderate', [ReportAdminController::class, 'moderate'])->name('admin.reports.moderate');
        Route::post('/approve', [ReportAdminController::class, 'approve'])->name('admin.reports.approve');
        Route::post('/reject', [ReportAdminController::class, 'reject'])->name('admin.reports.reject');
        Route::post('/reopen', [ReportAdminController::class, 'reopen'])->name('admin.reports.reopen');
    });

    // Пользователи
    Route::prefix('admin-manage/users/{user}')->group(function (): void {
        Route::post('/plan', [PlatformUserAdminController::class, 'togglePlan'])->name('admin.users.plan');
        Route::post('/age', [PlatformUserAdminController::class, 'toggleAge'])->name('admin.users.age');
        Route::post('/admin', [PlatformUserAdminController::class, 'toggleAdmin'])->name('admin.users.admin');
        Route::post('/password', [PlatformUserAdminController::class, 'resetPassword'])->name('admin.users.password');
    });

    // Миры
    Route::prefix('admin-manage/worlds/{world}')->group(function (): void {
        Route::post('/visibility', [WorldAdminController::class, 'toggleVisibility'])->name('admin.worlds.visibility');
        Route::post('/nsfw', [WorldAdminController::class, 'toggleNsfw'])->name('admin.worlds.nsfw');
        Route::post('/featured', [WorldAdminController::class, 'toggleFeatured'])->name('admin.worlds.featured');
    });

    // Чаты
    Route::prefix('admin-manage/chats/{chat}')->group(function (): void {
        Route::post('/pin', [ChatAdminController::class, 'togglePin'])->name('admin.chats.pin');
        Route::post('/archive', [ChatAdminController::class, 'toggleArchive'])->name('admin.chats.archive');
        Route::delete('/', [ChatAdminController::class, 'destroy'])->name('admin.chats.destroy');
    });

    // Кредиты
    Route::post('admin-manage/credits/topup', [CreditsAdminController::class, 'topUp'])->name('admin.credits.topup');

    // Система
    Route::post('admin-manage/system/cache', [SystemAdminController::class, 'clearCache'])->name('admin.system.cache-clear');
});
