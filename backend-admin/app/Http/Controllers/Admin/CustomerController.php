<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\PointTransaction;
use App\Models\Setting;
use App\Services\AuditLogService;
use App\Services\CustomerPasswordService;
use App\Services\LoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        protected LoyaltyService $loyaltyService,
        protected CustomerPasswordService $passwordService,
        protected AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $query = Customer::withCount('orders')->orderByDesc('points')->orderBy('name');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            if (in_array($status, ['active', 'locked'], true)) {
                $query->where('status', $status);
            }
        }

        $customers = $query->paginate(15)->withQueryString();
        $loyaltySettings = [
            'tier_silver_min_points' => Setting::getInt('tier_silver_min_points', 100),
            'tier_gold_min_points' => Setting::getInt('tier_gold_min_points', 300),
            'tier_bronze_multiplier' => Setting::getValue('tier_bronze_multiplier', '1.0'),
            'tier_silver_multiplier' => Setting::getValue('tier_silver_multiplier', '1.2'),
            'tier_gold_multiplier' => Setting::getValue('tier_gold_multiplier', '1.5'),
            'birthday_voucher_code' => Setting::getValue('birthday_voucher_code', 'FREE_CFSD'),
            'birthday_voucher_valid_days' => Setting::getInt('birthday_voucher_valid_days', 14),
        ];

        return view('admin.customers.index', [
            'customers' => $customers,
            'loyaltyService' => $this->loyaltyService,
            'loyaltySettings' => $loyaltySettings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:15', Rule::unique('customers', 'phone')->whereNull('deleted_at')],
            'birthday' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'password' => ['nullable', 'string', 'min:6'],
            'points' => ['required', 'integer', 'min:0'],
            'points_reason' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Vui lòng nhập tên khách hàng.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.unique' => 'Số điện thoại này đã tồn tại.',
            'birthday.date_format' => 'Ngày sinh phải có định dạng YYYY-MM-DD.',
        ]);

        $initialPoints = (int) $validated['points'];
        $reason = trim((string) ($validated['points_reason'] ?? ''));

        if ($initialPoints > 0 && $reason === '') {
            throw ValidationException::withMessages([
                'points_reason' => ['Vui lòng nhập lý do khi cấp điểm khởi tạo lớn hơn 0.'],
            ]);
        }

        $customer = Customer::create([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'birthday' => $validated['birthday'] ?? null,
            'password' => $validated['password'] ?: '123456',
            'status' => 'active',
        ]);

        if ($initialPoints > 0) {
            $this->loyaltyService->setTargetPointsByAdmin(
                $customer,
                $initialPoints,
                $reason,
                $request->user()
            );
        }

        return redirect()->route('admin.customers.index')
            ->with('success', 'Đã thêm khách hàng thành viên.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $customer = Customer::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:15', Rule::unique('customers', 'phone')->whereNull('deleted_at')->ignore($customer->id)],
            'birthday' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'points' => ['required', 'integer', 'min:0'],
            'points_reason' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Vui lòng nhập tên khách hàng.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.unique' => 'Số điện thoại này đã thuộc về khách hàng khác.',
            'points.min' => 'Điểm tích lũy không được nhỏ hơn 0.',
        ]);

        $targetPoints = (int) $validated['points'];
        $pointsChanged = $targetPoints !== (int) $customer->points;
        $reason = trim((string) ($validated['points_reason'] ?? ''));

        // Bắt buộc phải nhập lý do khi điều chỉnh điểm trên Web Admin
        if ($pointsChanged && mb_strlen($reason, 'UTF-8') < 3) {
            throw ValidationException::withMessages([
                'points_reason' => ['Bắt buộc nhập lý do rõ ràng (tối thiểu 3 ký tự) khi điều chỉnh điểm tích lũy của khách hàng.'],
            ]);
        }

        $updatePayload = [
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
        ];

        if ($request->has('birthday')) {
            $updatePayload['birthday'] = $validated['birthday'] ?: null;
        }

        $customer->update($updatePayload);

        if ($pointsChanged) {
            $this->loyaltyService->setTargetPointsByAdmin(
                $customer,
                $targetPoints,
                $reason,
                $request->user()
            );
            $customer->refresh();
        }

        return back()->with('success', "Đã cập nhật khách hàng \"{$customer->name}\" (Số dư điểm: {$customer->points}).");
    }

    /**
     * GET /project/customers/{id}/points — Xem sổ cái lịch sử điểm chi tiết của 1 khách hàng.
     */
    public function points(int $id): View
    {
        // Cho phép xem sổ cái của cả khách đã nằm trong thùng rác
        $customer = Customer::withTrashed()->findOrFail($id);
        $tierInfo = $this->loyaltyService->resolveTierInfo((int) $customer->lifetime_points);

        $transactions = PointTransaction::with(['order:id,order_code', 'voucher:id,code', 'creator:id,name'])
            ->where('customer_id', $customer->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25);

        $ledgerSum = (int) PointTransaction::where('customer_id', $customer->id)->sum('points');

        return view('admin.customers.points', compact(
            'customer',
            'tierInfo',
            'transactions',
            'ledgerSum'
        ));
    }

    /**
     * POST /project/customers/loyalty-settings — Cập nhật ngưỡng Hạng thành viên & Hệ số nhân điểm.
     */
    public function updateLoyaltySettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tier_silver_min_points' => ['required', 'integer', 'min:10'],
            'tier_gold_min_points' => ['required', 'integer', 'gt:tier_silver_min_points'],
            'tier_bronze_multiplier' => ['required', 'numeric', 'min:1', 'max:5'],
            'tier_silver_multiplier' => ['required', 'numeric', 'min:1', 'max:5'],
            'tier_gold_multiplier' => ['required', 'numeric', 'min:1', 'max:5'],
            'birthday_voucher_code' => ['required', 'string', 'max:50'],
            'birthday_voucher_valid_days' => ['required', 'integer', 'min:1', 'max:365'],
        ], [
            'tier_gold_min_points.gt' => 'Ngưỡng điểm Hạng Vàng phải lớn hơn ngưỡng Hạng Bạc.',
        ]);

        foreach ($validated as $key => $val) {
            Setting::setValue($key, (string) $val, 'loyalty');
        }

        return back()->with('success', 'Đã cập nhật cấu hình Hạng thành viên, Hệ số nhân điểm và Quà sinh nhật.');
    }

    public function toggleLock(Request $request, int $id): RedirectResponse
    {
        $customer = Customer::findOrFail($id);
        $oldStatus = (string) $customer->status;

        $msg = DB::transaction(function () use ($request, $customer, $oldStatus) {
            if ($oldStatus === 'locked') {
                $customer->update(['status' => 'active']);
                $revokedCount = 0;
                $msg = "Đã mở khóa tài khoản khách hàng \"{$customer->name}\".";
                $note = "Mở khóa tài khoản khách hàng {$customer->name}";
            } else {
                $customer->update(['status' => 'locked']);
                $revokedCount = (int) $customer->tokens()->delete();
                $msg = "Đã khóa tài khoản khách hàng \"{$customer->name}\" và thu hồi toàn bộ phiên đăng nhập Mobile.";
                $note = "Khóa tài khoản khách hàng {$customer->name}";
            }

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'customer.lock_toggled',
                targetType: 'customer',
                targetId: (int) $customer->id,
                oldValues: ['name' => $customer->name, 'phone' => $customer->phone, 'status' => $oldStatus],
                newValues: ['name' => $customer->name, 'phone' => $customer->phone, 'status' => $customer->status, 'tokens_revoked' => $revokedCount],
                note: $note,
                ipAddress: $request->ip(),
            );

            return $msg;
        });

        return back()->with('success', $msg);
    }

    /**
     * POST /project/customers/{id}/temporary-password — Admin cấp mật khẩu tạm một lần cho khách.
     * Mật khẩu tạm KHÔNG ghi vào log, KHÔNG ghi vào audit_logs và KHÔNG lưu vào session flash.
     */
    public function issueTemporaryPassword(Request $request, int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $admin = $request->user();

        $temporaryPassword = $this->passwordService->issueTemporaryPassword(
            customer: $customer,
            admin: $admin,
            ipAddress: $request->ip(),
        );

        return response()
            ->json([
                'message' => "Đã cấp mật khẩu tạm mới cho khách hàng \"{$customer->name}\".",
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'temporary_password' => $temporaryPassword,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /**
     * DELETE /project/customers/{id} — Xóa mềm: thu hồi toàn bộ token Mobile, giữ nguyên đơn hàng và sổ cái điểm.
     */
    public function destroy(int $id): RedirectResponse
    {
        $customer = Customer::findOrFail($id);
        $customer->tokens()->delete();
        $name = $customer->name;
        $customer->delete();

        return redirect()->route('admin.customers.index')
            ->with('success', "Đã chuyển khách hàng \"{$name}\" vào thùng rác và thu hồi toàn bộ phiên đăng nhập Mobile. Đơn hàng và sổ cái điểm vẫn được giữ nguyên.");
    }

    /**
     * GET /project/customers/trash
     */
    public function trash(): View
    {
        $customers = Customer::onlyTrashed()
            ->withCount(['orders', 'pointTransactions', 'customerVouchers'])
            ->orderByDesc('deleted_at')
            ->paginate(15);

        return view('admin.customers.trash', compact('customers'));
    }

    /**
     * POST /project/customers/{id}/restore
     */
    public function restore(int $id): RedirectResponse
    {
        $customer = Customer::onlyTrashed()->findOrFail($id);

        if (Customer::where('phone', $customer->phone)->exists()) {
            return back()->with('error', "Không thể khôi phục khách hàng \"{$customer->name}\" vì số điện thoại \"{$customer->phone}\" đã được đăng ký bởi một tài khoản đang hoạt động khác.");
        }

        $customer->restore();

        return redirect()->route('admin.customers.trash')
            ->with('success', "Đã khôi phục khách hàng \"{$customer->name}\". Khách cần đăng nhập lại trên ứng dụng Mobile.");
    }

    /**
     * DELETE /project/customers/{id}/force — Xóa vĩnh viễn (chỉ khi chưa có đơn hàng, giao dịch điểm, voucher).
     */
    public function forceDestroy(int $id): RedirectResponse
    {
        $customer = Customer::onlyTrashed()->findOrFail($id);

        $orders = $customer->orders()->count();
        $transactions = $customer->pointTransactions()->count();
        $vouchers = $customer->customerVouchers()->count();

        if ($orders > 0 || $transactions > 0 || $vouchers > 0) {
            return back()->with('error', "Không thể xóa vĩnh viễn khách hàng \"{$customer->name}\" vì còn {$orders} đơn hàng, {$transactions} giao dịch điểm và {$vouchers} voucher liên quan. Khách hàng sẽ được giữ trong thùng rác để bảo toàn lịch sử.");
        }

        $customer->tokens()->delete();
        $name = $customer->name;
        $customer->forceDelete();

        return redirect()->route('admin.customers.trash')
            ->with('success', "Đã xóa vĩnh viễn khách hàng \"{$name}\".");
    }
}
