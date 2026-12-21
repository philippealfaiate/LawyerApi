<?php

declare(strict_types=1);

namespace App\Ai\Exceptions;

use RuntimeException;

class CircularDomainReferenceException extends RuntimeException
{
    /**
     * @param  list<string>  $chain
     */
    public function __construct(public readonly array $chain)
    {
        parent::__construct('Référence circulaire dans les matières : '.implode(' > ', $chain).'.');
    }
}
