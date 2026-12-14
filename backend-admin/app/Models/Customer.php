<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Customer extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'customers';

    /**
     * Không đưa 'points', 'lifetime_points' và 'must_change_password' vào $fillable để bắt buộc mọi thay đổi điểm
     * đi qua LoyaltyService::applyPointDelta() và mọi thay đổi cờ buộc đổi mật khẩu đi qua CustomerPasswordService.
     */
    protected $fillable = [
        'name',
        'phone',
        'birthday',
        'password',
        'status',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'birthday' => 'date:Y-m-d',
            'birthday_voucher_year' => 'integer',
            'points' => 'integer',
            'lifetime_points' => 'integer',
            'status' => 'string',
            'must_change_password' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Customer $customer) {
            if (empty($customer->password)) {
                $customer->password = '123456';
            }
            if (empty($customer->status)) {
                $customer->status = 'active';
            }
            if ($customer->points === null) {
                $customer->points = 0;
            }
            if ($customer->lifetime_points === null) {
                $customer->lifetime_points = 0;
            }
        });

        // Khi xóa mềm hoặc xóa vĩnh viễn khách hàng: tự động thu hồi toàn bộ Sanctum token
        static::deleting(function (Customer $customer) {
            $customer->tokens()->delete();
        });
    }

    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && ! $this->trashed();
    }

    public function mustChangePassword(): bool
    {
        return (bool) $this->must_change_password;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function customerVouchers(): HasMany
    {
        return $this->hasMany(CustomerVoucher::class, 'customer_id');
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class, 'customer_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
