<?php

declare(strict_types=1);

namespace App\Auth;

/**
 * Идентичность запроса: gateway уже проверил Bearer и пробросил заголовки.
 * Сервис stateless — своей users-таблицы нет, верим X-User-Id за gateway.
 * (Прямой доступ к :8082 в обход gateway — только dev; в проде порты закрыты.)
 */
final class ServiceIdentity
{
    public function __construct(
        public readonly int $id,
        public readonly bool $isAdmin = false,
        public readonly string $plan = 'free',
    ) {}
}
