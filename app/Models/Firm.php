<?php

namespace App\Models;

use App\Models\Lawyer;
use App\Models\Office;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'country', 'legal'])]
#[Hidden(['created_at', 'updated_at'])]
// #[RouteKey('slug')]
class Firm extends Model
{
    /** @use HasFactory<\Database\Factories\FirmFactory> */
    use HasFactory;

    protected $casts = [
        'legal' => \App\Data\FirmLegalFRData::class,
    ];

    public function offices(): HasMany
    {
        return $this->hasMany(Office::class);
    }

    public function lawyers(): BelongsToMany
    {
        return $this->belongsToMany(Lawyer::class)->withPivot(['email']);
    }

}
