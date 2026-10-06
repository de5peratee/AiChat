<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Models\Chat;
use App\Streaming\StreamChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * SSE-стриминг ответа: чанки job'а (015) читаются из StreamChannel
 * блокирующим pop'ом и уходят клиенту по мере генерации (первый токен <3с).
 */
final class StreamController extends Controller
{
    private const MAX_STREAM_SECONDS = 300;

    private const HEARTBEAT_SECONDS = 15;

    /** Короткий pop-таймаут: abort/heartbeat/stop проверяются чаще, dev-сервер не блокируется надолго. */
    private const POP_TIMEOUT_SECONDS = 1;

    public function __construct(private readonly StreamChannel $channel) {}

    public function stream(Request $request, Chat $chat): StreamedResponse
    {
        $validated = $request->validate([
            'client_message_id' => ['required', 'uuid'],
        ]);

        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('view', $chat)) {
            abort(404);
        }

        $clientMessageId = $validated['client_message_id'];

        return response()->stream(function () use ($chat, $clientMessageId): void {
            $deadline = time() + self::MAX_STREAM_SECONDS;
            $lastHeartbeat = time();

            while (true) {
                if (connection_aborted()) {
                    break;
                }

                // Stop уважается за миллисекунды: флаг проверяется перед каждым чанком.
                // ВАЖНО: здесь только «подглядываем» (без forget) — флаг принадлежит job'у,
                // иначе SSE «съедал» бы его и генерация догенерировалась до конца.
                if (Cache::get("stop:{$chat->id}")) {
                    $this->emit('event: stopped'."\n".'data: '.json_encode(['chat_id' => $chat->id])."\n");

                    break;
                }

                $payload = $this->channel->pop($clientMessageId, self::POP_TIMEOUT_SECONDS);

                if ($payload === null) {
                    if (time() - $lastHeartbeat >= self::HEARTBEAT_SECONDS) {
                        $this->emit(':ping');
                        $lastHeartbeat = time();
                    }
                    if (time() >= $deadline) {
                        break;
                    }

                    continue;
                }

                if ($payload === '[DONE]') {
                    $this->emit('data: [DONE]');
                    $this->channel->forget($clientMessageId);

                    break;
                }

                if (str_starts_with($payload, '__ERROR__')) {
                    $this->emit('event: error'."\n".'data: '.substr($payload, 9));

                    break;
                }

                $delta = (string) (json_decode($payload, true)['delta'] ?? '');
                $this->emit('data: '.json_encode(['delta' => $delta], JSON_UNESCAPED_UNICODE));
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function emit(string $payload): void
    {
        echo $payload."\n\n";
        @ob_flush();
        flush();
    }
}
