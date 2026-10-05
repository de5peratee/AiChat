<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdatePersonaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('identity') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:2', 'max:100'],
            'tagline' => ['sometimes', 'nullable', 'string', 'max:80'],
            'tags' => ['sometimes', 'array', 'max:10'],
            'tags.*' => ['string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:40'],
            'avatar_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'avatar_upload' => ['sometimes', 'image', 'max:2048'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'personality' => ['sometimes', 'string', 'min:10'],
            'speaking_style' => ['sometimes', 'string', 'max:255'],
            'backstory' => ['sometimes', 'nullable', 'string'],
            'relationships' => ['sometimes', 'nullable', 'string'],
            'behavioral_rules' => ['sometimes', 'nullable', 'string'],
            'dialogue_examples' => ['sometimes', 'nullable', 'array', 'max:10'],
            'greetings' => ['sometimes', 'array', 'max:5'],
            'greetings.*' => ['string', 'min:1', 'max:4096'],
            'voice_notes' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
