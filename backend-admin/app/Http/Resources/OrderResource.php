<?php

namespace App\Http\Resources;

use App\Services\CafeCalculator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $customerPoints = $this->relationLoaded('customer') && $this->customer
            ? (int) $this->customer->points
            : 0;

        $maxRedeemable = app(CafeCalculator::class)->maxRedeemablePoints(
            (int) $this->total_amount,
            $customerPoints
        );

        $refundData = null;
        if ($this->relationLoaded('refund') && $this->refund) {
            $refundData = [
                'id' => (int) $this->refund->id,
                'amount' => (int) $this->refund->amount,
                'points_clawed_back' => (int) $this->refund->points_clawed_back,
                'points_shortfall' => (int) $this->refund->points_shortfall,
                'reason' => $this->refund->reason,
                'refunded_by' => (int) $this->refund->refunded_by,
                'created_at' => $this->refund->created_at?->toIso8601String(),
            ];
        }

        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'order_type' => $this->order_type ?? 'dine_in',
            'queue_number' => $this->queue_number !== null ? (int) $this->queue_number : null,
            'user_id' => $this->user_id,
            'staff_name' => $this->whenLoaded('user', fn () => $this->user?->name),
            'table_id' => $this->table_id,
            'table_number' => $this->whenLoaded('table', fn () => $this->table?->table_number),
            'customer_id' => $this->customer_id,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'order_date' => $this->order_date?->toIso8601String(),
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'payment_method' => $this->payment_method,
            'total_amount' => (int) $this->total_amount,
            'discount_amount' => (int) $this->discount_amount,
            'final_amount' => (int) $this->final_amount,
            'points_redeemed' => (int) $this->points_redeemed,
            'points_earned' => (int) $this->points_earned,
            'max_redeemable_points' => $maxRedeemable,
            'cancel_reason' => $this->cancel_reason,
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'payment' => new PaymentResource($this->whenLoaded('payment')),
            'refund' => $refundData,
        ];
    }
}

