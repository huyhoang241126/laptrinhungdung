<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cleanPath = $this->image_path ? ltrim((string) $this->image_path, '/') : null;
        $optionGroups = $this->relationLoaded('activeOptionGroups')
            ? ProductOptionGroupResource::collection($this->activeOptionGroups)->resolve($request)
            : [];

        return [
            'id' => $this->id,
            'category_id' => (int) $this->category_id,
            'category_name' => $this->whenLoaded('category', fn () => $this->category?->name),
            'name' => $this->name,
            'description' => $this->description,
            'price' => (int) $this->price,
            'status' => $this->status,
            // Trả đường dẫn tương đối để Mobile App tự ghép Dynamic-IP: http://${serverIp}/storage/${image_path}
            'image_path' => $cleanPath,
            'has_image' => ! empty($cleanPath),
            'is_best_seller' => (bool) ($this->is_best_seller ?? false),
            'total_sold' => (int) ($this->total_sold ?? 0),
            'has_options' => ! empty($optionGroups),
            'option_groups' => $optionGroups,
        ];
    }
}
