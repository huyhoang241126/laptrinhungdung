<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublicMenuController extends Controller
{
    /**
     * GET /menu — Trang thực đơn công khai đặt tại quầy (hỗ trợ lọc nhanh trên web & In A4 / Xuất PDF).
     */
    public function index(): View
    {
        $shopInfo = [
            'name' => trim((string) Setting::getValue('shop_name', '')),
            'address' => trim((string) Setting::getValue('shop_address', '')),
            'phone' => trim((string) Setting::getValue('shop_phone', '')),
        ];

        $categories = Category::query()
            ->whereHas('products')
            ->with([
                'products' => function ($query) {
                    $query->with(['activeOptionGroups.activeOptions'])
                        ->orderBy('id');
                },
            ])
            ->orderBy('id')
            ->get();

        $menuSections = $categories
            ->filter(fn (Category $category) => $category->products->isNotEmpty())
            ->map(fn (Category $category) => $this->buildCategoryMenuSection($category))
            ->values();

        $totalProducts = $menuSections->sum(fn (array $section) => count($section['products']));
        $availableProducts = $menuSections->sum(
            fn (array $section) => collect($section['products'])->where('is_out_of_stock', false)->count()
        );

        return view('public.menu', compact(
            'menuSections',
            'shopInfo',
            'totalProducts',
            'availableProducts'
        ));
    }

    /**
     * Chỉ gộp nhóm tùy chọn lên khung chung của danh mục khi các món dùng cùng tùy chọn và giá;
     * phần khác biệt hoặc không áp dụng sẽ hiển thị riêng ngay dưới từng món.
     *
     * @return array<string, mixed>
     */
    protected function buildCategoryMenuSection(Category $category): array
    {
        /** @var Collection<int, Product> $products */
        $products = $category->products;
        $totalProducts = $products->count();

        $productGroupMaps = [];
        $groupCatalog = [];
        $sequence = 0;

        foreach ($products as $product) {
            $groupMap = [];

            foreach ($product->activeOptionGroups as $group) {
                if ($group->activeOptions->isEmpty()) {
                    continue;
                }

                $normalized = $this->normalizeOptionGroup($group);
                $key = $normalized['key'];

                $groupMap[$key] = $normalized;

                if (! isset($groupCatalog[$key])) {
                    $groupCatalog[$key] = [
                        'key' => $key,
                        'sort_order' => $normalized['sort_order'],
                        'sequence' => $sequence++,
                        'variants' => [],
                    ];
                } else {
                    $groupCatalog[$key]['sort_order'] = min(
                        $groupCatalog[$key]['sort_order'],
                        $normalized['sort_order']
                    );
                }

                $sig = $normalized['signature'];
                if (! isset($groupCatalog[$key]['variants'][$sig])) {
                    $groupCatalog[$key]['variants'][$sig] = [
                        'count' => 0,
                        'sample' => $normalized,
                    ];
                }
                $groupCatalog[$key]['variants'][$sig]['count']++;
            }

            $productGroupMaps[$product->id] = $groupMap;
        }

        uasort($groupCatalog, static function (array $a, array $b): int {
            if ($a['sort_order'] !== $b['sort_order']) {
                return $a['sort_order'] <=> $b['sort_order'];
            }

            return $a['sequence'] <=> $b['sequence'];
        });

        $sharedOptionGroups = [];
        $hasAnyExceptions = false;
        $productCustomOptionGroups = [];
        $productExcludedGroupNames = [];

        foreach ($products as $product) {
            $productCustomOptionGroups[$product->id] = [];
            $productExcludedGroupNames[$product->id] = [];
        }

        foreach ($groupCatalog as $key => $meta) {
            $variants = array_values($meta['variants']);
            usort($variants, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

            $topVariant = $variants[0];
            $topCount = $topVariant['count'];
            $secondCount = $variants[1]['count'] ?? 0;
            $isStrictWinner = $topCount > $secondCount;

            // Gộp lên danh mục nếu 100% món giống hệt nhau, hoặc đa số tuyệt đối (>=3 món và >50% dùng chung)
            $shouldShare = $totalProducts > 0 && (
                $topCount === $totalProducts
                || ($totalProducts >= 3 && $topCount >= 2 && $topCount > ($totalProducts / 2) && $isStrictWinner)
            );

            if ($shouldShare) {
                $sample = $topVariant['sample'];
                $hasExceptions = $topCount < $totalProducts;
                if ($hasExceptions) {
                    $hasAnyExceptions = true;
                }

                $sharedOptionGroups[] = [
                    'name' => $sample['name'],
                    'options' => $sample['options'],
                    'has_extra_price' => collect($sample['options'])->contains(fn (array $opt) => $opt['extra_price'] > 0),
                    'has_exceptions' => $hasExceptions,
                ];

                foreach ($products as $product) {
                    $productGroup = $productGroupMaps[$product->id][$key] ?? null;

                    if ($productGroup === null) {
                        $productExcludedGroupNames[$product->id][] = $sample['name'];
                        continue;
                    }

                    if ($productGroup['signature'] !== $sample['signature']) {
                        $productCustomOptionGroups[$product->id][] = $productGroup;
                    }
                }
            } else {
                foreach ($products as $product) {
                    $productGroup = $productGroupMaps[$product->id][$key] ?? null;
                    if ($productGroup !== null) {
                        $productCustomOptionGroups[$product->id][] = $productGroup;
                    }
                }
            }
        }

        $items = $products->map(static function (Product $product) use ($productCustomOptionGroups, $productExcludedGroupNames): array {
            $imagePath = trim((string) ($product->image_path ?? ''));

            return [
                'model' => $product,
                'image_url' => $imagePath !== '' ? asset('storage/' . ltrim($imagePath, '/')) : null,
                'is_out_of_stock' => $product->status !== 'available',
                'custom_option_groups' => $productCustomOptionGroups[$product->id] ?? [],
                'excluded_group_names' => $productExcludedGroupNames[$product->id] ?? [],
            ];
        })->values()->all();

        return [
            'category' => $category,
            'shared_option_groups' => $sharedOptionGroups,
            'has_any_option_exceptions' => $hasAnyExceptions,
            'products' => $items,
        ];
    }

    /**
     * Chuẩn hóa một nhóm tùy chọn kèm chữ ký so sánh (tên nhóm + danh sách tùy chọn + phụ phí).
     *
     * @return array<string, mixed>
     */
    protected function normalizeOptionGroup($group): array
    {
        $groupName = trim((string) $group->name);
        $key = mb_strtolower($groupName, 'UTF-8');

        $options = $group->activeOptions
            ->map(static fn ($option): array => [
                'name' => trim((string) $option->name),
                'extra_price' => (int) $option->extra_price,
            ])
            ->values()
            ->all();

        $signatureParts = array_map(
            static fn (array $option): string => mb_strtolower($option['name'], 'UTF-8') . '=' . $option['extra_price'],
            $options
        );
        sort($signatureParts);

        return [
            'key' => $key,
            'name' => $groupName,
            'sort_order' => (int) $group->sort_order,
            'options' => $options,
            'has_extra_price' => collect($options)->contains(fn (array $opt) => $opt['extra_price'] > 0),
            'signature' => $key . '|' . implode(';', $signatureParts),
        ];
    }
}

