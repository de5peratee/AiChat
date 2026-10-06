<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Services\AiProviderCatalog;
use App\Services\ChatContextBuilder;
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
            'provider' => $this->effectiveProvider(),
            'context_estimate' => $this->when(
                $request->route('chat') !== null,
                fn (): array => app(ChatContextBuilder::class)->estimate($this->resource),
            ),
            'provider_reset' => $this->isProviderReset(),
            'settings' => $this->settings ?? [],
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

    /** Эффективный провайдер: выбранный (если доступен) или дефолтный. */
    private function effectiveProvider(): ?string
    {
        $slug = $this->settings['provider'] ?? null;

        return app(AiProviderCatalog::class)->effective(is_string($slug) ? $slug : null);
    }

    /** Выбранный провайдер выключен в бекофисе — будет сброшен на дефолт. */
    private function isProviderReset(): bool
    {
        $catalog = app(AiProviderCatalog::class);
        $slug = $this->settings['provider'] ?? null;

        return is_string($slug) && $slug !== ''
            && $catalog->catalog() !== []
            && ! $catalog->isEnabled($slug);
    }
}
