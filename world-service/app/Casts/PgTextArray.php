<?php

declare(strict_types=1);

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Нативный Postgres TEXT[] <-> PHP array.
 * (Eloquent из коробки умеет только JSON-касты — для TEXT[] нужен свой.)
 *
 * @implements CastsAttributes<array<int, string>, array<int, string>|string>
 */
final class PgTextArray implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        if (! is_string($value) || $value === '' || $value === '{}') {
            return [];
        }

        $inner = substr(trim($value), 1, -1);
        if ($inner === '') {
            return [];
        }

        // Парсим {a,"b,c",d}: запятые внутри кавычек — часть значения
        preg_match_all('/"((?:[^"\\\\]|\\\\.)*)"|([^,]+)/', $inner, $matches);
        $result = [];
        foreach ($matches[0] as $i => $full) {
            if ($matches[1][$i] !== '') {
                $result[] = stripcslashes($matches[1][$i]);
            } else {
                $result[] = trim($matches[2][$i]);
            }
        }

        return $result;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        if (! is_array($value) || $value === []) {
            return '{}';
        }

        $parts = array_map(
            static fn ($item): string => preg_match('/^[a-z0-9][a-z0-9\-_]*$/i', (string) $item)
                ? (string) $item
                : '"'.str_replace('"', '\\"', (string) $item).'"',
            array_values($value)
        );

        return '{'.implode(',', $parts).'}';
    }
}
