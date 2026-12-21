<?php

declare(strict_types=1);

namespace App\Ai\DTOs;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Ce que l'avocat a réellement : certifications valides à la date de référence, activités déclarées,
 * domaines confirmés explicitement. Jamais déduit des matières connexes. Sans nom ni cabinet.
 */
#[MapInputName(SnakeCaseMapper::class)]
#[MapOutputName(SnakeCaseMapper::class)]
final class LawyerProfile extends Data
{
    /**
     * @param  list<string>  $specialisations  Codes SPE valides.
     * @param  list<string>  $qualifications  Codes QUA valides.
     * @param  list<string>  $dominantActivities  Codes ACT.
     * @param  list<string>  $confirmedDomains  Codes DOM.
     */
    public function __construct(
        public readonly array $specialisations,
        public readonly array $qualifications,
        public readonly array $dominantActivities,
        public readonly array $confirmedDomains,
    ) {}
}
