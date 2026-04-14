<?php

namespace App\Core;

class PreflightException extends \RuntimeException
{
    public function __construct(public readonly array $errors)
    {
        parent::__construct("Assembler preflight failed:\n - ".implode("\n - ", $errors));
    }
}
