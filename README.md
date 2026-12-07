# AiChat

A role-play chat app built as a Laravel microservice monorepo: streaming replies, pins and rolling summaries for memory, and one service that owns provider routing, retries, and circuit breaking.

Pet project, active MVP. The demo runs without an API key. The product name in the UI is **Sopire**.

**Status:** active development, MVP. **Stack:** Laravel, Reverb, PostgreSQL, Redis, Vue 3, Docker.

## What it is

AiChat lets users create a world, characters, and a story, then talk to LLM-driven characters. It stores history, locations, lore, and conversation memory, supports branching and regeneration, streams replies over SSE with Reverb for discrete events, and works with multiple LLM providers.

The interesting part is the backend: a Laravel microservice monorepo with a dedicated AI orchestrator, queues, realtime, moderation, credits, Free/Pro limits, and a MoonShine admin panel.

## What works

- Worlds, characters, locations, and lore.
- AI chat with streaming responses.
- Layered memory: pins, summaries, branching, regeneration.
- LLM orchestration: OpenAI, OpenAI-compatible (OpenRouter and others), Ollama, fake. Model routing, retries, timeouts, circuit breaker.
- Realtime over Reverb WebSocket and private channels.
- Laravel Horizon queues: AI replies, location detection, summaries, broadcasts.
- Moderation: reports, NSFW flags, threshold-based hiding.
- Free/Pro plan limits and a credit ledger.
- MoonShine admin: users, worlds, chats, AI requests, credits, reports, health, audit.
- Vue 3 SPA: chat, world wizard, voice input, prompt builder, Pro page.
- Docker Compose demo with seed data, smoke tests, and a Postman collection.

## Notes from building AiChat

- Provider calls have timeouts, retries and a circuit breaker. When a provider fails, the error is handled and visible.
- Memory is pins plus rolling summaries. The pgvector table is a stub; retrieval is not built yet.
- The gateway has an OpenAPI spec and a smoke script with 65 checks.
- Specs and tickets are in the repo. I use AI to draft; I review and verify.

## Architecture

```mermaid
flowchart TB
    Browser[Vue 3 SPA] -->|HTTP :8080| Gateway[Gateway]
    Browser -->|WS :8085| Realtime[Realtime / Reverb]
    Gateway --> Auth[auth-service]
    Gateway --> World[world-service]
    Gateway --> Chat[chat-service]
    Gateway --> AI[ai-orchestrator]
    Chat -->|internal LLM API| AI
    Chat -->|broadcast| Realtime
    Chat --> Redis[(Redis / Horizon)]
    Auth --> AuthDB[(auth_db)]
    World --> WorldDB[(world_db)]
    Chat --> ChatDB[(chat_db)]
    AI --> AIDB[(ai_db)]
    Admin[MoonShine admin] --> AuthDB
    Admin --> ChatDB
    Admin --> AIDB
```

- **gateway** - single entry point: Sanctum introspection, rate limiting, CORS, OpenAPI.
- **auth-service** - users, tokens, plans, limits.
- **world-service** - worlds, characters, locations, lore.
- **chat-service** - chats, messages, memory, moderation, queues.
- **ai-orchestrator** - LLM gateway: providers, routing, retries, circuit breaker, `ai_requests`.
- **realtime-service** - Reverb WebSocket.
- **admin-service** - MoonShine admin.
- **frontend** - Vue 3 + Vite + Tailwind.

### Decisions and tradeoffs

- **Separate AI orchestrator.** Provider calls, retries, timeouts, and circuit breaking live in one service. Chat does not know which provider is used, and a provider outage does not take down chat. Cost: one more deployable and an internal API contract.
- **PostgreSQL 16 with a pgvector schema prepared for future retrieval.** Retrieval is not implemented yet, so there is no vector database decision to make. If the corpus and QPS grow, adding retrieval will be a separate design decision.
- **Reverb instead of Pusher.** Self-hosted WebSocket keeps the demo keyless and the stack portable. Cost: one more process to operate.
- **Seven services is more than a solo MVP needs.** The boundaries model a real product (auth, world, chat, AI, realtime, admin) and isolate failure domains. For a smaller team, I would collapse auth/world/chat into a modular monolith and keep the AI orchestrator separate.

## Quick start

```bash
git clone https://github.com/de5peratee/AiChat.git
cd AiChat
make up-all
make seed
```

- SPA: http://localhost:5173 (`user@demo.local` / `password123`)
- Admin: http://localhost:8086/admin (`admin@demo.local` / `password123`)
- OpenAPI: http://localhost:8080/docs

Requirements: Docker and Docker Compose v2. PHP and Composer are not required locally.

`AI_PROVIDER=fake` is the default, so the demo works without API keys. To use a real model, set `AI_PROVIDER`, `AI_API_KEY`, and `AI_BASE_URL` in `ai-orchestrator/.env`.

## Repository layout

```text
gateway/            # API gateway, auth introspection, rate limit, OpenAPI
auth-service/       # users, tokens, plans, limits
world-service/      # worlds, personas, locations, lore
chat-service/       # chats, messages, memory, moderation, queues
ai-orchestrator/    # LLM providers, routing, retries, circuit breaker
realtime-service/   # Reverb WebSocket
admin-service/      # MoonShine admin
frontend/           # Vue 3 + Vite + Tailwind
infra/              # Docker Compose, scripts, events
tickets/            # specs and implementation notes
```

## Quality checks

```bash
bash infra/scripts/smoke.sh   # end-to-end smoke: 65 checks through the gateway
make test                     # auth-service tests
```

- Tests across seven services and 35 migrations.
- CI: frontend typecheck, lint, and tests; backend tests for seven services; Larastan; Pint; dependency audit.
- Postman collection: 52 requests with assertions.

## Documentation

- [USER_GUIDE.md](USER_GUIDE.md) - user flows.
- [admin-service/ADMIN.md](admin-service/ADMIN.md) - admin panel.
- [infra/EVENTS.md](infra/EVENTS.md) - WebSocket events.
- [tickets/](tickets/) - specs and implementation notes.
- `http://localhost:8080/docs` - OpenAPI.

## Limitations

- Pet project, MVP.
- The admin service reads `auth_db`, `chat_db`, and `ai_db` directly. This is an MVP shortcut.
- The UI is in Russian.
- Some flows are still in development.

## Roadmap

- Move admin reads behind a dedicated API.
- Add more tests and observability.
- Improve memory and retrieval context.
- Publish latency and cost benchmarks.

## License

Not specified yet. All rights reserved.
