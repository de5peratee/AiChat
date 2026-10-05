<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Llm\LlmService;
use App\Llm\Prompts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Пользовательские AI-ручки через gateway (аутентификация на gateway, TICKET-021).
 * Промт строит сервер — произвольные messages от клиента не принимаются.
 */
final class PublicAiController extends Controller
{
    public function __construct(private readonly LlmService $llm) {}

    /** «✨ Сгенерировать лор» в визарде мира: дешёвая модель, фиксированный промт. */
    public function loreIdea(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:150'],
            'genre' => ['required', 'string', 'max:30'],
            'tone' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $context = sprintf(
            "Название: %s\nЖанр: %s\nТон: %s\nТекущее описание: %s",
            $validated['title'],
            $validated['genre'],
            $validated['tone'] ?? 'epic',
            $validated['description'] ?? '(пусто)',
        );

        $text = trim($this->llm->chatOnce(
            [
                ['role' => 'system', 'content' => Prompts::LORE_IDEA_PROMPT],
                ['role' => 'user', 'content' => $context],
            ],
            [
                'model' => (string) config('ai.cheap_model'),
                'temperature' => 0.9,
                'max_tokens' => 400,
                'purpose' => 'reply',
            ],
            ['purpose' => 'reply'],
        ));

        return response()->json(['data' => ['text' => $text]]);
    }
}
