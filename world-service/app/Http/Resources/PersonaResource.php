<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PersonaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'world_id' => $this->world_id,
            'name' => $this->name,
            'tagline' => $this->tagline,
            'tags' => $this->tags,
            'avatar_url' => $this->avatar_url,
            'description' => $this->description,
            'personality' => $this->personality,
            'speaking_style' => $this->speaking_style,
            'backstory' => $this->backstory,
            'relationships' => $this->relationships,
            'behavioral_rules' => $this->behavioral_rules,
            'definition' => $this->definition,
            'dialogue_examples' => $this->dialogue_examples,
            'greetings' => $this->greetings,
            'voice_notes' => $this->voice_notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
