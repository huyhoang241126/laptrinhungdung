<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductManagementService
{
    /**
     * Tạo mới món cùng danh sách Size, Mức đường/đá (tùy chọn) và Topping nháp trong 1 transaction nguyên tử.
     * Nếu xảy ra lỗi ở bước tạo nhóm tùy chọn/topping, toàn bộ món sẽ rollback và file ảnh mới upload được dọn dẹp.
     *
     * @param  array<string, mixed>  $productData
     * @param  array<int, array{name: string, extra_price: int, is_default: bool, sort_order?: int}>  $draftToppings
     * @param  array<int, array{name: string, extra_price: int, is_default: bool, sort_order?: int}>  $draftSizes
     */
    public function createProductWithDraftOptions(
        array $productData,
        array $draftToppings = [],
        array $draftSizes = [],
        bool $includeSugarIce = false,
        ?string $imagePath = null,
        array $draftSugarLevels = [],
        array $draftIceLevels = []
    ): Product {
        try {
            return DB::transaction(function () use (
                $productData,
                $draftToppings,
                $draftSizes,
                $includeSugarIce,
                $imagePath,
                $draftSugarLevels,
                $draftIceLevels
            ) {
                $product = Product::create([
                    'category_id' => (int) $productData['category_id'],
                    'name' => trim((string) $productData['name']),
                    'description' => isset($productData['description']) && trim((string) $productData['description']) !== ''
                        ? trim((string) $productData['description'])
                        : null,
                    'price' => max(0, (int) $productData['price']),
                    'status' => (string) ($productData['status'] ?? 'available'),
                    'image_path' => $imagePath,
                ]);

                // 1. Nhóm Size (nếu người dùng có cấu hình trong bản nháp)
                if (! empty($draftSizes)) {
                    $sizeGroup = ProductOptionGroup::create([
                        'product_id' => $product->id,
                        'name' => 'Chọn Size',
                        'type' => 'single',
                        'is_required' => true,
                        'min_select' => 1,
                        'max_select' => 1,
                        'sort_order' => 1,
                        'is_active' => true,
                    ]);

                    // Bảo đảm luôn có đúng 1 Size mặc định
                    $defaultIndex = null;
                    foreach ($draftSizes as $idx => $size) {
                        if (! empty($size['is_default']) && $defaultIndex === null) {
                            $defaultIndex = $idx;
                        }
                    }
                    if ($defaultIndex === null) {
                        $defaultIndex = 0;
                    }

                    foreach (array_values($draftSizes) as $idx => $size) {
                        ProductOption::create([
                            'group_id' => $sizeGroup->id,
                            'name' => trim((string) $size['name']),
                            'extra_price' => max(0, (int) ($size['extra_price'] ?? 0)),
                            'is_default' => $idx === $defaultIndex,
                            'is_active' => true,
                            'sort_order' => $idx + 1,
                        ]);
                    }
                }

                // 2. Nhóm Mức đường & Mức đá (dùng cấu hình tùy chỉnh trên chip hoặc bộ mặc định)
                if ($includeSugarIce) {
                    if (empty($draftSugarLevels) && empty($draftIceLevels)) {
                        $this->createDefaultSugarAndIceGroups($product->id);
                    } else {
                        if (! empty($draftSugarLevels)) {
                            $this->createSingleChoiceGroup($product->id, 'Mức đường', 2, $draftSugarLevels);
                        }
                        if (! empty($draftIceLevels)) {
                            $this->createSingleChoiceGroup($product->id, 'Mức đá', 3, $draftIceLevels);
                        }
                    }
                }

                // 3. Nhóm Topping thêm (lấy trực tiếp từ draft list với thứ tự & trạng thái mặc định)
                if (! empty($draftToppings)) {
                    $toppingGroup = ProductOptionGroup::create([
                        'product_id' => $product->id,
                        'name' => 'Topping thêm',
                        'type' => 'multiple',
                        'is_required' => false,
                        'min_select' => 0,
                        'max_select' => max(2, count($draftToppings)),
                        'sort_order' => 4,
                        'is_active' => true,
                    ]);

                    foreach (array_values($draftToppings) as $idx => $topping) {
                        ProductOption::create([
                            'group_id' => $toppingGroup->id,
                            'name' => trim((string) $topping['name']),
                            'extra_price' => max(0, (int) ($topping['extra_price'] ?? 0)),
                            'is_default' => ! empty($topping['is_default']),
                            'is_active' => true,
                            'sort_order' => $idx + 1,
                        ]);
                    }
                }

                return $product->load(['category', 'optionGroups.options']);
            });
        } catch (\Throwable $e) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $e;
        }
    }

    protected function createSingleChoiceGroup(int $productId, string $groupName, int $sortOrder, array $options): void
    {
        $group = ProductOptionGroup::create([
            'product_id' => $productId,
            'name' => $groupName,
            'type' => 'single',
            'is_required' => true,
            'min_select' => 1,
            'max_select' => 1,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ]);

        $defaultIndex = null;
        foreach (array_values($options) as $idx => $opt) {
            if (! empty($opt['is_default']) && $defaultIndex === null) {
                $defaultIndex = $idx;
            }
        }
        if ($defaultIndex === null) {
            $defaultIndex = 0;
        }

        foreach (array_values($options) as $idx => $opt) {
            ProductOption::create([
                'group_id' => $group->id,
                'name' => trim((string) $opt['name']),
                'extra_price' => max(0, (int) ($opt['extra_price'] ?? 0)),
                'is_default' => $idx === $defaultIndex,
                'is_active' => true,
                'sort_order' => $idx + 1,
            ]);
        }
    }

    protected function createDefaultSugarAndIceGroups(int $productId): void
    {
        $sugarGroup = ProductOptionGroup::create([
            'product_id' => $productId,
            'name' => 'Mức đường',
            'type' => 'single',
            'is_required' => true,
            'min_select' => 1,
            'max_select' => 1,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        foreach (['100% đường', '70% đường', '50% đường', 'Không đường'] as $idx => $label) {
            ProductOption::create([
                'group_id' => $sugarGroup->id,
                'name' => $label,
                'extra_price' => 0,
                'is_default' => $idx === 0,
                'is_active' => true,
                'sort_order' => $idx + 1,
            ]);
        }

        $iceGroup = ProductOptionGroup::create([
            'product_id' => $productId,
            'name' => 'Mức đá',
            'type' => 'single',
            'is_required' => true,
            'min_select' => 1,
            'max_select' => 1,
            'sort_order' => 3,
            'is_active' => true,
        ]);

        foreach (['100% đá', 'Ít đá', 'Đá riêng', 'Không đá'] as $idx => $label) {
            ProductOption::create([
                'group_id' => $iceGroup->id,
                'name' => $label,
                'extra_price' => 0,
                'is_default' => $idx === 0,
                'is_active' => true,
                'sort_order' => $idx + 1,
            ]);
        }
    }
}

