<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Demande d'article. Les certifications, activités dominantes et domaines confirmés
 * n'en font pas partie : ils sont lus en base par le ContextBuilder.
 */
#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
final class ArticleRequest extends Data
{
    /**
     * @param  list<string>  $relatedDomainCodes  Domaines complémentaires (DOM), pour la recherche documentaire.
     */
    public function __construct(
        public readonly int $firmId,
        public readonly int $lawyerId,
        public readonly string $topicCode,
        public readonly string $primaryDomainCode,
        public readonly string $audience,
        public readonly array $relatedDomainCodes = [],
        public readonly ?string $requestedSearchIntent = null,
        public readonly ?string $geographicTarget = null,
        public readonly ?string $editorialConstraints = null,
        public readonly ?string $lawyerInput = null,
        public readonly string $jurisdiction = 'FR',
        public readonly string $language = 'fr',
        public readonly ?CarbonImmutable $legalReferenceDate = null,
    ) {}
}
