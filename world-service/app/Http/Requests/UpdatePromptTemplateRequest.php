<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdatePromptTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('identity') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:2', 'max:120'],
            'system_prompt_body' => ['sometimes', 'string', 'min:20', 'max:20000'],
            'temperature' => ['sometimes', 'numeric', 'between:0,2'],
            'top_p' => ['sometimes', 'numeric', 'between:0,1'],
            'max_tokens' => ['sometimes', 'integer', 'between:128,8000'],
            'model' => ['sometimes', 'string', 'max:60'],
            'few_shot_examples' => ['sometimes', 'nullable', 'array', 'max:10'],
            'few_shot_examples.*.role' => ['required_with:few_shot_examples', 'string', Rule::in(['user', 'assistant', 'system'])],
            'few_shot_examples.*.content' => ['required_with:few_shot_examples', 'string', 'max:4000'],
        ];
    }
}
