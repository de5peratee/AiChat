<?php

declare(strict_types=1);

namespace App\Policies;

use App\Auth\ServiceIdentity;
use App\Models\WorldLoreEntry;

final class WorldLoreEntryPolicy
{
    public function view(?ServiceIdentity $identity, WorldLoreEntry $entry): bool
    {
        return $entry->world->visibility === 'public' || $entry->world->isOwnedBy($identity);
    }

    public function manage(ServiceIdentity $identity, WorldLoreEntry $entry): bool
    {
        return $entry->world->isOwnedBy($identity);
    }
}
