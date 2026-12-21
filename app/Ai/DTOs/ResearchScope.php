<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Périmètre documentaire. Il peut dépasser les compétences de l'avocat : une matière connexe
 * n'est jamais présentée comme une compétence.
 */
#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
final class ResearchScope extends Data
{
    /**
     * @param  list<string>  $relatedDomains  Codes DOM.
     * @param  list<string>  $allowedSources  Codes SRC.
     */
    public function __construct(
        public readonly string $primaryDomain,
        public readonly array $relatedDomains,
        public readonly array $allowedSources,
        public readonly bool $allowCrossDomainResearch,
    ) {}
}
