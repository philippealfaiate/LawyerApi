<?php

declare(strict_types=1);

namespace App\Ai\Exceptions;

use RuntimeException;

class UnknownReferentialCodeException extends RuntimeException
{
    public function __construct(public readonly string $referential, public readonly string $referentialCode)
    {
        parent::__construct("Code inconnu « {$referentialCode} » dans le référentiel « {$referential} ».");
    }
}
