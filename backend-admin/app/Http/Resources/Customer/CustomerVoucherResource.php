<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerVoucherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isExpired = $this->isExpired();
        $effectiveStatus = $isExpired ? 'expired' : (string) $this->status;

        $statusLabels = [
            'unused' => 'Chưa dùng',
            'used' => 'Đã dùng',
            'expired' => 'Hết hạn',
        ];

        return [
            'id' => $this->id,
            'status' => $effectiveStatus,
            'status_label' => $statusLabels[$effectiveStatus] ?? $effectiveStatus,
            'is_expired' => $isExpired,
            'redeemed_at' => $this->redeemed_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'used_at' => $this->used_at?->toIso8601String(),
            'order_id' => $this->order_id,
            'voucher' => new VoucherResource($this->whenLoaded('voucher')),
        ];
    }
}
