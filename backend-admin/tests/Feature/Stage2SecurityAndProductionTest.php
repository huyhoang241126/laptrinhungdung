<?php

namespace Tests\Feature;

use App\Models\BankSetting;
use App\Models\Customer;
use App\Models\CustomerIdempotencyKey;
use App\Models\CustomerVoucher;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Stage2SecurityAndProductionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_api_login_endpoints_enforce_rate_limit_429_after_10_attempts(): void
    {
        $customerIp = ['REMOTE_ADDR' => '198.51.100.10'];
        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables($customerIp)
                ->postJson('/api/customer/login', [
                    'phone' => '0901234567',
                    'password' => 'wrong-pass',
                ])
                ->assertStatus(422);
        }

        $this->withServerVariables($customerIp)
            ->postJson('/api/customer/login', [
                'phone' => '0901234567',
                'password' => 'wrong-pass',
            ])
            ->assertStatus(429);

        $staffIp = ['REMOTE_ADDR' => '198.51.100.11'];
        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables($staffIp)
                ->postJson('/api/auth/login', [
                    'email' => 'staff1@coffee.test',
                    'password' => 'wrong-pass',
                ])
                ->assertStatus(422);
        }

        $this->withServerVariables($staffIp)
            ->postJson('/api/auth/login', [
                'email' => 'staff1@coffee.test',
                'password' => 'wrong-pass',
            ])
            ->assertStatus(429);
    }

    public function test_sanctum_tokens_default_to_7_days_and_expire_when_past_expiration(): void
    {
        $this->assertSame(10080, (int) config('sanctum.expiration'));

        $baseTime = Carbon::parse('2026-12-14 09:00:00');
        Carbon::setTestNow($baseTime);

        $loginRes = $this->postJson('/api/customer/login', [
            'phone' => '0901234567',
            'password' => '123456',
        ])->assertStatus(200);

        $token = $loginRes->json('token');

        $this->withToken($token)
            ->getJson('/api/customer/profile')
            ->assertStatus(200);

        // Vẫn hợp lệ sau 6 ngày 23 giờ
        $this->app['auth']->forgetGuards();
        Carbon::setTestNow($baseTime->copy()->addMinutes(10079));
        $this->withToken($token)
            ->getJson('/api/customer/profile')
            ->assertStatus(200);

        // Quá 7 ngày (10081 phút) -> token hết hạn, trả 401
        $this->app['auth']->forgetGuards();
        Carbon::setTestNow($baseTime->copy()->addMinutes(10081));
        $this->withToken($token)
            ->getJson('/api/customer/profile')
            ->assertStatus(401);
    }

    public function test_web_login_hides_or_shows_demo_credentials_based_on_config(): void
    {
        config(['cafe.show_demo_login' => false]);
        $this->get(route('admin.login'))
            ->assertStatus(200)
            ->assertDontSee('Admin@123')
            ->assertDontSee('Staff@123')
            ->assertDontSee('value="admin@coffee.test"', false);

        config(['cafe.show_demo_login' => true]);
        $this->get(route('admin.login'))
            ->assertStatus(200)
            ->assertSee('Admin@123')
            ->assertSee('Staff@123')
            ->assertSee('value="admin@coffee.test"', false);
    }

    public function test_global_warning_banner_shows_across_portal_when_auto_approve_demo_is_enabled(): void
    {
        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $bankSetting = BankSetting::current();

        $bankSetting->update(['auto_approve_demo' => false]);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertDontSee('CẢNH BÁO CHẾ ĐỘ DEMO:');

        $bankSetting->update(['auto_approve_demo' => true]);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('CẢNH BÁO CHẾ ĐỘ DEMO:')
            ->assertSee(route('admin.bank-settings.edit'), false);

        $this->actingAs($staff)
            ->get(route('admin.barista.index'))
            ->assertStatus(200)
            ->assertSee('CẢNH BÁO CHẾ ĐỘ DEMO:');
    }

    public function test_dashboard_excludes_refunded_orders_from_today_revenue_and_chart(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 11:00:00'));

        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $table = DiningTable::where('table_number', 1)->firstOrFail();

        Order::create([
            'order_code' => 'HD20261214-8001',
            'order_type' => 'dine_in',
            'queue_number' => 1,
            'user_id' => $admin->id,
            'table_id' => $table->id,
            'order_date' => now(),
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'preparation_status' => 'served',
            'total_amount' => 55000,
            'discount_amount' => 0,
            'final_amount' => 55000,
        ]);

        // Đơn đã hoàn tiền phải bị loại bỏ tuyệt đối khỏi KPI hôm nay và biểu đồ 7 ngày
        Order::create([
            'order_code' => 'HD20261214-8002',
            'order_type' => 'dine_in',
            'queue_number' => 2,
            'user_id' => $admin->id,
            'table_id' => $table->id,
            'order_date' => now(),
            'status' => 'completed',
            'payment_status' => 'refunded',
            'payment_method' => 'cash',
            'preparation_status' => 'served',
            'total_amount' => 120000,
            'discount_amount' => 0,
            'final_amount' => 120000,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200)
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['today_revenue'] === 55000
                    && $stats['today_paid_orders'] === 1;
            })
            ->assertViewHas('chartRevenues', function (array $revenues): bool {
                return end($revenues) === 55000;
            });
    }

    public function test_customer_order_idempotency_key_replays_response_and_rejects_mismatched_payload(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $table = DiningTable::where('table_number', 1)->firstOrFail();
        $pastry = Product::where('name', 'Bánh Tiramisu cacao')->firstOrFail();

        Sanctum::actingAs($customer);
        $key = '11111111-1111-4111-8111-111111111111';

        $payload = [
            'order_type' => 'dine_in',
            'qr_token' => $table->qr_token,
            'payment_method' => 'vietqr',
            'items' => [
                ['product_id' => $pastry->id, 'quantity' => 1, 'option_ids' => []],
            ],
        ];

        $first = $this->withHeader('Idempotency-Key', $key)
            ->postJson('/api/customer/orders', $payload)
            ->assertStatus(201);

        $orderId = $first->json('order.id');
        $this->assertSame(1, Order::count());

        // Gửi lại cùng key + cùng payload -> không tạo đơn thứ 2, trả replay header
        $second = $this->withHeader('Idempotency-Key', $key)
            ->postJson('/api/customer/orders', $payload)
            ->assertStatus(201)
            ->assertHeader('X-Idempotency-Replayed', 'true');

        $this->assertSame($orderId, $second->json('order.id'));
        $this->assertSame(1, Order::count());

        // Gửi cùng key nhưng khác payload -> 409 Conflict
        $differentPayload = $payload;
        $differentPayload['items'][0]['quantity'] = 2;

        $this->withHeader('Idempotency-Key', $key)
            ->postJson('/api/customer/orders', $differentPayload)
            ->assertStatus(409);

        $this->assertSame(1, Order::count());
    }

    public function test_redeem_voucher_idempotency_key_deducts_points_once_and_prune_command_cleans_expired_keys(): void
    {
        $customer = Customer::where('phone', '0912345678')->firstOrFail(); // 120 điểm
        $voucher = Voucher::where('code', 'GIAM15K')->firstOrFail(); // 15 điểm

        Sanctum::actingAs($customer);
        $key = '22222222-2222-4222-8222-222222222222';

        $first = $this->withHeader('Idempotency-Key', $key)
            ->postJson("/api/customer/vouchers/{$voucher->id}/redeem")
            ->assertStatus(201);

        $this->assertSame(105, $first->json('remaining_points'));
        $this->assertSame(1, CustomerVoucher::where('customer_id', $customer->id)->count());

        $second = $this->withHeader('Idempotency-Key', $key)
            ->postJson("/api/customer/vouchers/{$voucher->id}/redeem")
            ->assertStatus(201)
            ->assertHeader('X-Idempotency-Replayed', 'true');

        $this->assertSame(105, $second->json('remaining_points'));
        $this->assertSame(105, (int) $customer->fresh()->points);
        $this->assertSame(1, CustomerVoucher::where('customer_id', $customer->id)->count());

        // Kiểm tra lệnh dọn idempotency:prune xóa key hết hạn và giữ lại key còn hạn
        CustomerIdempotencyKey::create([
            'customer_id' => $customer->id,
            'idempotency_key' => 'expired-key-001',
            'endpoint' => 'POST /api/customer/orders',
            'request_hash' => hash('sha256', 'expired'),
            'response_status' => 201,
            'response_body' => '{}',
            'expires_at' => now()->subMinute(),
        ]);

        Artisan::call('idempotency:prune');

        $this->assertDatabaseMissing('customer_idempotency_keys', ['idempotency_key' => 'expired-key-001']);
        $this->assertDatabaseHas('customer_idempotency_keys', ['idempotency_key' => $key]);
    }

    public function test_idempotency_key_is_released_after_422_error_so_customer_can_retry_and_then_replays_after_201(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $table = DiningTable::where('table_number', 1)->firstOrFail();
        $pastry = Product::where('name', 'Bánh Tiramisu cacao')->firstOrFail();

        Sanctum::actingAs($customer);
        $key = '33333333-3333-4333-8333-333333333333';

        // Lần 1: Lỗi 422 (sai QR bàn) -> key KHÔNG được lưu lại, cho phép khách thử lại ngay với cùng key
        $this->withHeader('Idempotency-Key', $key)
            ->postJson('/api/customer/orders', [
                'order_type' => 'dine_in',
                'qr_token' => 'INVALID_QR_TOKEN',
                'payment_method' => 'vietqr',
                'items' => [
                    ['product_id' => $pastry->id, 'quantity' => 1, 'option_ids' => []],
                ],
            ])
            ->assertStatus(422);

        $this->assertDatabaseMissing('customer_idempotency_keys', ['idempotency_key' => $key]);
        $this->assertSame(0, Order::count());

        // Lần 2: Sửa QR đúng và gửi lại với CHÍNH key đó -> tạo đơn 201 thành công
        $validPayload = [
            'order_type' => 'dine_in',
            'qr_token' => $table->qr_token,
            'payment_method' => 'vietqr',
            'items' => [
                ['product_id' => $pastry->id, 'quantity' => 1, 'option_ids' => []],
            ],
        ];

        $second = $this->withHeader('Idempotency-Key', $key)
            ->postJson('/api/customer/orders', $validPayload)
            ->assertStatus(201);

        $createdOrderId = $second->json('order.id');
        $this->assertDatabaseHas('customer_idempotency_keys', ['idempotency_key' => $key]);
        $this->assertSame(1, Order::count());

        // Lần 3: Bấm trùng sau khi đã thành công -> trả cùng kết quả, không tạo đơn thứ hai
        $third = $this->withHeader('Idempotency-Key', $key)
            ->postJson('/api/customer/orders', $validPayload)
            ->assertStatus(201)
            ->assertHeader('X-Idempotency-Replayed', 'true');

        $this->assertSame($createdOrderId, $third->json('order.id'));
        $this->assertSame(1, Order::count());
    }

    public function test_redeem_idempotency_key_is_released_after_422_insufficient_points_and_succeeds_on_retry(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm
        $voucher50 = Voucher::where('code', 'FREE_TDCS')->firstOrFail(); // 50 điểm
        $customer->forceFill(['points' => 10])->save(); // Không đủ điểm -> 422

        Sanctum::actingAs($customer->fresh());
        $key = '44444444-4444-4444-8444-444444444444';

        $this->withHeader('Idempotency-Key', $key)
            ->postJson("/api/customer/vouchers/{$voucher50->id}/redeem")
            ->assertStatus(422);

        $this->assertDatabaseMissing('customer_idempotency_keys', ['idempotency_key' => $key]);
        $this->assertSame(0, CustomerVoucher::where('customer_id', $customer->id)->count());

        // Cộng lại điểm đủ và thử lại với cùng key -> 201
        $customer->forceFill(['points' => 60])->save();
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($customer->fresh());

        $this->withHeader('Idempotency-Key', $key)
            ->postJson("/api/customer/vouchers/{$voucher50->id}/redeem")
            ->assertStatus(201)
            ->assertJsonPath('remaining_points', 10);

        $this->assertSame(1, CustomerVoucher::where('customer_id', $customer->id)->count());

        // Gửi trùng sau thành công -> replay, không trừ điểm lần 2
        $this->withHeader('Idempotency-Key', $key)
            ->postJson("/api/customer/vouchers/{$voucher50->id}/redeem")
            ->assertStatus(201)
            ->assertHeader('X-Idempotency-Replayed', 'true')
            ->assertJsonPath('remaining_points', 10);

        $this->assertSame(1, CustomerVoucher::where('customer_id', $customer->id)->count());
    }

    public function test_trust_proxies_config_isolates_throttle_per_forwarded_client_ip(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1']);

        $forwardedFirst = [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.50',
        ];

        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables($forwardedFirst)
                ->postJson('/api/customer/login', [
                    'phone' => '0901234567',
                    'password' => 'wrong-pass',
                ])
                ->assertStatus(422);
        }

        // Cùng IP proxy 127.0.0.1 nhưng X-Forwarded-For 203.0.113.50 đã chạm ngưỡng -> 429
        $this->withServerVariables($forwardedFirst)
            ->postJson('/api/customer/login', [
                'phone' => '0901234567',
                'password' => 'wrong-pass',
            ])
            ->assertStatus(429);

        // Khách khác đi qua cùng proxy 127.0.0.1 (X-Forwarded-For 203.0.113.51) KHÔNG bị 429 oan
        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.51',
        ])
            ->postJson('/api/customer/login', [
                'phone' => '0901234567',
                'password' => 'wrong-pass',
            ])
            ->assertStatus(422);
    }
}

