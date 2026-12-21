<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
final class LegalClaim extends Data
{
    /**
     * @param  string  $locationId  INTRO, CONCLUSION, un identifiant de section (SEC###) ou de FAQ (FAQ###).
     * @param  list<string>  $findingIds
     */
    public function __construct(
        public readonly string $id,
        public readonly string $locationId,
        public readonly string $statement,
        public readonly array $findingIds,
    ) {}
}
