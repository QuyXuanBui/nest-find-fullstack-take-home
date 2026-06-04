<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Listing extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'property_type',
        'location_city',
        'location_district',
        'price_per_night',
        'beds',
        'baths',
        'rating',
        'review_count',
        'thumbnail_url',
        'amenities',
        'description',
    ];

    protected $casts = [
        'amenities' => 'array',
        'price_per_night' => 'decimal:2',
        'rating' => 'float',
        'review_count' => 'integer',
        'beds' => 'integer',
        'baths' => 'integer',
    ];
}
