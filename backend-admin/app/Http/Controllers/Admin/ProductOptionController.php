<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOptionGroupRequest;
use App\Http\Requests\Admin\StoreOptionRequest;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ProductOptionController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}

    public function storeGroup(StoreOptionGroupRequest $request, int $productId): RedirectResponse
    {
        $product = Product::findOrFail($productId);
        $data = $request->validated();

        $type = (string) $data['type'];
        $isRequired = $request->boolean('is_required');
        $minSelect = $isRequired ? max(1, (int) $data['min_select']) : (int) $data['min_select'];
        $maxSelect = $type === 'single' ? 1 : max($minSelect, (int) $data['max_select']);

        ProductOptionGroup::create([
            'product_id' => $product->id,
            'name' => trim((string) $data['name']),
            'type' => $type,
            'is_required' => $isRequired,
            'min_select' => $minSelect,
            'max_select' => $maxSelect,
            'sort_order' => (int) ($data['sort_order'] ?? ($product->optionGroups()->count() + 1)),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('success', "Đã thêm nhóm tùy chọn \"{$data['name']}\".");
    }

    public function updateGroup(StoreOptionGroupRequest $request, int $productId, int $groupId): RedirectResponse
    {
        $product = Product::findOrFail($productId);
        $group = ProductOptionGroup::where('product_id', $product->id)->findOrFail($groupId);
        $data = $request->validated();

        $type = (string) $data['type'];
        $isRequired = $request->boolean('is_required');
        $minSelect = $isRequired ? max(1, (int) $data['min_select']) : (int) $data['min_select'];
        $maxSelect = $type === 'single' ? 1 : max($minSelect, (int) $data['max_select']);

        $group->update([
            'name' => trim((string) $data['name']),
            'type' => $type,
            'is_required' => $isRequired,
            'min_select' => $minSelect,
            'max_select' => $maxSelect,
            'sort_order' => (int) ($data['sort_order'] ?? $group->sort_order),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $group->is_active,
        ]);

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('success', "Đã cập nhật nhóm tùy chọn \"{$group->name}\".");
    }

    public function toggleGroup(int $productId, int $groupId): RedirectResponse
    {
        $product = Product::findOrFail($productId);
        $group = ProductOptionGroup::where('product_id', $product->id)->findOrFail($groupId);

        $group->update(['is_active' => ! $group->is_active]);
        $state = $group->is_active ? 'Đang bật' : 'Tạm tắt';

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('success', "Nhóm tùy chọn \"{$group->name}\" đã chuyển sang: {$state}.");
    }

    public function destroyGroup(int $productId, int $groupId): RedirectResponse
    {
        $product = Product::findOrFail($productId);
        $group = ProductOptionGroup::where('product_id', $product->id)->findOrFail($groupId);

        $name = $group->name;
        $group->delete();

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('success', "Đã xóa nhóm tùy chọn \"{$name}\".");
    }

    public function storeOption(StoreOptionRequest $request, int $productId, int $groupId): RedirectResponse
    {
        $product = Product::findOrFail($productId);
        $group = ProductOptionGroup::where('product_id', $product->id)->findOrFail($groupId);
        $data = $request->validated();

        DB::transaction(function () use ($request, $group, $data) {
            $isDefault = $request->boolean('is_default');
            if ($isDefault && $group->type === 'single') {
                ProductOption::where('group_id', $group->id)->update(['is_default' => false]);
            }

            ProductOption::create([
                'group_id' => $group->id,
                'name' => trim((string) $data['name']),
                'extra_price' => max(0, (int) $data['extra_price']),
                'is_default' => $isDefault,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
                'sort_order' => (int) ($data['sort_order'] ?? ($group->options()->count() + 1)),
            ]);
        });

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('success', "Đã thêm tùy chọn \"{$data['name']}\" vào nhóm \"{$group->name}\".");
    }

    public function updateOption(StoreOptionRequest $request, int $productId, int $optionId): RedirectResponse
    {
        $product = Product::findOrFail($productId);
        $option = ProductOption::with('group')->findOrFail($optionId);

        if ((int) ($option->group?->product_id) !== (int) $product->id) {
            abort(404);
        }

        $data = $request->validated();
        $oldExtraPrice = (int) $option->extra_price;
        $oldOptionName = (string) $option->name;

        DB::transaction(function () use ($request, $product, $option, $data, $oldExtraPrice, $oldOptionName) {
            $isDefault = $request->boolean('is_default');
            if ($isDefault && $option->group?->type === 'single') {
                ProductOption::where('group_id', $option->group_id)
                    ->where('id', '!=', $option->id)
                    ->update(['is_default' => false]);
            }

            $option->update([
                'name' => trim((string) $data['name']),
                'extra_price' => max(0, (int) $data['extra_price']),
                'is_default' => $isDefault,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $option->is_active,
                'sort_order' => (int) ($data['sort_order'] ?? $option->sort_order),
            ]);

            $newExtraPrice = (int) $option->extra_price;
            if ($oldExtraPrice !== $newExtraPrice) {
                $this->auditLogService->record(
                    actor: $request->user(),
                    action: 'option.price_updated',
                    targetType: 'product_option',
                    targetId: (int) $option->id,
                    oldValues: [
                        'product' => $product->name,
                        'group' => $option->group?->name,
                        'name' => $oldOptionName,
                        'extra_price' => $oldExtraPrice,
                    ],
                    newValues: [
                        'product' => $product->name,
                        'group' => $option->group?->name,
                        'name' => $option->name,
                        'extra_price' => $newExtraPrice,
                    ],
                    note: "Đổi phụ phí tùy chọn {$option->name} ({$product->name})",
                    ipAddress: $request->ip(),
                );
            }
        });

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('success', "Đã cập nhật tùy chọn \"{$option->name}\".");
    }

    public function toggleOption(int $productId, int $optionId): RedirectResponse
    {
        $product = Product::findOrFail($productId);
        $option = ProductOption::with('group')->findOrFail($optionId);

        if ((int) ($option->group?->product_id) !== (int) $product->id) {
            abort(404);
        }

        $option->update(['is_active' => ! $option->is_active]);
        $state = $option->is_active ? 'Đang bật' : 'Tạm tắt';

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('success', "Tùy chọn \"{$option->name}\" đã chuyển sang: {$state}.");
    }

    public function destroyOption(int $productId, int $optionId): RedirectResponse
    {
        $product = Product::findOrFail($productId);
        $option = ProductOption::with('group')->findOrFail($optionId);

        if ((int) ($option->group?->product_id) !== (int) $product->id) {
            abort(404);
        }

        $name = $option->name;
        $option->delete();

        return redirect()
            ->route('admin.products.edit', $product->id)
            ->with('success', "Đã xóa tùy chọn \"{$name}\".");
    }
}

