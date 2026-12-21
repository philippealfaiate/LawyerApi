<?php

namespace App\Models;

use App\Ai\Enums\CertificationStatus;
use App\Ai\Enums\CertificationType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $lawyer_id
 * @property CertificationType $type
 * @property string $code
 * @property string|null $specialisation_code
 * @property CertificationStatus $status
 * @property Carbon|null $valid_from
 * @property Carbon|null $valid_until
 */
#[Fillable(['lawyer_id', 'type', 'code', 'specialisation_code', 'status', 'valid_from', 'valid_until'])]
class LawyerCertification extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CertificationType::class,
            'status' => CertificationStatus::class,
            'valid_from' => 'date',
            'valid_until' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Lawyer, $this>
     */
    public function lawyer(): BelongsTo
    {
        return $this->belongsTo(Lawyer::class);
    }

    /**
     * Une certification expirée ou invalidée est traitée comme absente.
     */
    public function isValidAt(CarbonInterface $date): bool
    {
        if ($this->status !== CertificationStatus::Valid) {
            return false;
        }

        if ($this->valid_from !== null && $this->valid_from->toImmutable()->startOfDay()->greaterThan($date)) {
            return false;
        }

        return $this->valid_until === null || $this->valid_until->toImmutable()->endOfDay()->greaterThanOrEqualTo($date);
    }
}
