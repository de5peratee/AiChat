<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Llm\ProviderRegistry;
use Illuminate\Http\JsonResponse;

/**
 * Список доступных (включённых) провайдеров для сервисов и фронта (TICKET-027).
 * Секретов нет: только slug/name/модели/дефолт.
 */
final class InternalProviderController extends Controller
{
    public function __construct(private readonly ProviderRegistry $registry) {}

    public function available(): JsonResponse
    {
        $data = array_map(static fn (array $row): array => [
            'slug' => $row['slug'],
            'name' => $row['name'],
            'models' => $row['models'],
            'default_model' => $row['default_model'],
            'is_default' => $row['is_default'],
        ], $this->registry->catalog());

        return response()->json(['data' => $data]);
    }
}
