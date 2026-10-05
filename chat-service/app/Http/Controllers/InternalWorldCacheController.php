<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WorldClient;
use Illuminate\Http\JsonResponse;

/** Internal: сброс кэша данных мира (после правок в админке). */
final class InternalWorldCacheController extends Controller
{
    public function __construct(private readonly WorldClient $worlds) {}

    public function forget(int $world): JsonResponse
    {
        $this->worlds->forgetWorld($world);

        return response()->json(['data' => ['forgotten' => true, 'world_id' => $world]]);
    }
}
