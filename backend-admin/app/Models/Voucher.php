<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'discount_value',
        'max_discount',
        'free_product_id',
        'points_required',
        'min_order_amount',
        'starts_at',
        'expires_at',
        'valid_days',
        'usage_limit_total',
        'per_customer_limit',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => 'string',
            'discount_value' => 'integer',
            'max_discount' => 'integer',
            'free_product_id' => 'integer',
            'points_required' => 'integer',
            'min_order_amount' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'valid_days' => 'integer',
            'usage_limit_total' => 'integer',
            'per_customer_limit' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function freeProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'free_product_id')->withTrashed();
    }

    public function customerVouchers(): HasMany
    {
        return $this->hasMany(CustomerVoucher::class, 'voucher_id');
    }
}
