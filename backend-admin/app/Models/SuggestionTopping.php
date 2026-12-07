<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuggestionTopping extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'normalized_name',
        'category_tags',
        'dish_keywords',
        'suggested_price',
        'popularity_score',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'category_tags' => 'array',
            'dish_keywords' => 'array',
            'suggested_price' => 'integer',
            'popularity_score' => 'integer',
        ];
    }
}

