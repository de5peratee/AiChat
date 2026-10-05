<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ForkWorldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('identity') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Токен fork-шары для закрытых миров (публичные форкаются без него)
            'share_token' => ['sometimes', 'nullable', 'string', 'size:32'],
        ];
    }
}
