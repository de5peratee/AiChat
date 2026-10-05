<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ChatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'world_id' => $this->world_id,
            'world_title' => $this->world_title,
            'persona_id' => $this->persona_id,
            'persona_name' => $this->persona_name,
            'current_location' => $this->current_location,
            'is_pinned' => $this->is_pinned,
            'is_archived' => $this->is_archived,
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'messages_count' => $this->whenCounted('messages'),
            'last_message' => $this->when(
                $this->relationLoaded('messages'),
                fn () => $this->messages->first()?->content,
            ),
            'prompt_snapshot' => $this->when(
                $this->wasRecentlyCreated || $request->route('chat') !== null,
                $this->prompt_snapshot,
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
