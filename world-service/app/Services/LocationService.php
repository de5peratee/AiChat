<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Location;
use Illuminate\Support\Str;

final class LocationService
{
    /** @param array<string, mixed> $data */
    public function create(int $worldId, array $data): Location
    {
        $data['world_id'] = $worldId;
        $data['slug'] = $this->uniqueSlug($worldId, $data['slug'] ?? null, $data['name']);
        $data['sort_order'] = $data['sort_order'] ?? ((int) Location::where('world_id', $worldId)->max('sort_order')) + 1;

        return Location::create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Location $location, array $data): Location
    {
        if (array_key_exists('slug', $data)) {
            // null/пустой slug — не пишем NULL в NOT NULL колонку, а перегенерируем из (нового) имени.
            $requested = is_string($data['slug']) && $data['slug'] !== '' ? $data['slug'] : null;
            $name = is_string($data['name'] ?? null) && $data['name'] !== '' ? $data['name'] : $location->name;
            $data['slug'] = $this->uniqueSlug($location->world_id, $requested, $name, $location->id);
        }
        $location->update($data);

        return $location;
    }

    /** Автогенерация с суффиксом -2/-3 при коллизии; уникальность с учётом soft-deleted. */
    public function uniqueSlug(int $worldId, ?string $requested, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($requested !== null && $requested !== '' ? $requested : $name);
        if ($base === '') {
            $base = 'location';
        }

        $slug = $base;
        $suffix = 2;
        while ($this->slugExists($worldId, $slug, $ignoreId)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function slugExists(int $worldId, string $slug, ?int $ignoreId): bool
    {
        $query = Location::withTrashed()->where('world_id', $worldId)->where('slug', $slug);
        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}
