<?php

declare(strict_types=1);

namespace App\Policies;

use App\Auth\ServiceIdentity;
use App\Models\World;

final class WorldPolicy
{
    public function viewAny(?ServiceIdentity $identity): bool
    {
        return true; // список фильтруется скоупом visibleTo
    }

    public function view(?ServiceIdentity $identity, World $world): bool
    {
        return $world->isOwnedBy($identity)
            || ($world->visibility === 'public' && ! $world->is_hidden);
    }

    public function create(ServiceIdentity $identity): bool
    {
        return true; // любой аутентифицированный (Free-лимит 3 мира — TICKET-023)
    }

    public function manage(ServiceIdentity $identity, World $world): bool
    {
        return $world->isOwnedBy($identity);
    }
}
