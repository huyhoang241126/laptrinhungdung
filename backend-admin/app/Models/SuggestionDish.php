<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuggestionDish extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'normalized_name',
        'category_name',
        'description',
        'price_min',
        'price_max',
        'suggested_price',
        'default_sizes',
        'default_toppings',
        'source',
        'popularity_score',
    ];

    protected function casts(): array
    {
        return [
            'price_min' => 'integer',
            'price_max' => 'integer',
            'suggested_price' => 'integer',
            'default_sizes' => 'array',
            'default_toppings' => 'array',
            'popularity_score' => 'integer',
        ];
    }
}

