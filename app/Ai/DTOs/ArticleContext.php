<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Contexte immuable produit par le ContextBuilder, sans appel LLM.
 * Le nom de l'avocat et du cabinet n'y figurent pas : les agents n'en ont pas besoin.
 */
#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
final class ArticleContext extends Data
{
    /**
     * @param  list<string>  $mandatoryQuestions  Questions juridiques imposées par le sujet (TOP).
     * @param  array<string, string>  $referentialVersions
     */
    public function __construct(
        public readonly string $jurisdiction,
        public readonly string $language,
        public readonly CarbonImmutable $legalReferenceDate,
        public readonly string $topicCode,
        public readonly string $topic,
        public readonly array $mandatoryQuestions,
        public readonly LawyerProfile $lawyer,
        public readonly ResearchScope $researchScope,
        public readonly EditorialContext $editorialContext,
        public readonly array $referentialVersions,
    ) {}
}
