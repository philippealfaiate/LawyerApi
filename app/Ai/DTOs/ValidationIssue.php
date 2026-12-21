<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use App\Ai\Enums\IssueSeverity;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
final class ValidationIssue extends Data
{
    public function __construct(
        public readonly string $code,
        public readonly IssueSeverity $severity,
        public readonly string $locationId,
        public readonly string $message,
        public readonly ?string $excerpt = null,
        public readonly ?string $claimId = null,
    ) {}
}
