<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PointTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $typeLabels = [
            'earn' => 'Tích điểm đơn hàng',
            'redeem' => 'Đổi điểm ưu đãi',
            'refund' => 'Thu hồi điểm hoàn đơn',
            'admin_adjust' => 'Điều chỉnh từ hệ thống',
            'expire' => 'Điểm hết hạn',
        ];

        return [
            'id' => (int) $this->id,
            'type' => (string) $this->type,
            'type_label' => $typeLabels[$this->type] ?? (string) $this->type,
            'points' => (int) $this->points,
            'balance_after' => (int) $this->balance_after,
            'order_id' => $this->order_id !== null ? (int) $this->order_id : null,
            'order_code' => $this->whenLoaded('order', fn () => $this->order?->order_code),
            'voucher_id' => $this->voucher_id !== null ? (int) $this->voucher_id : null,
            'voucher_code' => $this->whenLoaded('voucher', fn () => $this->voucher?->code),
            'note' => (string) $this->note,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

