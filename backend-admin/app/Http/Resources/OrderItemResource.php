<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = $this->whenLoaded('product');
        $cleanPath = ($product && $this->product?->image_path)
            ? ltrim((string) $this->product->image_path, '/')
            : null;

        $optionsData = $this->relationLoaded('options')
            ? $this->options->map(fn ($opt) => [
                'id' => (int) $opt->id,
                'option_id' => $opt->option_id !== null ? (int) $opt->option_id : null,
                'group_name' => $opt->group_name,
                'option_name' => $opt->option_name,
                'extra_price' => (int) $opt->extra_price,
            ])->values()->all()
            : [];

        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'product_id' => $this->product_id,
            'product_name' => $this->product?->name,
            'product_image_path' => $cleanPath,
            'product_has_image' => ! empty($cleanPath),
            'quantity' => (int) $this->quantity,
            'price' => (int) $this->price,
            'amount' => (int) $this->amount,
            'note' => $this->note,
            'options' => $optionsData,
        ];
    }
}

