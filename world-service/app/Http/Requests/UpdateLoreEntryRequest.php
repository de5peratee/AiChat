<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateLoreEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('identity') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'min:2', 'max:120'],
            'content' => ['sometimes', 'string', 'min:1', 'max:2000'],
            'keywords' => ['sometimes', 'array', 'min:1', 'max:20'],
            'keywords.*' => ['string', 'min:2', 'max:50'],
            'enabled' => ['sometimes', 'boolean'],
            'always_on' => ['sometimes', 'boolean'],
            'probability' => ['sometimes', 'numeric', 'between:0,1'],
            'sort_order' => ['sometimes', 'integer'],
            'priority' => ['sometimes', 'integer'],
            'group_label' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }
}
