<?php

declare(strict_types=1);

namespace App\Llm;

use RuntimeException;

/** Circuit-breaker открыт: провайдер лежит, не долбим API. */
final class LlmCircuitOpenException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('LLM circuit breaker is open.');
    }
}
