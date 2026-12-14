<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerVoucher;
use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoyaltyService
{
    public const ALLOWED_TYPES = ['earn', 'redeem', 'refund', 'admin_adjust', 'expire'];

    /**
     * HÀM DUY NHẤT ĐƯỢC PHÉP THAY ĐỔI customers.points VÀ customers.lifetime_points TRÊN TOÀN HỆ THỐNG.
     * Bắt buộc chạy trong DB::transaction + lockForUpdate và ghi 1 bản ghi tương ứng vào point_transactions.
     */
    public function applyPointDelta(
        Customer|int $customer,
        string $type,
        int $signedPoints,
        string $note,
        ?int $orderId = null,
        ?int $voucherId = null,
        ?int $createdBy = null,
        ?int $lifetimeDeltaOverride = null
    ): ?PointTransaction {
        if (! in_array($type, self::ALLOWED_TYPES, true)) {
            throw ValidationException::withMessages([
                'type' => ['Loại giao dịch điểm tích lũy không hợp lệ.'],
            ]);
        }

        return DB::transaction(function () use (
            $customer,
            $type,
            $signedPoints,
            $note,
            $orderId,
            $voucherId,
            $createdBy,
            $lifetimeDeltaOverride
        ) {
            $customerId = $customer instanceof Customer ? $customer->id : (int) $customer;
            $lockedCustomer = Customer::withTrashed()->whereKey($customerId)->lockForUpdate()->firstOrFail();

            $currentPoints = max(0, (int) $lockedCustomer->points);
            $currentLifetime = max(0, (int) $lockedCustomer->lifetime_points);
            $nextPoints = $currentPoints + $signedPoints;

            if ($nextPoints < 0) {
                throw ValidationException::withMessages([
                    'points' => ["Số dư điểm tích lũy không đủ (hiện có {$currentPoints} điểm)."],
                ]);
            }

            if ($lifetimeDeltaOverride !== null) {
                $lifetimeDelta = $lifetimeDeltaOverride;
            } elseif ($type === 'earn') {
                $lifetimeDelta = max(0, $signedPoints);
            } elseif (in_array($type, ['redeem', 'expire'], true)) {
                // Đổi quà hoặc hết hạn điểm tiêu dùng KHÔNG làm giảm lifetime_points
                $lifetimeDelta = 0;
            } elseif ($type === 'refund') {
                $lifetimeDelta = $signedPoints;
            } else {
                // admin_adjust
                $lifetimeDelta = $signedPoints;
            }

            $nextLifetime = max(0, $currentLifetime + $lifetimeDelta);

            if ($signedPoints === 0 && $nextLifetime === $currentLifetime && $type !== 'refund') {
                return null;
            }

            $lockedCustomer->forceFill([
                'points' => $nextPoints,
                'lifetime_points' => $nextLifetime,
            ])->save();

            if ($customer instanceof Customer) {
                $customer->points = $nextPoints;
                $customer->lifetime_points = $nextLifetime;
            }

            $cleanNote = trim($note) !== '' ? trim($note) : 'Giao dịch điểm tích lũy';

            return PointTransaction::create([
                'customer_id' => $lockedCustomer->id,
                'type' => $type,
                'points' => $signedPoints,
                'balance_after' => $nextPoints,
                'order_id' => $orderId,
                'voucher_id' => $voucherId,
                'created_by' => $createdBy,
                'note' => $cleanNote,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Thiết lập số dư điểm mục tiêu bởi Quản trị viên (tự động tính độ lệch delta và ghi point_transactions).
     */
    public function setTargetPointsByAdmin(
        Customer $customer,
        int $targetPoints,
        string $reason,
        ?User $admin = null
    ): ?PointTransaction {
        $cleanTarget = max(0, $targetPoints);

        return DB::transaction(function () use ($customer, $cleanTarget, $reason, $admin) {
            $lockedCustomer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $oldPoints = (int) $lockedCustomer->points;
            $delta = $cleanTarget - $oldPoints;

            if ($delta === 0) {
                return null;
            }

            $tx = $this->applyPointDelta(
                $lockedCustomer,
                'admin_adjust',
                $delta,
                $reason,
                null,
                null,
                $admin?->id
            );

            $lockedCustomer->refresh();
            app(AuditLogService::class)->record(
                actor: $admin ?? request()?->user(),
                action: 'customer.points_adjusted',
                targetType: 'customer',
                targetId: (int) $lockedCustomer->id,
                oldValues: ['name' => $lockedCustomer->name, 'phone' => $lockedCustomer->phone, 'points' => $oldPoints],
                newValues: ['name' => $lockedCustomer->name, 'phone' => $lockedCustomer->phone, 'points' => (int) $lockedCustomer->points, 'delta' => $delta],
                note: $reason,
                ipAddress: request()?->ip(),
            );

            return $tx;
        });
    }

    /**
     * Khởi tạo điểm đầu kỳ an toàn cho Seeder (chỉ ghi nếu khách chưa có bất kỳ giao dịch điểm nào).
     */
    public function ensureSeedInitialPoints(Customer $customer, int $initialPoints): void
    {
        if ($initialPoints <= 0) {
            return;
        }

        DB::transaction(function () use ($customer, $initialPoints) {
            $lockedCustomer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $hasAnyTx = PointTransaction::where('customer_id', $lockedCustomer->id)->exists();

            if (! $hasAnyTx && (int) $lockedCustomer->points === 0) {
                $this->applyPointDelta(
                    $lockedCustomer,
                    'admin_adjust',
                    $initialPoints,
                    'Số dư đầu kỳ (Backfill)'
                );
            }
        });
    }

    /**
     * Tính thông tin Hạng thành viên (Đồng / Bạc / Vàng), hệ số tích điểm và tiến độ lên hạng tiếp theo từ settings.
     */
    public function resolveTierInfo(int $lifetimePoints): array
    {
        $cleanLifetime = max(0, $lifetimePoints);

        $bronzeMin = max(0, Setting::getInt('tier_bronze_min_points', 0));
        $silverMin = max($bronzeMin + 1, Setting::getInt('tier_silver_min_points', 100));
        $goldMin = max($silverMin + 1, Setting::getInt('tier_gold_min_points', 300));

        $bronzeMult = max(0.1, (float) Setting::getValue('tier_bronze_multiplier', '1.0'));
        $silverMult = max(0.1, (float) Setting::getValue('tier_silver_multiplier', '1.2'));
        $goldMult = max(0.1, (float) Setting::getValue('tier_gold_multiplier', '1.5'));

        if ($cleanLifetime >= $goldMin) {
            return [
                'code' => 'gold',
                'name' => 'Vàng',
                'multiplier' => $goldMult,
                'lifetime_points' => $cleanLifetime,
                'current_tier_min' => $goldMin,
                'next_tier_name' => null,
                'next_tier_min' => null,
                'points_to_next_tier' => 0,
                'progress_percent' => 100,
            ];
        }

        if ($cleanLifetime >= $silverMin) {
            $span = max(1, $goldMin - $silverMin);
            $progressed = max(0, $cleanLifetime - $silverMin);
            $percent = (int) min(100, floor(($progressed / $span) * 100));

            return [
                'code' => 'silver',
                'name' => 'Bạc',
                'multiplier' => $silverMult,
                'lifetime_points' => $cleanLifetime,
                'current_tier_min' => $silverMin,
                'next_tier_name' => 'Vàng',
                'next_tier_min' => $goldMin,
                'points_to_next_tier' => max(0, $goldMin - $cleanLifetime),
                'progress_percent' => $percent,
            ];
        }

        $span = max(1, $silverMin - $bronzeMin);
        $progressed = max(0, $cleanLifetime - $bronzeMin);
        $percent = (int) min(100, floor(($progressed / $span) * 100));

        return [
            'code' => 'bronze',
            'name' => 'Đồng',
            'multiplier' => $bronzeMult,
            'lifetime_points' => $cleanLifetime,
            'current_tier_min' => $bronzeMin,
            'next_tier_name' => 'Bạc',
            'next_tier_min' => $silverMin,
            'points_to_next_tier' => max(0, $silverMin - $cleanLifetime),
            'progress_percent' => $percent,
        ];
    }

    /**
     * Tính hạn sử dụng cho voucher trong ví khách hàng (= hạn cố định hoặc redeemed_at + valid_days).
     */
    public function computeCustomerVoucherExpiry(Voucher $voucher, ?CarbonInterface $redeemedAt = null): ?Carbon
    {
        $base = ($redeemedAt ? Carbon::instance($redeemedAt) : now())->copy();
        $byDays = ($voucher->valid_days !== null && (int) $voucher->valid_days > 0)
            ? $base->copy()->addDays((int) $voucher->valid_days)
            : null;
        $fixed = $voucher->expires_at ? Carbon::instance($voucher->expires_at) : null;

        if ($byDays !== null && $fixed !== null) {
            return $byDays->lt($fixed) ? $byDays : $fixed;
        }

        return $byDays ?? $fixed;
    }

    /**
     * Đổi điểm tích lũy lấy Voucher vào ví ưu đãi (kiểm tra thời hạn, tổng lượt, giới hạn/khách và ghi point_transactions).
     */
    public function redeemVoucher(Customer $customer, int $voucherId): CustomerVoucher
    {
        return DB::transaction(function () use ($customer, $voucherId) {
            $lockedCustomer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $voucher = Voucher::whereKey($voucherId)->lockForUpdate()->first();

            if (! $voucher || ! $voucher->is_active) {
                throw ValidationException::withMessages([
                    'voucher_id' => ['Gói ưu đãi này không tồn tại hoặc hiện đã tạm ngưng.'],
                ]);
            }

            $now = now();

            if ($voucher->starts_at !== null && $now->lt($voucher->starts_at)) {
                throw ValidationException::withMessages([
                    'voucher_id' => ['Chương trình ưu đãi này chưa đến thời gian mở đổi thưởng.'],
                ]);
            }

            if ($voucher->expires_at !== null && $now->gt($voucher->expires_at)) {
                throw ValidationException::withMessages([
                    'voucher_id' => ['Chương trình ưu đãi này đã hết thời hạn đổi thưởng.'],
                ]);
            }

            if ($voucher->usage_limit_total !== null) {
                $totalIssued = CustomerVoucher::where('voucher_id', $voucher->id)
                    ->lockForUpdate()
                    ->count();

                if ($totalIssued >= (int) $voucher->usage_limit_total) {
                    throw ValidationException::withMessages([
                        'voucher_id' => ['Gói ưu đãi này đã hết tổng số lượt phát hành.'],
                    ]);
                }
            }

            if ($voucher->per_customer_limit !== null) {
                $customerIssued = CustomerVoucher::where('voucher_id', $voucher->id)
                    ->where('customer_id', $lockedCustomer->id)
                    ->lockForUpdate()
                    ->count();

                if ($customerIssued >= (int) $voucher->per_customer_limit) {
                    throw ValidationException::withMessages([
                        'voucher_id' => ["Bạn đã đổi tối đa {$voucher->per_customer_limit} lần cho ưu đãi này."],
                    ]);
                }
            }

            if ((int) $lockedCustomer->points < (int) $voucher->points_required) {
                throw ValidationException::withMessages([
                    'points' => ["Điểm tích lũy không đủ. Cần {$voucher->points_required} điểm nhưng bạn hiện có {$lockedCustomer->points} điểm."],
                ]);
            }

            $this->applyPointDelta(
                $lockedCustomer,
                'redeem',
                -((int) $voucher->points_required),
                "Đổi điểm nhận voucher {$voucher->code}",
                null,
                $voucher->id
            );

            $customerVoucher = CustomerVoucher::create([
                'customer_id' => $lockedCustomer->id,
                'voucher_id' => $voucher->id,
                'status' => 'unused',
                'redeemed_at' => $now,
                'expires_at' => $this->computeCustomerVoucherExpiry($voucher, $now),
                'used_at' => null,
                'order_id' => null,
            ]);

            $customer->points = $lockedCustomer->points;
            $customer->lifetime_points = $lockedCustomer->lifetime_points;

            return $customerVoucher->load(['voucher.freeProduct', 'customer']);
        });
    }

    /**
     * Tính toán mức giảm giá, món tặng kèm (nếu là free_item) và kiểm tra chặt trạng thái Hết hạn của Voucher.
     */
    public function calculateVoucherDiscount(
        array $resolvedItems,
        int $subtotal,
        Customer $customer,
        ?CustomerVoucher $customerVoucher
    ): array {
        $cleanSubtotal = max(0, $subtotal);

        if ($customerVoucher === null) {
            return [
                'subtotal' => $cleanSubtotal,
                'discount_amount' => 0,
                'final_amount' => $cleanSubtotal,
                'extra_free_item' => null,
            ];
        }

        $customerVoucher->loadMissing('voucher.freeProduct');

        if ((int) $customerVoucher->customer_id !== (int) $customer->id) {
            throw ValidationException::withMessages([
                'customer_voucher_id' => ['Voucher này không thuộc tài khoản của bạn.'],
            ]);
        }

        if ($customerVoucher->isExpired()) {
            throw ValidationException::withMessages([
                'customer_voucher_id' => ['Voucher này đã hết hạn sử dụng.'],
            ]);
        }

        if ($customerVoucher->status !== 'unused') {
            throw ValidationException::withMessages([
                'customer_voucher_id' => ['Voucher này đã được sử dụng trước đó.'],
            ]);
        }

        $voucher = $customerVoucher->voucher;
        if (! $voucher || $voucher->trashed() || ! $voucher->is_active) {
            throw ValidationException::withMessages([
                'customer_voucher_id' => ['Chương trình ưu đãi của voucher này đã ngừng hoạt động.'],
            ]);
        }

        $now = now();
        if ($voucher->starts_at !== null && $now->lt($voucher->starts_at)) {
            throw ValidationException::withMessages([
                'customer_voucher_id' => ['Voucher này chưa đến thời gian có hiệu lực sử dụng.'],
            ]);
        }

        if ($voucher->expires_at !== null && $now->gt($voucher->expires_at)) {
            throw ValidationException::withMessages([
                'customer_voucher_id' => ['Chương trình ưu đãi của voucher này đã hết hạn.'],
            ]);
        }

        if ($cleanSubtotal < (int) $voucher->min_order_amount) {
            $formattedMin = number_format((int) $voucher->min_order_amount, 0, ',', '.');
            throw ValidationException::withMessages([
                'customer_voucher_id' => ["Đơn hàng cần đạt tối thiểu {$formattedMin}đ để áp dụng ưu đãi này."],
            ]);
        }

        $adjustedSubtotal = $cleanSubtotal;
        $discount = 0;
        $extraFreeItem = null;

        if ($voucher->type === 'fixed') {
            $discount = min($adjustedSubtotal, max(0, (int) $voucher->discount_value));
        } elseif ($voucher->type === 'percent') {
            $rawDiscount = (int) floor($adjustedSubtotal * ((int) $voucher->discount_value) / 100);
            if ($voucher->max_discount !== null && (int) $voucher->max_discount > 0) {
                $rawDiscount = min($rawDiscount, (int) $voucher->max_discount);
            }
            $discount = min($adjustedSubtotal, max(0, $rawDiscount));
        } elseif ($voucher->type === 'free_item') {
            $freeProduct = $voucher->free_product_id
                ? Product::find($voucher->free_product_id)
                : null;

            if (! $freeProduct || $freeProduct->status !== 'available') {
                throw ValidationException::withMessages([
                    'customer_voucher_id' => ['Món tặng miễn phí trong voucher hiện đã hết hàng hoặc ngừng phục vụ.'],
                ]);
            }

            $hasProductInCart = collect($resolvedItems)->contains(
                fn (array $row) => (int) ($row['product_id'] ?? 0) === (int) $freeProduct->id
            );

            if ($hasProductInCart) {
                $discount = min($adjustedSubtotal, (int) $freeProduct->price);
            } else {
                $freePrice = (int) $freeProduct->price;
                $extraFreeItem = [
                    'product_id' => $freeProduct->id,
                    'quantity' => 1,
                    'price' => $freePrice,
                    'amount' => $freePrice,
                    'note' => 'Món đổi thưởng miễn phí',
                ];
                $adjustedSubtotal += $freePrice;
                $discount = $freePrice;
            }
        }

        $finalAmount = max(0, $adjustedSubtotal - $discount);

        return [
            'subtotal' => $adjustedSubtotal,
            'discount_amount' => $discount,
            'final_amount' => $finalAmount,
            'extra_free_item' => $extraFreeItem,
        ];
    }

    /**
     * Cộng điểm tích lũy theo Hạng thành viên & Hệ số nhân sau khi đơn đã thanh toán (chống cộng trùng).
     */
    public function awardPoints(Order $order, ?int $createdBy = null): int
    {
        return DB::transaction(function () use ($order, $createdBy) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (
                $lockedOrder->payment_status !== 'paid'
                || $lockedOrder->customer_id === null
                || (int) $lockedOrder->points_earned > 0
                || PointTransaction::where('order_id', $lockedOrder->id)->where('type', 'earn')->exists()
            ) {
                return 0;
            }

            $lockedCustomer = Customer::withTrashed()->whereKey($lockedOrder->customer_id)->lockForUpdate()->first();
            if (! $lockedCustomer) {
                return 0;
            }

            $pointsPerAmount = max(1, (int) config('cafe.points_per_amount', 10000));
            $basePoints = (int) floor(((int) $lockedOrder->final_amount) / $pointsPerAmount);

            if ($basePoints <= 0) {
                return 0;
            }

            $tierInfo = $this->resolveTierInfo((int) $lockedCustomer->lifetime_points);
            $points = (int) floor($basePoints * (float) $tierInfo['multiplier']);

            if ($points <= 0) {
                return 0;
            }

            $this->applyPointDelta(
                $lockedCustomer,
                'earn',
                $points,
                "Tích điểm đơn {$lockedOrder->order_code} (Hạng {$tierInfo['name']} x{$tierInfo['multiplier']})",
                $lockedOrder->id,
                null,
                $createdBy ?? $lockedOrder->user_id
            );

            $lockedOrder->update([
                'points_earned' => $points,
            ]);

            $order->points_earned = $points;

            return $points;
        });
    }

    /**
     * Thu hồi điểm khi hoàn tiền đơn ĐÃ thanh toán (không làm âm points, trừ cả lifetime_points hợp lý và ghi type refund).
     *
     * @return array{points_clawed_back: int, points_shortfall: int}
     */
    public function refundOrderPoints(Order $lockedOrder, ?User $staff = null): array
    {
        if ($lockedOrder->customer_id === null || (int) $lockedOrder->points_earned <= 0) {
            return [
                'points_clawed_back' => 0,
                'points_shortfall' => 0,
            ];
        }

        return DB::transaction(function () use ($lockedOrder, $staff) {
            $lockedCustomer = Customer::withTrashed()->whereKey($lockedOrder->customer_id)->lockForUpdate()->first();
            if (! $lockedCustomer) {
                return [
                    'points_clawed_back' => 0,
                    'points_shortfall' => 0,
                ];
            }

            $earned = (int) $lockedOrder->points_earned;
            $currentPoints = max(0, (int) $lockedCustomer->points);
            $pointsClawedBack = min($currentPoints, $earned);
            $pointsShortfall = max(0, $earned - $pointsClawedBack);

            $note = $pointsShortfall > 0
                ? "Thu hồi điểm hoàn tiền đơn {$lockedOrder->order_code} (khách đã dùng trước, thiếu {$pointsShortfall} điểm)"
                : "Thu hồi điểm hoàn tiền đơn {$lockedOrder->order_code}";

            $this->applyPointDelta(
                $lockedCustomer,
                'refund',
                -$pointsClawedBack,
                $note,
                $lockedOrder->id,
                null,
                $staff?->id,
                -$earned
            );

            return [
                'points_clawed_back' => $pointsClawedBack,
                'points_shortfall' => $pointsShortfall,
            ];
        });
    }

    /**
     * Tặng voucher sinh nhật tự động vào ví khách hàng có ngày sinh trùng hôm đó (tối đa 1 lần mỗi năm).
     */
    public function grantBirthdayVouchersForDate(?CarbonInterface $date = null): int
    {
        $targetDate = ($date ? Carbon::instance($date) : now())->copy();
        $year = (int) $targetDate->year;
        $month = (int) $targetDate->month;
        $day = (int) $targetDate->day;

        $configuredCode = (string) Setting::getValue('birthday_voucher_code', 'FREE_CFSD');
        $validDays = max(1, Setting::getInt('birthday_voucher_valid_days', 14));

        $voucher = Voucher::where('code', $configuredCode)->where('is_active', true)->first()
            ?? Voucher::where('is_active', true)->orderBy('id')->first();

        if (! $voucher) {
            return 0;
        }

        $query = Customer::where('status', 'active')
            ->whereNotNull('birthday')
            ->where(function ($q) use ($year) {
                $q->whereNull('birthday_voucher_year')
                    ->orWhere('birthday_voucher_year', '<', $year);
            })
            ->where(function ($q) use ($targetDate, $month, $day) {
                $q->whereRaw('MONTH(birthday) = ? AND DAY(birthday) = ?', [$month, $day]);
                // Khách sinh ngày 29/02 vào năm không nhuận sẽ nhận quà vào ngày 28/02
                if (! $targetDate->isLeapYear() && $month === 2 && $day === 28) {
                    $q->orWhereRaw('MONTH(birthday) = 2 AND DAY(birthday) = 29');
                }
            });

        $candidateIds = $query->pluck('id');
        $grantedCount = 0;

        foreach ($candidateIds as $customerId) {
            $granted = DB::transaction(function () use ($customerId, $voucher, $targetDate, $year, $validDays) {
                $lockedCustomer = Customer::whereKey($customerId)->lockForUpdate()->first();
                if (
                    ! $lockedCustomer
                    || $lockedCustomer->status !== 'active'
                    || $lockedCustomer->birthday === null
                    || ((int) $lockedCustomer->birthday_voucher_year === $year)
                ) {
                    return false;
                }

                CustomerVoucher::create([
                    'customer_id' => $lockedCustomer->id,
                    'voucher_id' => $voucher->id,
                    'status' => 'unused',
                    'redeemed_at' => $targetDate->copy(),
                    'expires_at' => $targetDate->copy()->addDays($validDays),
                    'used_at' => null,
                    'order_id' => null,
                ]);

                $lockedCustomer->forceFill([
                    'birthday_voucher_year' => $year,
                ])->save();

                return true;
            });

            if ($granted) {
                $grantedCount++;
            }
        }

        return $grantedCount;
    }
}
