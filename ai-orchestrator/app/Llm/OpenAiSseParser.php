<?php

declare(strict_types=1);

namespace App\Llm;

/**
 * Парсер SSE-строк OpenAI-совместимого стрима:
 *   data: {"choices":[{"delta":{"content":"Тум"}}]}
 *   data: [DONE]
 * Вынесен из провайдера отдельно — покрывается unit-тестами на фикстурах.
 */
final class OpenAiSseParser
{
    /** @return array<int, string> дельты из одной строки потока (обычно 0 или 1) */
    public static function parseLine(string $line): array
    {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, ':') || ! str_starts_with($line, 'data:')) {
            return [];
        }

        $data = trim(substr($line, 5));
        if ($data === '' || $data === '[DONE]') {
            return [];
        }

        $json = json_decode($data, true);
        if (! is_array($json)) {
            return [];
        }

        $delta = $json['choices'][0]['delta']['content'] ?? null;

        return is_string($delta) && $delta !== '' ? [$delta] : [];
    }
}
