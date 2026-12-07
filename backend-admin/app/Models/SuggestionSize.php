<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuggestionSize extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_group',
        'category_tags',
        'name',
        'normalized_name',
        'default_extra_price',
        'size_rank',
        'reason',
        'popularity',
    ];

    protected function casts(): array
    {
        return [
            'category_tags' => 'array',
            'default_extra_price' => 'integer',
            'size_rank' => 'integer',
            'popularity' => 'integer',
        ];
    }
}

