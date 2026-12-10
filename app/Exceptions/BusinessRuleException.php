<?php

namespace App\Exceptions;

use Exception;
use Throwable;

class BusinessRuleException extends Exception
{
    public function __construct(string $message, int $code = 422, ?Throwable $prev = null)
    {
        parent::__construct($message, $code, $prev);
    }
}
