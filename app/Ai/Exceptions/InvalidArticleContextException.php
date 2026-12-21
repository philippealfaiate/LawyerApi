<?php

declare(strict_types=1);

namespace App\Ai\Exceptions;

use RuntimeException;

/**
 * Donnée ou identifiant invalide : le workflow passe à `failed`.
 * `reason` est un code stable, exploitable par le workflow et les tests.
 */
class InvalidArticleContextException extends RuntimeException
{
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
