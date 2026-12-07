<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\SuggestionDish;
use App\Models\SuggestionSize;
use App\Models\SuggestionTopping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MenuSuggestionService
{
    /**
     * Chuẩn hóa chuỗi tiếng Việt về dạng không dấu, chữ thường để tìm kiếm và chống trùng chính xác.
     */
    public static function normalizeText(?string $value): string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return '';
        }

        // Chuyển Đ/đ trước khi chạy Str::ascii để bảo đảm chuẩn tiếng Việt
        $text = strtr($text, [
            'Đ' => 'D',
            'đ' => 'd',
            'Á' => 'A', 'À' => 'A', 'Ả' => 'A', 'Ã' => 'A', 'Ạ' => 'A',
            'Ă' => 'A', 'Ắ' => 'A', 'Ằ' => 'A', 'Ẳ' => 'A', 'Ẵ' => 'A', 'Ặ' => 'A',
            'Â' => 'A', 'Ấ' => 'A', 'Ầ' => 'A', 'Ẩ' => 'A', 'Ẫ' => 'A', 'Ậ' => 'A',
            'á' => 'a', 'à' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
            'ă' => 'a', 'ắ' => 'a', 'ằ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
            'â' => 'a', 'ấ' => 'a', 'ầ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
            'É' => 'E', 'È' => 'E', 'Ẻ' => 'E', 'Ẽ' => 'E', 'Ẹ' => 'E',
            'Ê' => 'E', 'Ế' => 'E', 'Ề' => 'E', 'Ể' => 'E', 'Ễ' => 'E', 'Ệ' => 'E',
            'é' => 'e', 'è' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
            'ê' => 'e', 'ế' => 'e', 'ề' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
            'Í' => 'I', 'Ì' => 'I', 'Ỉ' => 'I', 'Ĩ' => 'I', 'Ị' => 'I',
            'í' => 'i', 'ì' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
            'Ó' => 'O', 'Ò' => 'O', 'Ỏ' => 'O', 'Õ' => 'O', 'Ọ' => 'O',
            'Ô' => 'O', 'Ố' => 'O', 'Ồ' => 'O', 'Ổ' => 'O', 'Ỗ' => 'O', 'Ộ' => 'O',
            'Ơ' => 'O', 'Ớ' => 'O', 'Ờ' => 'O', 'Ở' => 'O', 'Ỡ' => 'O', 'Ợ' => 'O',
            'ó' => 'o', 'ò' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
            'ô' => 'o', 'ố' => 'o', 'ồ' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
            'ơ' => 'o', 'ớ' => 'o', 'ờ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
            'Ú' => 'U', 'Ù' => 'U', 'Ủ' => 'U', 'Ũ' => 'U', 'Ụ' => 'U',
            'Ư' => 'U', 'Ứ' => 'U', 'Ừ' => 'U', 'Ử' => 'U', 'Ữ' => 'U', 'Ự' => 'U',
            'ú' => 'u', 'ù' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
            'ư' => 'u', 'ứ' => 'u', 'ừ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
            'Ý' => 'Y', 'Ỳ' => 'Y', 'Ỷ' => 'Y', 'Ỹ' => 'Y', 'Ỵ' => 'Y',
            'ý' => 'y', 'ỳ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
        ]);

        $ascii = mb_strtolower(Str::ascii($text), 'UTF-8');

        return trim((string) preg_replace('/\s+/', ' ', $ascii));
    }

    /**
     * Gợi ý món khi gõ tên: tổng hợp từ Món đã tạo trước đó, Menu mẫu và Món phổ biến theo ngành.
     *
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function suggestDishes(string $query = '', int $limit = 10): array
    {
        $limit = max(1, min(30, $limit));
        $normQuery = self::normalizeText($query);
        $queryTokens = $normQuery !== '' ? array_values(array_filter(explode(' ', $normQuery))) : [];

        $categories = Category::orderBy('id')->get();
        $categoryLookup = [];
        foreach ($categories as $cat) {
            $categoryLookup[self::normalizeText($cat->name)] = $cat;
        }

        // Chuẩn bị danh sách template theo tên chuẩn hóa để bổ sung mô tả / khoảng giá cho món có sẵn nếu cần
        $suggestionModels = SuggestionDish::orderByDesc('popularity_score')->get();
        $templatesByNorm = [];
        foreach ($suggestionModels as $tpl) {
            $templatesByNorm[$tpl->normalized_name ?: self::normalizeText($tpl->name)] = $tpl;
        }

        $candidates = [];
        $seenNormNames = [];

        // 1. Nguồn: Các món đã tạo trước đó trong cửa hàng
        $existingProducts = Product::with(['category', 'optionGroups.options'])
            ->orderByDesc('id')
            ->get();

        foreach ($existingProducts as $product) {
            $normName = self::normalizeText($product->name);
            if ($normName === '' || isset($seenNormNames[$normName])) {
                continue;
            }

            $matchScore = $this->computeDishMatchScore($normName, $normQuery, $queryTokens);
            if ($normQuery !== '' && $matchScore <= 0) {
                continue;
            }

            $seenNormNames[$normName] = true;
            $extracted = $this->extractOptionsFromProduct($product);
            $matchedTemplate = $templatesByNorm[$normName] ?? null;

            $basePrice = (int) $product->price;
            $priceMin = $matchedTemplate?->price_min ?? max(0, (int) floor(($basePrice * 0.85) / 1000) * 1000);
            $priceMax = $matchedTemplate?->price_max ?? max($basePrice, (int) ceil(($basePrice * 1.25) / 1000) * 1000);

            $candidates[] = [
                'id' => 'existing-'.$product->id,
                'name' => $product->name,
                'normalized_name' => $normName,
                'category_id' => $product->category_id ? (int) $product->category_id : null,
                'category_name' => $product->category?->name ?? '',
                'suggested_category_name' => $product->category?->name ?? '',
                'category_fallback' => false,
                'description' => $product->description ?: ($matchedTemplate?->description ?? ''),
                'suggested_price' => $basePrice,
                'price_min' => $priceMin,
                'price_max' => $priceMax,
                'sizes' => ! empty($extracted['sizes']) ? $extracted['sizes'] : ($matchedTemplate?->default_sizes ?? []),
                'toppings' => ! empty($extracted['toppings']) ? $extracted['toppings'] : ($matchedTemplate?->default_toppings ?? []),
                'source' => 'existing',
                'source_label' => 'Đã tạo trước đó',
                'already_exists' => true,
                'popularity_score' => 70,
                '_rank_score' => $matchScore * 1000 + 70,
            ];
        }

        // 2. Nguồn: Menu mẫu & Món phổ biến theo ngành (hoặc từ AI về sau)
        foreach ($suggestionModels as $dish) {
            $normName = $dish->normalized_name ?: self::normalizeText($dish->name);
            if ($normName === '' || isset($seenNormNames[$normName])) {
                continue;
            }

            $matchScore = $this->computeDishMatchScore($normName, $normQuery, $queryTokens);
            if ($normQuery !== '' && $matchScore <= 0) {
                continue;
            }

            $seenNormNames[$normName] = true;
            [$matchedCat, $isFallbackCat] = $this->resolveCategoryForSuggestion($dish->category_name, $categoryLookup);

            $sourceLabel = match ($dish->source) {
                'popular' => 'Phổ biến theo ngành',
                'ai' => 'Gợi ý thông minh',
                default => 'Menu mẫu',
            };

            $candidates[] = [
                'id' => 'suggestion-'.$dish->id,
                'name' => $dish->name,
                'normalized_name' => $normName,
                'category_id' => $matchedCat?->id ? (int) $matchedCat->id : null,
                'category_name' => $matchedCat?->name ?? $dish->category_name,
                'suggested_category_name' => $dish->category_name,
                'category_fallback' => $isFallbackCat,
                'description' => (string) ($dish->description ?? ''),
                'suggested_price' => (int) $dish->suggested_price,
                'price_min' => (int) $dish->price_min,
                'price_max' => (int) $dish->price_max,
                'sizes' => is_array($dish->default_sizes) ? array_values($dish->default_sizes) : [],
                'toppings' => is_array($dish->default_toppings) ? array_values($dish->default_toppings) : [],
                'source' => (string) $dish->source,
                'source_label' => $sourceLabel,
                'already_exists' => false,
                'popularity_score' => (int) $dish->popularity_score,
                '_rank_score' => $matchScore * 1000 + (int) $dish->popularity_score,
            ];
        }

        usort($candidates, function (array $a, array $b) {
            if ($b['_rank_score'] !== $a['_rank_score']) {
                return $b['_rank_score'] <=> $a['_rank_score'];
            }

            return ($b['popularity_score'] ?? 0) <=> ($a['popularity_score'] ?? 0);
        });

        $sliced = array_slice($candidates, 0, $limit);
        foreach ($sliced as &$item) {
            unset($item['_rank_score']);
        }
        unset($item);

        return [
            'data' => $sliced,
            'meta' => [
                'query' => $query,
                'total' => count($candidates),
                'returned' => count($sliced),
            ],
        ];
    }

    /**
     * Gợi ý topping theo tên món & danh mục theo đúng 3 tầng ưu tiên:
     * (1) Thường đi kèm món này -> (2) Bán chạy trong cùng danh mục -> (3) Topping khác.
     * Tự động loại bỏ các topping đã nằm trong draft hiện tại ($exclude).
     *
     * @param  array<int, string>  $exclude
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function suggestToppings(
        string $dish = '',
        string $category = '',
        string $search = '',
        array $exclude = [],
        int $limit = 30
    ): array {
        $limit = max(1, min(60, $limit));
        $normDish = self::normalizeText($dish);
        $normSearch = self::normalizeText($search);

        // Giải mã $category (hỗ trợ cả ID danh mục và tên danh mục)
        $resolvedCategoryId = null;
        $resolvedCategoryName = trim($category);
        if ($resolvedCategoryName !== '' && ctype_digit($resolvedCategoryName)) {
            $catModel = Category::find((int) $resolvedCategoryName);
            if ($catModel) {
                $resolvedCategoryId = (int) $catModel->id;
                $resolvedCategoryName = $catModel->name;
            }
        } elseif ($resolvedCategoryName !== '') {
            $normCatInput = self::normalizeText($resolvedCategoryName);
            $catModel = Category::get()->first(fn (Category $c) => self::normalizeText($c->name) === $normCatInput);
            if ($catModel) {
                $resolvedCategoryId = (int) $catModel->id;
                $resolvedCategoryName = $catModel->name;
            }
        }
        $normCategory = self::normalizeText($resolvedCategoryName);

        // Nếu đang nhập tên món thuộc "Trà sữa" nhưng danh mục thực tế của quán là "Trà trái cây",
        // nhận diện thêm ngữ cảnh danh mục từ tên món để tránh sót topping phù hợp.
        $effectiveCategoryTags = array_values(array_filter(array_unique([
            $normCategory,
            str_contains($normDish, 'tra sua') ? 'tra sua' : '',
            str_contains($normDish, 'ca phe') || str_contains($normDish, 'latte') || str_contains($normDish, 'espresso') ? 'ca phe' : '',
            str_contains($normDish, 'sinh to') ? 'sinh to' : '',
            str_contains($normDish, 'banh') ? 'banh ngot' : '',
        ])));

        $excludedSet = [];
        foreach ($exclude as $rawExcluded) {
            $normEx = self::normalizeText($rawExcluded);
            if ($normEx !== '') {
                $excludedSet[$normEx] = true;
            }
        }

        // Thống kê lượt bán thực tế của từng topping theo danh mục & toàn quán
        $salesByCategory = $this->aggregateToppingSales($resolvedCategoryId);
        $salesGlobal = $this->aggregateToppingSales(null);

        // Thu thập tên topping mặc định từ suggestion_dishes khớp với món đang gõ
        $dishDefaultToppings = [];
        if ($normDish !== '') {
            $dishTokens = array_values(array_filter(explode(' ', $normDish)));
            foreach (SuggestionDish::get() as $tpl) {
                $tplNorm = $tpl->normalized_name ?: self::normalizeText($tpl->name);
                $matchedDishTpl = str_contains($tplNorm, $normDish)
                    || str_contains($normDish, $tplNorm)
                    || (count($dishTokens) >= 2 && $this->containsAllTokens($tplNorm, $dishTokens));

                if ($matchedDishTpl && is_array($tpl->default_toppings)) {
                    foreach ($tpl->default_toppings as $index => $top) {
                        $tName = trim((string) ($top['name'] ?? ''));
                        $tNorm = self::normalizeText($tName);
                        if ($tNorm !== '') {
                            $dishDefaultToppings[$tNorm] = [
                                'name' => $tName,
                                'suggested_price' => max(0, (int) ($top['extra_price'] ?? 0)),
                                'rank_bonus' => 20 - min(15, $index),
                            ];
                        }
                    }
                }
            }
        }

        // Gom nguồn từ bảng suggestion_toppings + các tùy chọn topping đã tạo trên sản phẩm thực tế
        $pool = [];
        foreach (SuggestionTopping::orderByDesc('popularity_score')->get() as $item) {
            $norm = $item->normalized_name ?: self::normalizeText($item->name);
            if ($norm === '') {
                continue;
            }
            $pool[$norm] = [
                'name' => $item->name,
                'normalized_name' => $norm,
                'suggested_price' => (int) $item->suggested_price,
                'category_tags' => array_map([self::class, 'normalizeText'], (array) ($item->category_tags ?? [])),
                'dish_keywords' => array_map([self::class, 'normalizeText'], (array) ($item->dish_keywords ?? [])),
                'popularity_score' => (int) $item->popularity_score,
                'source' => (string) $item->source,
            ];
        }

        $shopToppings = ProductOption::with('group.product.category')
            ->whereHas('group', function ($q) {
                $q->where('type', 'multiple')
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%topping%']);
            })
            ->get();

        foreach ($shopToppings as $opt) {
            $norm = self::normalizeText($opt->name);
            if ($norm === '') {
                continue;
            }
            $catTag = self::normalizeText($opt->group?->product?->category?->name ?? '');
            if (! isset($pool[$norm])) {
                $pool[$norm] = [
                    'name' => $opt->name,
                    'normalized_name' => $norm,
                    'suggested_price' => (int) $opt->extra_price,
                    'category_tags' => $catTag !== '' ? [$catTag] : [],
                    'dish_keywords' => [],
                    'popularity_score' => 65,
                    'source' => 'existing',
                ];
            } elseif ($catTag !== '' && ! in_array($catTag, $pool[$norm]['category_tags'], true)) {
                $pool[$norm]['category_tags'][] = $catTag;
            }
        }

        // Đảm bảo các topping nằm trong default_toppings của món gợi ý cũng xuất hiện trong pool
        foreach ($dishDefaultToppings as $norm => $meta) {
            if (! isset($pool[$norm])) {
                $pool[$norm] = [
                    'name' => $meta['name'],
                    'normalized_name' => $norm,
                    'suggested_price' => $meta['suggested_price'],
                    'category_tags' => $effectiveCategoryTags,
                    'dish_keywords' => [],
                    'popularity_score' => 80,
                    'source' => 'template',
                ];
            }
        }

        $results = [];
        $dishMatchCount = 0;

        foreach ($pool as $norm => $entry) {
            if (isset($excludedSet[$norm])) {
                continue;
            }

            if ($normSearch !== '' && ! str_contains($norm, $normSearch) && ! str_contains(mb_strtolower($entry['name'], 'UTF-8'), mb_strtolower($search, 'UTF-8'))) {
                continue;
            }

            $salesInCat = (int) ($salesByCategory[$norm] ?? 0);
            $salesAll = (int) ($salesGlobal[$norm] ?? 0);

            $isDishMatch = false;
            $dishKeywordScore = 0;
            if ($normDish !== '') {
                if (isset($dishDefaultToppings[$norm])) {
                    $isDishMatch = true;
                    $dishKeywordScore += (int) $dishDefaultToppings[$norm]['rank_bonus'];
                }
                foreach ($entry['dish_keywords'] as $kw) {
                    if ($kw !== '' && (str_contains($normDish, $kw) || str_contains($kw, $normDish))) {
                        $isDishMatch = true;
                        $dishKeywordScore += mb_strlen($kw, 'UTF-8');
                    }
                }
            }

            $matchesCategoryTag = false;
            foreach ($effectiveCategoryTags as $catTag) {
                if ($catTag !== '' && in_array($catTag, $entry['category_tags'], true)) {
                    $matchesCategoryTag = true;
                    break;
                }
            }

            if ($isDishMatch) {
                $priorityTier = 1;
                $priorityGroup = 'dish_match';
                $priorityLabel = 'Thường đi kèm món này';
                $dishMatchCount++;
            } elseif ($salesInCat > 0 || $matchesCategoryTag) {
                $priorityTier = 2;
                $priorityGroup = 'category_popular';
                $priorityLabel = 'Bán chạy trong danh mục';
            } else {
                $priorityTier = 3;
                $priorityGroup = 'other';
                $priorityLabel = 'Topping khác';
            }

            $results[] = [
                'name' => $entry['name'],
                'normalized_name' => $norm,
                'suggested_price' => (int) $entry['suggested_price'],
                'priority_tier' => $priorityTier,
                'priority_group' => $priorityGroup,
                'priority_label' => $priorityLabel,
                'sales_count' => $salesInCat > 0 ? $salesInCat : $salesAll,
                'popularity_score' => (int) $entry['popularity_score'],
                'source' => $entry['source'],
                '_score' => $dishKeywordScore * 10 + ($salesInCat * 50) + (int) $entry['popularity_score'],
            ];
        }

        usort($results, function (array $a, array $b) {
            if ($a['priority_tier'] !== $b['priority_tier']) {
                return $a['priority_tier'] <=> $b['priority_tier'];
            }
            if ($b['sales_count'] !== $a['sales_count']) {
                return $b['sales_count'] <=> $a['sales_count'];
            }
            if ($b['_score'] !== $a['_score']) {
                return $b['_score'] <=> $a['_score'];
            }

            return strcmp($a['name'], $b['name']);
        });

        $sliced = array_slice($results, 0, $limit);
        foreach ($sliced as &$item) {
            unset($item['_score']);
        }
        unset($item);

        $fallbackUsed = $normDish !== '' && $dishMatchCount === 0 && count($sliced) > 0;

        return [
            'data' => $sliced,
            'meta' => [
                'dish' => $dish,
                'category' => $resolvedCategoryName,
                'search' => $search,
                'dish_match_count' => $dishMatchCount,
                'fallback_used' => $fallbackUsed,
                'fallback_message' => $fallbackUsed
                    ? 'Chưa có dữ liệu gợi ý riêng cho món này, hệ thống đang hiển thị topping phổ biến theo danh mục.'
                    : null,
            ],
        ];
    }

    /**
     * Gợi ý Size theo danh mục và tên món:
     * - Kết hợp seed theo nhóm danh mục (đồ uống / bánh ngọt / món ăn) và size đã tạo ở các món cùng danh mục.
     * - Tính mức chênh giá trung bình theo lịch sử danh mục: size lớn hơn = size liền trước + mức chênh trung bình.
     *
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function suggestSizes(string $category = '', string $dish = '', string $search = ''): array
    {
        $ctx = $this->resolveCategoryContext($category, $dish);
        $normSearch = self::normalizeText($search);

        // 1. Tính mức chênh trung bình và thống kê size đã dùng ở các món cùng danh mục
        $historical = $this->analyzeCategorySizes($ctx['id']);
        $averageStep = $historical['average_step'];
        $existingSizes = $historical['sizes']; // map[normName => ['name', 'extra_price', 'count']]

        $groupLabel = match ($ctx['group']) {
            'bakery' => 'Bánh ngọt',
            'food' => 'Món ăn',
            default => $ctx['name'] !== '' ? $ctx['name'] : 'Đồ uống',
        };

        $seedSizes = SuggestionSize::where('category_group', $ctx['group'])
            ->orderBy('size_rank')
            ->orderByDesc('popularity')
            ->get();

        $pool = [];
        $prevExtraPrice = 0;

        foreach ($seedSizes as $idx => $tpl) {
            $norm = $tpl->normalized_name ?: self::normalizeText($tpl->name);

            if ($ctx['group'] === 'drink' && $averageStep > 0) {
                $computedPrice = $idx === 0 ? 0 : ($prevExtraPrice + $averageStep);
                $prevExtraPrice = $computedPrice;
                $reason = $tpl->reason.' (chênh TB +'.number_format($averageStep, 0, ',', '.').'đ)';
            } elseif (isset($existingSizes[$norm])) {
                $computedPrice = (int) $existingSizes[$norm]['extra_price'];
                $prevExtraPrice = $computedPrice;
                $reason = "Đã dùng ở {$existingSizes[$norm]['count']} món trong {$groupLabel}";
            } else {
                $computedPrice = (int) $tpl->default_extra_price;
                if ($averageStep > 0 && $idx > 0 && $ctx['group'] === 'food' && str_starts_with($norm, 'phan')) {
                    $computedPrice = $prevExtraPrice + $averageStep;
                }
                $prevExtraPrice = $computedPrice;
                $reason = $tpl->reason;
            }

            $popularity = (int) $tpl->popularity;
            if (isset($existingSizes[$norm])) {
                $popularity = max($popularity, min(100, 70 + $existingSizes[$norm]['count'] * 5));
            }

            $pool[$norm] = [
                'name' => $tpl->name,
                'extraPrice' => $computedPrice,
                'reason' => $reason,
                'popularity' => $popularity,
                'sizeRank' => (int) $tpl->size_rank,
                'source' => isset($existingSizes[$norm]) ? 'existing_and_template' : 'template',
            ];
        }

        // Bổ sung các size riêng do cửa hàng tự đặt trước đó trong cùng danh mục (dùng cho autocomplete)
        foreach ($existingSizes as $norm => $ex) {
            if (isset($pool[$norm])) {
                continue;
            }

            $pool[$norm] = [
                'name' => $ex['name'],
                'extraPrice' => (int) $ex['extra_price'],
                'reason' => "Đã dùng ở {$ex['count']} món trong {$groupLabel}",
                'popularity' => min(99, 60 + $ex['count'] * 5),
                'sizeRank' => 99,
                'source' => 'existing',
            ];
        }

        $items = array_values($pool);
        if ($normSearch !== '') {
            $items = array_values(array_filter($items, function (array $item) use ($normSearch, $search) {
                $norm = self::normalizeText($item['name']);

                return str_contains($norm, $normSearch)
                    || str_contains(mb_strtolower($item['name'], 'UTF-8'), mb_strtolower($search, 'UTF-8'));
            }));
        }

        return [
            'data' => $items,
            'meta' => [
                'category' => $ctx['name'],
                'categoryGroup' => $ctx['group'],
                'averageStep' => $averageStep,
                'hasHistoricalPricing' => $averageStep > 0,
            ],
        ];
    }

    /**
     * Gợi ý bật/tắt tùy chọn Đường & Đá cùng các mức mặc định có thể chỉnh sửa theo danh mục.
     *
     * @return array<string, mixed>
     */
    public function suggestOptions(string $category = '', string $dish = ''): array
    {
        $ctx = $this->resolveCategoryContext($category, $dish);
        $isDrink = $ctx['group'] === 'drink';

        $reason = match ($ctx['group']) {
            'bakery' => 'Bánh ngọt thường bán nguyên bản, tự động tắt tùy chọn Đường & Đá.',
            'food' => 'Món ăn thường không dùng mức Đường & Đá, tự động tắt.',
            default => 'Đồ uống thường cho phép khách chọn Mức đường & Mức đá.',
        };

        return [
            'sugarIce' => $isDrink,
            'reason' => $reason,
            'category' => $ctx['name'],
            'categoryGroup' => $ctx['group'],
            'levels' => [
                ['name' => '100% đường', 'shortLabel' => '100%', 'isDefault' => true],
                ['name' => '70% đường', 'shortLabel' => '70%', 'isDefault' => false],
                ['name' => '50% đường', 'shortLabel' => '50%', 'isDefault' => false],
                ['name' => '0% đường', 'shortLabel' => '0%', 'isDefault' => false],
            ],
            'iceLevels' => [
                ['name' => 'Có đá', 'shortLabel' => 'Có đá', 'isDefault' => true],
                ['name' => 'Ít đá', 'shortLabel' => 'Ít đá', 'isDefault' => false],
                ['name' => 'Không đá', 'shortLabel' => 'Không đá', 'isDefault' => false],
                ['name' => 'Đá riêng', 'shortLabel' => 'Đá riêng', 'isDefault' => false],
            ],
        ];
    }

    /**
     * Giải mã danh mục (ID hoặc tên) và phân nhóm ngành: drink | bakery | food.
     *
     * @return array{id: ?int, name: string, group: string}
     */
    protected function resolveCategoryContext(string $category = '', string $dish = ''): array
    {
        $catId = null;
        $catName = trim($category);

        if ($catName !== '' && ctype_digit($catName)) {
            $model = Category::find((int) $catName);
            if ($model) {
                $catId = (int) $model->id;
                $catName = $model->name;
            }
        } elseif ($catName !== '') {
            $normTarget = self::normalizeText($catName);
            $model = Category::get()->first(fn (Category $c) => self::normalizeText($c->name) === $normTarget);
            if ($model) {
                $catId = (int) $model->id;
                $catName = $model->name;
            }
        }

        $normCat = self::normalizeText($catName);
        $normDish = self::normalizeText($dish);
        $probe = $normCat !== '' ? $normCat : $normDish;

        $group = 'drink';
        if ($probe !== '') {
            $foodKeywords = ['mon an', 'do an', 'com ', ' com', 'pho ', ' pho', 'bun ', 'mi y', 'mi cay', 'xoi ', 'banh mi', 'an vat', 'ga ran', 'pizza', 'burger', 'salad'];
            $bakeryKeywords = ['banh ngot', 'banh kem', 'banh bong lan', 'tiramisu', 'croissant', 'mousse', 'su kem', 'pastry', 'cake', 'banh'];

            $matchedFood = false;
            foreach ($foodKeywords as $kw) {
                if (str_contains(" {$probe} ", trim($kw)) || str_contains($probe, trim($kw))) {
                    $matchedFood = true;
                    break;
                }
            }

            if ($matchedFood) {
                $group = 'food';
            } else {
                foreach ($bakeryKeywords as $kw) {
                    if (str_contains($probe, $kw)) {
                        $group = 'bakery';
                        break;
                    }
                }
            }
        }

        return [
            'id' => $catId,
            'name' => $catName,
            'group' => $group,
        ];
    }

    /**
     * Phân tích các size đang được cấu hình ở các món cùng danh mục để tính mức chênh giá trung bình.
     *
     * @return array{average_step: int, sizes: array<string, array{name: string, extra_price: int, count: int}>}
     */
    protected function analyzeCategorySizes(?int $categoryId): array
    {
        if ($categoryId === null) {
            return ['average_step' => 0, 'sizes' => []];
        }

        $products = Product::with(['optionGroups.options'])
            ->where('category_id', $categoryId)
            ->get();

        $steps = [];
        $sizeStats = [];

        foreach ($products as $product) {
            foreach ($product->optionGroups as $group) {
                if (! str_contains(self::normalizeText($group->name), 'size')) {
                    continue;
                }

                $sortedOptions = $group->options->sortBy('extra_price')->values();
                for ($i = 1; $i < $sortedOptions->count(); $i++) {
                    $delta = (int) $sortedOptions[$i]->extra_price - (int) $sortedOptions[$i - 1]->extra_price;
                    if ($delta > 0) {
                        $steps[] = $delta;
                    }
                }

                foreach ($sortedOptions as $opt) {
                    $norm = self::normalizeText($opt->name);
                    if ($norm === '') {
                        continue;
                    }
                    if (! isset($sizeStats[$norm])) {
                        $sizeStats[$norm] = [
                            'name' => $opt->name,
                            'sum_price' => 0,
                            'count' => 0,
                        ];
                    }
                    $sizeStats[$norm]['sum_price'] += (int) $opt->extra_price;
                    $sizeStats[$norm]['count']++;
                }
            }
        }

        $averageStep = 0;
        if (! empty($steps)) {
            $rawAvg = array_sum($steps) / count($steps);
            $averageStep = (int) (round($rawAvg / 1000) * 1000);
        }

        $resolvedSizes = [];
        foreach ($sizeStats as $norm => $stat) {
            $resolvedSizes[$norm] = [
                'name' => $stat['name'],
                'extra_price' => (int) (round(($stat['sum_price'] / $stat['count']) / 1000) * 1000),
                'count' => $stat['count'],
            ];
        }

        return [
            'average_step' => $averageStep,
            'sizes' => $resolvedSizes,
        ];
    }

    /**
     * @param  array<int, string>  $tokens
     */
    protected function computeDishMatchScore(string $normName, string $normQuery, array $tokens): int
    {
        if ($normQuery === '') {
            return 1;
        }

        if ($normName === $normQuery) {
            return 50;
        }
        if (str_starts_with($normName, $normQuery)) {
            return 35;
        }
        if (str_contains($normName, $normQuery)) {
            return 25;
        }
        if (! empty($tokens) && $this->containsAllTokens($normName, $tokens)) {
            return 15;
        }

        return 0;
    }

    /**
     * @param  array<int, string>  $tokens
     */
    protected function containsAllTokens(string $haystack, array $tokens): bool
    {
        foreach ($tokens as $token) {
            if ($token !== '' && ! str_contains($haystack, $token)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Ánh xạ tên danh mục gợi ý sang danh mục thực tế trong DB (hỗ trợ fallback thông minh nếu quán chưa tách danh mục).
     *
     * @param  array<string, Category>  $categoryLookup
     * @return array{0: ?Category, 1: bool}
     */
    protected function resolveCategoryForSuggestion(string $suggestedCatName, array $categoryLookup): array
    {
        $normTarget = self::normalizeText($suggestedCatName);
        if (isset($categoryLookup[$normTarget])) {
            return [$categoryLookup[$normTarget], false];
        }

        $aliasMap = [
            'tra sua' => ['tra sua', 'tra trai cay', 'tra'],
            'ca phe' => ['ca phe', 'coffee'],
            'tra trai cay' => ['tra trai cay', 'tra'],
            'sinh to' => ['sinh to', 'da xay'],
            'banh ngot' => ['banh ngot', 'banh'],
        ];

        $aliases = $aliasMap[$normTarget] ?? [$normTarget];
        foreach ($aliases as $alias) {
            foreach ($categoryLookup as $normCat => $catModel) {
                if ($normCat === $alias || str_contains($normCat, $alias) || str_contains($alias, $normCat)) {
                    return [$catModel, true];
                }
            }
        }

        return [reset($categoryLookup) ?: null, true];
    }

    /**
     * Trích xuất Size và Topping hiện có từ một sản phẩm đã lưu để dùng lại khi admin chọn gợi ý "Đã tạo trước đó".
     *
     * @return array{sizes: array<int, array<string, mixed>>, toppings: array<int, array<string, mixed>>}
     */
    protected function extractOptionsFromProduct(Product $product): array
    {
        $sizes = [];
        $toppings = [];

        foreach ($product->optionGroups as $group) {
            $normGroup = self::normalizeText($group->name);
            if (str_contains($normGroup, 'size')) {
                foreach ($group->options as $opt) {
                    $sizes[] = [
                        'name' => $opt->name,
                        'extra_price' => (int) $opt->extra_price,
                        'is_default' => (bool) $opt->is_default,
                    ];
                }
            } elseif (str_contains($normGroup, 'topping') || $group->type === 'multiple') {
                foreach ($group->options as $opt) {
                    $toppings[] = [
                        'name' => $opt->name,
                        'extra_price' => (int) $opt->extra_price,
                        'is_default' => (bool) $opt->is_default,
                    ];
                }
            }
        }

        return [
            'sizes' => $sizes,
            'toppings' => $toppings,
        ];
    }

    /**
     * Đếm lượt bán thực tế của từng topping từ order_item_options (loại trừ đơn đã hủy).
     *
     * @return array<string, int>
     */
    protected function aggregateToppingSales(?int $categoryId): array
    {
        $query = DB::table('order_item_options as oio')
            ->join('order_items as oi', 'oi.id', '=', 'oio.order_item_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->where('o.status', '!=', 'cancelled')
            ->where(function ($q) {
                $q->whereRaw('LOWER(COALESCE(oio.group_name, "")) LIKE ?', ['%topping%'])
                    ->orWhere(function ($q2) {
                        $q2->whereRaw('LOWER(COALESCE(oio.group_name, "")) NOT LIKE ?', ['%size%'])
                            ->whereRaw('LOWER(COALESCE(oio.group_name, "")) NOT LIKE ?', ['%đường%'])
                            ->whereRaw('LOWER(COALESCE(oio.group_name, "")) NOT LIKE ?', ['%duong%'])
                            ->whereRaw('LOWER(COALESCE(oio.group_name, "")) NOT LIKE ?', ['%đá%'])
                            ->whereRaw('LOWER(COALESCE(oio.group_name, "")) NOT LIKE ?', ['%da%']);
                    });
            });

        if ($categoryId !== null) {
            $query->where('p.category_id', $categoryId);
        }

        $rows = $query
            ->select('oio.option_name', DB::raw('SUM(oi.quantity) as total_qty'))
            ->groupBy('oio.option_name')
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $norm = self::normalizeText($row->option_name);
            if ($norm !== '') {
                $counts[$norm] = ($counts[$norm] ?? 0) + (int) $row->total_qty;
            }
        }

        return $counts;
    }
}

