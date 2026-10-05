<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreWorldShareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('identity') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'permission' => ['sometimes', 'string', Rule::in(['view', 'fork'])],
            'expires_at' => ['sometimes', 'nullable', 'date', 'after:now'],
        ];
    }
}
