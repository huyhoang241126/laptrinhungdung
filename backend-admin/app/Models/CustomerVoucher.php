<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerVoucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'voucher_id',
        'status',
        'redeemed_at',
        'expires_at',
        'used_at',
        'order_id',
    ];

    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'voucher_id' => 'integer',
            'order_id' => 'integer',
            'status' => 'string',
            'redeemed_at' => 'datetime',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        if ($this->status === 'expired') {
            return true;
        }

        if ($this->status === 'unused' && $this->expires_at !== null && $this->expires_at->isPast()) {
            return true;
        }

        return false;
    }

    public function isUnused(): bool
    {
        return $this->status === 'unused' && ! $this->isExpired();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id')->withTrashed();
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id')->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
