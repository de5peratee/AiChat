# TICKET-099 — ai-orchestrator: отмена и таймауты стрима

```meta
Status: DONE (2026-10-06)
Sprint: 32
Depends: TICKET-098
Skills: laravel-specialist
Estimate: S
```

## Проблема (ресерч)
- `InternalLlmController::stream` не проверяет `connection_aborted()` и не умеет прервать
  чтение провайдера: при обрыве клиента запрос к LLM продолжается (тратятся токены/деньги).
- `OpenAiProvider` использует общий `timeout = ai.timeout` (60с) как **общий** таймаут запроса,
  что может обрывать длинный стрим; нет `connect_timeout`.

## Объём
1. В цикле стрима проверять `connection_aborted()` и прерывать генератор провайдера.
2. Разделить таймауты: `connect_timeout` (короткий) + отдельный `stream_timeout` (длинный/0).
3. Конфиг `config/ai.php`: `connect_timeout`, `stream_timeout`.
4. Тест: обрыв клиента прекращает чтение (мок-провайдер со счётчиком).

## Acceptance Criteria
- [ ] Обрыв клиента → провайдер не читается дальше.
- [ ] Длинный стрим не режется 60-секундным таймаутом.
- [ ] `composer analyse` + тесты зелёные.

## Risk
Низкий.

## Итог выполнения
- `InternalLlmController::stream` проверяет `connection_aborted()` и прекращает чтение провайдера (без трат токенов).
- `OpenAiProvider`: `connect_timeout` (10с) + отдельный `stream_timeout` (300с) вместо общего 60с.
- `config/ai.php`: `stream_timeout`, `connect_timeout`. ai-orchestrator 51 passed, analyse OK.
