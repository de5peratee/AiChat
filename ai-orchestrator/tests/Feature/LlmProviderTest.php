<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Llm\FakeProvider;
use App\Llm\LlmException;
use App\Llm\LlmProviderFactory;
use App\Llm\OllamaProvider;
use App\Llm\OpenAiProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class LlmProviderTest extends TestCase
{
    public function test_factory_switches_provider_by_env_without_code_changes(): void
    {
        $factory = app(LlmProviderFactory::class);

        config(['ai.provider' => 'fake']);
        $this->assertInstanceOf(FakeProvider::class, $factory->create());
        $this->assertSame('fake', $factory->create()->name());

        config(['ai.provider' => 'openai']);
        $this->assertInstanceOf(OpenAiProvider::class, $factory->create());

        config(['ai.provider' => 'ollama']);
        $this->assertInstanceOf(OllamaProvider::class, $factory->create());

        $this->expectException(\InvalidArgumentException::class);
        $factory->create('unknown');
    }

    public function test_openai_provider_parses_streamed_sse(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response(
                "data: {\"choices\":[{\"delta\":{\"content\":\"Туман\"}}]}\n\n"
                ."data: {\"choices\":[{\"delta\":{\"content\":\" сгущается\"}}]}\n\n"
                ."data: [DONE]\n\n",
                200,
                ['Content-Type' => 'text/event-stream'],
            ),
        ]);

        $provider = new OpenAiProvider('test-key', 'https://api.openai.com/v1');
        $chunks = iterator_to_array($provider->chatStream(
            [['role' => 'user', 'content' => 'Привет']],
            ['model' => 'gpt-4o-mini'],
        ), preserve_keys: false);

        $this->assertSame(['Туман', ' сгущается'], $chunks);
        Http::assertSent(fn ($request): bool => $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['stream'] === true
            && $request['model'] === 'gpt-4o-mini');
    }

    public function test_openai_provider_returns_once_content(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'Хроника']]]], 200),
        ]);

        $provider = new OpenAiProvider('test-key', 'https://api.openai.com/v1');
        $content = $provider->chatOnce([['role' => 'user', 'content' => 'Сожми']], ['json' => true]);

        $this->assertSame('Хроника', $content);
        Http::assertSent(fn ($request): bool => $request['response_format'] === ['type' => 'json_object']);
    }

    public function test_openai_provider_throws_on_429(): void
    {
        Http::fake(['api.openai.com/*' => Http::response('rate limited', 429)]);

        $provider = new OpenAiProvider('test-key', 'https://api.openai.com/v1');

        $this->expectException(LlmException::class);
        $provider->chatOnce([['role' => 'user', 'content' => 'x']]);
    }
}
