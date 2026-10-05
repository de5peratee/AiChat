<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chat_id' => $this->chat_id,
            'role' => $this->role,
            'content' => $this->content,
            'status' => $this->status,
            'parent_id' => $this->parent_id,
            'variant_index' => $this->variant_index,
            'variants_count' => $this->variants_count ?? null,
            'rating' => $this->rating,
            'model_used' => $this->model_used,
            'client_message_id' => $this->client_message_id,
            'error' => $this->when($this->status === 'failed', $this->error),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
