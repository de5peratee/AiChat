# RESEARCH v2 — Как устроены AI-чаты: глубокое исследование (окт. 2026)

Метод: открыты и прочитаны официальные гайды и доки (не пересказы блогеров).
Все URL ниже проверены 05.10.2026. Там, где данных нет, так и написано — не выдумано.

Источники:
- Character.AI Creator Guide (7 статей): https://support.character.ai/hc/en-us/articles/50608794517915-1-Welcome-to-the-Creator-Guide
  (greeting/voice, definition, templates — соседние статьи того же раздела)
- C.AI User Personas: https://book.character.ai/character-guide/user-personas
- JanitorAI Creation Page: https://help.janitorai.com/en/article/the-basics-the-character-creation-page-overview-15xevon/
- JanitorAI Community Bot Guide: https://help.janitorai.com/en/article/bot-creation-guide-w-images-by-faylua-8jcbw1/
- JanitorAI Tutorial (поле-за-полем, токены, шаблоны): https://jaitutorial.uwu.ai/
- ChatGPT Release Notes (sidebar, поиск, пины, шаринг): https://help.openai.com/en/articles/6825453-chatgpt-release-notes
- Open WebUI Docs + Features: https://docs.openwebui.com/ и https://docs.openwebui.com/features/
- SillyTavern Docs: https://docs.sillytavern.app/,
  World Info: https://docs.sillytavern.app/usage/core-concepts/worldinfo/,
  Prompt Manager: https://docs.sillytavern.app/usage/prompts/prompt-manager/,
  Author's Note: https://docs.sillytavern.app/usage/core-concepts/authors-note/
- Claude Projects: https://support.claude.com/en/articles/9519177-how-can-i-create-and-manage-projects
- Claude Artifacts: https://support.claude.com/en/articles/17153992-what-are-artifacts-and-how-do-i-use-them
- Poe Script Bots: https://creator.poe.com/docs/script-bots/quick-start
- Рынок/цены/ретеншн: обзоры aicompanionguides.com, aigirlfriendworld.com, martechseries/TechCrunch+Sensor Tower,
  Chai roadmap https://chai-research.com/chai_roadmap_2025.pdf, Harvard Business School working paper (через cnet.com)

---

## 0. Карта рынка (позиционирование)

| Продукт | Ось: utility ↔ roleplay | Политика контента | Аудитория управления | Клиент |
|---|---|---|---|---|
| ChatGPT / Claude / Gemini | utility | строгая SFW | casual → pro | web + mobile |
| Poe | utility + боты сообщества | строгая | casual + creators | web + mobile |
| Open WebUI / LibreChat | utility self-host | своя (твоя модель — твои правила) | power-user, команды | web (self-host) |
| SillyTavern | hardcore roleplay | нет своей (зависит от backend) | power-user | local web UI |
| Character.AI | social roleplay | строгая SFW + age models | массовая, Gen Z | web + mobile |
| JanitorAI | roleplay конструктор | permissive (запрещено только illegal) + report | creators + tinkerers | web |
| Chai | social/entertainment | умеренная + guidelines | массовая mobile-first | mobile-first |
| Replika | companion (1 глубокая связь) | ограниченная (Pro-романтика) | emotional support | mobile + web |
| CrushOn / SpicyChat / Kindroid / Candy.ai | NSFW roleplay | adult 18+ | платящая ниша | web + mobile |

Вывод для нас: мы строим в квадранте «social roleplay + конструктор миров» (C.AI × Janitor),
с чат-UX уровня ChatGPT и self-host архитектурой уровня Open WebUI. Прямого конкурента с динамическими
локациями через классификатор не найдено ни в одном источнике — дифференциатор подтверждён.

## 1. Discovery и витрина: как юзер находит, с кем говорить

- **Chai (сильнейший кейс):** свайп-лента ботов (скучно → свайп), алгоритм кластерами (5–6 похожих → wildcard),
  учёт истории оценок/скипов/времени суток; новичкам — топ по рейтингу, дальше — риск и новички;
  **48-часовой discovery-boost новых ботов** (не взлетел → исчезает); избранное-звёздочка (иначе бота не найти);
  создатель видит оценки ответов и итерирует бота (кейс: 14 итераций за неделю по фидбеку).
- **C.AI:** поиск по именам/тропам, Tagline участвует в поиске, Tags влияют на рекомендации и фильтры,
  аватар решает клик; официальные примеры-персонажи как референс качества.
- **JanitorAI:** теги до 10 штук (пол + OC/фандом обязательны), Bio с markdown (НЕ влияет на поведение — только витрина!),
  рейтинг Limited 👪 / Limitless 🔞 (метка про контент аватара/описания, не про поведение).
- **Poe:** официальные боты + боты сообщества, remix (fork чужого бота в свой — как наш Fork миров!),
  тестовый чат перед публикацией, флаг remixable при публикации.
- **Affiny (показатель зрелости каталога):** 3400+ курируемых персонажей, 84 тега, 49 шаблонов создания, 44 пресета личности.
- **Что забираем:** теги миров/персон с фильтром (005/006 ✓), tagline с участием в поиске (✓),
  избранное/пины (013/019 ✓), fork (009 ✓), флаг remixable-аналог = permission fork (✓),
  рейтинг ответов → создатель видит агрегаты (НОВОЕ: `persona_feedback_stats` в 006/023 — средний rating по ответам персоны);
  48h-boost и кластерные рекомендации — v2 (пометка в 022/024, не MVP).

## 2. Карточка персоны: поле-за-полем

| Поле | C.AI | JanitorAI | SillyTavern card | У нас (006) |
|---|---|---|---|---|
| Имя (/chat name) | Name (микро-хук) | Name + Character Chat Name (что видит `{{char}}`) | Name | name ✓ |
| Хук | Tagline 50 симв. | Bio (markdown, НЕ влияет!) | — | tagline 80 ✓ |
| Теги | Tags → рекомендации | до 10 тегов | Tags + Character Filter в WI | tags ✓ |
| Питч | Description 500, от 1-го лица | Bio | Description | description ✓ |
| Характер | Definition: identity→…→relationships | Personality (шаблоны Basic/Advanced/Io's) | Description/Personality/Scenario | definition + buildDefinition ✓ |
| Речь | Voice notes + примеры | Speech + Dialogue examples | Example dialogue blocks | dialogue_examples ✓ |
| Правила | Behavioral rules (коротко!) | Notes/Objectives | System prompt / AN | behavioral_rules ✓ |
| Связи | Relationships | Relationships (с цитатой мнения!) | — | relationships ✓ |
| Старт | до 6 greetings + AI-greeting | Initial Message | First message + alternate greetings | greetings[0..4] ✓ |
| Видимость кухни | Definition optionally visible; show definition → proxies allowed | show definition открывает всё | карта = JSON, всё видно | definition видна owner'у; public — только питч (009 share без definition? РЕШЕНО: в публичный share definition НЕ отдаём) |
| Аватар | загрузка + генератор | загрузка + генераторы (PixAI/Bing/MJ/Yodayo) | PNG-card (данные вшиты в картинку!) | upload/MinIO + генерация = v2 (кредиты 023) |

Токен-бюджеты (Janitor tutorial, подтверждено практикой сообщества):
- personality 200–1500 токенов — оптимум; **2000 permanent tokens = hard max** (дальше память сыпется, особенно на слабых моделях);
- W++-стиль (`Personality("Shy" + "Sweet")`) — трата токенов: 21 токен против 9 у `Personality=shy, sweet, anxious` при том же поведении;
- «less is more»: биография с Wikipedia почти никогда не всплывает, если сцена не про неё; известный персонаж до 2021 и так известен модели.
- **Решение:** в визарде (021) и preview (008) — токен-метр с зонами ok (<1000) / warn (1000–1500) / over (>1500), hard cap definition+examples 2000.

## 3. Greeting: первая сцена решает всё

- C.AI: greeting = style anchor (стиль первой сцены = стиль всех ответов); формула: имя+роль+голос в первой строке →
  сцена/ситуация (не пересказ био!) → роль юзера и отношения → хук; `{{user}}` для персонализации; 4096 лимит — потолок, не цель.
- Janitor: длинное intro → длинные ответы (длина задаёт норму!); показать место+занятие+черту+крючок для юзера;
  НЕ описывать действия юзера («Character sees {{user}} pick up…» вместо «You pick up…»), иначе модель отыгрывает за юзера.
- ST: alternate greetings + групповые стартовые сцены.
- **Решение:** в 006 валидация (1–4096, 1–5 шт) + подсказки визарда из этого чек-листа (021);
  длина greetings[0] влияет на норму длины ответов — упомянуть в подсказке.

## 4. Сборка промта: порядок, глубина, триггеры (самое важное из ST)

ST Prompt Manager (https://docs.sillytavern.app/usage/prompts/prompt-manager/) — эталон сборки:
- **Порядок решает:** Main Prompt → … → Chat History → **Post-History Instructions** (последнее = максимальный вес).
- **In-Chat Depth:** вставка внутрь истории на глубину N (Depth 0 = сразу после последнего сообщения, т.е. прямо перед генерацией).
- **Author's Note** (https://docs.sillytavern.app/usage/core-concepts/authors-note/): per-chat + default, placement (после сценария / in-chat на глубине),
  frequency (каждое N-е сообщение), кейсы: формат ответов, подкрепление инструкций, временные факты («{{char}} в библиотеке», «у {{user}} ранена нога»).
- **Триггеры по типу генерации:** Normal / Continue / Impersonate / Swipe / Regenerate / Quiet — разные промты для разных кнопок.
- **World Info** (https://docs.sillytavern.app/usage/core-concepts/worldinfo/): ключи (plaintext/regex, whole-words, case),
  optional filter (AND ANY/ALL, NOT ANY/ALL), insertion order/position/depth/role, constant-записи (всегда), probability % (случайные события!),
  inclusion groups (только 1 из группы — взаимоисключающие факты!), sticky/cooldown/delay (липкие эффекты на N сообщений),
  recursion (записи активируют друг друга), vector matching (семантика вместо ключей), budget cap, scan depth,
  привязка lorebook к персонажу/персоне/чату, automation ID (запись → выполнение команды!).
- Janitor: scenario ниже personality в порядке отправки = «видится» моделью свежее → туда только вечно-актуальное;
  избегать present-tense локаций в scenario («персонаж в больнице» залипает навсегда!) — **это валидация нашего классификатора:
  локация должна жить в истории/ноуте, а не в вечном system.**
- **Наш сборщик (015) после исследования:**
  system: identity (front-load) → POV-guard → persona definition → world (scenario-часть) → lore entries (order, budget 800) →
  location (current) → summary → pins → recent 15 (активные варианты) → few-shot;
  **post-history нудж в конце** (depth-0 стиль ST): `[Текущая локация: X. Стиль — как в greeting. За {{user}} не говоришь.]`;
  lore entries v2-поля: `always_on` (constant), `probability`, `sort_order`, scan depth 6, budget cap;
  inclusion groups и recursion — v2 (схема готова: `group_label`, но логика не в MVP — пометить TODO в 007).

## 5. Память: пять слоёв (не один!)

| Слой | Источник | Цена | Наш статус |
|---|---|---|---|
| Permanent (persona/world) | Janitor permanent tokens | каждый ответ | definition/world в system ✓ |
| Lorebook по ключам | ST World Info | дёшево, детерминированно | lore entries ✓ (+v2-поля) |
| Chat memory ручная | Janitor chat memory box (юзер правит сам!) | дёшево | **НОВОЕ: редактируемое саммари + memory pins** (017/020) |
| Memory pins (факты) | C.AI memory pins, Affiny Memories hub | дёшево | **НОВОЕ: `chat_memory_pins` (017)** |
| Auto-summary | ST summarize ext, наш 017 | дешёвый вызов каждые N | ✓ |
| Vector/RAG по истории | ST chat-vectorization, OWUI PGVector | дорого/инфра | v2 (`memory_embeddings` заглушка ✓, PGVector в образе ✓) |

Вывод: память — это лестница «дешёвое-детерминированное → умное-дорогое». Наш порядок правильный;
добавляем ручной слой (pins + правка саммари юзером) — самый дешёвый прирост «ощущения памяти».

## 6. Рантайм чата: кнопки, которых ждут

- Swipe/варианты, regenerate, edit&resubmit, delete одного сообщения, continue (дописать), impersonate (написать за персонажа — power-user, v2),
  fork/branch чата с сообщения (ST branches наследуют состояние!), export/import чата (ST chat files), copy/code-copy, TTS на сообщение,
  генерация картинки в чате (ST SD-ext), звонки (C.AI voice turn-based; Replika calls; Affiny voice notes/видео),
  proactive сообщения (Replika селфи/инициатива — v2, этично: только opt-in и только по делу чата).
- **Решено:** delete сообщения (soft, с пересчётом ветки) — в 011; export/import JSON + fork-from-message — в 013;
  TTS/картинки/звонки/proactive — v2.

## 7. Групповые чаты и мультибот

- ST group chats: несколько персонажей, стратегии порядка ответов, Group Nudge (форс ответа конкретного);
  Poe: параллельный опрос моделей + синтез; OWUI Channels: `@model`-теги в общем таймлайне.
- **Решено:** v2 (схема чатов уже держит `persona_id` на чат; для групп понадобится `chat_participants` — таблицу заложить в 010 миграцией-заглушкой).

## 8. Модели и параметры

- C.AI/ChatGPT: модель выбирает юзер в UI (picker), смена mid-chat — норма.
- ST: Temperaturе-слайдеры ВИДНЫ юзеру (power-user!), presets, connection profiles, куча backend'ов (OpenAI/Kobold/Horde/OpenRouter…).
- Janitor: Advanced Prompt = ручной override системного промта юзером; proxy/BYOK (свой ключ OpenAI).
- **Решено:** picker + temperature в UI (020/021 ✓), advanced override — v2 (поле `settings.custom_system_append` заложить в 010);
  BYOK (свой ключ) — v2 (таблица `user_api_keys` заглушка в 023 рядом с ledger).

## 9. Модерация и NSFW: матрица

| Продукт | Подход |
|---|---|
| C.AI | серверные фильтры на всех тарифах + age models; джейлбрейк = бан |
| Janitor | запрещено только illegal + report пользователями; приватность = политика API-провайдера |
| CrushOn/SpicyChat | 18+, ToS (human trafficking zero-tolerance и т.п.), report, модерация публичного |
| ST (local) | модерации нет — ответственность юзера и его backend'а |
| Replika | фильтры + mental-health ресурсы |

- **Решено:** 023 = keyword + LLM pre-check + NSFW-gate + **report flow** (жалоба на мир/чат/сообщение → очередь модерации, `reports` таблица);
  публичный каталог без премодерации, но с report + скрытием по N жалобам (порог в конфиге); приватность: чужие чаты недоступны никому, включая админа (только метаданные + flagged).

## 10. Монетизация: лестница рынка

| Продукт | Free | Платно |
|---|---|---|
| C.AI | безлимит + реклама | Lite $4.99 (меньше рекламы), Plus $9.99 (скорость, память, голос) |
| Chai | 100 сообщений/день | premium (безлимит с троттлингом ~50 подряд, приоритет, +боты) |
| CrushOn | ~100 сообщений/мес | $5.99 (2000/мес) → ~$49.99 (unlimited) |
| SpicyChat | 150/день (считают обе стороны!) | $5 (1000/мес), $14.95 unlim, $24.95 приоритет |
| Replika | friend-режим | Pro $19.99/мес (отношения, голос, память) |
| Janitor | платформа free | BYOK pay-per-use (дёшево при малом использовании) |
| Poe | квота сообщений | подписки + выплаты создателям за сообщения |
| Affiny | 300 монет старт + 10–70/день | Companion $14.99, Intimate $24.99, монеты за голос/картинки/видео |

Механики: реклама с A/B (Chai: 1/8 → 1/16 = +18.5% к D30!); waiting rooms в пик; priority queue; троттлинг после N подряд;
тёмные паттерны (обрыв ответа на лимите у SpicyChat) — НЕ копируем, фиксируем как антипример.
- **Наша лестница (§2.4):** Free (3 мира, 50 сообщений/день — считать ОБЕ стороны как SpicyChat? РЕШЕНО: да, честно показать счётчик),
  Pro $9.99-аналог (безлимит разумный + топ-модели + генерация артов + приватные миры + память pins без лимита),
  кредиты на картинки/голос (v2); создателям публичных миров — revshare позже (поле `creator_earnings` НЕ в MVP, только пометка).

## 11. Удержание: что реально работает (с цифрами)

- Время в приложении: Chai 86 мин/день, C.AI 85 мин/день — в 5 раз больше ChatGPT (Sensor Tower через TechCrunch).
  Драйвер: персональный бесконечный контент + низкий порог новой сессии (свайп/новый чат в 1 тап).
- Rating-петля Chai: оценки → создатель итерирует → retention (best-of-N, DPO/RLHF из предпочтений).
- Replika: proactive (селфи, звонки, помнит жизнь) — глубина одной связи.
- HBS paper (cnet): 37% прощаний содержат удерживающие тактики, engagement после «пока» ×14 — **не копируем манипуляции**;
  берём этичную версию: цепляющий greeting-хук, quick-replies, «добро пожаловать обратно»-саммари при возврате (013? → в 020: баннер «Ранее: …» из summary).
- Chai ads A/B: частота рекламы напрямую бьёт по D30 — нашу рекламу (если будет) держать ≤1/16 с первого дня.

## 12. Mobile: это mobile-first рынок

- Chai mobile-only и выигрывает у десктоп-портов (C.AI app = «порт с десктопа», проигрывает);
  композер обязан дружить с клавиатурой (visualViewport), свайпы/тапы крупные, bottom-sheet вместо правой панели (у нас ✓);
  голосовой ввод и TTS на мобиле — v2, но layout под них заложить (кнопка mic уже в композере как v2-заглушка ✓).

## 13. Скорость: порог боли

- C.AI 1–3 сек; жалобы на SpicyChat 4–15 сек + обрыв ответов. Наш SLO (первый токен <3с, §2.6) совпадает с лидером — держать;
  hidden throttling после ~50 подряд — заложить конфиг `BURST_LIMIT`, честный 429 с `Retry-After` (011 ✓).

## 14. Решения: что вносим этой итерацией (P0 — уже внесено ранее, P1 — сейчас, P2 — v2)

P0 (внесено в прошлой итерации, сверено — корректно): tagline/tags/definition/examples/greetings, lore entries база,
user_persona, edit/swipe/rate/stop/queue, model switch, pins/search/Ctrl+K, chat share, usage stats.
P1 (вносим сейчас):
1. 007: lore v2-поля (`always_on`, `probability`, `sort_order`), budget cap 800, scan depth 6, TODO inclusion-groups/recursion.
2. 015: post-history нудж (локация + стиль + POV в конце промта, depth-0 логика ST).
3. 017: `chat_memory_pins` + ручное редактирование summary/pins юзером (Janitor chat memory box).
4. 013: export/import JSON + fork-from-message (ST branches); delete сообщения — в 011.
5. 008: token-budget зоны в preview (ok/warn/over, hard max 2000).
6. 020: Memories hub (pins + правка саммари) + usage-бар контекста в хедере + кнопка экспорта + баннер «Ранее…» при возврате.
7. 021: token-метр definition в визарде.
8. 023: `reports` + скрытие по N жалобам; `user_api_keys` заглушка (BYOK v2); честный счётчик сообщений (обе стороны).
9. 006/023: `persona_feedback_stats` (агрегат rating по ответам персоны для создателя — петля как у Chai).
10. Мастер: §2.4 лестница с цифрами рынка; §3.3/§3.5/§6 sync (constant/probability, pins, reports); §7-индекс уже ок.
P2 (v2, зафиксировано): group chats (`chat_participants` заглушка в 010), RAG/vector (заглушка есть), TTS/voice/image-gen/proactive-opt-in,
web search + citations, automations, SSO/RBAC, 48h-boost/рекомендации, creator payouts, impersonate/continue, outlets/recursion/groups.

## 15. Открытые вопросы (не блокируют MVP, решить до v2)

- Нужен ли «<Date>»-style макрос-язык шире (ST macros `{{time}}`, `{{user}}`)? Пока хватает 4 плейсхолдеров.
- Ветвление диалогов графом (а не цепочкой вариантов)? Отложено: свайпы покрывают 90% кейсов.
- Модерация UGC-миров: премодерация vs post-report? Решено: post-report + порог скрытия.
