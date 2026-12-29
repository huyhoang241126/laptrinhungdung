<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Stage3CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_ping_endpoint_is_public_and_returns_200(): void
    {
        $this->getJson('/api/ping')
            ->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('service', 'coffee-shop-api-v2');
    }

    public function test_customer_auth_profile_and_role_isolation_security(): void
    {
        // 1. Đăng ký tài khoản mới
        $regRes = $this->postJson('/api/customer/register', [
            'name' => 'Khách Hàng Mới',
            'phone' => '0987654321',
            'password' => 'secret123',
        ])->assertStatus(201);

        $this->assertNotEmpty($regRes->json('token'));
        $this->assertSame(0, $regRes->json('customer.points'));

        // 2. Đăng nhập thành công
        $loginRes = $this->postJson('/api/customer/login', [
            'phone' => '0901234567',
            'password' => '123456',
        ])->assertStatus(200);

        $token = $loginRes->json('token');
        $this->assertNotEmpty($token);

        // 3. Xem & cập nhật tên trên profile hợp lệ
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/customer/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.phone', '0901234567');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/customer/profile', [
                'name' => 'Lê Minh Hoàng Updated',
            ])->assertStatus(200)
            ->assertJsonPath('data.name', 'Lê Minh Hoàng Updated');

        // 4. Khách cố tình gửi 'points' để gian lận điểm -> bị chặn 403
        $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson('/api/customer/profile', [
                'name' => 'Hacker',
                'points' => 99999,
            ])->assertStatus(403);

        // 5. Token của Staff cố gọi vào /api/customer/profile -> bị chặn 403
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        Sanctum::actingAs($staff);
        $this->getJson('/api/customer/profile')->assertStatus(403);

        // 6. Khách bị khóa ('locked') gọi API bị chặn 403 và thu hồi token
        $lockedCustomer = Customer::where('phone', '0987654321')->firstOrFail();
        $lockedToken = $lockedCustomer->createToken('customer-mobile')->plainTextToken;
        $lockedCustomer->update(['status' => 'locked']);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', "Bearer {$lockedToken}")
            ->getJson('/api/customer/profile')
            ->assertStatus(403);

        $this->assertSame(0, $lockedCustomer->tokens()->count());
    }

    public function test_verify_qr_and_catalog_products_best_seller_and_relative_image_path(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        Sanctum::actingAs($customer);

        $table = DiningTable::where('table_number', 2)->firstOrFail();

        // 1. Verify QR với tiền tố COFFEE_QR|
        $this->getJson('/api/customer/tables/verify-qr?token='.urlencode('COFFEE_QR|'.$table->qr_token))
            ->assertStatus(200)
            ->assertJsonPath('data.table_number', 2);

        // 2. Verify QR với token thuần
        $this->getJson('/api/customer/tables/verify-qr?token='.urlencode($table->qr_token))
            ->assertStatus(200)
            ->assertJsonPath('data.table_id', $table->id);

        // 3. Verify QR sai token -> 422
        $this->getJson('/api/customer/tables/verify-qr?token=WRONG_TOKEN_999')
            ->assertStatus(422)
            ->assertJsonMissingPath('qr_token')
            ->assertJsonMissingPath('data.qr_token');

        // 4. Kiểm tra danh mục & sản phẩm (best-seller fallback 4 món, lọc category & search, image_path tương đối)
        $this->getJson('/api/customer/categories')
            ->assertStatus(200)
            ->assertJsonCount(7, 'data');

        $prodSample = Product::firstOrFail();
        $prodSample->update(['image_path' => 'products/sample-latte.jpg']);

        $allProdRes = $this->getJson('/api/customer/products')->assertStatus(200);
        $items = collect($allProdRes->json('data'));
        $this->assertCount(50, $items);
        $this->assertCount(4, $items->where('is_best_seller', true));

        $sampleInJson = $items->firstWhere('id', $prodSample->id);
        $this->assertSame('products/sample-latte.jpg', $sampleInJson['image_path']);
        $this->assertTrue($sampleInJson['has_image']);

        $cat = Category::where('name', 'Cà phê')->firstOrFail();
        $this->getJson("/api/customer/products?category_id={$cat->id}&search=sữa")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Cà phê sữa đá');
    }

    public function test_redeem_voucher_and_prepaid_vietqr_order_confirm_transfer_ownership_and_cancel_refund(): void
    {
        $customer1 = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm
        $customer2 = Customer::where('phone', '0912345678')->firstOrFail(); // 120 điểm
        $table = DiningTable::where('table_number', 3)->firstOrFail();
        $coldBrew = Product::where('name', 'Cold Brew cam sả')->firstOrFail(); // 45.000đ
        $voucher15k = Voucher::where('code', 'GIAM15K')->firstOrFail(); // 15 điểm

        Sanctum::actingAs($customer1);

        // 1. Đổi voucher GIAM15K
        $redeemRes = $this->postJson("/api/customer/vouchers/{$voucher15k->id}/redeem")
            ->assertStatus(201)
            ->assertJsonPath('remaining_points', 35);

        $customerVoucherId = $redeemRes->json('customer_voucher.id');

        // Kiểm tra xuất hiện trong my-vouchers?status=unused
        $this->getJson('/api/customer/my-vouchers?status=unused')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $customerVoucherId);

        // 2. Đặt đơn trả trước VietQR kèm voucher GIAM15K (45.000đ - 15.000đ = 30.000đ)
        $orderRes = $this->postJson('/api/customer/orders', [
            'qr_token' => 'COFFEE_QR|'.$table->qr_token,
            'customer_voucher_id' => $customerVoucherId,
            'items' => [
                ['product_id' => $coldBrew->id, 'quantity' => 1, 'note' => 'Ít đá'],
            ],
        ])->assertStatus(201);

        $orderId = $orderRes->json('order.id');
        $this->assertSame(30000, $orderRes->json('order.final_amount'));
        $this->assertStringContainsString('img.vietqr.io', $orderRes->json('vietqr.qr_url'));

        // 3. Khách báo đã chuyển khoản
        $this->postJson("/api/customer/orders/{$orderId}/confirm-transfer")
            ->assertStatus(200)
            ->assertJsonPath('order.payment_status', 'pending_verification');

        // 4. Xem chi tiết đơn (vẫn còn vietqr khi chưa paid)
        $this->getJson("/api/customer/orders/{$orderId}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $orderId);

        // 5. Khách hàng khác cố xem trộm đơn -> bị chặn 403
        Sanctum::actingAs($customer2);
        $this->getJson("/api/customer/orders/{$orderId}")
            ->assertStatus(403);

        // 6. Chủ đơn hủy đơn khi chưa được duyệt paid -> hoàn lại voucher về 'unused'
        Sanctum::actingAs($customer1);
        $this->postJson("/api/customer/orders/{$orderId}/cancel", [
            'reason' => 'Muốn đổi món khác',
        ])->assertStatus(200)
            ->assertJsonPath('order.status', 'cancelled');

        $this->getJson('/api/customer/my-vouchers?status=unused')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_zero_vnd_free_item_voucher_order_auto_pays_immediately_without_vietqr(): void
    {
        $customer = Customer::where('phone', '0912345678')->firstOrFail(); // 120 điểm
        $table = DiningTable::where('table_number', 5)->firstOrFail();
        $freeVoucher = Voucher::where('code', 'FREE_TDCS')->firstOrFail(); // 50 điểm - Trà đào cam sả 0đ

        Sanctum::actingAs($customer);

        $redeemRes = $this->postJson("/api/customer/vouchers/{$freeVoucher->id}/redeem")
            ->assertStatus(201);
        $cvId = $redeemRes->json('customer_voucher.id');

        $orderRes = $this->postJson('/api/customer/orders', [
            'qr_token' => $table->qr_token,
            'customer_voucher_id' => $cvId,
            'items' => [],
        ])->assertStatus(201);

        $this->assertSame(0, $orderRes->json('order.final_amount'));
        $this->assertSame('paid', $orderRes->json('order.payment_status'));
        $this->assertNull($orderRes->json('vietqr'));
        $this->assertSame('Trà đào cam sả', $orderRes->json('order.items.0.product_name'));
    }

    public function test_verify_qr_rejects_manual_table_number_when_flag_disabled_and_allows_when_enabled(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        Sanctum::actingAs($customer);

        $table = DiningTable::where('table_number', 4)->firstOrFail();

        // Mặc định trong config/cafe.php là false
        $this->assertFalse((bool) config('cafe.allow_manual_table'));

        // 1. Khi cờ ALLOW_MANUAL_TABLE tắt -> từ chối table_number với 422 và KHÔNG trả qr_token
        config(['cafe.allow_manual_table' => false]);
        $deniedRes = $this->getJson('/api/customer/tables/verify-qr?table_number=4')
            ->assertStatus(422)
            ->assertJsonMissingPath('qr_token')
            ->assertJsonMissingPath('data.qr_token');

        $this->assertStringNotContainsString($table->qr_token, $deniedRes->getContent());

        // 2. Khi cờ ALLOW_MANUAL_TABLE bật -> chấp nhận table_number và trả thông tin bàn
        config(['cafe.allow_manual_table' => true]);
        $this->getJson('/api/customer/tables/verify-qr?table_number=4')
            ->assertStatus(200)
            ->assertJsonPath('data.table_id', $table->id)
            ->assertJsonPath('data.table_number', 4)
            ->assertJsonPath('data.qr_token', $table->qr_token);
    }

    public function test_verify_qr_route_is_throttled(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        Sanctum::actingAs($customer);

        $table = DiningTable::where('table_number', 1)->firstOrFail();
        $url = '/api/customer/tables/verify-qr?token='.urlencode('COFFEE_QR|'.$table->qr_token);

        for ($i = 0; $i < 30; $i++) {
            $this->getJson($url)->assertStatus(200);
        }

        $this->getJson($url)->assertStatus(429);
    }
}

