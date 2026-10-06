<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Events\LocationChanged;
use App\Llm\LlmClient;
use App\Models\Chat;
use App\Models\LocationEvent;
use App\Services\WorldClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * КИЛЛЕР-ФИЧА: по последним 6 сообщениям классифицируем локацию
 * дешёвой моделью (JSON-mode) и двигаем панель вживую.
 *
 * Порог LOCATION_CONFIDENCE_MIN защищает от «прыгающей карты»: смена только при
 * явном перемещении. Неуверенные вердикты пишутся в location_events для аналитики.
 */
final class DetectLocation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    private const SCAN_DEPTH = 6;

    public function __construct(
        public readonly int $chatId,
        public readonly int $triggerMessageId,
    ) {
        $this->onQueue('location-detect');
    }

    public function handle(WorldClient $worlds, LlmClient $llm): void
    {
        $chat = Chat::find($this->chatId);
        if ($chat === null) {
            return;
        }

        $locations = $worlds->locations((int) $chat->world_id);
        if ($locations === []) {
            return;
        }

        $recent = $chat->messages()
            ->active()
            ->activeVariants()
            ->orderByDesc('id')
            ->limit(self::SCAN_DEPTH)
            ->get()
            ->reverse()
            ->values();
        if ($recent->isEmpty()) {
            return;
        }

        $transcript = $recent->map(fn ($m): string => ($m->role === 'user' ? 'Игрок: ' : 'Мир: ').$m->content)->all();
        $currentId = $chat->current_location_id !== null ? (int) $chat->current_location_id : null;

        $result = $llm->classifyLocation(
            array_map(static fn (array $l): array => [
                'id' => (int) $l['id'],
                'name' => (string) $l['name'],
                'description' => $l['description'] ?? null,
            ], $locations),
            $currentId,
            $transcript,
            ['chat_id' => $chat->id, 'message_id' => $this->triggerMessageId],
        );

        $validIds = array_map(static fn (array $l): int => (int) $l['id'], $locations);
        $targetId = $result['location_id'] !== null && in_array((int) $result['location_id'], $validIds, true)
            ? (int) $result['location_id']
            : null;
        $threshold = (float) config('services.location_confidence_min');

        // Уверенное перемещение в другую локацию
        if ($targetId !== null && $targetId !== $currentId && $result['confidence'] >= $threshold) {
            $location = collect($locations)->firstWhere('id', $targetId);
            DB::transaction(function () use ($chat, $targetId, $result): void {
                LocationEvent::create([
                    'chat_id' => $chat->id,
                    'from_location_id' => $chat->current_location_id,
                    'to_location_id' => $targetId,
                    'trigger' => 'ai',
                    'confidence' => $result['confidence'],
                    'reason' => $result['reason'],
                    'message_id' => $this->triggerMessageId,
                ]);
                $chat->update(['current_location_id' => $targetId]);
            });

            broadcast(new LocationChanged(
                $chat->id,
                (int) $chat->world_id,
                $currentId,
                $targetId,
                $location === null ? null : [
                    'id' => (int) $location['id'],
                    'name' => (string) $location['name'],
                    'description' => $location['description'] ?? null,
                ],
                $result['reason'],
                $result['confidence'],
            ));

            return;
        }

        // Смена не состоялась: та же локация — не шумим; иначе фиксируем для аналитики
        if ($targetId === $currentId) {
            return;
        }

        LocationEvent::create([
            'chat_id' => $chat->id,
            'from_location_id' => $chat->current_location_id,
            'to_location_id' => null,
            'trigger' => 'ai',
            'confidence' => $result['confidence'],
            'reason' => 'low_confidence: '.($result['reason'] ?? 'unknown'),
            'message_id' => $this->triggerMessageId,
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('DetectLocation failed', ['chat_id' => $this->chatId, 'error' => $e->getMessage()]);
    }
}
