<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MenuController extends Controller
{
    /**
     * GET /api/categories
     */
    public function categories(): AnonymousResourceCollection
    {
        $categories = Category::withCount('products')
            ->orderBy('id')
            ->get();

        return CategoryResource::collection($categories);
    }

    /**
     * GET /api/products
     */
    public function products(Request $request): AnonymousResourceCollection
    {
        $query = Product::with('category')
            ->whereIn('category_id', Category::select('id'))
            ->orderBy('category_id')
            ->orderBy('name');

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('search')) {
            $keyword = trim((string) $request->input('search'));
            $query->where('name', 'like', "%{$keyword}%");
        }

        return ProductResource::collection($query->get());
    }
}

