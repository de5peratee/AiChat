# TICKET-014 — LlmProvider-интерфейс + OpenAI + Fake

```meta
Status: DONE (2026-10-05, тесты: 24 passed; Anthropic — stub v2)
Sprint: 2
Depends: TICKET-001
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Единая абстракция LLM: переключение провайдера env'ом, ретраи, лог в `ai_requests`.

## Объём (БД `ai_db`)
```sql
ai_requests(id BIGSERIAL PK, chat_id BIGINT NULL, message_id BIGINT NULL,
  provider VARCHAR(20) NOT NULL, model VARCHAR(60) NOT NULL,
  purpose VARCHAR(20) NOT NULL CHECK (purpose IN ('reply','detect_location','summary','moderation','image')),
  tokens_in INT DEFAULT 0, tokens_out INT DEFAULT 0, latency_ms INT DEFAULT 0,
  status VARCHAR(10) DEFAULT 'ok' CHECK (status IN ('ok','error','fallback')),
  error TEXT NULL, created_at TIMESTAMPTZ DEFAULT now());
CREATE INDEX idx_aireq_chat_created ON ai_requests(chat_id, created_at DESC);
```
- `interface LlmProvider { chatStream(messages, opts): Generator<string>; chatOnce(messages, opts): string; }`
- `OpenAiProvider` (Guzzle, `POST {base}/chat/completions` stream:true, парсинг `data: {choices[0].delta.content}`, `AI_BASE_URL` для Ollama-совместимости), `AnthropicProvider`-stub (заглушка с TODO), `OllamaProvider`-stub, `LlmProviderFake` (читает `AI_FAKE_REPLY` или отдаёт по словам «Туман сгущается…», для detect_location — настраиваемый JSON через `Fake::queueLocationResult()`).
- `LlmProviderFactory` по `AI_PROVIDER=openai|anthropic|ollama|fake`. Декоратор `RetryingProvider` (3 попытки, exp backoff 1/2/4с, на 429/5xx; после 5 подряд фейлов — circuit-breaker 60с + лог) + фолбэк `AI_FALLBACK_MODEL` (1 попытка, `status=fallback`).
- Каждый вызов пишет `ai_requests` (latency, токены-заглушка `ceil(strlen/4)` до tiktoken-v2).

## Acceptance Criteria
- [ ] Смена `AI_PROVIDER` меняет класс без правок кода (тест фабрики).
- [ ] Стрим-парсинг SSE OpenAI корректен (unit на фикстуре `data: ...`).
- [ ] Ретрай на 429 → успех со 2-й попытки (Http::fake sequences). Тесты без сети.


## Итог выполнения
- Дата: 2026-10-05. 24 теста ai-orchestrator.
- Что сделано: `LlmProvider` (chatStream/chatOnce), `OpenAiProvider` (SSE-парсинг `data: delta`, `AI_BASE_URL` для Ollama), `OllamaProvider`, `AnthropicProvider`-stub, `FakeProvider` (программируемые ответы/сбои); `LlmProviderFactory` по env; `LlmService` — 3 ретрая с backoff, фолбэк-модель (status=fallback), circuit-breaker (5 фейлов → 60с), запись каждого вызова в `ai_requests` (latency/токены/purpose, +rename в CHECK); internal API `/internal/llm/{stream,once,classify-location,summarize,rename}` за X-Internal-Token; промты — константы `Prompts` с VERSION.
- Архитектурное уточнение (осознанное): в монорепо job'ы живут в chat-service (владелец данных), ai-orchestrator — LLM-шлюз; контракт — internal HTTP. Это сохраняет изоляцию БД и развязывает провайдеров.
