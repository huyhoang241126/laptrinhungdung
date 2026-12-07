<?php

namespace App\Services;

use App\Models\Order;

class CafeCalculator
{
    /**
     * Tính số điểm tối đa khách hàng được phép dùng cho hóa đơn có tổng tiền $subtotal.
     */
    public function maxRedeemablePoints(int $subtotal, int $customerPoints): int
    {
        if ($subtotal <= 0 || $customerPoints <= 0) {
            return 0;
        }

        $pointValue = max(1, (int) config('cafe.point_value', 1000));
        $maxPercent = (int) config('cafe.max_redeem_percent', 50);

        $maxDiscountAmount = (int) floor($subtotal * ($maxPercent / 100));
        $maxPointsByPolicy = (int) floor($maxDiscountAmount / $pointValue);

        return max(0, min($customerPoints, $maxPointsByPolicy));
    }

    /**
     * Tính toán lại toàn bộ tổng tiền, giảm giá, thành tiền cuối (>= 0) và điểm tích lũy của đơn hàng.
     */
    public function recalculate(Order $order): Order
    {
        $subtotal = (int) $order->items()->sum('amount');
        $order->total_amount = max(0, $subtotal);

        $pointValue = max(1, (int) config('cafe.point_value', 1000));
        $maxPercent = (int) config('cafe.max_redeem_percent', 50);
        $pointsPerAmount = max(1, (int) config('cafe.points_per_amount', 10000));

        // Đảm bảo không bị âm tiền khi dùng điểm và không vượt quá trần giảm giá (50%)
        $discount = max(0, (int) $order->points_redeemed) * $pointValue;
        $maxDiscount = (int) floor($order->total_amount * ($maxPercent / 100));
        if ($discount > $maxDiscount) {
            $discount = $maxDiscount;
        }

        $order->discount_amount = max(0, $discount);
        $order->final_amount = max(0, $order->total_amount - $order->discount_amount);
        $order->points_earned = (int) floor($order->final_amount / $pointsPerAmount);
        $order->save();

        return $order;
    }
}

