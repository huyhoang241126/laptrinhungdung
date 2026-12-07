<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use Illuminate\Database\Seeder;

class ProductOptionSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::with('category')->orderBy('id')->get();

        foreach ($products as $product) {
            $categoryName = mb_strtolower((string) ($product->category?->name ?? ''), 'UTF-8');

            // Bánh ngọt không có nhóm tùy chọn
            if (str_contains($categoryName, 'bánh')) {
                continue;
            }

            $groupsTemplate = [
                [
                    'name' => 'Chọn Size',
                    'type' => 'single',
                    'is_required' => true,
                    'min_select' => 1,
                    'max_select' => 1,
                    'sort_order' => 1,
                    'is_active' => true,
                    'options' => [
                        ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true, 'is_active' => true, 'sort_order' => 1],
                        ['name' => 'Size L', 'extra_price' => 7000, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                    ],
                ],
                [
                    'name' => 'Mức đường',
                    'type' => 'single',
                    'is_required' => true,
                    'min_select' => 1,
                    'max_select' => 1,
                    'sort_order' => 2,
                    'is_active' => true,
                    'options' => [
                        ['name' => '100% đường', 'extra_price' => 0, 'is_default' => true, 'is_active' => true, 'sort_order' => 1],
                        ['name' => '70% đường', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                        ['name' => '50% đường', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 3],
                        ['name' => 'Không đường', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 4],
                    ],
                ],
                [
                    'name' => 'Mức đá',
                    'type' => 'single',
                    'is_required' => true,
                    'min_select' => 1,
                    'max_select' => 1,
                    'sort_order' => 3,
                    'is_active' => true,
                    'options' => [
                        ['name' => '100% đá', 'extra_price' => 0, 'is_default' => true, 'is_active' => true, 'sort_order' => 1],
                        ['name' => 'Ít đá', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                        ['name' => 'Đá riêng', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 3],
                        ['name' => 'Không đá', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 4],
                    ],
                ],
                [
                    'name' => 'Topping thêm',
                    'type' => 'multiple',
                    'is_required' => false,
                    'min_select' => 0,
                    'max_select' => 2,
                    'sort_order' => 4,
                    'is_active' => true,
                    'options' => [
                        ['name' => 'Trân châu đen', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 1],
                        ['name' => 'Thạch trái cây', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                        ['name' => 'Kem cheese', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 3],
                    ],
                ],
            ];

            foreach ($groupsTemplate as $groupData) {
                $optionsList = $groupData['options'];
                unset($groupData['options']);

                $group = ProductOptionGroup::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'name' => $groupData['name'],
                    ],
                    $groupData
                );

                foreach ($optionsList as $optionData) {
                    ProductOption::updateOrCreate(
                        [
                            'group_id' => $group->id,
                            'name' => $optionData['name'],
                        ],
                        $optionData
                    );
                }
            }
        }
    }
}

