<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Llm\LocationClassifierParser;
use PHPUnit\Framework\TestCase;

final class LocationClassifierParserTest extends TestCase
{
    public function test_parses_valid_classifier_json(): void
    {
        $result = LocationClassifierParser::parse(
            '{"location_id": 2, "confidence": 0.9, "reason": "герой вошёл в лес"}',
            [1, 2, 3],
        );

        $this->assertSame(['location_id' => 2, 'confidence' => 0.9, 'reason' => 'герой вошёл в лес'], $result);
    }

    public function test_rejects_unknown_location_id(): void
    {
        $result = LocationClassifierParser::parse('{"location_id": 999, "confidence": 0.99}', [1, 2]);

        $this->assertNull($result['location_id']);
        $this->assertSame(0.99, $result['confidence']);
    }

    public function test_strips_markdown_fences_and_clamps_values(): void
    {
        $raw = "```json\n{\"location_id\": 1, \"confidence\": 1.7, \"reason\": \"ok\"}\n```";
        $result = LocationClassifierParser::parse($raw, [1]);

        $this->assertSame(1, $result['location_id']);
        $this->assertSame(1.0, $result['confidence']);
    }

    public function test_returns_parse_error_on_garbage(): void
    {
        $result = LocationClassifierParser::parse('Не могу определить', [1]);

        $this->assertNull($result['location_id']);
        $this->assertSame(0.0, $result['confidence']);
        $this->assertSame('parse_error', $result['reason']);
    }
}
