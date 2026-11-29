<?php

namespace AmirBayan\Auth\Exceptions;

use RuntimeException;

class InvalidTokenException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The supplied authentication token is invalid.');
    }
}
