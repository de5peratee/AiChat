<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Llm\OpenAiSseParser;
use PHPUnit\Framework\TestCase;

final class OpenAiSseParserTest extends TestCase
{
    public function test_parses_openai_delta_chunks(): void
    {
        $fixture = [
            'data: {"choices":[{"delta":{"content":"Туман"}}]}',
            'data: {"choices":[{"delta":{"content":" сгущается"}}]}',
            '',
            ': keep-alive',
            'data: {"choices":[{"delta":{},"finish_reason":"stop"}]}',
            'data: [DONE]',
        ];

        $deltas = [];
        foreach ($fixture as $line) {
            $deltas = [...$deltas, ...OpenAiSseParser::parseLine($line)];
        }

        $this->assertSame(['Туман', ' сгущается'], $deltas);
    }

    public function test_ignores_malformed_and_non_data_lines(): void
    {
        $this->assertSame([], OpenAiSseParser::parseLine('data: not-json'));
        $this->assertSame([], OpenAiSseParser::parseLine('event: ping'));
        $this->assertSame([], OpenAiSseParser::parseLine(''));
        $this->assertSame([], OpenAiSseParser::parseLine('data: [DONE]'));
        $this->assertSame([], OpenAiSseParser::parseLine('data: {"choices":[{"delta":{"content":""}}]}'));
    }
}
