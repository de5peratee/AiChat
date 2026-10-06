<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('identity') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'world_id' => ['required', 'integer', 'min:1'],
            'persona_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'prompt_template_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'model' => ['sometimes', 'nullable', 'string', 'max:60'],
            'provider' => ['sometimes', 'nullable', 'string', 'max:40'],
        ];
    }
}
