<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Support\OwnerDirectory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class WorldResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'owner' => app(OwnerDirectory::class)->get((int) $this->owner_id),
            'title' => $this->title,
            'tagline' => $this->tagline,
            'genre' => $this->genre,
            'tags' => $this->tags,
            'description' => $this->description,
            'rules' => $this->rules,
            'tone' => $this->tone,
            'system_prompt' => $this->system_prompt,
            'cover_image_url' => $this->cover_image_url,
            'visibility' => $this->visibility,
            'nsfw' => $this->nsfw,
            'is_featured' => $this->is_featured,
            'is_hidden' => $this->is_hidden,
            'chats_count' => $this->chats_count,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
