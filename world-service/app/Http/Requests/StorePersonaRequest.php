<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StorePersonaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('identity') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:80'],
            'tags' => ['sometimes', 'array', 'max:10'],
            'tags.*' => ['string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:40'],
            'avatar_url' => ['nullable', 'url', 'max:500'],
            'avatar_upload' => ['nullable', 'image', 'max:2048'],
            'description' => ['nullable', 'string', 'max:500'],
            'personality' => ['required', 'string', 'min:10'],
            'speaking_style' => ['sometimes', 'string', 'max:255'],
            'backstory' => ['nullable', 'string'],
            'relationships' => ['nullable', 'string'],
            'behavioral_rules' => ['nullable', 'string'],
            'dialogue_examples' => ['nullable', 'array', 'max:10'],
            'dialogue_examples.*.role' => ['required_with:dialogue_examples', 'string'],
            'dialogue_examples.*.content' => ['required_with:dialogue_examples', 'string', 'max:2000'],
            'greetings' => ['sometimes', 'array', 'max:5'],
            'greetings.*' => ['string', 'min:1', 'max:4096'],
            'voice_notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
