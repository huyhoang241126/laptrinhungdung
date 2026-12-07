<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'user_id' => $this->user_id,
            'payment_method' => $this->payment_method,
            'amount' => (int) $this->amount,
            'amount_received' => (int) $this->amount_received,
            'change_amount' => (int) $this->change_amount,
            'payment_time' => $this->payment_time?->toIso8601String(),
        ];
    }
}

