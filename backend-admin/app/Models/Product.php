<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'status',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'price' => 'integer',
            'status' => 'string',
        ];
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available' && ! $this->trashed();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id')->withTrashed();
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'product_id');
    }

    public function freeVouchers(): HasMany
    {
        return $this->hasMany(Voucher::class, 'free_product_id');
    }

    public function optionGroups(): HasMany
    {
        return $this->hasMany(ProductOptionGroup::class, 'product_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function activeOptionGroups(): HasMany
    {
        return $this->hasMany(ProductOptionGroup::class, 'product_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
