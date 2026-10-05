<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PromptTemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'name' => $this->name,
            'system_prompt_body' => $this->system_prompt_body,
            'temperature' => $this->temperature,
            'top_p' => $this->top_p,
            'max_tokens' => $this->max_tokens,
            'model' => $this->model,
            'few_shot_examples' => $this->few_shot_examples,
            'is_system' => $this->is_system,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
