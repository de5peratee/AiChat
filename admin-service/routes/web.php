<?php

declare(strict_types=1);

use App\Http\Controllers\ReportAdminController;
use Illuminate\Support\Facades\Route;
use MoonShine\Laravel\Http\Middleware\Authenticate;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/health', function () {
    return response()->json(['status' => 'ok', 'service' => 'admin-service']);
});

// Действия модерации поверх MoonShine-каркаса (auth-guard moonshine)
Route::middleware(['web', Authenticate::class])
    ->prefix('admin-moderation')
    ->group(function (): void {
        Route::post('/reports/{report}/moderate', [ReportAdminController::class, 'moderate'])
            ->name('admin.reports.moderate');
    });
