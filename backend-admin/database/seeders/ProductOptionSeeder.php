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

            // Bánh ngọt không có nhóm tùy chọn — xóa nhóm dư nếu chạy lại seeder
            if (str_contains($categoryName, 'bánh')) {
                ProductOptionGroup::where('product_id', $product->id)->delete();
                continue;
            }

            $groupsTemplate = $this->resolveGroupsTemplateForCategory($categoryName);
            $keptGroupNames = [];

            foreach ($groupsTemplate as $groupData) {
                $optionsList = $groupData['options'];
                unset($groupData['options']);

                $keptGroupNames[] = $groupData['name'];

                $group = ProductOptionGroup::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'name' => $groupData['name'],
                    ],
                    $groupData
                );

                $keptOptionNames = [];
                foreach ($optionsList as $optionData) {
                    $keptOptionNames[] = $optionData['name'];

                    ProductOption::updateOrCreate(
                        [
                            'group_id' => $group->id,
                            'name' => $optionData['name'],
                        ],
                        $optionData
                    );
                }

                ProductOption::where('group_id', $group->id)
                    ->whereNotIn('name', $keptOptionNames)
                    ->delete();
            }

            ProductOptionGroup::where('product_id', $product->id)
                ->whereNotIn('name', $keptGroupNames)
                ->delete();
        }
    }

    /**
     * Xây dựng bộ nhóm tùy chọn hợp lý theo từng loại đồ uống.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function resolveGroupsTemplateForCategory(string $categoryName): array
    {
        $sizeGroup = [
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
        ];

        $sugarGroup = [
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
        ];

        $iceGroup = [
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
        ];

        if (str_contains($categoryName, 'cà phê')) {
            return [
                $sizeGroup,
                $sugarGroup,
                $iceGroup,
                [
                    'name' => 'Topping thêm',
                    'type' => 'multiple',
                    'is_required' => false,
                    'min_select' => 0,
                    'max_select' => 2,
                    'sort_order' => 4,
                    'is_active' => true,
                    'options' => [
                        ['name' => 'Kem cheese', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 1],
                        ['name' => 'Trân châu đen', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                        ['name' => 'Thạch cà phê', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 3],
                        ['name' => 'Thêm 1 shot Espresso', 'extra_price' => 10000, 'is_default' => false, 'is_active' => true, 'sort_order' => 4],
                    ],
                ],
            ];
        }

        if (str_contains($categoryName, 'trà sữa')) {
            return [
                $sizeGroup,
                $sugarGroup,
                $iceGroup,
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
                        ['name' => 'Trân châu trắng', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                        ['name' => 'Pudding trứng', 'extra_price' => 7000, 'is_default' => false, 'is_active' => true, 'sort_order' => 3],
                        ['name' => 'Kem cheese', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 4],
                    ],
                ],
            ];
        }

        if (str_contains($categoryName, 'matcha') || str_contains($categoryName, 'đá xay')) {
            return [
                $sizeGroup,
                [
                    'name' => 'Độ ngọt',
                    'type' => 'single',
                    'is_required' => true,
                    'min_select' => 1,
                    'max_select' => 1,
                    'sort_order' => 2,
                    'is_active' => true,
                    'options' => [
                        ['name' => 'Ngọt vừa (100%)', 'extra_price' => 0, 'is_default' => true, 'is_active' => true, 'sort_order' => 1],
                        ['name' => 'Ít ngọt (70%)', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                        ['name' => 'Ít ngọt (50%)', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 3],
                        ['name' => 'Không thêm đường', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 4],
                    ],
                ],
                [
                    'name' => 'Topping thêm',
                    'type' => 'multiple',
                    'is_required' => false,
                    'min_select' => 0,
                    'max_select' => 2,
                    'sort_order' => 3,
                    'is_active' => true,
                    'options' => [
                        ['name' => 'Kem tươi (Whipping)', 'extra_price' => 8000, 'is_default' => false, 'is_active' => true, 'sort_order' => 1],
                        ['name' => 'Kem cheese', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                        ['name' => 'Trân châu trắng', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 3],
                        ['name' => 'Thạch cà phê', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 4],
                    ],
                ],
            ];
        }

        if (str_contains($categoryName, 'nước ép')) {
            return [
                $sizeGroup,
                $sugarGroup,
                $iceGroup,
                [
                    'name' => 'Topping thêm',
                    'type' => 'multiple',
                    'is_required' => false,
                    'min_select' => 0,
                    'max_select' => 2,
                    'sort_order' => 4,
                    'is_active' => true,
                    'options' => [
                        ['name' => 'Thạch trái cây', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 1],
                        ['name' => 'Trân châu trắng', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                        ['name' => 'Trái cây tươi thêm', 'extra_price' => 8000, 'is_default' => false, 'is_active' => true, 'sort_order' => 3],
                    ],
                ],
            ];
        }

        if (str_contains($categoryName, 'trà')) {
            return [
                $sizeGroup,
                $sugarGroup,
                $iceGroup,
                [
                    'name' => 'Topping thêm',
                    'type' => 'multiple',
                    'is_required' => false,
                    'min_select' => 0,
                    'max_select' => 2,
                    'sort_order' => 4,
                    'is_active' => true,
                    'options' => [
                        ['name' => 'Thạch trái cây', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 1],
                        ['name' => 'Trân châu trắng', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                        ['name' => 'Kem cheese', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 3],
                        ['name' => 'Trái cây tươi thêm', 'extra_price' => 8000, 'is_default' => false, 'is_active' => true, 'sort_order' => 4],
                    ],
                ],
            ];
        }

        // Sinh tố xay nhuyễn cùng đá nên chỉ có Size, Độ ngọt và Topping phù hợp (không có Mức đá)
        if (str_contains($categoryName, 'sinh tố')) {
            return [
                $sizeGroup,
                [
                    'name' => 'Độ ngọt',
                    'type' => 'single',
                    'is_required' => true,
                    'min_select' => 1,
                    'max_select' => 1,
                    'sort_order' => 2,
                    'is_active' => true,
                    'options' => [
                        ['name' => 'Ngọt vừa (100%)', 'extra_price' => 0, 'is_default' => true, 'is_active' => true, 'sort_order' => 1],
                        ['name' => 'Ít ngọt (70%)', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                        ['name' => 'Ít ngọt (50%)', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 3],
                        ['name' => 'Không thêm đường', 'extra_price' => 0, 'is_default' => false, 'is_active' => true, 'sort_order' => 4],
                    ],
                ],
                [
                    'name' => 'Topping thêm',
                    'type' => 'multiple',
                    'is_required' => false,
                    'min_select' => 0,
                    'max_select' => 2,
                    'sort_order' => 3,
                    'is_active' => true,
                    'options' => [
                        ['name' => 'Sữa đặc thêm', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 1],
                        ['name' => 'Dừa khô giòn', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 2],
                        ['name' => 'Kem tươi (Whipping)', 'extra_price' => 8000, 'is_default' => false, 'is_active' => true, 'sort_order' => 3],
                        ['name' => 'Thạch trái cây', 'extra_price' => 5000, 'is_default' => false, 'is_active' => true, 'sort_order' => 4],
                    ],
                ],
            ];
        }

        return [
            $sizeGroup,
            $sugarGroup,
            $iceGroup,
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
    }
}

