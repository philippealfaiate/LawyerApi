<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['raw_address', 'address', 'placeId', 'streetNumber', 'street', 'postalCode', 'city', 'country', 'latitude', 'longitude'])]
#[Hidden(['created_at', 'updated_at'])]
class Place extends Model
{
    /** @use HasFactory<\Database\Factories\PlaceFactory> */
    use HasFactory;
}
