<?php

declare(strict_types=1);

namespace App\Policies;

use App\Auth\ServiceIdentity;
use App\Models\Persona;
use App\Models\World;

final class PersonaPolicy
{
    public function view(?ServiceIdentity $identity, Persona $persona): bool
    {
        if ($persona->world->isOwnedBy($identity)) {
            return true;
        }

        return $persona->world->visibility === 'public' && ! $persona->is_hidden && ! $persona->world->is_hidden;
    }

    public function manage(ServiceIdentity $identity, Persona $persona): bool
    {
        return $persona->world->isOwnedBy($identity);
    }

    public function createInWorld(ServiceIdentity $identity, World $world): bool
    {
        return $world->isOwnedBy($identity);
    }
}
