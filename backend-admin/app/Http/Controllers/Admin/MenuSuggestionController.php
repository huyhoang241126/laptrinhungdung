<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MenuSuggestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuSuggestionController extends Controller
{
    public function __construct(
        protected MenuSuggestionService $suggestionService
    ) {}

    /**
     * GET /suggestions/dishes?q=...
     * Gợi ý tên món theo từ khóa (menu mẫu, món đã tạo trước đó, món phổ biến theo ngành).
     */
    public function dishes(Request $request): JsonResponse
    {
        $query = (string) $request->query('q', '');
        $limit = (int) $request->query('limit', 10);

        return response()->json(
            $this->suggestionService->suggestDishes($query, $limit)
        );
    }

    /**
     * GET /suggestions/toppings?dish=...&category=...&q=...&exclude=...
     * Gợi ý topping theo tên món & danh mục (ưu tiên kèm món -> bán chạy trong danh mục -> khác).
     */
    public function toppings(Request $request): JsonResponse
    {
        $dish = (string) $request->query('dish', '');
        $category = (string) $request->query('category', '');
        $search = (string) $request->query('q', '');
        $limit = (int) $request->query('limit', 30);

        $excludeRaw = $request->query('exclude', []);
        if (is_string($excludeRaw)) {
            $exclude = array_values(array_filter(array_map('trim', explode(',', $excludeRaw))));
        } elseif (is_array($excludeRaw)) {
            $exclude = array_values(array_filter(array_map('strval', $excludeRaw)));
        } else {
            $exclude = [];
        }

        return response()->json(
            $this->suggestionService->suggestToppings($dish, $category, $search, $exclude, $limit)
        );
    }

    /**
     * GET /suggestions/sizes?category=&dish=&q=
     * Gợi ý Size và giá cộng thêm đề xuất theo danh mục & tên món.
     */
    public function sizes(Request $request): JsonResponse
    {
        $category = (string) $request->query('category', '');
        $dish = (string) $request->query('dish', '');
        $search = (string) $request->query('q', '');

        return response()->json(
            $this->suggestionService->suggestSizes($category, $dish, $search)
        );
    }

    /**
     * GET /suggestions/options?category=&dish=
     * Gợi ý có nên bật Đường & Đá cùng danh sách mức mặc định theo danh mục.
     */
    public function options(Request $request): JsonResponse
    {
        $category = (string) $request->query('category', '');
        $dish = (string) $request->query('dish', '');

        return response()->json(
            $this->suggestionService->suggestOptions($category, $dish)
        );
    }
}

