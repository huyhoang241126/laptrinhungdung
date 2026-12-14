<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Voucher;
use App\Services\AuditLogService;
use App\Services\MenuSuggestionService;
use App\Services\ProductManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        protected ProductManagementService $productManagementService,
        protected AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $query = Product::with('category')->withCount('optionGroups')->orderBy('category_id')->orderBy('name');

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where('name', 'like', "%{$search}%");
        }

        $products = $query->paginate(15)->withQueryString();
        $categories = Category::orderBy('id')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('id')->get();
        $product = new Product(['status' => 'available']);

        return view('admin.products.form', compact('product', 'categories'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $this->validateProduct($request);
        $draftToppings = $this->parseAndValidateDraftOptions($request, 'draft_toppings', 'topping');
        $draftSizes = $this->parseAndValidateDraftOptions($request, 'draft_sizes', 'size', 6);
        $draftSugarLevels = $this->parseAndValidateDraftOptions($request, 'draft_sugar_levels', 'mức đường', 10);
        $draftIceLevels = $this->parseAndValidateDraftOptions($request, 'draft_ice_levels', 'mức đá', 10);
        $includeSugarIce = $request->boolean('include_sugar_ice', false);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $this->storeSafeImage($request->file('image'));
        }

        $product = $this->productManagementService->createProductWithDraftOptions(
            $validated,
            $draftToppings,
            $draftSizes,
            $includeSugarIce,
            $imagePath,
            $draftSugarLevels,
            $draftIceLevels
        );

        $toppingsCount = count($draftToppings);
        $sizesCount = count($draftSizes);
        $msg = "Đã thêm món \"{$product->name}\" thành công";
        if ($toppingsCount > 0 || $sizesCount > 0) {
            $msg .= " (kèm {$sizesCount} size và {$toppingsCount} topping).";
        } else {
            $msg .= '.';
        }

        if ($request->expectsJson()) {
            session()->flash('success', $msg);

            return response()->json([
                'message' => $msg,
                'product_id' => $product->id,
                'toppings_count' => $toppingsCount,
                'sizes_count' => $sizesCount,
                'redirect_url' => route('admin.products.index'),
            ], 201);
        }

        return redirect()->route('admin.products.index')->with('success', $msg);
    }

    public function edit(int $id): View
    {
        $product = Product::with(['optionGroups.options'])->findOrFail($id);
        $categories = Category::orderBy('id')->get();

        return view('admin.products.form', compact('product', 'categories'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);
        $validated = $this->validateProduct($request, $product->id);

        $imagePath = $product->image_path;
        if ($request->hasFile('image')) {
            $newPath = $this->storeSafeImage($request->file('image'));
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $newPath;
        }

        $oldPrice = (int) $product->price;
        $oldName = (string) $product->name;

        DB::transaction(function () use ($request, $product, $validated, $imagePath, $oldPrice, $oldName) {
            $product->update([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'description' => isset($validated['description']) && trim((string) $validated['description']) !== ''
                    ? trim((string) $validated['description'])
                    : null,
                'price' => $validated['price'],
                'status' => $validated['status'],
                'image_path' => $imagePath,
            ]);

            $newPrice = (int) $product->price;
            if ($oldPrice !== $newPrice) {
                $this->auditLogService->record(
                    actor: $request->user(),
                    action: 'product.price_updated',
                    targetType: 'product',
                    targetId: (int) $product->id,
                    oldValues: ['name' => $oldName, 'price' => $oldPrice],
                    newValues: ['name' => $product->name, 'price' => $newPrice],
                    note: "Đổi giá món {$product->name}",
                    ipAddress: $request->ip(),
                );
            }
        });

        return redirect()->route('admin.products.index')
            ->with('success', "Đã cập nhật món \"{$product->name}\".");
    }

    /**
     * Gạt nhanh trạng thái Còn hàng / Hết hàng 1 chạm.
     */
    public function toggleStatus(int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);
        $nextStatus = $product->status === 'available' ? 'out_of_stock' : 'available';
        $product->update(['status' => $nextStatus]);

        $label = $nextStatus === 'available' ? 'Đang bán (Còn hàng)' : 'Hết hàng';

        return back()->with('success', "Món \"{$product->name}\" đã chuyển sang: {$label}.");
    }

    /**
     * DELETE /project/products/{id} — Xóa mềm (chuyển vào Thùng rác).
     * Giữ nguyên ảnh trên ổ đĩa để hóa đơn cũ và thao tác khôi phục vẫn hiển thị đầy đủ.
     */
    public function destroy(int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);
        $name = $product->name;
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', "Đã chuyển món \"{$name}\" vào thùng rác. Món sẽ ẩn khỏi thực đơn khách hàng, lịch sử hóa đơn vẫn giữ nguyên.");
    }

    /**
     * GET /project/products/trash
     */
    public function trash(): View
    {
        $products = Product::onlyTrashed()
            ->with('category')
            ->withCount('orderItems')
            ->orderByDesc('deleted_at')
            ->paginate(15);

        return view('admin.products.trash', compact('products'));
    }

    /**
     * POST /project/products/{id}/restore
     */
    public function restore(int $id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);

        if (Product::where('name', $product->name)->exists()) {
            return back()->with('error', "Không thể khôi phục món \"{$product->name}\" vì tên này đang trùng với một món đang bán. Hãy đổi tên món đang bán trước.");
        }

        $product->restore();

        $message = "Đã khôi phục món \"{$product->name}\".";
        if ($product->category === null || $product->category->trashed()) {
            $message .= ' Lưu ý: danh mục của món đang nằm trong thùng rác, món sẽ chưa hiện trên thực đơn khách hàng cho tới khi khôi phục danh mục.';
        }

        return redirect()->route('admin.products.trash')->with('success', $message);
    }

    /**
     * DELETE /project/products/{id}/force — Xóa vĩnh viễn (chỉ khi không còn tham chiếu).
     */
    public function forceDestroy(int $id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);

        $orderItemCount = $product->orderItems()->count();
        if ($orderItemCount > 0) {
            return back()->with('error', "Không thể xóa vĩnh viễn món \"{$product->name}\" vì đã xuất hiện trong {$orderItemCount} dòng hóa đơn. Món sẽ được giữ trong thùng rác để bảo toàn lịch sử.");
        }

        if (Voucher::withTrashed()->where('free_product_id', $product->id)->exists()) {
            return back()->with('error', "Không thể xóa vĩnh viễn món \"{$product->name}\" vì đang được dùng làm món tặng trong voucher (kể cả voucher trong thùng rác).");
        }

        if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }

        $name = $product->name;
        $product->forceDelete();

        return redirect()->route('admin.products.trash')
            ->with('success', "Đã xóa vĩnh viễn món \"{$name}\".");
    }

    protected function validateProduct(Request $request, ?int $ignoreId = null): array
    {
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $clientExt = strtolower((string) $file->getClientOriginalExtension());
            $clientMime = strtolower((string) $file->getClientMimeType());

            if ($clientExt === 'svg' || str_contains($clientMime, 'svg')) {
                throw ValidationException::withMessages([
                    'image' => ['Hệ thống nghiêm cấm tải lên tệp .svg để đảm bảo an toàn bảo mật. Chỉ chấp nhận JPEG, PNG, WEBP.'],
                ]);
            }
        }

        return $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:150', Rule::unique('products', 'name')->whereNull('deleted_at')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:available,out_of_stock'],
            'image' => [
                'nullable',
                'file',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:2048',
            ],
        ], [
            'category_id.required' => 'Vui lòng chọn danh mục đồ uống.',
            'category_id.exists' => 'Danh mục không tồn tại.',
            'name.required' => 'Vui lòng nhập tên đồ uống.',
            'name.unique' => 'Tên đồ uống này đã tồn tại trong thực đơn đang bán.',
            'description.max' => 'Mô tả ngắn tối đa 500 ký tự.',
            'price.required' => 'Vui lòng nhập giá bán.',
            'price.integer' => 'Giá bán phải là số nguyên hợp lệ.',
            'price.min' => 'Giá bán không được nhỏ hơn 0đ.',
            'image.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'image.mimes' => 'Chỉ chấp nhận định dạng ảnh JPEG, JPG, PNG hoặc WEBP (không cho phép SVG).',
            'image.mimetypes' => 'Định dạng MIME của ảnh không hợp lệ (chỉ nhận JPEG, PNG, WEBP).',
            'image.max' => 'Kích thước ảnh tối đa là 2MB.',
        ]);
    }

    /**
     * Giải mã & kiểm tra hợp lệ danh sách topping/size nháp gửi kèm trong request tạo món.
     *
     * @return array<int, array{name: string, extra_price: int, is_default: bool, sort_order: int}>
     */
    protected function parseAndValidateDraftOptions(Request $request, string $field, string $label, ?int $maxItems = null): array
    {
        $raw = $request->input($field);
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (! is_array($decoded)) {
                throw ValidationException::withMessages([
                    $field => ["Dữ liệu danh sách {$label} không hợp lệ."],
                ]);
            }
            $items = $decoded;
        } elseif (is_array($raw)) {
            $items = $raw;
        } else {
            throw ValidationException::withMessages([
                $field => ["Định dạng danh sách {$label} không hợp lệ."],
            ]);
        }

        if ($maxItems !== null && count($items) > $maxItems) {
            throw ValidationException::withMessages([
                $field => ["Mỗi món chỉ được cấu hình tối đa {$maxItems} {$label}."],
            ]);
        }

        $validated = [];
        $seen = [];

        foreach (array_values($items) as $index => $item) {
            if (! is_array($item)) {
                throw ValidationException::withMessages([
                    $field => ["Mục {$label} thứ ".($index + 1).' không đúng định dạng.'],
                ]);
            }

            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                throw ValidationException::withMessages([
                    $field => ["Tên {$label} thứ ".($index + 1).' không được để trống.'],
                ]);
            }
            if (mb_strlen($name, 'UTF-8') > 100) {
                throw ValidationException::withMessages([
                    $field => ["Tên {$label} \"{$name}\" không được vượt quá 100 ký tự."],
                ]);
            }

            $normName = MenuSuggestionService::normalizeText($name);
            if (isset($seen[$normName])) {
                throw ValidationException::withMessages([
                    $field => ["Không được trùng tên {$label} \"{$name}\" trong cùng một món."],
                ]);
            }
            $seen[$normName] = true;

            $rawPrice = $item['extra_price'] ?? 0;
            if (! is_numeric($rawPrice) || (int) $rawPrice < 0 || (int) $rawPrice > 500000) {
                throw ValidationException::withMessages([
                    $field => ["Giá cộng thêm của {$label} \"{$name}\" phải từ 0đ đến 500.000đ."],
                ]);
            }

            $validated[] = [
                'name' => $name,
                'extra_price' => (int) $rawPrice,
                'is_default' => filter_var($item['is_default'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'sort_order' => $index + 1,
            ];
        }

        return $validated;
    }

    protected function storeSafeImage(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        $imageInfo = $realPath ? @getimagesize($realPath) : false;

        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if ($imageInfo === false || ! isset($imageInfo['mime']) || ! in_array($imageInfo['mime'], $allowedMimeTypes, true)) {
            throw ValidationException::withMessages([
                'image' => ['Tệp tải lên không phải là ảnh bitmap hợp lệ (JPEG/PNG/WEBP).'],
            ]);
        }

        return $file->store('products', 'public');
    }
}
