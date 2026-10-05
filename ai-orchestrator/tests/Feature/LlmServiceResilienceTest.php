<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Llm\FakeProvider;
use App\Llm\LlmException;
use App\Llm\LlmProvider;
use App\Llm\LlmProviderFactory;
use App\Llm\LlmService;
use App\Models\AiRequest;
use Generator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class LlmServiceResilienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FakeProvider::reset();
        config(['ai.backoff_ms' => [0, 0, 0]]);
    }

    public function test_retries_on_failure_then_succeeds(): void
    {
        FakeProvider::$failuresBeforeSuccess = 2;

        $service = new LlmService(new FakeProvider, app(LlmProviderFactory::class));
        $content = $service->chatOnce([['role' => 'user', 'content' => 'Привет']], [], ['purpose' => 'reply']);

        $this->assertNotEmpty($content);
        $this->assertSame(1, AiRequest::where('status', 'ok')->count());
        $this->assertSame(0, AiRequest::where('status', 'error')->count());
    }

    public function test_falls_back_to_fallback_model_once(): void
    {
        config(['ai.fallback_model' => 'fallback-model']);

        $provider = new class implements LlmProvider
        {
            public function name(): string
            {
                return 'fake';
            }

            public function chatStream(array $messages, array $options = []): Generator
            {
                yield 'x';
            }

            public function chatOnce(array $messages, array $options = []): string
            {
                if (($options['model'] ?? '') === 'fallback-model') {
                    return 'ответ фолбэка';
                }

                throw new LlmException('primary down', 500);
            }
        };

        $service = new LlmService($provider, app(LlmProviderFactory::class));
        $content = $service->chatOnce(
            [['role' => 'user', 'content' => 'Привет']],
            ['model' => 'primary-model'],
            ['purpose' => 'reply'],
        );

        $this->assertSame('ответ фолбэка', $content);
        $this->assertDatabaseHas('ai_requests', ['status' => 'fallback', 'model' => 'fallback-model']);
        $this->assertSame(1, AiRequest::count());
    }

    public function test_circuit_breaker_opens_after_five_failures(): void
    {
        $provider = new class implements LlmProvider
        {
            public function name(): string
            {
                return 'fake';
            }

            public function chatStream(array $messages, array $options = []): Generator
            {
                throw new LlmException('down', 500);
                yield '';
            }

            public function chatOnce(array $messages, array $options = []): string
            {
                throw new LlmException('down', 500);
            }
        };

        $service = new LlmService($provider, app(LlmProviderFactory::class));

        // 2 вызова × 3 попытки = 6 фейлов → цепь открылась
        foreach ([1, 2] as $i) {
            try {
                $service->chatOnce([['role' => 'user', 'content' => 'x']]);
                $this->fail('Ожидалось исключение');
            } catch (\Throwable) {
                // ожидаемо
            }
        }

        $this->assertNotNull(Cache::get('llm:circuit_open'));
        $this->assertDatabaseHas('ai_requests', ['status' => 'error']);

        // Следующий вызов падает мгновенно с circuit_open
        try {
            $service->chatOnce([['role' => 'user', 'content' => 'x']]);
            $this->fail('Ожидалось исключение');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('circuit', $e->getMessage());
        }
        $this->assertDatabaseHas('ai_requests', ['error' => 'LLM circuit breaker is open.']);
    }

    public function test_success_resets_failure_counter(): void
    {
        FakeProvider::$failuresBeforeSuccess = 1;
        $service = new LlmService(new FakeProvider, app(LlmProviderFactory::class));

        $service->chatOnce([['role' => 'user', 'content' => 'ok']]);

        $this->assertNull(Cache::get('llm:failures'));
        $this->assertNull(Cache::get('llm:circuit_open'));
    }

    public function test_stream_logs_latency_and_tokens(): void
    {
        FakeProvider::$nextReply = 'Туман сгущается';
        $service = new LlmService(new FakeProvider, app(LlmProviderFactory::class));

        $chunks = iterator_to_array($service->chatStream(
            [['role' => 'user', 'content' => 'Иду в лес']],
            [],
            ['purpose' => 'reply', 'chat_id' => 11],
        ));

        $this->assertNotEmpty($chunks);
        $request = AiRequest::firstOrFail();
        $this->assertSame('ok', $request->status);
        $this->assertSame(11, $request->chat_id);
        $this->assertGreaterThan(0, $request->tokens_in);
        $this->assertGreaterThan(0, $request->tokens_out);
    }
}
