<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('identity') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'min:1', 'max:150'],
            'settings' => ['sometimes', 'nullable', 'array'],
            'prompt_template_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'model' => ['sometimes', 'string', 'max:60'],
            'temperature' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:2'],
            'top_p' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:1'],
            'max_tokens' => ['sometimes', 'nullable', 'integer', 'min:128', 'max:8000'],
            'provider' => ['sometimes', 'nullable', 'string', 'max:40'],
            'context' => ['sometimes', 'nullable', 'array'],
            'context.recent_limit' => ['sometimes', 'integer', 'min:4', 'max:40'],
            'context.summary_enabled' => ['sometimes', 'boolean'],
            'context.lore_enabled' => ['sometimes', 'boolean'],
            'context.pins_enabled' => ['sometimes', 'boolean'],
            'context.max_context_tokens' => ['sometimes', 'integer', 'min:1000', 'max:12000'],
            'context.style' => ['sometimes', 'string', 'in:balanced,cinematic,playful,minimal'],
            'is_pinned' => ['sometimes', 'boolean'],
            'is_archived' => ['sometimes', 'boolean'],
        ];
    }
}
