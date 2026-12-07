<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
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
        'occupied_at',
        'qr_token',
    ];

    protected function casts(): array
    {
        return [
            'table_number' => 'integer',
            'capacity' => 'integer',
            'status' => 'string',
            'occupied_at' => 'datetime',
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

    /**
     * Đánh dấu bàn bắt đầu phiên phục vụ mới; giữ nguyên occupied_at gốc nếu bàn đang có khách sẵn.
     */
    public function markOccupied(?CarbonInterface $at = null): void
    {
        $timestamp = $at ? Carbon::instance($at) : now();

        if ($this->status !== 'occupied' || $this->occupied_at === null) {
            $this->update([
                'status' => 'occupied',
                'occupied_at' => $timestamp,
            ]);
        }
    }

    /**
     * Trả bàn về trạng thái trống và kết thúc mốc phiên ngồi.
     */
    public function markEmpty(): void
    {
        $this->update([
            'status' => 'empty',
            'occupied_at' => null,
        ]);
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
