<?php

declare(strict_types=1);

namespace App\Ai\Exceptions;

use RuntimeException;

/**
 * Le domaine principal n'est pas confirmé par l'avocat : le workflow attend une décision humaine
 * (`needs_human_input`, motif `out_of_scope`).
 */
class TopicOutOfScopeException extends RuntimeException
{
    public function __construct(public readonly string $domainCode)
    {
        parent::__construct("Le domaine « {$domainCode} » ne figure pas dans les domaines confirmés de l’avocat.");
    }
}
