<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

final class ValidationReport extends Data
{
    /**
     * @param  list<ValidationIssue>  $issues
     */
    public function __construct(
        #[DataCollectionOf(ValidationIssue::class)]
        public readonly array $issues = [],
    ) {}

    public function hasBlockingIssues(): bool
    {
        return $this->blocking() !== [];
    }

    /**
     * @return list<ValidationIssue>
     */
    public function blocking(): array
    {
        return array_values(array_filter($this->issues, fn (ValidationIssue $issue): bool => $issue->severity->isBlocking()));
    }

    /**
     * @return list<ValidationIssue>
     */
    public function warnings(): array
    {
        return array_values(array_filter($this->issues, fn (ValidationIssue $issue): bool => ! $issue->severity->isBlocking()));
    }

    public function merge(self $other): self
    {
        return new self([...$this->issues, ...$other->issues]);
    }

    public function hasCode(string $code): bool
    {
        foreach ($this->issues as $issue) {
            if ($issue->code === $code) {
                return true;
            }
        }

        return false;
    }
}
