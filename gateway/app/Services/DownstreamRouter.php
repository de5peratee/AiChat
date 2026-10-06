<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Таблица проксирования Gateway → микросервисы.
 * $path — путь БЕЗ префикса api/ (например v1/worlds/7).
 */
final class DownstreamRouter
{
    /** @return array{base: string, service: string}|null */
    public static function route(string $path): ?array
    {
        $segments = explode('/', trim($path, '/'));
        if (($segments[0] ?? '') !== 'v1') {
            return null;
        }

        // /internal/* никогда не проксируем наружу — только для сервисов за INTERNAL_SECRET
        if (($segments[1] ?? '') === 'internal') {
            return null;
        }

        $resource = $segments[1] ?? '';
        $map = [
            // auth-service
            'register' => 'auth',
            'login' => 'auth',
            'me' => 'auth',
            'logout' => 'auth',
            'users' => 'auth', // публичный профиль автора
            // world-service
            'worlds' => 'world',
            'personas' => 'world',
            'locations' => 'world',
            'lore' => 'world',
            'prompt-templates' => 'world',
            's' => 'world', // публичная витрина шаринга /s/{token}
            // chat-service
            'chats' => 'chat',
            'messages' => 'chat',
            'shared' => 'chat',
            'reports' => 'chat',
            'moderations' => 'chat',
            // auth-service: профиль + загрузка аватаров
            'media' => 'auth',
            // ai-orchestrator
            'ai' => 'ai',
        ];

        $service = $map[$resource] ?? null;

        // /admin/* маршрутизируется по под-ресурсу: usage — ai, reports — chat
        if ($resource === 'admin') {
            $service = match ($segments[2] ?? '') {
                'usage' => 'ai',
                'reports' => 'chat',
                default => null,
            };
        }

        if ($service === null) {
            return null;
        }

        $bases = [
            'auth' => (string) config('services.auth_url'),
            'world' => (string) config('services.world_url'),
            'chat' => (string) config('services.chat_url'),
            'ai' => (string) config('services.ai_url'),
        ];

        return ['base' => $bases[$service], 'service' => $service];
    }
}
