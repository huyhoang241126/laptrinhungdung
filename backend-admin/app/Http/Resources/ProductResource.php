<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cleanPath = $this->image_path ? ltrim((string) $this->image_path, '/') : null;

        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category_name' => $this->whenLoaded('category', fn () => $this->category?->name),
            'name' => $this->name,
            'description' => $this->description,
            'price' => (int) $this->price,
            'status' => $this->status,
            // Trả về đường dẫn tương đối để Mobile App tự ghép Dynamic-IP: http://${server_ip}/storage/${image_path}
            'image_path' => $cleanPath,
            'has_image' => ! empty($cleanPath),
        ];
    }
}

