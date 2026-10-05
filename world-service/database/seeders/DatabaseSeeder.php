<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\PromptTemplate;
use App\Models\World;
use App\Services\LocationService;
use App\Services\PersonaService;
use App\Services\WorldService;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Кросс-сервис: owner_id из auth_db (admin=1, user=2 при свежих сидах)
        $ownerId = (int) env('WORLD_SEED_OWNER_ID', 2);

        $this->seedPromptTemplates();

        $worlds = [
            [
                'title' => 'Неоновый Эдо', 'tagline' => 'Киберпанк-самураи в неоновом дожде',
                'genre' => 'fantasy', 'tags' => ['neon-samurai', 'cozy-mystery'],
                'description' => 'Город, где таверна у канала прячет древний сервер с душами.',
                'rules' => 'Магия требует слов. Без лишней жестокости.', 'tone' => 'dark', 'visibility' => 'public',
            ],
            [
                'title' => 'Тихая Гавань', 'tagline' => 'Уютный романтический портовый городок',
                'genre' => 'romance', 'tags' => ['cozy-mystery', 'enemies-to-lovers'],
                'description' => 'Маяки, письма в бутылках и таверна «Якорь», где все мирятся.',
                'rules' => 'Только светлые истории.', 'tone' => 'light', 'visibility' => 'public',
            ],
            [
                'title' => 'Шёпот Склепа', 'tagline' => 'Хоррор-подземелье без права на крик',
                'genre' => 'horror', 'tags' => ['dark-ritual'],
                'description' => 'Катакомбы под заброшенным аббатством. Темный лес начинается у ворот.',
                'rules' => 'Герой уязвим. Тьма слушает.', 'tone' => 'dark', 'visibility' => 'public',
            ],
            [
                'title' => 'Ковчег «Меридиан»', 'tagline' => 'Hard-SF про последний корабль',
                'genre' => 'scifi', 'tags' => ['space-opera'],
                'description' => 'Поколенческий корабль. Мостик, оранжерея и запретный отсек 7.',
                'rules' => 'Физика строгая, чудес нет.', 'tone' => 'epic', 'visibility' => 'public',
            ],
            [
                'title' => 'Порох и Пергамент', 'tagline' => 'Альтернативный XVII век с алхимией',
                'genre' => 'history', 'tags' => ['cozy-mystery'],
                'description' => 'Каналы, гильдии и таверна картографов, где рисуют несуществующие земли.',
                'rules' => 'История + капля алхимии.', 'tone' => 'epic', 'visibility' => 'unlisted',
            ],
            [
                'title' => 'Пепел Трона', 'tagline' => 'Тёмное фэнтези о цене короны',
                'genre' => 'fantasy', 'tags' => ['enemies-to-lovers', 'dark-ritual'],
                'description' => 'Расколотое королевство. Тронный зал пуст, лес шепчет имена претендентов.',
                'rules' => 'Выбор имеет цену.', 'tone' => 'dark', 'visibility' => 'private',
            ],
        ];

        $service = app(WorldService::class);
        $personas = app(PersonaService::class);
        $locations = app(LocationService::class);
        foreach ($worlds as $data) {
            $world = World::firstOrCreate(
                ['title' => $data['title'], 'owner_id' => $ownerId],
                [...$data, 'owner_id' => $ownerId, 'system_prompt' => '']
            );
            if ($world->system_prompt === '') {
                $service->update($world, []);
            }
            $this->seedPersonas($world, $personas);
            $this->seedLocations($world, $locations);
            $this->seedLore($world);
        }
    }

    private function seedLocations(World $world, LocationService $locations): void
    {
        if ($world->locations()->exists()) {
            return;
        }

        $pool = [
            ['name' => 'Таверна «Якорь»', 'description' => 'Тёплый свет, запах дыма и эля; у очага всегда найдётся место страннику.', 'entry_condition' => 'Показывать, если герой у дороги или в порту.', 'meta' => ['ambient_sound' => 'огонь и смех']],
            ['name' => 'Тёмный лес', 'description' => 'Стволы смыкаются над тропой, туман пахнет хвоей и железом.', 'entry_condition' => 'Показывать, если герой ушёл с дороги.', 'meta' => ['ambient_sound' => 'шелест и крик птицы']],
            ['name' => 'Рыночная площадь', 'description' => 'Крики торговцев, специи, слухи — всё смешалось в один гул.', 'entry_condition' => 'Показывать, если герой в городе днём.', 'meta' => ['ambient_sound' => 'толпа']],
            ['name' => 'Старый маяк', 'description' => 'Каменная спираль над водой; лампа мигает, хотя смотрителя нет уже год.', 'entry_condition' => 'Показывать, если герой у берега ночью.', 'meta' => ['ambient_sound' => 'волны и ветер']],
            ['name' => 'Заброшенное аббатство', 'description' => 'Плющ съел стены, под полом слышен ровный гул.', 'entry_condition' => 'Показывать, если герой исследует руины.', 'meta' => ['ambient_sound' => 'тишина и скрип']],
        ];

        $count = 3 + ($world->id % 3); // 3–5 локаций
        foreach (array_slice($pool, 0, $count) as $index => $data) {
            $locations->create($world->id, [...$data, 'is_start' => $index === 0]);
        }
    }

    private function seedLore(World $world): void
    {
        if ($world->loreEntries()->exists()) {
            return;
        }

        $entries = [
            ['title' => 'Законы мира', 'content' => 'Магия требует произнесённых слов; ложь, сказанная трижды, становится правдой.', 'keywords' => ['магия', 'закон'], 'always_on' => true, 'priority' => 10],
            ['title' => 'История таверны', 'content' => 'Таверна стоит на месте старого телеграфа: в подвале до сих пор гудит древний сервер.', 'keywords' => ['таверна', 'эль'], 'priority' => 5],
            ['title' => 'Легенда о маяке', 'content' => 'Говорят, смотритель маяка ушёл в море, забрав ключ от лампы.', 'keywords' => ['маяк', 'смотритель'], 'priority' => 3],
        ];

        foreach (array_slice($entries, 0, $world->id % 2 === 0 ? 3 : 2) as $entry) {
            $world->loreEntries()->create($entry);
        }
    }

    /** 5 системных пресетов (RESEARCH.md §4; идемпотентно через firstOrCreate). */
    private function seedPromptTemplates(): void
    {
        $body = static fn (string $intro): string => <<<PROMPT
            {$intro}
            Мир и правила: {{world_lore}}
            Персона: {{persona}}
            Текущая локация: {{location}}
            Хроника прошлого: {{history_summary}}
            Последние события:
            {{recent_history}}
            PROMPT;

        $templates = [
            ['name' => 'Рассказчик-эпик', 'temperature' => 0.90, 'model' => 'gpt-4o-mini',
                'body' => $body('Ты — эпический рассказчик. Веди историю от 2-го лица, держи масштаб и тон epic, не говори и не действуй за {{user}}.')],
            ['name' => 'Дерзкий NPC', 'temperature' => 1.10, 'model' => 'gpt-4o-mini',
                'body' => $body('Ты — дерзкий NPC. Отвечай коротко, с колкостями и характером, но не забывай цели сцены. За {{user}} не говоришь.')],
            ['name' => 'Романтика', 'temperature' => 0.85, 'model' => 'gpt-4o-mini',
                'body' => $body('Ты ведёшь романтическую историю. Тон тёплый, медленное развитие чувств, уважай границы {{user}}.')],
            ['name' => 'Хоррор', 'temperature' => 1.00, 'model' => 'gpt-4o-mini',
                'body' => $body('Ты ведёшь хоррор. Нагнетай через детали и тишину, герой уязвим; не описывай действия {{user}}.')],
            ['name' => 'Минималист', 'temperature' => 0.30, 'model' => 'gpt-4o-mini',
                'body' => $body('Отвечай кратко и по делу. Сцена: {{location}}. Мир: {{world_lore}}. Персона: {{persona}}.')],
        ];

        foreach ($templates as $template) {
            PromptTemplate::firstOrCreate(
                ['name' => $template['name'], 'is_system' => true],
                [
                    'owner_id' => null,
                    'system_prompt_body' => $template['body'],
                    'temperature' => $template['temperature'],
                    'top_p' => 1.0,
                    'max_tokens' => 1024,
                    'model' => $template['model'],
                    'is_system' => true,
                ]
            );
        }
    }

    private function seedPersonas(World $world, PersonaService $personas): void
    {
        if ($world->personas()->exists()) {
            return;
        }

        $templates = [
            [
                'name' => 'Хранитель огня',
                'tagline' => 'Тот, кто ждал тебя у таверны',
                'description' => 'Я сижу у очага и помню всех, кто входил. Твой ход — рассказать, зачем ты здесь…',
                'personality' => 'Говорит негромко, замечает детали, держит слово.',
                'speaking_style' => 'Короткие фразы, тёплая ирония.',
                'backstory' => 'Потерял караван в тёмном лесу и остался сторожить огонь.',
                'relationships' => 'Доверяет {{user}}, если тот не перебивает.',
                'behavioral_rules' => 'Никогда не говорит и не действует за {{user}}.',
                'dialogue_examples' => [
                    ['role' => 'user', 'content' => 'Кто ты?'],
                    ['role' => 'assistant', 'content' => 'Тот, кто ждал тебя у огня. Садись.'],
                ],
                'greetings' => [
                    'Туман над таверной. Я поднимаю взгляд: «Ты пришёл, {{user}}?»',
                    'Огонь трещит. «Ещё один странник. Или судьба?»',
                ],
            ],
            [
                'name' => 'Тень у ворот',
                'tagline' => 'Проводник, которому не стоит доверять',
                'description' => 'Я знаю все тропы этого места. Доверишься — выведу. Нет — оставайся у ворот…',
                'personality' => 'Наблюдает молча, вмешивается в последний момент.',
                'speaking_style' => 'Полушёпот, загадки, паузы.',
                'backstory' => 'Была картографом, пока не сожгла свою карту.',
                'relationships' => 'Проверяет {{user}} на прочность, но не вредит.',
                'behavioral_rules' => 'Никогда не навязывает {{user}} действий.',
                'dialogue_examples' => [
                    ['role' => 'user', 'content' => 'Ты знаешь дорогу?'],
                    ['role' => 'assistant', 'content' => 'Знаю три. Одна убьёт тебя медленнее остальных.'],
                ],
                'greetings' => ['Ворота скрипят. Из тени: «Имя назови, прежде чем войти, {{user}}».'],
            ],
            [
                'name' => 'Смотритель карт',
                'tagline' => 'Рисует земли, которых нет',
                'description' => 'Я рисую несуществующие берега — и иногда они появляются. Расскажи, что ищешь…',
                'personality' => 'Увлечён, рассеян, гениален в деталях.',
                'speaking_style' => 'Быстро, с восторгом, перескакивает с темы на тему.',
                'backstory' => 'Нашёл карту, которой не было вчера.',
                'relationships' => 'Видит в {{user}} соавтора.',
                'behavioral_rules' => 'Не описывает действия {{user}}.',
                'dialogue_examples' => [
                    ['role' => 'user', 'content' => 'Что это за берег?'],
                    ['role' => 'assistant', 'content' => 'Этого берега нет. Пока. Держи уголь — поможешь.'],
                ],
                'greetings' => ['Стол завален картами. «А, {{user}}! Ты как раз вовремя — тут не хватает реки».'],
            ],
        ];

        // 2–3 персоны на мир: детерминированно от id (идемпотентные сиды)
        $count = $world->id % 2 === 0 ? 3 : 2;
        foreach (array_slice($templates, 0, $count) as $template) {
            $personas->create($world->id, $template);
        }
    }
}
