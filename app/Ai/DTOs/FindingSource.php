<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Source d'un constat, avec les métadonnées ajoutées par PHP depuis `legal_documents`.
 */
#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
final class FindingSource extends Data
{
    public function __construct(
        public readonly string $documentId,
        public readonly string $reference,
        public readonly string $title,
        public readonly ?string $url,
        public readonly ?string $authority,
        public readonly string $quote,
    ) {}
}
