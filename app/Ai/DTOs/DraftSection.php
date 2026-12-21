<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
final class DraftSection extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $parentId,
        public readonly int $level,
        public readonly string $heading,
        public readonly string $content,
    ) {}
}
