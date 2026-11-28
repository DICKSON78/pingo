<?php

namespace App\Exceptions;

use RuntimeException;

class TextifyException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $status = null)
    {
        parent::__construct($message);
    }
}
