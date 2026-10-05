<?php

declare(strict_types=1);

use App\Services\ChannelAuthorizer;
use Illuminate\Support\Facades\Broadcast;

// Живая смена локации и стриминг без перезагрузки (TICKET-004).
// Юзер резолвится из Bearer-токена через auth-service (сервис stateless, своей users-таблицы нет).

Broadcast::channel('private-chat.{chatId}', function ($user, int $chatId): bool {
    $authorizer = app(ChannelAuthorizer::class);
    $resolved = $authorizer->userFromToken(request()->bearerToken());

    return $resolved !== null && $authorizer->canJoinChat($resolved, $chatId);
});

Broadcast::channel('private-world.{worldId}', function ($user, int $worldId): bool {
    $authorizer = app(ChannelAuthorizer::class);
    $resolved = $authorizer->userFromToken(request()->bearerToken());

    return $resolved !== null && $authorizer->canViewWorld($resolved, $worldId);
});
