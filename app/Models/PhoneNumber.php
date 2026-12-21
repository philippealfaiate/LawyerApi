<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use App\Enums\PhoneType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['phoneable_type', 'phoneable_id', 'phone_e164', 'iso_country', 'phone_type', 'is_primary', 'is_public'])]
#[Hidden(['created_at', 'updated_at'])]
class PhoneNumber extends Model
{
    /** @use HasFactory<\Database\Factories\PhoneNumberFactory> */
    use HasFactory;

    // Casts
    protected $casts = [
        'phone_type' => PhoneType::class,
        'is_primary' => 'boolean',
        'is_public' => 'boolean',
    ];

    // Relationships
    public function phoneable()
    {
        return $this->morphTo();
    }
}
