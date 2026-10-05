<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PreviewPromptTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('identity') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Неизвестный мир → findOrFail в контроллере → 404 (по спеке тикета)
            'world_id' => ['required', 'integer'],
            'persona_id' => ['sometimes', 'nullable', 'integer', Rule::exists('personas', 'id')->whereNull('deleted_at')],
            'location_id' => ['sometimes', 'nullable', 'integer', Rule::exists('locations', 'id')->whereNull('deleted_at')],
        ];
    }
}
