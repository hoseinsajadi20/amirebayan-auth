<?php

namespace AmirBayan\Auth\Exceptions;

use RuntimeException;

class CentralApiException extends RuntimeException
{
    public function __construct(string $message = 'The central authentication service is unavailable.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
