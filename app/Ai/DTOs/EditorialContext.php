<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * La cible géographique est un objectif SEO : elle n'est jamais une juridiction.
 */
#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
final class EditorialContext extends Data
{
    public function __construct(
        public readonly string $audience,
        public readonly ?string $requestedSearchIntent,
        public readonly ?string $geographicTarget,
        public readonly string $tone,
        public readonly ?string $editorialConstraints,
        public readonly ?string $lawyerInput,
    ) {}
}
