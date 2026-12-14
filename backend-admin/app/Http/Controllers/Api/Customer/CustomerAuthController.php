<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ChangeCustomerPasswordRequest;
use App\Http\Requests\Customer\UpdateCustomerProfileRequest;
use App\Http\Resources\Customer\CustomerResource;
use App\Models\Customer;
use App\Services\CustomerPasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

class CustomerAuthController extends Controller
{
    public function __construct(
        protected CustomerPasswordService $passwordService,
    ) {}
    /**
     * POST /api/customer/register
     */
    public function register(Request $request): JsonResponse
    {
        if ($request->filled('phone')) {
            $request->merge([
                'phone' => preg_replace('/\s+/', '', (string) $request->input('phone')),
            ]);
        }

        $passwordRules = ['required', 'string', 'min:6'];
        if ($request->has('password_confirmation')) {
            $passwordRules[] = 'confirmed';
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => [
                'required',
                'string',
                'regex:/^[0-9]{9,15}$/',
                Rule::unique('customers', 'phone')->whereNull('deleted_at'),
            ],
            'birthday' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'password' => $passwordRules,
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không hợp lệ (từ 9 đến 15 chữ số).',
            'phone.unique' => 'Số điện thoại này đã được đăng ký tài khoản thành viên.',
            'birthday.date_format' => 'Ngày sinh phải đúng định dạng YYYY-MM-DD.',
            'birthday.before_or_equal' => 'Ngày sinh không được lớn hơn ngày hiện tại.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
        ]);

        $customer = Customer::create([
            'name' => trim($validated['name']),
            'phone' => $validated['phone'],
            'birthday' => $validated['birthday'] ?? null,
            'password' => $validated['password'],
            'status' => 'active',
        ]);

        $customer->unused_vouchers_count = 0;
        $token = $customer->createToken('customer-mobile')->plainTextToken;
        $customerData = (new CustomerResource($customer))->resolve($request);

        return response()->json([
            'message' => 'Đăng ký tài khoản thành viên thành công.',
            'token' => $token,
            'customer' => $customerData,
            'data' => [
                'token' => $token,
                'customer' => $customerData,
            ],
        ], 201);
    }

    /**
     * POST /api/customer/login
     */
    public function login(Request $request): JsonResponse
    {
        if ($request->filled('phone')) {
            $request->merge([
                'phone' => preg_replace('/\s+/', '', (string) $request->input('phone')),
            ]);
        }

        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $customer = Customer::where('phone', $validated['phone'])->first();

        if (! $customer) {
            $trashedCustomer = Customer::onlyTrashed()->where('phone', $validated['phone'])->latest('deleted_at')->first();
            if ($trashedCustomer && Hash::check($validated['password'], $trashedCustomer->password)) {
                return response()->json([
                    'message' => 'Tài khoản này đã ngừng hoạt động. Bạn có thể đăng ký mới hoặc liên hệ quầy hỗ trợ.',
                ], 403);
            }

            return response()->json([
                'message' => 'Số điện thoại hoặc mật khẩu không chính xác.',
            ], 422);
        }

        if (! Hash::check($validated['password'], $customer->password)) {
            return response()->json([
                'message' => 'Số điện thoại hoặc mật khẩu không chính xác.',
            ], 422);
        }

        if ($customer->isLocked()) {
            return response()->json([
                'message' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ nhân viên tại quầy.',
            ], 403);
        }

        $customer->loadCount([
            'customerVouchers as unused_vouchers_count' => fn ($q) => $q
                ->where('status', 'unused')
                ->where(fn ($sub) => $sub->whereNull('expires_at')->orWhere('expires_at', '>', now())),
        ]);

        $token = $customer->createToken('customer-mobile')->plainTextToken;
        $customerData = (new CustomerResource($customer))->resolve($request);

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'token' => $token,
            'customer' => $customerData,
            'data' => [
                'token' => $token,
                'customer' => $customerData,
            ],
        ]);
    }

    /**
     * POST /api/customer/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $currentToken = $request->user()?->currentAccessToken();
        if ($currentToken && method_exists($currentToken, 'delete')) {
            $currentToken->delete();
        }

        return response()->json([
            'message' => 'Đã đăng xuất thành công.',
            'data' => null,
        ]);
    }

    /**
     * GET /api/customer/profile
     */
    public function profile(Request $request): JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user();
        $customer->loadCount([
            'customerVouchers as unused_vouchers_count' => fn ($q) => $q
                ->where('status', 'unused')
                ->where(fn ($sub) => $sub->whereNull('expires_at')->orWhere('expires_at', '>', now())),
        ]);

        $customerData = (new CustomerResource($customer))->resolve($request);

        return response()->json([
            'customer' => $customerData,
            'data' => $customerData,
        ]);
    }

    /**
     * POST /api/customer/change-password
     * Yêu cầu mật khẩu hiện tại, xóa cờ must_change_password và thu hồi mọi token ở thiết bị khác.
     */
    public function changePassword(ChangeCustomerPasswordRequest $request): JsonResponse
    {
        /** @var Customer $customer */
        $customer = $request->user();
        $validated = $request->validated();

        $accessToken = $customer->currentAccessToken();
        $currentToken = $accessToken instanceof PersonalAccessToken ? $accessToken : null;

        $updatedCustomer = $this->passwordService->changePassword(
            customer: $customer,
            currentPassword: $validated['current_password'],
            newPassword: $validated['new_password'],
            currentToken: $currentToken,
        );

        $updatedCustomer->loadCount([
            'customerVouchers as unused_vouchers_count' => fn ($q) => $q
                ->where('status', 'unused')
                ->where(fn ($sub) => $sub->whereNull('expires_at')->orWhere('expires_at', '>', now())),
        ]);

        $customerData = (new CustomerResource($updatedCustomer))->resolve($request);

        return response()->json([
            'message' => 'Đổi mật khẩu thành công. Các thiết bị đăng nhập khác đã được đăng xuất.',
            'customer' => $customerData,
            'data' => $customerData,
        ]);
    }

    /**
     * PUT /api/customer/profile
     * Bảo mật bắt buộc: Cấm khách tự sửa trường 'points', 'lifetime_points' hoặc 'status' (trả 403).
     * Riêng 'must_change_password' (nếu client vô tình gửi kèm) bị bỏ qua hoàn toàn để không kích hoạt auto-logout 403 ở Mobile.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        if ($request->hasAny(['points', 'lifetime_points', 'status', 'birthday_voucher_year'])) {
            return response()->json([
                'message' => 'Bạn không có quyền tự thay đổi điểm tích lũy hoặc trạng thái tài khoản.',
            ], 403);
        }

        /** @var Customer $customer */
        $customer = $request->user();

        $formRequest = UpdateCustomerProfileRequest::createFrom($request);
        $formRequest->setContainer(app())->setRedirector(app('redirect'));
        $formRequest->validateResolved();
        $validated = $formRequest->validated();

        $nextPassword = $validated['new_password'] ?? $validated['password'] ?? null;
        if ($nextPassword !== null) {
            $accessToken = $customer->currentAccessToken();
            $currentToken = $accessToken instanceof PersonalAccessToken ? $accessToken : null;
            $customer = $this->passwordService->changePassword(
                customer: $customer,
                currentPassword: $validated['current_password'],
                newPassword: $nextPassword,
                currentToken: $currentToken,
            );
        }

        if (isset($validated['name'])) {
            $customer->name = trim($validated['name']);
        }

        if (array_key_exists('birthday', $validated)) {
            $customer->birthday = $validated['birthday'] ?: null;
        }

        $customer->save();
        $customer->loadCount([
            'customerVouchers as unused_vouchers_count' => fn ($q) => $q
                ->where('status', 'unused')
                ->where(fn ($sub) => $sub->whereNull('expires_at')->orWhere('expires_at', '>', now())),
        ]);

        $customerData = (new CustomerResource($customer))->resolve($request);

        return response()->json([
            'message' => 'Cập nhật hồ sơ thành công.',
            'customer' => $customerData,
            'data' => $customerData,
        ]);
    }
}

