<?php

declare(strict_types=1);

namespace App\Policies;

use App\Auth\ServiceIdentity;
use App\Models\Location;
use App\Models\World;

final class LocationPolicy
{
    public function view(?ServiceIdentity $identity, Location $location): bool
    {
        return $location->world->visibility === 'public' || $location->world->isOwnedBy($identity);
    }

    public function manage(ServiceIdentity $identity, Location $location): bool
    {
        return $location->world->isOwnedBy($identity);
    }

    public function createInWorld(ServiceIdentity $identity, World $world): bool
    {
        return $world->isOwnedBy($identity);
    }
}
