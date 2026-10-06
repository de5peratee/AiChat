<?php

declare(strict_types=1);

use App\Http\Controllers\InternalModerationController;
use App\Http\Controllers\InternalWorldController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\PromptTemplateController;
use App\Http\Controllers\WorldController;
use App\Http\Controllers\WorldLoreEntryController;
use App\Http\Controllers\WorldMediaController;
use App\Http\Controllers\WorldShareController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Внутренние ручки для сервисов (X-Internal-Token), НЕ для браузера
    Route::middleware('internal.token')->prefix('internal')->group(function (): void {
        Route::get('/worlds/{world}', [InternalWorldController::class, 'show']);
        Route::delete('/worlds/{world}', [InternalModerationController::class, 'destroy']);
        Route::get('/worlds/{world}/personas/{persona}', [InternalWorldController::class, 'persona']);
        Route::get('/prompt-templates/{prompt_template}', [InternalWorldController::class, 'template']);
        Route::get('/worlds/{world}/locations', [InternalWorldController::class, 'locations']);
        Route::post('/worlds/{world}/lore-matches', [InternalWorldController::class, 'loreMatches']);
        Route::post('/worlds/{world}/chats-count', [InternalWorldController::class, 'chatsCount']);
        Route::post('/worlds/{world}/hidden', [InternalModerationController::class, 'setHidden']);
        Route::post('/personas/{persona}/hidden', [InternalModerationController::class, 'setPersonaHidden']);
        Route::post('/cache/worlds/clear', [InternalModerationController::class, 'clearWorldsCatalogCache']);
    });

    // Публичная витрина по токену — без авторизации
    Route::get('/s/{token}', [WorldShareController::class, 'show']);

    Route::get('/worlds', [WorldController::class, 'index']);
    Route::post('/worlds', [WorldController::class, 'store']);
    Route::get('/worlds/{world}', [WorldController::class, 'show']);
    Route::patch('/worlds/{world}', [WorldController::class, 'update']);
    Route::delete('/worlds/{world}', [WorldController::class, 'destroy']);

    Route::post('/worlds/{world}/share', [WorldShareController::class, 'store']);
    Route::delete('/worlds/{world}/share', [WorldShareController::class, 'destroy']);
    Route::post('/worlds/{world}/fork', [WorldShareController::class, 'fork']);

    Route::get('/worlds/{world}/personas', [PersonaController::class, 'index']);
    Route::post('/worlds/{world}/personas', [PersonaController::class, 'store']);
    Route::get('/worlds/{world}/personas/{persona}/feedback', [PersonaController::class, 'feedback']);

    Route::get('/worlds/{world}/locations', [LocationController::class, 'index']);
    Route::post('/worlds/{world}/locations', [LocationController::class, 'store']);
    Route::patch('/worlds/{world}/locations/reorder', [LocationController::class, 'reorder']);

    Route::get('/worlds/{world}/lore', [WorldLoreEntryController::class, 'index']);
    Route::post('/worlds/{world}/lore', [WorldLoreEntryController::class, 'store']);

    Route::get('/personas/{persona}', [PersonaController::class, 'show']);
    Route::patch('/personas/{persona}', [PersonaController::class, 'update']);
    Route::delete('/personas/{persona}', [PersonaController::class, 'destroy']);

    Route::patch('/locations/{location}', [LocationController::class, 'update']);
    Route::delete('/locations/{location}', [LocationController::class, 'destroy']);

    Route::patch('/lore/{lore}', [WorldLoreEntryController::class, 'update']);
    Route::delete('/lore/{lore}', [WorldLoreEntryController::class, 'destroy']);

    Route::get('/prompt-templates', [PromptTemplateController::class, 'index']);
    Route::post('/prompt-templates', [PromptTemplateController::class, 'store']);
    Route::patch('/prompt-templates/{prompt_template}', [PromptTemplateController::class, 'update']);
    Route::delete('/prompt-templates/{prompt_template}', [PromptTemplateController::class, 'destroy']);
    Route::post('/prompt-templates/{prompt_template}/preview', [PromptTemplateController::class, 'preview']);

    Route::post('/worlds/{world}/cover', [WorldMediaController::class, 'cover'])->middleware('throttle:30,1');
    Route::post('/worlds/{world}/personas/{persona}/avatar', [WorldMediaController::class, 'personaAvatar'])->middleware('throttle:30,1');
    Route::post('/worlds/{world}/locations/{location}/image', [WorldMediaController::class, 'locationImage'])->middleware('throttle:30,1');
});
