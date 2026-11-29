<?php

namespace App\Services\Research;

use RuntimeException;

class FetchFailed extends RuntimeException
{
    public function __construct(public readonly bool $blocked, string $message)
    {
        parent::__construct($message);
    }
}
