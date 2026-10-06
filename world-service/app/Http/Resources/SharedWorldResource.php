<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Support\OwnerDirectory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Публичный шаринг мира: витрина без «кухни».
 * RESEARCH.md §2: definition и примеры диалогов в публичный share НЕ отдаём — только питч.
 */
final class SharedWorldResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'owner' => app(OwnerDirectory::class)->get((int) $this->owner_id),
            'tagline' => $this->tagline,
            'genre' => $this->genre,
            'tags' => $this->tags,
            'description' => $this->description,
            'rules' => $this->rules,
            'tone' => $this->tone,
            'cover_image_url' => $this->cover_image_url,
            'nsfw' => $this->nsfw,
            'personas' => $this->personas->map(static fn ($persona): array => [
                'id' => $persona->id,
                'name' => $persona->name,
                'tagline' => $persona->tagline,
                'tags' => $persona->tags,
                'avatar_url' => $persona->avatar_url,
                'description' => $persona->description,
                'speaking_style' => $persona->speaking_style,
            ])->values(),
            'locations' => $this->locations->map(static fn ($location): array => [
                'id' => $location->id,
                'name' => $location->name,
                'slug' => $location->slug,
                'description' => $location->description,
                'image_url' => $location->image_url,
                'entry_condition' => $location->entry_condition,
                'sort_order' => $location->sort_order,
                'is_start' => $location->is_start,
            ])->values(),
        ];
    }
}
