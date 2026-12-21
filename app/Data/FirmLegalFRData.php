<?php

namespace App\Data;

use Spatie\LaravelData\Data;

class FirmLegalFRData extends Data
{
    public function __construct(
        public string $siren,
        public string $siret,
        public string $rcs
    ) {}
}
