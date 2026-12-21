<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['firstname', 'lastname', 'user_id'])]
#[Hidden(['created_at', 'updated_at'])]
class Lawyer extends Model
{
    /** @use HasFactory<\Database\Factories\LawyerFactory> */
    use HasFactory;

    protected $appends = ['email'];

    protected function email(): Attribute
    {
        return Attribute::get(fn () => $this->pivot?->email);
    }

    // protected function phone(): Attribute
    // {
    //     return Attribute::get(fn () => $this->pivot?->phone);
    // } 

    public function firms(): BelongsToMany
    {
        return $this->belongsToMany(Firm::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<LawyerCertification, $this>
     */
    public function certifications(): HasMany
    {
        return $this->hasMany(LawyerCertification::class);
    }

    /**
     * @return HasMany<LawyerDominantActivity, $this>
     */
    public function dominantActivities(): HasMany
    {
        return $this->hasMany(LawyerDominantActivity::class);
    }

    /**
     * @return HasMany<LawyerConfirmedDomain, $this>
     */
    public function confirmedDomains(): HasMany
    {
        return $this->hasMany(LawyerConfirmedDomain::class);
    }

    public function phoneNumbers(): MorphMany
    {
        return $this->morphMany(PhoneNumber::class, 'phoneable');
    }
}
