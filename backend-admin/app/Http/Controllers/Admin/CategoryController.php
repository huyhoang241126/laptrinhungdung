<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('products')->orderBy('id')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->whereNull('deleted_at')],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.unique' => 'Tên danh mục này đã tồn tại.',
        ]);

        Category::create($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Đã thêm danh mục mới thành công.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->whereNull('deleted_at')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.unique' => 'Tên danh mục này đã tồn tại.',
        ]);

        $category->update($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', "Đã cập nhật danh mục \"{$category->name}\".");
    }

    /**
     * DELETE /project/categories/{id} — Xóa mềm (chuyển vào Thùng rác).
     * Đồ uống thuộc danh mục vẫn được giữ, nhưng tự động ẩn khỏi thực đơn khách hàng
     * vì API thực đơn chỉ lấy món thuộc danh mục đang hoạt động.
     */
    public function destroy(int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);
        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', "Đã chuyển danh mục \"{$name}\" vào thùng rác. Các món thuộc danh mục này tạm ẩn khỏi thực đơn khách hàng.");
    }

    /**
     * GET /project/categories/trash
     */
    public function trash(): View
    {
        $categories = Category::onlyTrashed()
            ->withCount(['products' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('deleted_at')
            ->get();

        return view('admin.categories.trash', compact('categories'));
    }

    /**
     * POST /project/categories/{id}/restore
     */
    public function restore(int $id): RedirectResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);

        if (Category::where('name', $category->name)->exists()) {
            return back()->with('error', "Không thể khôi phục danh mục \"{$category->name}\" vì tên này đang trùng với một danh mục đang hoạt động. Hãy đổi tên danh mục đang hoạt động trước.");
        }

        $category->restore();

        return redirect()->route('admin.categories.trash')
            ->with('success', "Đã khôi phục danh mục \"{$category->name}\".");
    }

    /**
     * DELETE /project/categories/{id}/force — Xóa vĩnh viễn (chỉ khi không còn món nào tham chiếu).
     */
    public function forceDestroy(int $id): RedirectResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);

        $productCount = Product::withTrashed()->where('category_id', $category->id)->count();
        if ($productCount > 0) {
            return back()->with('error', "Không thể xóa vĩnh viễn danh mục \"{$category->name}\" vì vẫn còn {$productCount} đồ uống (kể cả trong thùng rác) thuộc danh mục này.");
        }

        $name = $category->name;
        $category->forceDelete();

        return redirect()->route('admin.categories.trash')
            ->with('success', "Đã xóa vĩnh viễn danh mục \"{$name}\".");
    }
}
