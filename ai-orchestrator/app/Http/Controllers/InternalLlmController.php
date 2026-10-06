<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Llm\LlmService;
use App\Llm\LocationClassifierParser;
use App\Llm\Prompts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Единый интерфейс к LLM для сервисов монорепо.
 * Все ручки защищены X-Internal-Token, каждый вызов логируется в ai_requests
 * (это делает LlmService — job'ы «не знают», какой провайдер под капотом).
 */
final class InternalLlmController extends Controller
{
    public function __construct(private readonly LlmService $llm) {}

    /** SSE-прокси стрима: data: {"delta":"..."} ... data: [DONE]. */
    public function stream(Request $request): StreamedResponse
    {
        $validated = $this->validatePayload($request);

        $llm = $this->llm->withProvider($validated['options']['provider'] ?? null);

        return Response::stream(function () use ($validated, $llm): void {
            try {
                foreach ($llm->chatStream($validated['messages'], $validated['options'], $validated['meta']) as $delta) {
                    // Клиент отключился (stop/закрытие вкладки) — прекращаем читать провайдера,
                    // не тратим токены и деньги впустую.
                    if (connection_aborted()) {
                        return;
                    }
                    echo 'data: '.json_encode(['delta' => $delta], JSON_UNESCAPED_UNICODE)."\n\n";
                    @ob_flush();
                    flush();
                }
            } catch (Throwable $e) {
                if (connection_aborted()) {
                    return;
                }
                echo 'event: error'."\n".'data: '.json_encode([
                    'code' => 'llm_error',
                    'message' => $e->getMessage(),
                ], JSON_UNESCAPED_UNICODE)."\n\n";
            }
            if (connection_aborted()) {
                return;
            }
            echo "data: [DONE]\n\n";
            @ob_flush();
            flush();
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function once(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $llm = $this->llm->withProvider($validated['options']['provider'] ?? null);
        $content = $llm->chatOnce($validated['messages'], $validated['options'], $validated['meta']);

        return response()->json(['data' => ['content' => $content, 'provider' => $llm->providerName()]]);
    }

    /** JSON-классификатор локаций (промт CLASSIFIER_SYSTEM, дешёвая модель, temperature 0). */
    public function classifyLocation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'locations' => ['required', 'array', 'min:1'],
            'locations.*.id' => ['required', 'integer'],
            'locations.*.name' => ['required', 'string', 'max:120'],
            'locations.*.description' => ['nullable', 'string', 'max:2000'],
            'current_location_id' => ['nullable', 'integer'],
            'recent_messages' => ['required', 'array', 'min:1', 'max:20'],
            'recent_messages.*' => ['string', 'max:8000'],
            'chat_id' => ['sometimes', 'integer'],
            'message_id' => ['sometimes', 'integer'],
        ]);

        $validIds = array_map(static fn (array $l): int => (int) $l['id'], $validated['locations']);
        $raw = $this->llm->chatOnce(
            [
                ['role' => 'system', 'content' => Prompts::CLASSIFIER_SYSTEM],
                ['role' => 'user', 'content' => Prompts::classifierUser(
                    $validated['locations'],
                    isset($validated['current_location_id']) ? (int) $validated['current_location_id'] : null,
                    array_slice($validated['recent_messages'], -6),
                )],
            ],
            [
                'model' => (string) config('ai.cheap_model'),
                'temperature' => 0.0,
                'max_tokens' => 200,
                'json' => true,
                'purpose' => 'detect_location',
            ],
            [
                'purpose' => 'detect_location',
                'chat_id' => $validated['chat_id'] ?? null,
                'message_id' => $validated['message_id'] ?? null,
            ],
        );

        return response()->json(['data' => LocationClassifierParser::parse($raw, $validIds)]);
    }

    public function summarize(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'transcript' => ['required', 'array', 'min:1', 'max:200'],
            'transcript.*' => ['string', 'max:12000'],
            'chat_id' => ['sometimes', 'integer'],
        ]);

        $summary = $this->llm->chatOnce(
            [
                ['role' => 'system', 'content' => Prompts::SUMMARY_PROMPT],
                ['role' => 'user', 'content' => Prompts::summaryUser($validated['transcript'])],
            ],
            [
                'model' => (string) config('ai.cheap_model'),
                'temperature' => 0.2,
                'max_tokens' => 600,
                'purpose' => 'summary',
            ],
            ['purpose' => 'summary', 'chat_id' => $validated['chat_id'] ?? null],
        );

        return response()->json(['data' => ['summary' => trim($summary)]]);
    }

    public function rename(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'transcript' => ['required', 'array', 'min:1', 'max:20'],
            'transcript.*' => ['string', 'max:8000'],
            'fallback' => ['sometimes', 'nullable', 'string', 'max:150'],
            'chat_id' => ['sometimes', 'integer'],
        ]);

        $title = trim($this->llm->chatOnce(
            [
                ['role' => 'system', 'content' => Prompts::RENAME_PROMPT],
                ['role' => 'user', 'content' => Prompts::renameUser($validated['transcript'])],
            ],
            [
                'model' => (string) config('ai.cheap_model'),
                'temperature' => 0.2,
                'max_tokens' => 20,
                'purpose' => 'rename',
            ],
            ['purpose' => 'rename', 'chat_id' => $validated['chat_id'] ?? null],
        ));

        // Санитайз названия: без кавычек/переносов, лимит 150, фолбэк из первого сообщения
        $title = trim(preg_replace('/\s+/u', ' ', str_replace(['"', '«', '»', "'"], '', $title)) ?? '');
        if ($title === '' || mb_strlen($title) > 150) {
            $title = mb_substr($title === '' ? (string) ($validated['fallback'] ?? 'Новый чат') : $title, 0, 150);
        }

        return response()->json(['data' => ['title' => $title]]);
    }

    /** @return array{messages: array, options: array, meta: array} */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'messages' => ['required', 'array', 'min:1', 'max:50'],
            'messages.*.role' => ['required', 'string', 'in:user,assistant,system'],
            'messages.*.content' => ['required', 'string', 'max:12000'],
            'model' => ['sometimes', 'nullable', 'string', 'max:60'],
            'provider' => ['sometimes', 'nullable', 'string', 'max:40'],
            'temperature' => ['sometimes', 'numeric', 'between:0,2'],
            'top_p' => ['sometimes', 'numeric', 'between:0,1'],
            'max_tokens' => ['sometimes', 'integer', 'between:128,8000'],
            'purpose' => ['sometimes', 'string', 'in:reply,summary,moderation,image'],
            'chat_id' => ['sometimes', 'nullable', 'integer'],
            'message_id' => ['sometimes', 'nullable', 'integer'],
            'user_id' => ['sometimes', 'nullable', 'integer'],
        ]);

        return [
            'messages' => $validated['messages'],
            'options' => [
                'model' => $validated['model'] ?? config('ai.default_model'),
                'temperature' => $validated['temperature'] ?? null,
                'top_p' => $validated['top_p'] ?? null,
                'max_tokens' => $validated['max_tokens'] ?? null,
                'purpose' => $validated['purpose'] ?? 'reply',
                'provider' => $validated['provider'] ?? null,
            ],
            'meta' => [
                'purpose' => $validated['purpose'] ?? 'reply',
                'chat_id' => $validated['chat_id'] ?? null,
                'message_id' => $validated['message_id'] ?? null,
                'user_id' => $validated['user_id'] ?? null,
            ],
        ];
    }
}
