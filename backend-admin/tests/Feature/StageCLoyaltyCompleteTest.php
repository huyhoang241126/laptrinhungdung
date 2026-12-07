<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\PointTransaction;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Services\LoyaltyService;
use App\Services\PrepaidOrderService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StageCLoyaltyCompleteTest extends TestCase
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

    /**
     * Bất biến bắt buộc: Với MỌI khách hàng trong bảng customers,
     * tổng có dấu SUM(point_transactions.points) phải luôn bằng chính xác customers.points.
     */
    private function assertLedgerInvariantForAllCustomers(): void
    {
        $customers = Customer::orderBy('id')->get();
        $this->assertNotEmpty($customers);

        foreach ($customers as $c) {
            $sum = (int) PointTransaction::where('customer_id', $c->id)->sum('points');
            $this->assertSame(
                $sum,
                (int) $c->points,
                "Vi phạm bất biến sổ cái của khách #{$c->id} ({$c->phone}): SUM={$sum} khác points={$c->points}"
            );
        }
    }

    public function test_all_point_mutation_paths_write_transactions_require_admin_reason_and_preserve_sum_invariant(): void
    {
        // 1. Ngay sau khi Seed: mọi khách hàng có điểm > 0 đã có dòng Backfill và khớp bất biến
        $this->assertLedgerInvariantForAllCustomers();

        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $customer = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm (Đồng x1.0)
        $table1 = DiningTable::where('table_number', 1)->firstOrFail();
        $table2 = DiningTable::where('table_number', 2)->firstOrFail();
        $coldBrew = Product::where('name', 'Cold Brew cam sả')->firstOrFail(); // 45.000đ
        $voucher15k = Voucher::where('code', 'GIAM15K')->firstOrFail(); // 15 điểm

        $prepaid = app(PrepaidOrderService::class);
        $loyalty = app(LoyaltyService::class);

        // 2. Đường Đổi quà (redeem): 50 -> 35 điểm, nhưng lifetime_points giữ nguyên 50
        $cv = $loyalty->redeemVoucher($customer, $voucher15k->id);
        $this->assertSame(35, $customer->fresh()->points);
        $this->assertSame(50, $customer->fresh()->lifetime_points);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $customer->id,
            'type' => 'redeem',
            'points' => -15,
            'voucher_id' => $voucher15k->id,
        ]);

        // 3. Đường Tích điểm đơn trả trước (earn): 2 ly Cold Brew = 90k -> +9 điểm (points: 44, lifetime: 59)
        $orderPrepaid = $prepaid->createCustomerOrder($customer->fresh(), $table1->qr_token, [
            ['product_id' => $coldBrew->id, 'quantity' => 2],
        ])['order'];
        $paidPrepaid = $prepaid->confirmPayment($orderPrepaid, $staff);
        $this->assertSame(44, $customer->fresh()->points);
        $this->assertSame(59, $customer->fresh()->lifetime_points);

        // 4. Đường POS tại quầy (OrderService::pay): dùng 10 điểm giảm 10k, tích điểm mới
        Sanctum::actingAs($staff);
        $posOpen = $this->postJson('/api/orders', ['table_id' => $table2->id])->assertStatus(201);
        $posOrderId = $posOpen->json('data.id');
        $this->postJson("/api/orders/{$posOrderId}/items", [
            'product_id' => $coldBrew->id,
            'quantity' => 2, // 90.000đ
        ])->assertStatus(200);
        $this->postJson("/api/orders/{$posOrderId}/pay", [
            'payment_method' => 'cash',
            'amount_received' => 100000,
            'customer_id' => $customer->id,
            'points_redeemed' => 10, // còn 80.000đ -> +8 điểm
        ])->assertStatus(200);

        // 44 - 10 + 8 = 42 điểm; lifetime: 59 + 8 = 67 điểm
        $this->assertSame(42, $customer->fresh()->points);
        $this->assertSame(67, $customer->fresh()->lifetime_points);

        // 5. Đường Hoàn tiền (refund): hoàn đơn prepaid (+9 điểm trước đó) -> trừ 9 điểm cả points lẫn lifetime_points
        $prepaid->refundPaidOrder($paidPrepaid, $staff, 'Khách đổi ý hủy đơn');
        $this->assertSame(33, $customer->fresh()->points);
        $this->assertSame(58, $customer->fresh()->lifetime_points);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $customer->id,
            'type' => 'refund',
            'points' => -9,
            'order_id' => $paidPrepaid->id,
        ]);

        // 6. Web Admin điều chỉnh điểm KHÔNG nhập lý do -> bị từ chối lỗi points_reason
        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'name' => $customer->name,
                'phone' => $customer->phone,
                'points' => 60,
                'points_reason' => '',
            ])
            ->assertSessionHasErrors('points_reason');

        // 7. Web Admin điều chỉnh điểm CÓ nhập lý do -> thành công và ghi admin_adjust (+27 điểm -> 60)
        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'name' => $customer->name,
                'phone' => $customer->phone,
                'points' => 60,
                'points_reason' => 'Tặng điểm tri ân khách hàng thân thiết',
            ])
            ->assertRedirect();
        $this->assertSame(60, $customer->fresh()->points);

        // 8. Trang Lịch sử điểm trên Web Admin & API Mobile hiển thị đầy đủ
        $this->actingAs($admin)
            ->get(route('admin.customers.points', $customer->id))
            ->assertStatus(200)
            ->assertSee('Đối soát sổ cái: SUM = 60 điểm / Số dư = 60 điểm')
            ->assertSee('Tặng điểm tri ân khách hàng thân thiết');

        Sanctum::actingAs($customer->fresh());
        $this->getJson('/api/customer/point-transactions')
            ->assertStatus(200)
            ->assertJsonPath('summary.points', 60);

        $this->assertLedgerInvariantForAllCustomers();
    }

    public function test_membership_tiers_bronze_silver_gold_and_point_multipliers(): void
    {
        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $customer = Customer::where('phone', '0945678901')->firstOrFail(); // 0 điểm -> Hạng Đồng (x1.0)
        $product = Product::where('name', 'Cà phê đen đá')->firstOrFail(); // 25.000đ -> 4 ly = 100.000đ (base 10 điểm)
        $voucher15k = Voucher::where('code', 'GIAM15K')->firstOrFail();

        $prepaid = app(PrepaidOrderService::class);
        $loyalty = app(LoyaltyService::class);

        // 1. Hạng Đồng (lifetime = 0 < 100, x1.0): đơn 100.000đ -> +10 điểm
        $o1 = $prepaid->createCustomerOrder($customer, null, [['product_id' => $product->id, 'quantity' => 4]], null, 'takeaway')['order'];
        $prepaid->confirmPayment($o1, $staff);
        $this->assertSame(10, $customer->fresh()->points);
        $this->assertSame('Đồng', $loyalty->resolveTierInfo($customer->fresh()->lifetime_points)['name']);

        // 2. Nâng điểm trọn đời lên 110 (>= 100 -> Hạng Bạc x1.2); dù khách đổi voucher 15 điểm vẫn giữ Hạng Bạc!
        $loyalty->applyPointDelta($customer->fresh(), 'admin_adjust', 100, 'Cộng điểm sự kiện lên Bạc', null, null, $admin->id);
        $loyalty->redeemVoucher($customer->fresh(), $voucher15k->id); // points còn 95, nhưng lifetime vẫn = 110!
        $this->assertSame(95, $customer->fresh()->points);
        $this->assertSame(110, $customer->fresh()->lifetime_points);
        $this->assertSame('Bạc', $loyalty->resolveTierInfo($customer->fresh()->lifetime_points)['name']);

        // Đơn 100.000đ ở Hạng Bạc (x1.2) -> nhận 12 điểm!
        $o2 = $prepaid->createCustomerOrder($customer->fresh(), null, [['product_id' => $product->id, 'quantity' => 4]], null, 'takeaway')['order'];
        $paidO2 = $prepaid->confirmPayment($o2, $staff);
        $this->assertSame(12, $paidO2->points_earned);

        // 3. Nâng điểm trọn đời vượt 300 -> Hạng Vàng (x1.5): đơn 100.000đ -> nhận 15 điểm!
        $loyalty->applyPointDelta($customer->fresh(), 'admin_adjust', 200, 'Cộng điểm lên Hạng Vàng', null, null, $admin->id);
        $this->assertSame('Vàng', $loyalty->resolveTierInfo($customer->fresh()->lifetime_points)['name']);

        $o3 = $prepaid->createCustomerOrder($customer->fresh(), null, [['product_id' => $product->id, 'quantity' => 4]], null, 'takeaway')['order'];
        $paidO3 = $prepaid->confirmPayment($o3, $staff);
        $this->assertSame(15, $paidO3->points_earned);

        Sanctum::actingAs($customer->fresh());
        $this->getJson('/api/customer/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.tier.code', 'gold')
            ->assertJsonPath('data.tier.name', 'Vàng')
            ->assertJsonPath('data.tier.multiplier', 1.5);

        $this->assertLedgerInvariantForAllCustomers();
    }

    public function test_voucher_limits_expiration_rejection_and_expired_status_in_wallet(): void
    {
        $customer1 = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm
        $customer2 = Customer::where('phone', '0912345678')->firstOrFail(); // 120 điểm
        $customer3 = Customer::where('phone', '0923456789')->firstOrFail(); // 30 điểm
        $product = Product::where('name', 'Cold Brew cam sả')->firstOrFail(); // 45.000đ

        Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00'));

        // Tạo voucher giới hạn tổng 2 lượt, tối đa 1 lượt/khách, hiệu lực 5 ngày sau khi đổi
        $limitedVoucher = Voucher::create([
            'code' => 'FLASH_SALE_20K',
            'name' => 'Flash Sale giảm 20k',
            'type' => 'fixed',
            'discount_value' => 20000,
            'points_required' => 10,
            'min_order_amount' => 30000,
            'starts_at' => Carbon::parse('2026-11-30 08:00:00'),
            'valid_days' => 5,
            'usage_limit_total' => 2,
            'per_customer_limit' => 1,
            'is_active' => true,
        ]);

        // 1. Khách 1 đổi lần 1 thành công
        Sanctum::actingAs($customer1);
        $redeem1 = $this->postJson("/api/customer/vouchers/{$limitedVoucher->id}/redeem")
            ->assertStatus(201);
        $cv1Id = $redeem1->json('customer_voucher.id');

        // 2. Khách 1 cố đổi lần 2 -> bị chặn 422 do vượt per_customer_limit = 1
        $this->postJson("/api/customer/vouchers/{$limitedVoucher->id}/redeem")
            ->assertStatus(422);

        // 3. Khách 2 đổi suất thứ 2 thành công
        Sanctum::actingAs($customer2);
        $this->postJson("/api/customer/vouchers/{$limitedVoucher->id}/redeem")
            ->assertStatus(201);

        // 4. Khách 3 cố đổi suất thứ 3 -> bị chặn 422 do hết usage_limit_total = 2
        Sanctum::actingAs($customer3);
        $this->postJson("/api/customer/vouchers/{$limitedVoucher->id}/redeem")
            ->assertStatus(422);

        // 5. Sau 6 ngày (vượt quá valid_days = 5): mã trong ví Khách 1 chuyển thành "Hết hạn" và bị từ chối khi áp vào đơn
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00'));
        Sanctum::actingAs($customer1->fresh());

        $this->getJson('/api/customer/my-vouchers?status=expired')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $cv1Id)
            ->assertJsonPath('data.0.status', 'expired')
            ->assertJsonPath('data.0.status_label', 'Hết hạn');

        $this->postJson('/api/customer/orders', [
            'order_type' => 'takeaway',
            'customer_voucher_id' => $cv1Id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['customer_voucher_id']);

        $this->assertLedgerInvariantForAllCustomers();
    }

    public function test_birthday_voucher_command_grants_only_once_per_year(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();

        Sanctum::actingAs($customer);
        $this->putJson('/api/customer/profile', [
            'name' => $customer->name,
            'birthday' => '2001-11-30',
        ])->assertStatus(200)
            ->assertJsonPath('data.birthday', '2001-11-30');

        // Chạy lần 1 đúng ngày sinh nhật 30/11/2026 -> được tặng 1 voucher vào ví, không trừ điểm
        Artisan::call('loyalty:grant-birthday-vouchers', ['--date' => '2026-11-30']);
        $this->assertSame(1, $customer->fresh()->customerVouchers()->count());
        $this->assertSame(50, $customer->fresh()->points);

        // Chạy lại lần 2 trong cùng năm 2026 -> KHÔNG tặng trùng lần 2
        Artisan::call('loyalty:grant-birthday-vouchers', ['--date' => '2026-11-30']);
        $this->assertSame(1, $customer->fresh()->customerVouchers()->count());

        // Sang sinh nhật năm sau 30/11/2027 -> được tặng tiếp 1 voucher mới
        Artisan::call('loyalty:grant-birthday-vouchers', ['--date' => '2027-11-30']);
        $this->assertSame(2, $customer->fresh()->customerVouchers()->count());

        $this->assertLedgerInvariantForAllCustomers();
    }
}

