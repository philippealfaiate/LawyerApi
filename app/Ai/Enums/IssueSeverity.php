<?php

declare(strict_types=1);

namespace App\Ai\Enums;

enum IssueSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Major = 'major';
    case Critical = 'critical';

    public function isBlocking(): bool
    {
        return $this === self::Major || $this === self::Critical;
    }
}
