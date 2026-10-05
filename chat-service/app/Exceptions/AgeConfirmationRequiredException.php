<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** NSFW-мир без подтверждённого возраста (TICKET-023). */
final class AgeConfirmationRequiredException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Age confirmation required.');
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => 'Для NSFW-мира подтвердите, что вам 18+.',
            'code' => 'AGE_CONFIRMATION_REQUIRED',
        ], 403);
    }
}
