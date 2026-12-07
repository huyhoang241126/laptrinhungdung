<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Services\LoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function __construct(
        protected LoyaltyService $loyaltyService
    ) {}

    /**
     * GET /api/customers?phone=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Customer::query()->orderByDesc('points')->orderBy('name');

        if ($request->filled('phone')) {
            $phone = trim((string) $request->input('phone'));
            $query->where('phone', 'like', "%{$phone}%");
        }

        if ($request->filled('search')) {
            $keyword = trim((string) $request->input('search'));
            $query->where(function ($q) use ($keyword) {
                $q->where('phone', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%");
            });
        }

        return CustomerResource::collection($query->limit(30)->get());
    }

    /**
     * POST /api/customers
     * Tạo mới tài khoản khách hàng thành viên; mọi điểm khởi tạo > 0 đều đi qua LoyaltyService.
     */
    public function store(Request $request): JsonResponse
    {
        if ($request->has('points') && ! $request->user()?->isAdmin() && (int) $request->input('points') !== 0) {
            return response()->json([
                'message' => 'Chỉ Quản trị viên mới được phép thiết lập điểm tích lũy trực tiếp.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => [
                'required',
                'string',
                'max:15',
                'regex:/^[0-9+\-\s]{9,15}$/',
                Rule::unique('customers', 'phone')->whereNull('deleted_at'),
            ],
            'points' => ['nullable', 'integer', 'min:0'],
            'points_reason' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên khách hàng.',
            'phone.required' => 'Vui lòng nhập số điện thoại khách hàng.',
            'phone.regex' => 'Số điện thoại không hợp lệ (9-15 chữ số).',
            'phone.unique' => 'Số điện thoại này đã được đăng ký thành viên.',
        ]);

        $customer = Customer::create([
            'name' => trim($validated['name']),
            'phone' => preg_replace('/\s+/', '', $validated['phone']),
        ]);

        $initialPoints = $request->user()?->isAdmin() ? (int) ($validated['points'] ?? 0) : 0;
        if ($initialPoints > 0) {
            $reason = trim((string) ($validated['points_reason'] ?? '')) ?: 'Khởi tạo điểm thành viên qua API Admin';
            $this->loyaltyService->setTargetPointsByAdmin(
                $customer,
                $initialPoints,
                $reason,
                $request->user()
            );
            $customer->refresh();
        }

        return response()->json([
            'message' => 'Đã tạo khách hàng thành viên mới.',
            'data' => new CustomerResource($customer),
        ], 201);
    }

    /**
     * PUT /api/customers/{id}
     * Nhân viên chỉ được phép sửa tên/SĐT; chỉ Admin mới được quyền sửa điểm thông qua LoyaltyService.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);

        if ($request->has('points') && ! $request->user()?->isAdmin()) {
            return response()->json([
                'message' => 'Chỉ Quản trị viên mới được phép thay đổi điểm tích lũy của khách hàng.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'phone' => [
                'sometimes',
                'required',
                'string',
                'max:15',
                'regex:/^[0-9+\-\s]{9,15}$/',
                Rule::unique('customers', 'phone')->whereNull('deleted_at')->ignore($customer->id),
            ],
            'points' => ['sometimes', 'integer', 'min:0'],
            'points_reason' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Họ tên khách hàng không được để trống.',
            'phone.required' => 'Số điện thoại không được để trống.',
            'phone.regex' => 'Số điện thoại không hợp lệ (9-15 chữ số).',
            'phone.unique' => 'Số điện thoại này đã thuộc về khách hàng khác.',
            'points.min' => 'Điểm tích lũy không được nhỏ hơn 0.',
        ]);

        if (isset($validated['name'])) {
            $customer->name = trim($validated['name']);
        }
        if (isset($validated['phone'])) {
            $customer->phone = preg_replace('/\s+/', '', $validated['phone']);
        }

        $customer->save();

        if ($request->user()?->isAdmin() && array_key_exists('points', $validated)) {
            $reason = trim((string) ($validated['points_reason'] ?? '')) ?: 'Admin điều chỉnh điểm qua API';
            $this->loyaltyService->setTargetPointsByAdmin(
                $customer,
                (int) $validated['points'],
                $reason,
                $request->user()
            );
            $customer->refresh();
        }

        return response()->json([
            'message' => 'Cập nhật thông tin khách hàng thành công.',
            'data' => new CustomerResource($customer),
        ]);
    }
}
