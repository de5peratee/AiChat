<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InternalUserController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserPersonaController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/me/entitlements', [AuthController::class, 'entitlements']);
        Route::patch('/me', [AuthController::class, 'updateMe']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::middleware('throttle:60,1')->group(function (): void {
            Route::get('/me/personas', [UserPersonaController::class, 'index']);
            Route::post('/me/personas', [UserPersonaController::class, 'store']);
            Route::patch('/me/personas/{persona}', [UserPersonaController::class, 'update']);
            Route::delete('/me/personas/{persona}', [UserPersonaController::class, 'destroy']);
            Route::post('/me/personas/{persona}/make-default', [UserPersonaController::class, 'makeDefault']);
        });

        Route::post('/media', [MediaController::class, 'store'])->middleware('throttle:30,1');

        // Публичный профиль автора (витрина миров): без приватных полей.
        Route::get('/users/{user}', [UserProfileController::class, 'show']);
    });

    Route::middleware('internal.token')->group(function (): void {
        Route::get('/internal/me', [AuthController::class, 'internalMe']);
        Route::get('/internal/users/{user}', [InternalUserController::class, 'show']);
        Route::post('/internal/users/batch', [InternalUserController::class, 'batch'])->middleware('throttle:120,1');
    });
});
