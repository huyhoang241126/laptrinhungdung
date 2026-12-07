<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DiningTable extends Model
{
    use HasFactory;

    protected $table = 'dining_tables';

    protected $fillable = [
        'table_number',
        'capacity',
        'status',
        'qr_token',
    ];

    protected function casts(): array
    {
        return [
            'table_number' => 'integer',
            'capacity' => 'integer',
            'status' => 'string',
            'qr_token' => 'string',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DiningTable $table) {
            if (empty($table->qr_token)) {
                $table->qr_token = self::generateUniqueQrToken((int) ($table->table_number ?? 0));
            }
        });
    }

    public static function generateUniqueQrToken(int $tableNumber = 0): string
    {
        do {
            $prefix = $tableNumber > 0 ? sprintf('TBL%02d_', $tableNumber) : 'TBL_';
            $candidate = $prefix.bin2hex(random_bytes(12));
        } while (self::where('qr_token', $candidate)->exists());

        return $candidate;
    }

    public function regenerateQrToken(): string
    {
        $newToken = self::generateUniqueQrToken((int) $this->table_number);
        $this->update(['qr_token' => $newToken]);

        return $newToken;
    }

    public function isEmpty(): bool
    {
        return $this->status === 'empty';
    }

    public function isOccupied(): bool
    {
        return $this->status === 'occupied';
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'table_id');
    }

    public function activeOrder(): HasOne
    {
        return $this->hasOne(Order::class, 'table_id')
            ->where('status', 'pending')
            ->latestOfMany();
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'table_id');
    }
}
