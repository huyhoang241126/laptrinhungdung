<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PointTransaction;
use App\Models\Product;
use App\Models\Voucher;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        $vouchers = Voucher::with('freeProduct')
            ->withCount('customerVouchers')
            ->orderByDesc('id')
            ->get();

        return view('admin.vouchers.index', compact('vouchers'));
    }

    public function create(): View
    {
        $voucher = new Voucher([
            'type' => 'fixed',
            'discount_value' => 15000,
            'points_required' => 15,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);
        $products = Product::orderBy('name')->get();

        return view('admin.vouchers.form', compact('voucher', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->validateAndNormalize($request);
        $voucher = Voucher::create($payload);

        return redirect()->route('admin.vouchers.index')
            ->with('success', "Đã tạo gói ưu đãi \"{$voucher->code}\" thành công.");
    }

    public function edit(int $id): View
    {
        $voucher = Voucher::findOrFail($id);
        $products = Product::orderBy('name')->get();

        return view('admin.vouchers.form', compact('voucher', 'products'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $voucher = Voucher::findOrFail($id);
        $payload = $this->validateAndNormalize($request, $voucher->id);

        $oldSnapshot = [
            'code' => $voucher->code,
            'name' => $voucher->name,
            'type' => $voucher->type,
            'discount_value' => (int) $voucher->discount_value,
            'max_discount' => $voucher->max_discount !== null ? (int) $voucher->max_discount : null,
            'free_product_id' => $voucher->free_product_id,
            'points_required' => (int) $voucher->points_required,
            'min_order_amount' => (int) $voucher->min_order_amount,
            'is_active' => (bool) $voucher->is_active,
        ];

        DB::transaction(function () use ($request, $voucher, $payload, $oldSnapshot) {
            $voucher->update($payload);

            $newSnapshot = [
                'code' => $voucher->code,
                'name' => $voucher->name,
                'type' => $voucher->type,
                'discount_value' => (int) $voucher->discount_value,
                'max_discount' => $voucher->max_discount !== null ? (int) $voucher->max_discount : null,
                'free_product_id' => $voucher->free_product_id,
                'points_required' => (int) $voucher->points_required,
                'min_order_amount' => (int) $voucher->min_order_amount,
                'is_active' => (bool) $voucher->is_active,
            ];

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'voucher.updated',
                targetType: 'voucher',
                targetId: (int) $voucher->id,
                oldValues: $oldSnapshot,
                newValues: $newSnapshot,
                note: "Cập nhật voucher {$voucher->code}",
                ipAddress: $request->ip(),
            );
        });

        return redirect()->route('admin.vouchers.index')
            ->with('success', "Đã cập nhật ưu đãi \"{$voucher->code}\".");
    }

    public function toggle(Request $request, int $id): RedirectResponse
    {
        $voucher = Voucher::findOrFail($id);
        $oldActive = (bool) $voucher->is_active;

        DB::transaction(function () use ($request, $voucher, $oldActive) {
            $voucher->update(['is_active' => ! $oldActive]);

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'voucher.updated',
                targetType: 'voucher',
                targetId: (int) $voucher->id,
                oldValues: ['code' => $voucher->code, 'is_active' => $oldActive],
                newValues: ['code' => $voucher->code, 'is_active' => (bool) $voucher->is_active],
                note: ($voucher->is_active ? 'Mở' : 'Tạm ngưng')." voucher {$voucher->code}",
                ipAddress: $request->ip(),
            );
        });

        $stateLabel = $voucher->is_active ? 'Đang mở đổi thưởng' : 'Đã tạm ngưng';

        return back()->with('success', "Voucher \"{$voucher->code}\": {$stateLabel}.");
    }

    /**
     * DELETE /project/vouchers/{id} — Xóa mềm (chuyển vào Thùng rác).
     * Chặn khi đang có khách giữ mã chưa sử dụng trong ví (khách đã bỏ điểm ra đổi),
     * để không làm mất quyền lợi của khách. Voucher chỉ có lịch sử đã dùng thì vẫn được xóa mềm.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $voucher = Voucher::findOrFail($id);

        $unusedCount = $voucher->customerVouchers()->where('status', 'unused')->count();
        if ($unusedCount > 0) {
            return back()->with(
                'error',
                "Không thể chuyển voucher \"{$voucher->code}\" vào thùng rác vì đang có {$unusedCount} mã khách đã đổi nhưng chưa sử dụng trong ví. Hãy Tạm ngưng để dừng đổi mới, chờ khách dùng hết hoặc hết hạn rồi mới xóa."
            );
        }

        $code = $voucher->code;
        DB::transaction(function () use ($request, $voucher, $code) {
            $snapshot = [
                'code' => $code,
                'name' => $voucher->name,
                'type' => $voucher->type,
                'points_required' => (int) $voucher->points_required,
            ];
            $voucherId = (int) $voucher->id;
            $voucher->delete();

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'voucher.deleted',
                targetType: 'voucher',
                targetId: $voucherId,
                oldValues: $snapshot,
                newValues: ['deleted' => true, 'permanent' => false],
                note: "Xóa mềm voucher {$code}",
                ipAddress: $request->ip(),
            );
        });

        return redirect()->route('admin.vouchers.index')
            ->with('success', "Đã chuyển voucher \"{$code}\" vào thùng rác.");
    }

    /**
     * GET /project/vouchers/trash
     */
    public function trash(): View
    {
        $vouchers = Voucher::onlyTrashed()
            ->with('freeProduct')
            ->withCount('customerVouchers')
            ->orderByDesc('deleted_at')
            ->get();

        return view('admin.vouchers.trash', compact('vouchers'));
    }

    /**
     * POST /project/vouchers/{id}/restore
     */
    public function restore(int $id): RedirectResponse
    {
        $voucher = Voucher::onlyTrashed()->findOrFail($id);

        if (Voucher::where('code', $voucher->code)->exists()) {
            return back()->with('error', "Không thể khôi phục voucher \"{$voucher->code}\" vì mã này đang được dùng bởi một voucher đang hoạt động khác. Hãy đổi mã voucher đang hoạt động trước.");
        }

        $voucher->restore();

        return redirect()->route('admin.vouchers.trash')
            ->with('success', "Đã khôi phục voucher \"{$voucher->code}\".");
    }

    /**
     * DELETE /project/vouchers/{id}/force — Xóa vĩnh viễn (chỉ khi chưa từng có khách đổi / chưa có giao dịch điểm).
     */
    public function forceDestroy(Request $request, int $id): RedirectResponse
    {
        $voucher = Voucher::onlyTrashed()->findOrFail($id);

        $redeemedCount = $voucher->customerVouchers()->count();
        if ($redeemedCount > 0 || PointTransaction::where('voucher_id', $voucher->id)->exists()) {
            return back()->with('error', "Không thể xóa vĩnh viễn voucher \"{$voucher->code}\" vì đã có {$redeemedCount} lượt khách đổi và lịch sử điểm liên quan. Voucher sẽ được giữ trong thùng rác để bảo toàn sổ cái.");
        }

        $code = $voucher->code;
        DB::transaction(function () use ($request, $voucher, $code) {
            $snapshot = [
                'code' => $code,
                'name' => $voucher->name,
                'type' => $voucher->type,
                'points_required' => (int) $voucher->points_required,
            ];
            $voucherId = (int) $voucher->id;
            $voucher->forceDelete();

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'voucher.deleted',
                targetType: 'voucher',
                targetId: $voucherId,
                oldValues: $snapshot,
                newValues: ['deleted' => true, 'permanent' => true],
                note: "Xóa vĩnh viễn voucher {$code}",
                ipAddress: $request->ip(),
            );
        });

        return redirect()->route('admin.vouchers.trash')
            ->with('success', "Đã xóa vĩnh viễn voucher \"{$code}\".");
    }

    protected function validateAndNormalize(Request $request, ?int $ignoreId = null): array
    {
        if ($request->filled('code')) {
            $request->merge([
                'code' => strtoupper(preg_replace('/\s+/', '_', trim((string) $request->input('code')))),
            ]);
        }

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('vouchers', 'code')->whereNull('deleted_at')->ignore($ignoreId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'type' => ['required', 'in:fixed,percent,free_item'],
            'discount_value' => ['nullable', 'integer', 'min:0'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'free_product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'points_required' => ['required', 'integer', 'min:1'],
            'min_order_amount' => ['nullable', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'valid_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'usage_limit_total' => ['nullable', 'integer', 'min:1'],
            'per_customer_limit' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.required' => 'Vui lòng nhập mã voucher.',
            'code.unique' => 'Mã voucher này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên chương trình ưu đãi.',
            'points_required.min' => 'Số điểm cần đổi phải từ 1 điểm trở lên.',
            'free_product_id.exists' => 'Món tặng miễn phí không tồn tại hoặc đã nằm trong thùng rác.',
            'expires_at.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
        ]);

        $type = $validated['type'];
        $discountValue = (int) ($validated['discount_value'] ?? 0);
        $maxDiscount = isset($validated['max_discount']) && $validated['max_discount'] !== ''
            ? (int) $validated['max_discount']
            : null;
        $freeProductId = $validated['free_product_id'] ?? null;

        if ($type === 'fixed') {
            if ($discountValue < 1000) {
                throw ValidationException::withMessages([
                    'discount_value' => ['Số tiền giảm trực tiếp tối thiểu là 1.000đ.'],
                ]);
            }
            $maxDiscount = null;
            $freeProductId = null;
        } elseif ($type === 'percent') {
            if ($discountValue < 1 || $discountValue > 100) {
                throw ValidationException::withMessages([
                    'discount_value' => ['Phần trăm giảm giá phải nằm trong khoảng từ 1% đến 100%.'],
                ]);
            }
            $freeProductId = null;
        } elseif ($type === 'free_item') {
            if (empty($freeProductId)) {
                throw ValidationException::withMessages([
                    'free_product_id' => ['Vui lòng chọn món đồ uống tặng miễn phí.'],
                ]);
            }
            $discountValue = 0;
            $maxDiscount = null;
        }

        return [
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'type' => $type,
            'discount_value' => $discountValue,
            'max_discount' => $maxDiscount,
            'free_product_id' => $freeProductId,
            'points_required' => (int) $validated['points_required'],
            'min_order_amount' => (int) ($validated['min_order_amount'] ?? 0),
            'starts_at' => ! empty($validated['starts_at']) ? $validated['starts_at'] : null,
            'expires_at' => ! empty($validated['expires_at']) ? $validated['expires_at'] : null,
            'valid_days' => ! empty($validated['valid_days']) ? (int) $validated['valid_days'] : null,
            'usage_limit_total' => ! empty($validated['usage_limit_total']) ? (int) $validated['usage_limit_total'] : null,
            'per_customer_limit' => ! empty($validated['per_customer_limit']) ? (int) $validated['per_customer_limit'] : null,
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
