<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'guest_count' => (int) $this->guest_count,
            'table_id' => $this->table_id,
            'table_number' => $this->whenLoaded('table', fn () => $this->table?->table_number),
            'reservation_time' => $this->reservation_time?->toIso8601String(),
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

