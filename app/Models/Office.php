<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'country'])]
#[Hidden(['created_at', 'updated_at'])]
class Office extends Model
{
    /** @use HasFactory<\Database\Factories\OfficeFactory> */
    use HasFactory;

    public function place(): HasOne
    {
        return $this->hasOne(Place::class);
    }

    public function phoneNumber(): MorphOne
    {
        return $this->morphOne(PhoneNumber::class, 'phoneable');
    }
}
