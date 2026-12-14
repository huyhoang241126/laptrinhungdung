<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_code',
        'order_type',
        'queue_number',
        'user_id',
        'barista_id',
        'table_id',
        'customer_id',
        'customer_voucher_id',
        'order_date',
        'expires_at',
        'estimated_ready_at',
        'status',
        'payment_status',
        'payment_method',
        'preparation_status',
        'total_amount',
        'discount_amount',
        'final_amount',
        'points_redeemed',
        'points_earned',
        'cancel_reason',
        'transfer_content',
    ];

    protected function casts(): array
    {
        return [
            'order_type' => 'string',
            'queue_number' => 'integer',
            'user_id' => 'integer',
            'barista_id' => 'integer',
            'table_id' => 'integer',
            'customer_id' => 'integer',
            'customer_voucher_id' => 'integer',
            'order_date' => 'datetime',
            'expires_at' => 'datetime',
            'estimated_ready_at' => 'datetime',
            'status' => 'string',
            'payment_status' => 'string',
            'payment_method' => 'string',
            'preparation_status' => 'string',
            'total_amount' => 'integer',
            'discount_amount' => 'integer',
            'final_amount' => 'integer',
            'points_redeemed' => 'integer',
            'points_earned' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function barista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'barista_id');
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'table_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id')->withTrashed();
    }

    public function customerVoucher(): BelongsTo
    {
        return $this->belongsTo(CustomerVoucher::class, 'customer_voucher_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'order_id');
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class, 'order_id');
    }

    /**
     * Định nghĩa doanh thu thống nhất giữa Dashboard và Báo cáo quản trị:
     * Chỉ tính đơn đã thanh toán (payment_status = 'paid') hoặc hoàn tất tại bàn (status = 'completed'),
     * loại trừ đơn chưa thanh toán (unpaid / pending_verification), đơn đã hủy (cancelled) và đơn đã hoàn tiền (refunded).
     */
    public function scopeRevenueEligible(Builder $query): Builder
    {
        return $query
            ->where('orders.status', '!=', 'cancelled')
            ->where('orders.payment_status', '!=', 'refunded')
            ->where(function (Builder $q) {
                $q->where('orders.payment_status', 'paid')
                    ->orWhere('orders.status', 'completed');
            });
    }
}
