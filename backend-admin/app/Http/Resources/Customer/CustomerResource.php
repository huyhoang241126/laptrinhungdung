<?php

namespace App\Http\Resources\Customer;

use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lifetimePoints = (int) ($this->lifetime_points ?? $this->points ?? 0);
        $tierInfo = app(LoyaltyService::class)->resolveTierInfo($lifetimePoints);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'birthday' => $this->birthday ? $this->birthday->format('Y-m-d') : null,
            'points' => (int) $this->points,
            'lifetime_points' => $lifetimePoints,
            'tier' => $tierInfo,
            'status' => $this->status,
            'must_change_password' => (bool) $this->must_change_password,
            'unused_vouchers_count' => $this->when(
                isset($this->unused_vouchers_count),
                fn () => (int) $this->unused_vouchers_count
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
