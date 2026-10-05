<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ChatShareResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'token' => $this->share_token,
            'url' => rtrim((string) config('services.frontend_url'), '/').'/shared/chats/'.$this->share_token,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
