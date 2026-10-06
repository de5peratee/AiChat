<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Location;
use App\Models\Persona;
use App\Models\World;
use App\Models\WorldLoreEntry;
use App\Policies\LocationPolicy;
use App\Policies\PersonaPolicy;
use App\Policies\WorldLoreEntryPolicy;
use App\Policies\WorldPolicy;
use App\Support\OwnerDirectory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(OwnerDirectory::class);
    }

    public function boot(): void
    {
        Gate::policy(World::class, WorldPolicy::class);
        Gate::policy(Persona::class, PersonaPolicy::class);
        Gate::policy(Location::class, LocationPolicy::class);
        Gate::policy(WorldLoreEntry::class, WorldLoreEntryPolicy::class);
    }
}
