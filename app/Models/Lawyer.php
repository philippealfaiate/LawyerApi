<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['firstname', 'lastname'])]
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

    public function phoneNumbers(): MorphMany
    {
        return $this->morphMany(PhoneNumber::class, 'phoneable');
    }
}
