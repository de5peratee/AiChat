<?php

declare(strict_types=1);

namespace App\Llm;

use Generator;

/**
 * Детерминированный провайдер для тестов и локальной разработки без ключей.
 * Программируемые ответы: static::$next* (см. reset() в setUp тестов).
 */
final class FakeProvider implements LlmProvider
{
    public static ?string $nextReply = null;

    /** @var array<string, mixed>|null */
    public static ?array $nextLocationResult = null;

    public static ?string $nextSummary = null;

    public static ?string $nextTitle = null;

    /** Сколько следующих вызовов упадут с 429 (проверка ретраев). */
    public static int $failuresBeforeSuccess = 0;

    public function name(): string
    {
        return 'fake';
    }

    public function chatStream(array $messages, array $options = []): Generator
    {
        $this->maybeFail();

        $text = self::$nextReply ?? (string) config('ai.fake_reply');
        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            yield $word.' ';
        }
    }

    public function chatOnce(array $messages, array $options = []): string
    {
        $this->maybeFail();

        return match ($options['purpose'] ?? 'reply') {
            'detect_location' => $this->detectLocation($messages),
            'summary' => self::$nextSummary ?? 'Хроника: герой начал путь у таверны и ищет древний сервер.',
            'rename' => self::$nextTitle ?? 'Таверна у эльфа',
            default => self::$nextReply ?? (string) config('ai.fake_reply'),
        };
    }

    /**
     * Детерминированный локационный «классификатор» для dev/демо:
     * auto-режим ищет название локации из промта в последних репликах игрока.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    private function detectLocation(array $messages): string
    {
        if (self::$nextLocationResult !== null) {
            return (string) json_encode(self::$nextLocationResult);
        }
        $configured = config('ai.fake_location_result');
        if (is_array($configured)) {
            return (string) json_encode($configured);
        }
        if (! config('ai.fake_location_auto')) {
            return (string) json_encode(['location_id' => null, 'confidence' => 0.0, 'reason' => 'fake: явного перемещения нет']);
        }

        $prompt = '';
        foreach ($messages as $message) {
            if (($message['role'] ?? '') === 'user') {
                $prompt = (string) $message['content'];
            }
        }
        $marker = strpos($prompt, 'Последние сообщения:');
        $transcript = mb_strtolower($marker !== false ? substr($prompt, $marker) : '');

        preg_match_all('/- id=(\d+), ([^:]+):/u', $prompt, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $name = mb_strtolower(trim($match[2]));
            foreach (preg_split('/\s+/u', $name) ?: [] as $word) {
                $word = preg_replace('/[^\p{L}\p{N}]/u', '', $word) ?? '';
                if (mb_strlen($word) >= 4 && $transcript !== '' && str_contains($transcript, $word)) {
                    return (string) json_encode([
                        'location_id' => (int) $match[1],
                        'confidence' => 0.92,
                        'reason' => 'fake-auto: упомянута «'.$match[2].'»',
                    ]);
                }
            }
        }

        return (string) json_encode(['location_id' => null, 'confidence' => 0.0, 'reason' => 'fake-auto: явного перемещения нет']);
    }

    public static function reset(): void
    {
        self::$nextReply = null;
        self::$nextLocationResult = null;
        self::$nextSummary = null;
        self::$nextTitle = null;
        self::$failuresBeforeSuccess = 0;
    }

    private function maybeFail(): void
    {
        if (self::$failuresBeforeSuccess > 0) {
            self::$failuresBeforeSuccess--;
            throw new LlmException('fake_429', 429);
        }
    }
}
