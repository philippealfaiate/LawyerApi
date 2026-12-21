<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Constat retenu dans le brief : uniquement des constats dont l'extrait a été retrouvé (`quote_matched`).
 */
#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
final class BriefFinding extends Data
{
    /**
     * @param  list<string>  $conditions
     * @param  list<string>  $exceptions
     * @param  list<FindingSource>  $sources
     */
    public function __construct(
        public readonly string $id,
        public readonly string $statement,
        public readonly array $conditions,
        public readonly array $exceptions,
        #[DataCollectionOf(FindingSource::class)]
        public readonly array $sources,
    ) {}
}
