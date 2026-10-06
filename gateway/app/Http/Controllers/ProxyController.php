<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\RequestId;
use App\Services\DownstreamRouter;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/** Тонкий прокси: auth уже проверен, лимиты — на роутах. Таймаут 5с, ретрай 1 раз на GET. */
final class ProxyController extends Controller
{
    /**
     * SSE-прокси без буферизации: долгий таймаут, потоковая передача чанков.
     */
    public function streamProxy(Request $request): Response
    {
        $path = preg_replace('#^api/#', '', $request->path());
        $target = DownstreamRouter::route($path ?? '');
        if ($target === null) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $url = rtrim($target['base'], '/').'/api/'.$path;
        try {
            $upstream = Http::withHeaders($this->forwardHeaders($request))
                ->withOptions(['stream' => true])
                ->timeout(0)
                ->get($url, $request->query());
        } catch (\Throwable $e) {
            Log::warning('gateway.upstream_unavailable', ['service' => $target['service'], 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Upstream unavailable.'], 502);
        }

        if ($upstream->failed()) {
            return response($upstream->body(), $upstream->status())->header('Content-Type', 'application/json');
        }

        return response()->stream(function () use ($upstream): void {
            $body = $upstream->toPsrResponse()->getBody();
            while (! $body->eof()) {
                echo $body->read(1024);
                @ob_flush();
                flush();
                if (connection_aborted()) {
                    break;
                }
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function proxy(Request $request): Response
    {
        $path = preg_replace('#^api/#', '', $request->path());
        $target = DownstreamRouter::route($path ?? '');
        if ($target === null) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $url = rtrim($target['base'], '/').'/api/'.$path;
        $query = $request->query();
        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        // Генерация LLM идёт дольше прочих ручек (reasoning-модели) — даём ей отдельный таймаут.
        $timeout = str_starts_with($path ?? '', 'v1/ai/') ? (int) config('services.ai_proxy_timeout', 90) : 5;
        $pending = Http::withHeaders($this->forwardHeaders($request))->timeout($timeout);
        if ($request->isMethod('get')) {
            $pending = $pending->retry(1, 100, throw: false);
        }

        try {
            $files = $request->allFiles();
            if ($files !== []) {
                foreach ($files as $name => $file) {
                    if ($file instanceof UploadedFile) {
                        $contents = @file_get_contents((string) $file->getRealPath());
                        $pending = $pending->attach(
                            (string) $name,
                            $contents === false ? '' : $contents,
                            $file->getClientOriginalName()
                        );
                    }
                }
                $upstream = $pending->asMultipart()->post($url, $request->except(array_keys($files)) + $query);
            } else {
                $upstream = $pending->withBody(
                    (string) $request->getContent(),
                    $request->getContentTypeFormat() === 'json'
                        ? 'application/json'
                        : ((string) $request->header('Content-Type', 'application/json'))
                )->send($request->method(), $url);
            }
        } catch (\Throwable $e) {
            Log::warning('gateway.upstream_unavailable', [
                'service' => $target['service'],
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Upstream unavailable.'], 502);
        }

        $contentType = $upstream->header('Content-Type', 'application/json');

        return response($upstream->body(), $upstream->status())
            ->header('Content-Type', $contentType)
            ->header(RequestId::HEADER, (string) $request->header(RequestId::HEADER, ''));
    }

    /** @return array<string, string> */
    private function forwardHeaders(Request $request): array
    {
        $headers = [
            'Accept' => 'application/json',
            'X-Internal-Token' => (string) config('services.internal_secret'),
            'X-Request-Id' => (string) $request->header(RequestId::HEADER, ''),
        ];
        if ($request->bearerToken() !== null) {
            $headers['Authorization'] = 'Bearer '.$request->bearerToken();
        }
        /** @var array{id: int, is_admin: bool, plan: string}|null $user */
        $user = $request->attributes->get('gateway_user');
        if ($user !== null) {
            $headers['X-User-Id'] = (string) $user['id'];
            $headers['X-User-Is-Admin'] = $user['is_admin'] ? '1' : '0';
            $headers['X-User-Plan'] = (string) ($user['plan'] ?? 'free');
        }

        return $headers;
    }
}
