<?php

declare(strict_types=1);

namespace App\Auth;

/**
 * Идентичность запроса: gateway проверил Bearer и пробросил X-User-Id.
 * chat-service stateless относительно users — своей таблицы нет.
 */
final class ServiceIdentity
{
    public function __construct(
        public readonly int $id,
        public readonly bool $isAdmin = false,
    ) {}
}
