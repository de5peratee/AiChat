<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Persona;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Сборка definition + avatar-upload (TICKET-006).
 * Порядок важен: identity → personality → voice → rules → backstory → relationships
 * (модель внимательнее к началу — front-load, гайд C.AI Definition).
 * Плейсхолдеры {{char}}/{{user}} сохраняются как есть — резолвит сборщик 015.
 */
final class PersonaService
{
    /** @param array<string, mixed> $data */
    public static function buildDefinition(array $data): string
    {
        $name = (string) ($data['name'] ?? 'Безымянный');
        $sections = ['Ты — '.$name.'.'];
        if (! empty($data['tagline'])) {
            $sections[] = (string) $data['tagline'];
        }
        $map = [
            'personality' => 'Характер',
            'speaking_style' => 'Манера речи',
            'behavioral_rules' => 'Правила поведения',
            'backstory' => 'Прошлое',
            'relationships' => 'Отношения',
        ];
        foreach ($map as $field => $label) {
            if (! empty($data[$field])) {
                $sections[] = $label.': '.$data[$field];
            }
        }

        return implode("\n\n", $sections);
    }

    /** @param array<string, mixed> $data */
    public function create(int $worldId, array $data, ?UploadedFile $avatar = null): Persona
    {
        $data['world_id'] = $worldId;
        $data['definition'] = self::buildDefinition($data);
        $data['greetings'] = $this->normalizeGreetings($data['greetings'] ?? null);
        if ($avatar !== null) {
            $data['avatar_url'] = $this->storeAvatar($avatar);
        }

        return Persona::create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Persona $persona, array $data, ?UploadedFile $avatar = null): Persona
    {
        if ($avatar !== null) {
            $data['avatar_url'] = $this->storeAvatar($avatar);
        }
        $persona->fill($data);
        $persona->definition = self::buildDefinition($persona->toArray());
        if (array_key_exists('greetings', $data)) {
            $persona->greetings = $this->normalizeGreetings($data['greetings']);
        }
        $persona->save();

        return $persona;
    }

    /** @return array<int, string> */
    private function normalizeGreetings(mixed $greetings): array
    {
        if (! is_array($greetings) || $greetings === []) {
            return [Persona::DEFAULT_GREETING];
        }

        return array_values($greetings);
    }

    private function storeAvatar(UploadedFile $avatar): string
    {
        // AVATAR_DISK=public (local) в Sprint 1; s3/MinIO — когда поднимется профиль media (см. README)
        $path = Storage::disk((string) env('AVATAR_DISK', 'public'))->putFile('avatars', $avatar);

        return rtrim((string) config('app.url'), '/').'/storage/'.$path;
    }
}
