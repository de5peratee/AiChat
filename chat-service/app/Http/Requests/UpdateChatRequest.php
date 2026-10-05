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
            'provider' => ['sometimes', 'nullable', 'string', 'max:40'],
            'is_pinned' => ['sometimes', 'boolean'],
            'is_archived' => ['sometimes', 'boolean'],
        ];
    }
}
