<?php

declare(strict_types=1);

namespace App\Llm;

use RuntimeException;

final class LlmException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 0)
    {
        parent::__construct($message);
    }
}
