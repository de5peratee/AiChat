<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Публичная read-only лента диалога (TICKET-009 follow-up / ChatGPT shared conversation).
 * Никаких настроек чата, snapshot, id юзера и служебных полей.
 */
final class SharedChatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'title' => $this->title,
            'world_title' => $this->world_title,
            'persona_name' => $this->persona_name,
            'messages' => $this->messages->map(static fn ($message): array => [
                'role' => $message->role,
                'content' => $message->content,
                'created_at' => $message->created_at?->toIso8601String(),
            ])->values(),
        ];
    }
}
