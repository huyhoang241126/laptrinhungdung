<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductOptionGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $optionsCollection = $this->relationLoaded('activeOptions')
            ? $this->activeOptions
            : ($this->relationLoaded('options') ? $this->options : collect());

        return [
            'id' => (int) $this->id,
            'product_id' => (int) $this->product_id,
            'name' => (string) $this->name,
            'type' => (string) $this->type,
            'is_required' => (bool) $this->is_required,
            'min_select' => (int) $this->min_select,
            'max_select' => (int) $this->max_select,
            'sort_order' => (int) $this->sort_order,
            'is_active' => (bool) $this->is_active,
            'options' => ProductOptionResource::collection($optionsCollection)->resolve($request),
        ];
    }
}

