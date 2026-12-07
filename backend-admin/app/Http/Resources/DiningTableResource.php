<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DiningTableResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'table_number' => (int) $this->table_number,
            'capacity' => (int) $this->capacity,
            'status' => $this->status,
            'active_order' => new OrderResource($this->whenLoaded('activeOrder')),
        ];
    }
}

