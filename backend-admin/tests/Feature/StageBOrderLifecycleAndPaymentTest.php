<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Setting;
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

class StageBOrderLifecycleAndPaymentTest extends TestCase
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

    public function test_expire_unpaid_command_cancels_expired_orders_restores_voucher_and_releases_table(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm
        $table = DiningTable::where('table_number', 1)->firstOrFail();
        $product = Product::where('name', 'Cold Brew cam sả')->firstOrFail(); // 45.000đ
        $voucher15k = Voucher::where('code', 'GIAM15K')->firstOrFail();

        $cv = app(LoyaltyService::class)->redeemVoucher($customer, $voucher15k->id);

        Carbon::setTestNow(Carbon::parse('2026-11-30 09:00:00'));

        Sanctum::actingAs($customer->fresh());
        $res = $this->postJson('/api/customer/orders', [
            'qr_token' => $table->qr_token,
            'customer_voucher_id' => $cv->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertStatus(201);

        $orderId = $res->json('order.id');
        $this->assertNotNull($res->json('order.expires_at'));
        $this->assertSame('used', $cv->fresh()->status);

        // Giả lập bàn đang bận bởi đơn này
        $table->update(['status' => 'occupied']);

        // Sau 5 phút (chưa tới hạn 10 phút) -> command KHÔNG hủy
        Carbon::setTestNow(Carbon::parse('2026-11-30 09:05:00'));
        Artisan::call('orders:expire-unpaid');
        $this->assertSame('pending', Order::findOrFail($orderId)->status);
        $this->assertSame('used', $cv->fresh()->status);

        // Sau 11 phút (đã quá hạn expires_at = 09:10:00) -> command tự hủy, hoàn voucher và trả bàn trống
        Carbon::setTestNow(Carbon::parse('2026-11-30 09:11:00'));
        Artisan::call('orders:expire-unpaid');

        $expiredOrder = Order::findOrFail($orderId);
        $this->assertSame('cancelled', $expiredOrder->status);
        $this->assertSame('cancelled', $expiredOrder->preparation_status);
        $this->assertSame('Quá hạn thanh toán', $expiredOrder->cancel_reason);
        $this->assertSame('unused', $cv->fresh()->status);
        $this->assertNull($cv->fresh()->order_id);
        $this->assertSame('empty', $table->fresh()->status);
    }

    public function test_pending_cash_order_uses_separate_longer_expiry_from_vietqr(): void
    {
        Setting::setValue('unpaid_order_expire_minutes', '10', 'operations');
        Setting::setValue('cash_order_expire_minutes', '60', 'operations');

        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $product = Product::where('name', 'Cà phê sữa đá')->firstOrFail();

        Carbon::setTestNow(Carbon::parse('2026-11-30 09:00:00'));
        Sanctum::actingAs($customer);

        $vietqrOrderId = $this->postJson('/api/customer/orders', [
            'order_type' => 'takeaway',
            'payment_method' => 'vietqr',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(201)->json('order.id');

        $cashOrderId = $this->postJson('/api/customer/orders', [
            'order_type' => 'takeaway',
            'payment_method' => 'pending_cash',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(201)->json('order.id');

        // Sau 15 phút: đơn VietQR (hạn 10 phút) đã bị hủy, còn đơn Tiền mặt tại quầy (hạn 60 phút) vẫn giữ nguyên pending
        Carbon::setTestNow(Carbon::parse('2026-11-30 09:15:00'));
        Artisan::call('orders:expire-unpaid');

        $this->assertSame('cancelled', Order::findOrFail($vietqrOrderId)->status);
        $this->assertSame('pending', Order::findOrFail($cashOrderId)->status);

        // Sau 61 phút: đơn Tiền mặt quá hạn 60 phút mới tự động hủy
        Carbon::setTestNow(Carbon::parse('2026-11-30 10:01:00'));
        Artisan::call('orders:expire-unpaid');

        $this->assertSame('cancelled', Order::findOrFail($cashOrderId)->status);
        $this->assertSame('Quá hạn thanh toán', Order::findOrFail($cashOrderId)->cancel_reason);
    }

    public function test_race_condition_customer_confirms_transfer_just_as_expire_command_runs(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $table = DiningTable::where('table_number', 2)->firstOrFail();
        $product = Product::where('name', 'Cà phê sữa đá')->firstOrFail();

        Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00'));
        $created = app(PrepaidOrderService::class)->createCustomerOrder(
            $customer,
            $table->qr_token,
            [['product_id' => $product->id, 'quantity' => 1]]
        );
        $order = $created['order'];

        // Thời gian vừa chạm mốc hết hạn 10:10:01 -> Scheduler đã quét thấy orderId trong danh sách candidateIds
        Carbon::setTestNow(Carbon::parse('2026-11-30 10:10:01'));
        $candidateIds = Order::where('status', 'pending')
            ->where('payment_status', 'unpaid')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->pluck('id')
            ->all();
        $this->assertContains($order->id, $candidateIds);

        // ĐÚNG LÚC ĐÓ khách bấm "Tôi đã chuyển khoản" hoàn tất trước khi hàm khóa dòng của command chạy
        Sanctum::actingAs($customer);
        $this->postJson("/api/customer/orders/{$order->id}/confirm-transfer")
            ->assertStatus(200)
            ->assertJsonPath('order.payment_status', 'pending_verification');

        // Command chạy bước expireSingleUnpaidOrder với candidateId vừa lấy trước đó -> BẮT BUỘC BỎ QUA, không được hủy nhầm!
        $didExpire = app(PrepaidOrderService::class)->expireSingleUnpaidOrder($order->id, now());
        $this->assertFalse($didExpire);

        Artisan::call('orders:expire-unpaid');

        $freshOrder = $order->fresh();
        $this->assertSame('pending', $freshOrder->status);
        $this->assertSame('pending_verification', $freshOrder->payment_status);
        $this->assertNull($freshOrder->cancel_reason);
    }

    public function test_pending_cash_order_requires_sufficient_cash_and_calculates_change_amount(): void
    {
        $customer = Customer::where('phone', '0945678901')->firstOrFail(); // 0 điểm
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $table = DiningTable::where('table_number', 3)->firstOrFail();
        $product = Product::where('name', 'Cold Brew cam sả')->firstOrFail(); // 45.000đ

        Sanctum::actingAs($customer);
        $res = $this->postJson('/api/customer/orders', [
            'order_type' => 'dine_in',
            'qr_token' => $table->qr_token,
            'payment_method' => 'pending_cash',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertStatus(201);

        $orderId = $res->json('order.id');
        $this->assertSame('unpaid', $res->json('order.payment_status'));
        $this->assertSame('pending_cash', $res->json('order.payment_method'));
        $this->assertNull($res->json('vietqr'));

        // Nhân viên nhập tiền khách đưa thiếu (40.000đ < 45.000đ) -> bị từ chối 422
        $this->actingAs($staff)
            ->postJson(route('admin.barista.confirm-payment', $orderId), [
                'amount_received' => 40000,
            ])
            ->assertStatus(422);

        // Nhân viên nhập tiền khách đưa 100.000đ -> thu thành công, tiền thừa = 55.000đ, cộng +4 điểm
        $this->actingAs($staff)
            ->postJson(route('admin.barista.confirm-payment', $orderId), [
                'amount_received' => 100000,
            ])
            ->assertStatus(200)
            ->assertJsonPath('change_amount', 55000)
            ->assertJsonPath('order.payment_status', 'paid')
            ->assertJsonPath('order.payment_method', 'cash');

        $paidOrder = Order::with('payment')->findOrFail($orderId);
        $this->assertSame('cash', $paidOrder->payment->payment_method);
        $this->assertSame(100000, $paidOrder->payment->amount_received);
        $this->assertSame(55000, $paidOrder->payment->change_amount);
        $this->assertSame(4, $customer->fresh()->points);
    }

    public function test_takeaway_order_without_table_qr_and_daily_queue_number_reset(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $product = Product::where('name', 'Trà đào cam sả')->firstOrFail();

        Sanctum::actingAs($customer);

        // 1. Dine-in không gửi qr_token -> 422
        $this->postJson('/api/customer/orders', [
            'order_type' => 'dine_in',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422);

        // 2. Ngày 30/11: Tạo 2 đơn takeaway không cần qr_token -> queue_number = 1, 2 và table_id = null
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:30:00'));

        $order1 = $this->postJson('/api/customer/orders', [
            'order_type' => 'takeaway',
            'payment_method' => 'vietqr',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $order2 = $this->postJson('/api/customer/orders', [
            'order_type' => 'takeaway',
            'payment_method' => 'pending_cash',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $this->assertSame('takeaway', $order1->json('order.order_type'));
        $this->assertNull($order1->json('order.table'));
        $this->assertSame(1, $order1->json('order.queue_number'));
        $this->assertSame(2, $order2->json('order.queue_number'));

        // 3. Qua ngày mới 01/12 -> queue_number tự động reset về 1
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:05:00'));

        $orderNextDay = $this->postJson('/api/customer/orders', [
            'order_type' => 'takeaway',
            'payment_method' => 'vietqr',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $this->assertSame(1, $orderNextDay->json('order.queue_number'));
    }

    public function test_refund_paid_order_claws_back_points_without_negative_balance_restores_voucher_and_blocks_double_refund(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $table = DiningTable::where('table_number', 5)->firstOrFail();
        $product = Product::where('name', 'Sinh tố dâu tây Đà Lạt')->firstOrFail(); // 49.000đ
        $voucher15k = Voucher::where('code', 'GIAM15K')->firstOrFail(); // 15 điểm

        $loyalty = app(LoyaltyService::class);
        $prepaid = app(PrepaidOrderService::class);

        // Đổi voucher (còn 35 điểm), đặt 2 ly = 98k - 15k = 83k -> thanh toán được cộng +8 điểm (thành 43 điểm)
        $cv = $loyalty->redeemVoucher($customer, $voucher15k->id);
        $created = $prepaid->createCustomerOrder(
            $customer->fresh(),
            $table->qr_token,
            [['product_id' => $product->id, 'quantity' => 2]],
            $cv->id
        );
        $paidOrder = $prepaid->confirmPayment($created['order'], $staff);
        $this->assertSame(8, $paidOrder->points_earned);
        $this->assertSame(43, $customer->fresh()->points);

        // Giả lập khách đã tiêu gần hết điểm (trừ 40 điểm qua LoyaltyService), chỉ còn 3 điểm trước khi đơn bị hoàn tiền
        $loyalty->setTargetPointsByAdmin($customer->fresh(), 3, 'Giả lập khách đã dùng điểm trước khi hoàn đơn', $staff);

        // Khách cố gọi API hoàn tiền của nhân viên -> bị chặn 403
        Sanctum::actingAs($customer->fresh());
        $this->postJson("/api/orders/{$paidOrder->id}/refund", [
            'reason' => 'Khách tự hoàn tiền trái phép',
        ])->assertStatus(403);

        // Nhân viên thực hiện hoàn tiền hợp lệ -> thu hồi tối đa 3 điểm (không bị âm), ghi nhận thiếu 5 điểm, hoàn voucher về unused
        Sanctum::actingAs($staff);
        $this->postJson("/api/orders/{$paidOrder->id}/refund", [
            'reason' => 'Máy xay sinh tố gặp sự cố đột xuất',
        ])->assertStatus(200)
            ->assertJsonPath('data.payment_status', 'refunded')
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.refund.amount', 83000)
            ->assertJsonPath('data.refund.points_clawed_back', 3)
            ->assertJsonPath('data.refund.points_shortfall', 5);

        $this->assertSame(0, $customer->fresh()->points);
        $this->assertSame('unused', $cv->fresh()->status);
        $this->assertSame('empty', $table->fresh()->status);
        $this->assertSame(1, Refund::where('order_id', $paidOrder->id)->count());

        // Chống hoàn tiền lần 2 cho cùng 1 đơn -> bị chặn 422
        $this->postJson("/api/orders/{$paidOrder->id}/refund", [
            'reason' => 'Bấm nhầm hoàn tiền lần 2',
        ])->assertStatus(422);
    }

    public function test_estimated_ready_at_uses_settings_and_cup_labels_route_renders_each_individual_cup(): void
    {
        Setting::setValue('avg_prep_minutes_per_order', '5', 'operations');

        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $table1 = DiningTable::where('table_number', 1)->firstOrFail();
        $table2 = DiningTable::where('table_number', 2)->firstOrFail();
        $cfSuaDa = Product::where('name', 'Cà phê sữa đá')->firstOrFail();
        $traDao = Product::where('name', 'Trà đào cam sả')->firstOrFail();

        $prepaid = app(PrepaidOrderService::class);
        Carbon::setTestNow(Carbon::parse('2026-11-30 14:00:00'));

        // Tạo sẵn 2 đơn đã thanh toán đang nằm ở hàng đợi pha chế (waiting/preparing)
        $ahead1 = $prepaid->createCustomerOrder($customer, $table1->qr_token, [['product_id' => $cfSuaDa->id, 'quantity' => 1]])['order'];
        $prepaid->confirmPayment($ahead1, $staff);

        $ahead2 = $prepaid->createCustomerOrder($customer, $table2->qr_token, [['product_id' => $traDao->id, 'quantity' => 1]])['order'];
        $prepaid->confirmPayment($ahead2, $staff);

        // Đơn thứ 3 đặt lúc 14:00:00 có 2 đơn phía trước x 5 phút = dự kiến xong lúc 14:10:00
        $targetOrder = $prepaid->createCustomerOrder($customer, null, [
            ['product_id' => $cfSuaDa->id, 'quantity' => 2, 'note' => 'Ít sữa'],
            ['product_id' => $traDao->id, 'quantity' => 1],
        ], null, 'takeaway', 'vietqr')['order'];

        $this->assertSame('2026-11-30 14:10:00', $targetOrder->estimated_ready_at?->format('Y-m-d H:i:s'));

        // Kiểm tra route In Tem Dán Ly 50x30mm tách đúng 3 tem ly (Ly 1/3, Ly 2/3, Ly 3/3) và hiển thị MANG ĐI
        $this->actingAs($staff)
            ->get(route('admin.orders.labels', $targetOrder->id))
            ->assertStatus(200)
            ->assertSee('size: 50mm 30mm', false)
            ->assertSee('MANG ĐI')
            ->assertSee('Ly 1/3')
            ->assertSee('Ly 2/3')
            ->assertSee('Ly 3/3')
            ->assertSee('Cà phê sữa đá')
            ->assertSee('Trà đào cam sả');
    }

    public function test_cancelling_second_order_does_not_release_occupied_table_with_completed_order_in_current_session(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $table = DiningTable::where('table_number', 5)->firstOrFail();
        $product = Product::where('name', 'Cà phê sữa đá')->firstOrFail();

        $prepaid = app(PrepaidOrderService::class);

        // 1. Khách ngồi bàn 5 đặt Đơn 1, thanh toán & pha chế xong -> bàn phải giữ trạng thái 'occupied' và có occupied_at
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00'));
        $order1 = $prepaid->createCustomerOrder($customer, $table->qr_token, [['product_id' => $product->id, 'quantity' => 1]])['order'];
        $paid1 = $prepaid->confirmPayment($order1, $staff);
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:05:00'));
        $prepaid->updatePreparationStatus($paid1, 'served', $staff);
        $this->assertSame('occupied', $table->fresh()->status);
        $occupiedAt = $table->fresh()->occupied_at;
        $this->assertNotNull($occupiedAt);

        // Làm mới QR khi bàn đang có khách (làm updated_at tăng lên 10:10:00 nhưng occupied_at vẫn giữ nguyên)
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:10:00'));
        $this->actingAs($staff)->post(route('admin.tables.regenerate-qr', $table->id))->assertRedirect();
        $table->refresh();
        $this->assertSame('occupied', $table->status);
        $this->assertSame($occupiedAt->format('Y-m-d H:i:s'), $table->occupied_at?->format('Y-m-d H:i:s'));

        // 2. Khách tiếp tục đặt thêm Đơn 2 bằng QR mới ở bàn 5 rồi hủy Đơn 2 -> Bàn 5 vẫn đang có khách nên KHÔNG được trả về 'empty'
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:15:00'));
        $order2 = $prepaid->createCustomerOrder($customer, $table->qr_token, [['product_id' => $product->id, 'quantity' => 1]])['order'];
        $prepaid->cancelOrder($order2, 'Khách đổi ý không gọi thêm', $customer);
        $this->assertSame('occupied', $table->fresh()->status);

        // 3. Nhân viên bấm trả bàn trống -> reset occupied_at về null; sang phiên mới, khách mới đặt Đơn 3 rồi hoàn tiền -> bàn PHẢI trả về 'empty'
        Carbon::setTestNow(Carbon::parse('2026-12-01 11:00:00'));
        $this->actingAs($staff)->post(route('admin.tables.release', $table->id))->assertRedirect();
        $this->assertSame('empty', $table->fresh()->status);
        $this->assertNull($table->fresh()->occupied_at);

        Carbon::setTestNow(Carbon::parse('2026-12-01 11:30:00'));
        $order3 = $prepaid->createCustomerOrder($customer, $table->qr_token, [['product_id' => $product->id, 'quantity' => 1]])['order'];
        $paid3 = $prepaid->confirmPayment($order3, $staff);
        $this->assertSame('occupied', $table->fresh()->status);

        Carbon::setTestNow(Carbon::parse('2026-12-01 11:35:00'));
        $prepaid->refundPaidOrder($paid3, $staff, 'Khách hủy đơn mới');
        $this->assertSame('empty', $table->fresh()->status);
        $this->assertNull($table->fresh()->occupied_at);
    }

    public function test_already_occupied_table_is_not_released_when_new_unpaid_order_is_cancelled_or_expires(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $table = DiningTable::where('table_number', 6)->firstOrFail();
        $product = Product::where('name', 'Cà phê sữa đá')->firstOrFail();

        // Giả lập bàn 6 đã có khách ngồi sẵn từ 09:00:00 (ví dụ mở bàn hoặc còn khách tại bàn)
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00'));
        $table->markOccupied(now());
        $this->assertSame('occupied', $table->fresh()->status);

        // Lúc 09:20:00 phát sinh một đơn chưa thanh toán tại bàn 6 rồi bị hủy -> bàn KHÔNG được trả về 'empty'
        $prepaid = app(PrepaidOrderService::class);
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:20:00'));
        $accidentalOrder = $prepaid->createCustomerOrder($customer, $table->qr_token, [['product_id' => $product->id, 'quantity' => 1]])['order'];

        Carbon::setTestNow(Carbon::parse('2026-12-01 09:22:00'));
        $prepaid->cancelOrder($accidentalOrder, 'Quét nhầm đơn mới', $customer);

        $this->assertSame('occupied', $table->fresh()->status);
        $this->assertSame('2026-12-01 09:00:00', $table->fresh()->occupied_at?->format('Y-m-d H:i:s'));
    }
}

