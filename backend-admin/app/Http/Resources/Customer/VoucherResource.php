<?php

namespace App\Http\Resources\Customer;

use App\Models\Customer;
use App\Models\CustomerVoucher;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VoucherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $customer = $request->user() instanceof Customer ? $request->user() : null;
        $customerPoints = $customer ? (int) $customer->points : 0;

        $freeProductData = null;
        if ($this->relationLoaded('freeProduct') && $this->freeProduct) {
            $fp = $this->freeProduct;
            $fpPath = $fp->image_path ? ltrim((string) $fp->image_path, '/') : null;
            $freeProductData = [
                'id' => $fp->id,
                'name' => $fp->name,
                'price' => (int) $fp->price,
                'status' => $fp->status,
                'image_path' => $fpPath,
                'has_image' => ! empty($fpPath),
            ];
        }

        $totalIssued = isset($this->customer_vouchers_count)
            ? (int) $this->customer_vouchers_count
            : 0;

        $remainingTotal = $this->usage_limit_total !== null
            ? max(0, (int) $this->usage_limit_total - $totalIssued)
            : null;

        $customerRedeemedCount = 0;
        if ($customer && $this->per_customer_limit !== null) {
            $customerRedeemedCount = CustomerVoucher::where('voucher_id', $this->id)
                ->where('customer_id', $customer->id)
                ->count();
        }

        $now = now();
        $withinTimeWindow = ($this->starts_at === null || $now->gte($this->starts_at))
            && ($this->expires_at === null || $now->lte($this->expires_at));
        $withinTotalLimit = $remainingTotal === null || $remainingTotal > 0;
        $withinCustomerLimit = $this->per_customer_limit === null || $customerRedeemedCount < (int) $this->per_customer_limit;

        $canRedeem = (bool) $this->is_active
            && $withinTimeWindow
            && $withinTotalLimit
            && $withinCustomerLimit
            && $customerPoints >= (int) $this->points_required;

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type,
            'discount_value' => (int) $this->discount_value,
            'max_discount' => $this->max_discount !== null ? (int) $this->max_discount : null,
            'points_required' => (int) $this->points_required,
            'min_order_amount' => (int) $this->min_order_amount,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'valid_days' => $this->valid_days !== null ? (int) $this->valid_days : null,
            'usage_limit_total' => $this->usage_limit_total !== null ? (int) $this->usage_limit_total : null,
            'remaining_total' => $remainingTotal,
            'per_customer_limit' => $this->per_customer_limit !== null ? (int) $this->per_customer_limit : null,
            'customer_redeemed_count' => $customerRedeemedCount,
            'is_active' => (bool) $this->is_active,
            'can_redeem' => $canRedeem,
            'free_product' => $freeProductData,
        ];
    }
}
