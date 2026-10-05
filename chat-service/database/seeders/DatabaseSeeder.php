<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Chat;
use App\Models\ChatMemoryPin;
use App\Models\LocationEvent;
use App\Models\Message;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Демо-чат для витрины (TICKET-022): 12 сообщений, смена локации Таверна→Лес,
 * вариант ответа (свайп), лайк, два пина памяти. Идемпотентно.
 *
 * Кросс-сервисные id фиксированы сидерами соседей:
 * user 2 (user@demo.local), world 1 «Неоновый Эдо», persona 1, локации 1 (Таверна, старт) и 2 (Тёмный лес).
 */
final class DatabaseSeeder extends Seeder
{
    private const DEMO_USER_ID = 2;

    private const DEMO_WORLD_ID = 1;

    private const DEMO_PERSONA_ID = 1;

    private const START_LOCATION_ID = 1;

    private const FOREST_LOCATION_ID = 2;

    public function run(): void
    {
        if (Chat::where('user_id', self::DEMO_USER_ID)->where('title', 'Таверна у эфира')->exists()) {
            return;
        }

        $chat = Chat::create([
            'user_id' => self::DEMO_USER_ID,
            'world_id' => self::DEMO_WORLD_ID,
            'persona_id' => self::DEMO_PERSONA_ID,
            'title' => 'Таверна у эфира',
            'current_location_id' => self::FOREST_LOCATION_ID,
            'prompt_snapshot' => [
                'version' => 1,
                'rendered_system' => 'Мир «Неоновый Эдо»: город, где таверна у канала прячет древний сервер.',
                'source' => ['world_id' => self::DEMO_WORLD_ID, 'persona_id' => self::DEMO_PERSONA_ID],
                'params' => ['temperature' => 0.9, 'top_p' => 1.0, 'max_tokens' => 1024, 'model' => 'gpt-4o-mini'],
            ],
            'summary' => null,
            'is_pinned' => true,
            'last_message_at' => now()->subHours(2),
        ]);

        $spine = $this->seedDialogue($chat);
        $this->seedAlternateVariant($chat, $spine['second_user']);
        $this->seedLocationChange($chat, $spine['third_assistant']);
        $this->seedMemory($chat);
    }

    /** @return array<string, Message> */
    private function seedDialogue(Chat $chat): array
    {
        $lines = [
            ['assistant', 'Туман над таверной. Я поднимаю взгляд: «Ты пришёл, странник?»'],
            ['user', 'Осматриваюсь: у очага двое спорят о картах, за стойкой — старый терминал.'],
            ['assistant', 'Один из спорщиков машет тебе рукой: «Картограф, наконец-то! Карта врёт — тут реки нет».'],
            ['user', 'Подсаживаюсь к ним и спрашиваю, кто рисует карты.'],
            ['assistant', 'Бармен негромко: «Смотритель рисует несуществующие берега — и иногда они появляются».'],
            ['user', 'Прошу эля и слушаю, как гудит терминал под стойкой.'],
            ['assistant', 'Эль пахнет дымом. Терминал под стойкой отвечает низким гудом, будто соглашается.'],
            ['user', 'Беру факел и выхожу из таверны в тёмный лес.'],
            ['assistant', 'Дверь закрывается за спиной. Тропа сразу теряется в тумане, а стволы смыкаются, будто читали твои мысли.'],
            ['user', 'Кричу в темноту, есть ли тут кто живой.'],
            ['assistant', 'Ответ приходит не сразу: «Живой — да. Живущий здесь — не уверен», — из тумана выступает фигура с фонарём.'],
        ];

        $created = [];
        $parentId = null;
        $index = 0;
        foreach ($lines as [$role, $content]) {
            $message = Message::create([
                'chat_id' => $chat->id,
                'role' => $role,
                'content' => $content,
                'client_message_id' => (string) Str::uuid(),
                'status' => 'done',
                'parent_id' => $parentId,
                'variant_index' => 0,
                'created_at' => now()->subMinutes(90 - $index * 7),
                'updated_at' => now()->subMinutes(90 - $index * 7),
            ]);
            $parentId = $message->id;
            $created[$index] = $message;
            $index++;
        }

        // Лайк на предпоследнем ответе (петля качества создателя, RESEARCH §11)
        $created[10]->update(['rating' => 1]);

        return [
            'second_user' => $created[5],
            'third_assistant' => $created[8],
        ];
    }

    /** Вариант-ответ на одно user-сообщение — демо свайпов ←/→. */
    private function seedAlternateVariant(Chat $chat, Message $userMessage): void
    {
        Message::create([
            'chat_id' => $chat->id,
            'role' => 'assistant',
            'content' => 'Эль приносят в кружке со сколом. «Этот скол — от пули, — говорит бармен. — Долгая история».',
            'client_message_id' => (string) Str::uuid(),
            'status' => 'done',
            'parent_id' => $userMessage->id,
            'variant_index' => 1,
            'created_at' => now()->subMinutes(50),
            'updated_at' => now()->subMinutes(50),
        ]);
    }

    private function seedLocationChange(Chat $chat, Message $trigger): void
    {
        LocationEvent::create([
            'chat_id' => $chat->id,
            'from_location_id' => self::START_LOCATION_ID,
            'to_location_id' => self::FOREST_LOCATION_ID,
            'trigger' => 'ai',
            'confidence' => 0.92,
            'reason' => 'герой вышел из таверны в тёмный лес',
            'message_id' => $trigger->id,
            'created_at' => now()->subMinutes(45),
        ]);
    }

    private function seedMemory(Chat $chat): void
    {
        ChatMemoryPin::create([
            'chat_id' => $chat->id,
            'content' => 'У героя есть факел из таверны «Якорь».',
            'created_by' => self::DEMO_USER_ID,
            'is_ai' => false,
        ]);
        ChatMemoryPin::create([
            'chat_id' => $chat->id,
            'content' => 'В подвале таверны гудит древний сервер.',
            'created_by' => 0,
            'is_ai' => true,
        ]);
    }
}
