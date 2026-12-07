<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_name',
        'customer_phone',
        'guest_count',
        'table_id',
        'reservation_time',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'guest_count' => 'integer',
            'table_id' => 'integer',
            'reservation_time' => 'datetime',
            'status' => 'string',
        ];
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'table_id');
    }
}

