<?php

declare(strict_types=1);

namespace App\Llm;

/**
 * Парсер JSON-ответа локационного классификатора (TICKET-016/014).
 * Ответ модели — недоверенный ввод: неизвестный id → null + reason, без исключений.
 */
final class LocationClassifierParser
{
    /**
     * @param  array<int, int>  $validLocationIds
     * @return array{location_id: int|null, confidence: float, reason: string|null}
     */
    public static function parse(string $raw, array $validLocationIds): array
    {
        $text = trim($raw);
        if (preg_match('/```(?:json)?\s*(.*?)\s*```/s', $text, $m) === 1) {
            $text = $m[1];
        }
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end < $start) {
            return ['location_id' => null, 'confidence' => 0.0, 'reason' => 'parse_error'];
        }

        $json = json_decode(substr($text, $start, $end - $start + 1), true);
        if (! is_array($json)) {
            return ['location_id' => null, 'confidence' => 0.0, 'reason' => 'parse_error'];
        }

        $locationId = isset($json['location_id']) && is_numeric($json['location_id'])
            ? (int) $json['location_id']
            : null;
        // Модель не имеет права выдумывать id вне списка
        if ($locationId !== null && ! in_array($locationId, $validLocationIds, true)) {
            $locationId = null;
        }

        $confidence = isset($json['confidence']) && is_numeric($json['confidence'])
            ? max(0.0, min(1.0, (float) $json['confidence']))
            : 0.0;

        $reason = isset($json['reason']) && is_string($json['reason'])
            ? mb_substr($json['reason'], 0, 200)
            : null;

        return ['location_id' => $locationId, 'confidence' => $confidence, 'reason' => $reason];
    }
}
