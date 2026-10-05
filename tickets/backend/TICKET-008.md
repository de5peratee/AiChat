# TICKET-008 — PromptTemplates: системные + пользовательские + preview

```meta
Status: DONE (2026-10-05, тесты: 11 passed (PromptTemplate), всего 52)
Sprint: 1
Depends: TICKET-005, TICKET-006
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Виды промта (пресеты): температура/стиль/модель + плейсхолдеры + few-shot примеры.

## Объём
- Миграция:
```sql
prompt_templates(id BIGSERIAL PK, owner_id BIGINT NULL, name VARCHAR(120) NOT NULL,
  system_prompt_body TEXT NOT NULL, -- с {{world_lore}} {{persona}} {{location}} {{history_summary}} {{recent_history}}
  temperature NUMERIC(3,2) DEFAULT 0.80 CHECK (temperature BETWEEN 0 AND 2),
  top_p NUMERIC(3,2) DEFAULT 1.00 CHECK (top_p BETWEEN 0 AND 1),
  max_tokens INT DEFAULT 1024 CHECK (max_tokens BETWEEN 128 AND 8000),
  model VARCHAR(60) DEFAULT 'gpt-4o-mini', few_shot_examples JSONB NULL,
  is_system BOOL DEFAULT false, created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now());
CREATE INDEX idx_templates_owner ON prompt_templates(owner_id);
```
- Плейсхолдеры сборки (финальный system для LLM): `{{world_lore}}`=description+rules, `{{persona}}`=name+personality+style, `{{location}}`=current name+desc, `{{history_summary}}`=chat.summary, `{{recent_history}}`=последние K (подставляет 015, здесь только preview).
- Маршруты: `GET /prompt-templates` (system + свои), `POST/PATCH/DELETE` только свои (системный → 403), `POST /prompt-templates/{id}/preview {world_id, persona_id?, location_id?}` → `{rendered_system_prompt, estimated_tokens, budget}` (оценка `ceil(mb_strlen/4)`;
  `budget`: ok (<1000) / warn (1000–1500) / over (>1500 постоянных токенов — память посыпется, урок Janitor hard max 2000, см. RESEARCH.md §2).
- Сидер 5 системных: Рассказчик-эпик (0.9), Дерзкий NPC (1.1), Романтика (0.85), Хоррор (1.0), Минималист (0.3) — через `firstOrCreate(name, is_system=true)`.

## Acceptance Criteria
- [ ] Preview подставляет все плейсхолдеры, неизвестный id мира → 404.
- [ ] Удаление/правка системного → 403. temperature 5 → 422.
- [ ] Pest: скоупы видимости, preview-рендер, валидация диапазонов.

## Итог выполнения
- Дата: 2026-10-05. 11 тестов PromptTemplateTest; сидер 5 системных пресетов (идемпотентный firstOrCreate).
- Что сделано:
  - Миграция `prompt_templates`: CHECK temperature 0..2 / top_p 0..1 / max_tokens 128..8000, `few_shot_examples` JSONB, индекс owner.
  - CRUD: видимость «системные + свои», системные/чужие → 403 на PATCH/DELETE, `is_system`/`owner_id` из запроса игнорируются (форсятся сервером).
  - `POST /prompt-templates/{id}/preview`: рендер `{{world_lore}}` (description+rules), `{{persona}}` (definition), `{{location}}`, `{{history_summary}}/{{recent_history}}` → «—»; `estimated_tokens = ceil(mb_strlen/4)`, зоны `ok <1000 / warn 1000–1500 / over >1500`; неизвестный мир → 404, персона/локация из другого мира → 422.
  - Системные пресеты: Рассказчик-эпик 0.9, Дерзкий NPC 1.1, Романтика 0.85, Хоррор 1.0, Минималист 0.3.
- Follow-ups: реальная подстановка history в 015; token-метр в визарде — 021.
