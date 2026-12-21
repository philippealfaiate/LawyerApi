<?php

declare(strict_types=1);

namespace App\Ai\Enums;

enum CertificationStatus: string
{
    case Valid = 'valid';
    case Expired = 'expired';
    case Invalidated = 'invalidated';
}
