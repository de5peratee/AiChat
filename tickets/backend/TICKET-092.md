# TICKET-092 — chat: недостающий broadcasting-конфиг, таймауты LLM, идемпотентность операций

```meta
Status: TODO
Sprint: 27
Depends: —
Skills: laravel-specialist
Estimate: M
```

## Цель
Сделать реальный realtime и генерацию предсказуемыми.

## Проблема
- В chat-service **отсутствует `config/broadcasting.php`**, а 5 событий реализуют `ShouldBroadcast` и
  `.env` указывает `BROADCAST_CONNECTION=reverb`; `laravel/reverb` не установлен.
- `LlmClient::stream` — `timeout(0)`, Horizon worker `timeout=60`; долгий ответ убивается и ретраится →
  дублируются варианты (`GenerateAiReply` regenerate не идемпотентен). Ошибка стрима глотается → `tries`
  бесполезен.
- `CreditsClient::spendMessage` игнорирует не-2xx, глотает ошибки → бесплатные сообщения.
- `SendGateService`+`MessageService::send` — TOCTOU дневного лимита.

## Объём
1. `config/broadcasting.php` (reverb/pusher) + установка драйвера или явный `log` в dev.
2. Согласовать таймауты: `$timeout` job'ов > стрима; сделать regenerate идемпотентным (guard по
   `operation_id`/варианту); не глотать ошибки стрима, а пробрасывать для ретрая.
3. `CreditsClient` — проверять статус, ретрай по `ref_id` (idempotency key).
4. Атомарная проверка+запись лимита.

## Acceptance Criteria
- [ ] Broadcast работает на reverb-драйвере (или явный dev-fallback).
- [ ] Повтор job'ы не создаёт дубль варианта (тест).
- [ ] Ошибка LLM приводит к ретраю, а не к «failed» навсегда.
- [ ] Списание кредитов идемпотентно по `ref_id`.

## Risk
Средний/высокий: ядро чата; под тестами.
