<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Liveness + неблокирующая проверка связности downstream (таймаут 2с).
 * deep всегда 200: статус каждого соседа — в теле (ok/unreachable).
 */
final class HealthController extends Controller
{
    public function deep(): JsonResponse
    {
        $services = [
            'auth-service' => config('services.auth_url').'/health',
            'world-service' => config('services.world_url').'/health',
            'chat-service' => config('services.chat_url').'/health',
            'ai-orchestrator' => config('services.ai_url').'/health',
        ];

        $status = ['gateway' => 'ok'];
        foreach ($services as $name => $url) {
            try {
                $response = Http::timeout(2)->get($url);
                $status[$name] = $response->ok() ? 'ok' : 'unreachable';
            } catch (\Throwable $e) {
                $status[$name] = 'unreachable';
                Log::debug('gateway.health_unreachable', ['service' => $name, 'error' => $e->getMessage()]);
            }
        }

        return response()->json(['status' => 'ok', 'services' => $status]);
    }
}
