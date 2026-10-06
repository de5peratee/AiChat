<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\AuthUserClient;

/**
 * Справочник авторов на время запроса: контроллер прогревает батчем,
 * WorldResource/SharedWorldResource читают без N+1.
 */
final class OwnerDirectory
{
    /** @var array<int, array{id: int, name: string, avatar_url: string|null}> */
    private array $owners = [];

    public function __construct(private readonly AuthUserClient $client) {}

    /** @param  iterable<int>  $ids */
    public function prime(iterable $ids): void
    {
        if (! config('worlds.owners_enabled', true)) {
            return;
        }

        $list = [];
        foreach ($ids as $id) {
            $list[] = (int) $id;
        }

        foreach ($this->client->owners($list) as $id => $owner) {
            $this->owners[(int) $id] = $owner;
        }
    }

    /** @return array{id: int, name: string, avatar_url: string|null}|null */
    public function get(int $ownerId): ?array
    {
        return $this->owners[$ownerId] ?? null;
    }
}
