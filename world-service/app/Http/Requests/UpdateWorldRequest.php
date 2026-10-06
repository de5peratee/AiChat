<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\World;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateWorldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('identity') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'min:3', 'max:150'],
            'tagline' => ['sometimes', 'nullable', 'string', 'max:120'],
            'genre' => ['sometimes', 'string', Rule::in(World::GENRES)],
            'tags' => ['sometimes', 'array', 'max:10'],
            'tags.*' => ['string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:40'],
            'description' => ['sometimes', 'string', 'min:10', 'max:5000'],
            'rules' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'tone' => ['sometimes', 'string', 'max:30'],
            'cover_image_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'visibility' => ['sometimes', 'string', Rule::in(World::VISIBILITIES)],
            'nsfw' => ['sometimes', 'boolean'],
        ];
    }
}
