<?php

declare(strict_types=1);

namespace App\Llm;

/**
 * Тексты промтов — именованные константы с VERSION (tickets/ai-engineer/README.md):
 * изменение промта = новая версия + обновление золотых тестов.
 */
final class Prompts
{
    /** Классификатор возвращает строго JSON; порог доверия применяет job (016). */
    public const CLASSIFIER_VERSION = 'v1';

    public const CLASSIFIER_SYSTEM = <<<'TXT'
        Ты — классификатор локаций RPG. Верни СТРОГО JSON вида
        {"location_id": int|null, "confidence": 0..1, "reason": "<=200 символов"}.
        Правила: null, если место неясно или вне списка; не выдумывай id;
        меняй локацию только при явном перемещении героя. Без markdown и пояснений вне JSON.
        TXT;

    public const SUMMARY_VERSION = 'v1';

    public const SUMMARY_PROMPT = <<<'TXT'
        Сожми диалог в «хронику» от 3-го лица (300–500 токенов): ключевые события по порядку,
        устойчивые факты о герое и других персонажах, текущая цель и незакрытые вопросы.
        Стиль: сухая летопись без воды. Не обращайся к герою на «ты».
        TXT;

    public const RENAME_VERSION = 'v1';

    public const RENAME_PROMPT = <<<'TXT'
        Дай короткое название этого чата: 3–5 слов, без кавычек, без точки в конце,
        на языке диалога. Только название, без пояснений.
        TXT;

    public const LORE_IDEA_VERSION = 'v1';

    public const LORE_IDEA_PROMPT = <<<'TXT'
        Ты — редактор лора для ролевого мира. Напиши 2–4 предложения описания мира:
        конкретика с деталями, без общих слов, открытая интрига. Только текст, без заголовков.
        TXT;

    public const WORLD_IDEA_VERSION = 'v1';

    /** @return string */
    public static function worldIdeaPrompt(string $field): string
    {
        return match ($field) {
            'rules' => 'Ты — геймдизайнер. Напиши 2–4 коротких правила мира (что возможно/запрещено). Только список, без воды.',
            'personality' => 'Ты — писатель персонажей. Опиши характер NPC глаголами: что делает, как реагирует. 2–3 предложения.',
            'pitch' => 'Ты — персонаж мира. Напиши самопрезентацию от 1-го лица, до 500 символов, с открытым финалом-вопросом.',
            'greetings' => 'Ты — сценарист. Напиши стартовую сцену диалога 1–3 предложения: место+занятие+крючок для игрока. Не описывай действия игрока.',
            'locations' => 'Ты — художник локаций. Предложи 2 локации: «Название — 1–2 предложения атмосферы». Только список.',
            'lore' => 'Ты — летописец. Напиши 1 факт мира 2–3 предложения: история, правило магии или тайна.',
            default => 'Ты — редактор лора. Напиши 2–4 предложения описания мира: конкретика, интрига. Только текст.',
        };
    }

    /**
     * @param  array<int, array{id: int, name: string, description: string|null}>  $locations
     * @param  array<int, string>  $recentMessages
     */
    public static function classifierUser(array $locations, ?int $currentLocationId, array $recentMessages): string
    {
        $list = implode("\n", array_map(
            static fn (array $l): string => sprintf('- id=%d, %s: %s', $l['id'], $l['name'], (string) ($l['description'] ?? '')),
            $locations
        ));
        $history = implode("\n", array_map(static fn (string $m): string => '- '.$m, $recentMessages));

        return implode("\n", [
            'Локации мира:',
            $list,
            'Текущая локация: '.($currentLocationId ?? 'нет'),
            'Последние сообщения:',
            $history,
        ]);
    }

    /** @param array<int, string> $transcript */
    public static function summaryUser(array $transcript): string
    {
        return "Диалог:\n".implode("\n", $transcript);
    }

    /** @param array<int, string> $transcript */
    public static function renameUser(array $transcript): string
    {
        return "Начало диалога:\n".implode("\n", $transcript);
    }
}
