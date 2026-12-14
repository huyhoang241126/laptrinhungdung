<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Stage3PasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_change_password_validates_current_password_and_rules_without_leaking_sensitive_info(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $token = $customer->createToken('device-main')->plainTextToken;

        // 1. Sai mật khẩu hiện tại -> 422, thông báo gọn, không chứa hash hoặc thông tin mật khẩu
        $wrongRes = $this->withToken($token)
            ->postJson('/api/customer/change-password', [
                'current_password' => 'wrong-pass',
                'new_password' => 'NewPass2026',
                'new_password_confirmation' => 'NewPass2026',
            ]);

        $wrongRes->assertStatus(422)
            ->assertJsonValidationErrors(['current_password'])
            ->assertJsonPath('errors.current_password.0', 'Mật khẩu hiện tại không chính xác.');
        $this->assertStringNotContainsString($customer->password, $wrongRes->getContent());
        $this->assertStringNotContainsString('123456', $wrongRes->getContent());

        // 2. Mật khẩu mới < 6 ký tự hoặc không khớp confirmation hoặc trùng mật khẩu cũ -> 422
        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->postJson('/api/customer/change-password', [
                'current_password' => '123456',
                'new_password' => '12345',
                'new_password_confirmation' => '12345',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['new_password']);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->postJson('/api/customer/change-password', [
                'current_password' => '123456',
                'new_password' => 'NewPass2026',
                'new_password_confirmation' => 'Mismatch999',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['new_password']);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->postJson('/api/customer/change-password', [
                'current_password' => '123456',
                'new_password' => '123456',
                'new_password_confirmation' => '123456',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['new_password']);

        // Tài khoản vẫn giữ nguyên mật khẩu cũ
        $this->assertTrue(Hash::check('123456', $customer->fresh()->password));
    }

    public function test_change_password_revokes_other_real_sanctum_tokens_but_keeps_current_token(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $customer->tokens()->delete();

        $tokenCurrent = $customer->createToken('phone-current')->plainTextToken;
        $tokenOther = $customer->createToken('tablet-other')->plainTextToken;
        $this->assertSame(2, $customer->tokens()->count());

        // Đổi mật khẩu bằng token thật của thiết bị hiện tại
        $res = $this->withToken($tokenCurrent)
            ->postJson('/api/customer/change-password', [
                'current_password' => '123456',
                'new_password' => 'MatKhauMoi2026',
                'new_password_confirmation' => 'MatKhauMoi2026',
            ]);

        $res->assertStatus(200)
            ->assertJsonPath('customer.must_change_password', false);

        // Chỉ còn duy nhất 1 token trong DB (token đang dùng)
        $this->assertSame(1, $customer->tokens()->count());

        // Kiểm chứng bằng request thật với forgetGuards()
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenCurrent)
            ->getJson('/api/customer/profile')
            ->assertStatus(200)
            ->assertJsonPath('customer.must_change_password', false);

        $this->app['auth']->forgetGuards();
        $this->withToken($tokenOther)
            ->getJson('/api/customer/profile')
            ->assertStatus(401);

        // Mật khẩu cũ không đăng nhập được nữa, mật khẩu mới đăng nhập thành công
        $this->postJson('/api/customer/login', [
            'phone' => '0901234567',
            'password' => '123456',
        ])->assertStatus(422);

        $this->postJson('/api/customer/login', [
            'phone' => '0901234567',
            'password' => 'MatKhauMoi2026',
        ])->assertStatus(200)->assertJsonPath('customer.must_change_password', false);
    }

    public function test_change_password_endpoint_enforces_throttle_5_per_minute(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $token = $customer->createToken('throttle-device')->plainTextToken;

        for ($i = 0; $i < 5; $i++) {
            $this->app['auth']->forgetGuards();
            $this->withToken($token)
                ->postJson('/api/customer/change-password', [
                    'current_password' => 'wrong-pass',
                    'new_password' => 'AnotherPass123',
                    'new_password_confirmation' => 'AnotherPass123',
                ])
                ->assertStatus(422);
        }

        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->postJson('/api/customer/change-password', [
                'current_password' => 'wrong-pass',
                'new_password' => 'AnotherPass123',
                'new_password_confirmation' => 'AnotherPass123',
            ])
            ->assertStatus(429);
    }

    public function test_must_change_password_blocks_business_apis_with_428_while_allowing_auth_and_profile_get(): void
    {
        $customer = Customer::where('phone', '0912345678')->firstOrFail();
        $customer->forceFill(['must_change_password' => true])->save();
        $token = $customer->createToken('forced-device')->plainTextToken;

        $product = Product::firstOrFail();
        $voucher = Voucher::where('is_active', true)->firstOrFail();

        // Các route được phép khi must_change_password = true
        $this->getJson('/api/ping')->assertStatus(200);

        $this->withToken($token)
            ->getJson('/api/customer/profile')
            ->assertStatus(200)
            ->assertJsonPath('customer.must_change_password', true);

        // Các API nghiệp vụ bị chặn bằng 428 + code: password_change_required (KHÔNG dùng 403)
        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->getJson('/api/customer/products')
            ->assertStatus(428)
            ->assertJsonPath('code', 'password_change_required');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->putJson('/api/customer/profile', ['name' => 'Đổi Tên Khi Chưa Đổi MK'])
            ->assertStatus(428)
            ->assertJsonPath('code', 'password_change_required');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->postJson('/api/customer/orders', [
                'order_type' => 'takeaway',
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->assertStatus(428)
            ->assertJsonPath('code', 'password_change_required');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->postJson("/api/customer/vouchers/{$voucher->id}/redeem")
            ->assertStatus(428)
            ->assertJsonPath('code', 'password_change_required');

        // Đổi mật khẩu thành công -> gỡ cờ must_change_password -> mở khóa các API nghiệp vụ
        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->postJson('/api/customer/change-password', [
                'current_password' => '123456',
                'new_password' => 'UnlockedPass2026',
                'new_password_confirmation' => 'UnlockedPass2026',
            ])
            ->assertStatus(200)
            ->assertJsonPath('customer.must_change_password', false);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->getJson('/api/customer/products')
            ->assertStatus(200);

        // Logout vẫn phải được phép trên tài khoản đang must_change_password = true
        $customer2 = Customer::where('phone', '0901234567')->firstOrFail();
        $customer2->forceFill(['must_change_password' => true])->save();
        $token2 = $customer2->createToken('forced-logout')->plainTextToken;

        $this->app['auth']->forgetGuards();
        $this->withToken($token2)
            ->postJson('/api/customer/logout')
            ->assertStatus(200);
        $this->assertSame(0, $customer2->tokens()->count());
    }

    public function test_admin_can_issue_one_time_temporary_password_revoking_all_tokens_and_logging_audit(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $customer->tokens()->delete();

        $oldToken1 = $customer->createToken('old-device-1')->plainTextToken;
        $oldToken2 = $customer->createToken('old-device-2')->plainTextToken;
        $this->assertSame(2, $customer->tokens()->count());

        $response = $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => '10.10.10.25'])
            ->postJson(route('admin.customers.temporary-password', $customer->id));

        $response->assertStatus(200)
            ->assertJsonStructure(['message', 'customer_id', 'customer_name', 'customer_phone', 'temporary_password']);

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);

        $tempPassword = (string) $response->json('temporary_password');
        $this->assertGreaterThanOrEqual(8, strlen($tempPassword));

        // Không lưu mật khẩu tạm vào session flash hay bất kỳ key nào trong session
        $response->assertSessionMissing('temporary_password');
        $sessionSerialized = json_encode(session()->all(), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString($tempPassword, (string) $sessionSerialized);

        // Cờ must_change_password = true và toàn bộ token cũ bị thu hồi
        $customer->refresh();
        $this->assertTrue($customer->mustChangePassword());
        $this->assertSame(0, $customer->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken1)->getJson('/api/customer/profile')->assertStatus(401);
        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken2)->getJson('/api/customer/profile')->assertStatus(401);

        // Kiểm tra bảng audit_logs có bản ghi chuẩn và KHÔNG chứa mật khẩu tạm
        $audit = AuditLog::where('action', 'customer.temporary_password_issued')
            ->where('target_type', 'customer')
            ->where('target_id', $customer->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($admin->id, $audit->actor_user_id);
        $this->assertSame('10.10.10.25', $audit->ip_address);
        $this->assertSame(['must_change_password' => false], $audit->old_values);
        $this->assertSame(['must_change_password' => true, 'tokens_revoked' => 2], $audit->new_values);

        $auditSerialized = json_encode($audit->toArray(), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString($tempPassword, (string) $auditSerialized);

        // Khách đăng nhập bằng mật khẩu tạm -> nhận must_change_password = true -> bị 428 cho đến khi đổi mật khẩu
        $loginRes = $this->postJson('/api/customer/login', [
            'phone' => $customer->phone,
            'password' => $tempPassword,
        ])->assertStatus(200);

        $loginRes->assertJsonPath('customer.must_change_password', true);
        $tempSessionToken = $loginRes->json('token');

        $this->app['auth']->forgetGuards();
        $this->withToken($tempSessionToken)
            ->getJson('/api/customer/products')
            ->assertStatus(428)
            ->assertJsonPath('code', 'password_change_required');

        $this->app['auth']->forgetGuards();
        $this->withToken($tempSessionToken)
            ->postJson('/api/customer/change-password', [
                'current_password' => $tempPassword,
                'new_password' => 'FinalStrongPwd99',
                'new_password_confirmation' => 'FinalStrongPwd99',
            ])
            ->assertStatus(200)
            ->assertJsonPath('customer.must_change_password', false);

        $this->app['auth']->forgetGuards();
        $this->withToken($tempSessionToken)
            ->getJson('/api/customer/products')
            ->assertStatus(200);
    }

    public function test_staff_and_guest_cannot_issue_temporary_password_and_must_change_password_is_not_fillable(): void
    {
        $staff = User::where('role', 'staff')->firstOrFail();
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $token = $customer->createToken('active-token')->plainTextToken;

        // Guest chưa đăng nhập bị chuyển hướng về /project/login
        $this->post(route('admin.customers.temporary-password', $customer->id))
            ->assertRedirect(route('admin.login'));

        // Staff cố gọi endpoint cấp mật khẩu tạm -> 403 Forbidden
        $this->actingAs($staff)
            ->postJson(route('admin.customers.temporary-password', $customer->id))
            ->assertStatus(403);

        $this->assertFalse($customer->fresh()->mustChangePassword());
        $this->assertSame(0, AuditLog::where('action', 'customer.temporary_password_issued')->count());
        $this->assertTrue(Hash::check('123456', $customer->fresh()->password));

        // must_change_password không nằm trong $fillable
        $customer->fill(['must_change_password' => true]);
        $this->assertFalse($customer->mustChangePassword());

        // Khách gửi must_change_password qua PUT /api/customer/profile -> bị bỏ qua (trả 200, không trả 403 gây logout, DB giữ nguyên false)
        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->putJson('/api/customer/profile', [
                'name' => 'Test Ignore Flag',
                'must_change_password' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('customer.name', 'Test Ignore Flag')
            ->assertJsonPath('customer.must_change_password', false);

        $this->assertFalse($customer->fresh()->mustChangePassword());
    }
}
