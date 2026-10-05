<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Services\UsageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Дневной лимит Free (обе стороны) — для честного счётчика в UI (TICKET-020/023). */
final class UsageController extends Controller
{
    public function __construct(private readonly UsageService $usage) {}

    public function show(Request $request): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');

        return response()->json(['data' => $this->usage->usage($identity->id)]);
    }
}
