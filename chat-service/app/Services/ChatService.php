<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\ServiceIdentity;
use App\Models\Chat;
use App\Models\Message;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Бизнес-логика чатов. Контроллеры — только валидация + вызов.
 */
final class ChatService
{
    /** Дефолтный greeting, если у персоны пусто (зеркало Persona::DEFAULT_GREETING из 006). */
    public const DEFAULT_GREETING = 'Оглядись и расскажи, где ты…';

    public function __construct(
        private readonly WorldClient $worlds,
        private readonly AiProviderCatalog $providers,
        private readonly Entitlements $entitlements,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{chat: Chat, greeting: Message}
     */
    public function create(ServiceIdentity $identity, array $data): array
    {
        $world = $this->worlds->world((int) $data['world_id']);
        if ($world === null) {
            abort(404);
        }
        // Мир — это шаблон: играть можно только в своём мире (чужой сначала копируется форком).
        if ((int) ($world['owner_id'] ?? 0) !== $identity->id && ! $identity->isAdmin) {
            abort(403, 'Это чужой мир. Скопируйте его себе, чтобы начать чат.');
        }

        $persona = null;
        if (! empty($data['persona_id'])) {
            $persona = $this->worlds->persona((int) $data['world_id'], (int) $data['persona_id']);
            if ($persona === null) {
                throw ValidationException::withMessages(['persona_id' => ['Персона не принадлежит этому миру.']]);
            }
        }

        $template = null;
        if (! empty($data['prompt_template_id'])) {
            $template = $this->worlds->template((int) $data['prompt_template_id'], $identity->id);
            if ($template === null) {
                abort(403, 'Шаблон недоступен.');
            }
        }

        $location = $world['start_location'] ?? null;

        $snapshot = ChatSnapshotBuilder::build($template, $world, $persona, $location);
        // Выбранная пользователем модель по умолчанию перекрывает шаблон.
        if (! empty($data['model'])) {
            $snapshot['params']['model'] = (string) $data['model'];
        }

        // Провайдер скрыт от пользователя: принимаем явный slug или выводим из модели.
        $settings = [];
        $provider = $this->resolveProvider($identity, $data['provider'] ?? null, $data['model'] ?? null);
        if ($provider !== null) {
            $settings['provider'] = $provider;
        }

        $chat = Chat::create([
            'user_id' => $identity->id,
            'world_id' => (int) $data['world_id'],
            'persona_id' => $persona['id'] ?? null,
            'prompt_template_id' => $template['id'] ?? null,
            'title' => 'Новый чат',
            'current_location_id' => $location['id'] ?? null,
            'prompt_snapshot' => $snapshot,
            'settings' => $settings,
        ]);

        $greeting = $this->createGreetingMessage($chat, $persona);

        $this->worlds->chatsCount($chat->world_id, 1);

        return ['chat' => $chat, 'greeting' => $greeting];
    }

    /** @param array<string, mixed> $data */
    public function update(Chat $chat, array $data): Chat
    {
        $needsSnapshot = array_key_exists('prompt_template_id', $data)
            || array_key_exists('model', $data)
            || array_key_exists('temperature', $data)
            || array_key_exists('top_p', $data)
            || array_key_exists('max_tokens', $data);

        if (array_key_exists('settings', $data)
            || array_key_exists('provider', $data)
            || array_key_exists('context', $data)
            || array_key_exists('model', $data)) {
            $data = $this->mergeSettings($chat, $data);
        }

        $chat->fill(collect($data)->only(['title', 'settings', 'prompt_template_id', 'is_pinned', 'is_archived'])->all());

        if ($needsSnapshot) {
            $chat->prompt_snapshot = $this->rebuildSnapshot($chat, $data['model'] ?? null, collect($data)->only(['temperature', 'top_p', 'max_tokens'])->all());
        }

        $chat->save();

        return $chat;
    }

    public function delete(Chat $chat): void
    {
        $chat->delete();
        $this->worlds->chatsCount($chat->world_id, -1);
    }

    /**
     * Провайдер для нового чата: явный slug или выведенный из модели.
     * Провайдер — внутренняя деталь (скрыт от пользователя); Free ограничен дефолтным.
     */
    private function resolveProvider(ServiceIdentity $identity, mixed $requested, mixed $model): ?string
    {
        $slug = is_string($requested) && $requested !== '' ? $requested : null;
        if ($slug === null && is_string($model) && $model !== '') {
            $slug = $this->providers->providerForModel($model);
        }

        if ($slug === null || ! $this->providers->isEnabled($slug)) {
            return null;
        }

        if (! $this->entitlements->allowsAllProviders($identity->id) && $slug !== $this->providers->defaultSlug()) {
            throw ValidationException::withMessages(['provider' => ['Смена провайдера доступна на Pro.']]);
        }

        return $slug;
    }

    /**
     * settings — единственный источник: provider (валидируется + Pro) и context (слои/лимиты).
     * Произвольные ключи отбрасываются (защита от mass-assignment). Значения можно прислать
     * как top-level (provider/context), так и внутри settings.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function mergeSettings(Chat $chat, array $data): array
    {
        $raw = [];
        if (array_key_exists('settings', $data)) {
            $raw = is_array($data['settings']) ? $data['settings'] : [];
            unset($data['settings']);
        }

        $settings = (array) ($chat->settings ?? []);
        $providerExplicit = array_key_exists('provider', $data) || array_key_exists('provider', $raw);

        if ($providerExplicit) {
            $provider = array_key_exists('provider', $data) ? $data['provider'] : $raw['provider'];

            if ($provider !== null && ! $this->providers->isEnabled($provider)) {
                throw ValidationException::withMessages(['provider' => ['Провайдер недоступен.']]);
            }

            if ($provider !== null
                && ! $this->entitlements->allowsAllProviders((int) $chat->user_id)
                && $provider !== $this->providers->defaultSlug()) {
                throw ValidationException::withMessages(['provider' => ['Смена провайдера доступна на Pro.']]);
            }

            if ($provider === null) {
                unset($settings['provider']);
            } else {
                $settings['provider'] = (string) $provider;
            }
        }
        unset($data['provider']);

        // Провайдер скрыт от пользователя: если явно не задан — выводим из выбранной модели.
        if (! $providerExplicit
            && isset($data['model'])
            && is_string($data['model'])
            && $data['model'] !== '') {
            $derived = $this->providers->providerForModel($data['model']);
            if ($derived !== null && $this->providers->isEnabled($derived)
                && ($this->entitlements->allowsAllProviders((int) $chat->user_id) || $derived === $this->providers->defaultSlug())) {
                $settings['provider'] = $derived;
            }
        }

        if (array_key_exists('context', $data) || array_key_exists('context', $raw)) {
            $context = array_key_exists('context', $data) ? $data['context'] : $raw['context'];

            if ($context === null || $context === []) {
                unset($settings['context']);
            } else {
                $context = array_intersect_key((array) $context, (array) config('context'));
                if ($context !== []) {
                    $settings['context'] = array_merge((array) ($settings['context'] ?? []), $context);
                }
            }
        }
        unset($data['context']);

        $data['settings'] = $settings;

        return $data;
    }

    /** @param array<string, mixed>|null $persona */
    private function createGreetingMessage(Chat $chat, ?array $persona): Message
    {
        $greetings = (array) ($persona['greetings'] ?? []);
        $content = $greetings[0] ?? self::DEFAULT_GREETING;

        return $chat->messages()->create([
            'role' => 'assistant',
            'content' => $content,
            'client_message_id' => (string) Str::uuid(),
            'status' => 'done',
            'variant_index' => 0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $paramsOverrides
     * @return array<string, mixed>
     */
    private function rebuildSnapshot(Chat $chat, ?string $modelOverride, array $paramsOverrides = []): array
    {
        // Явный PATCH = «пересобрать по актуальным данным»: сбрасываем кэш мира/персоны
        $this->worlds->forgetWorld($chat->world_id, $chat->persona_id !== null ? (int) $chat->persona_id : null);

        $world = $this->worlds->world($chat->world_id) ?? [];
        $persona = $chat->persona_id !== null ? $this->worlds->persona($chat->world_id, (int) $chat->persona_id) : null;
        $template = $chat->prompt_template_id !== null
            ? $this->worlds->template((int) $chat->prompt_template_id, (int) $chat->user_id)
            : null;
        $location = $this->locationPayload($world, $chat->current_location_id);

        $snapshot = ChatSnapshotBuilder::build($template, $world, $persona, $location);
        if ($modelOverride !== null) {
            $snapshot['params']['model'] = $modelOverride;
        }
        // Формат промпта чата: явные параметры перекрывают шаблонные.
        foreach (['temperature', 'top_p', 'max_tokens'] as $key) {
            if (array_key_exists($key, $paramsOverrides) && $paramsOverrides[$key] !== null) {
                $snapshot['params'][$key] = $key === 'max_tokens'
                    ? (int) $paramsOverrides[$key]
                    : (float) $paramsOverrides[$key];
            }
        }

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $world
     * @return array<string, mixed>|null
     */
    private function locationPayload(array $world, ?int $locationId): ?array
    {
        if ($locationId === null || ! isset($world['id'])) {
            return null;
        }
        foreach ($this->worlds->locations((int) $world['id']) as $location) {
            if ((int) ($location['id'] ?? 0) === $locationId) {
                return $location;
            }
        }

        return null;
    }
}
