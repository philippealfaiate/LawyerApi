<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Spatie\LaravelData\Data;

final class FaqItem extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $question,
        public readonly string $answer,
    ) {}
}
