<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffPosWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_staff_and_admin_can_access_pos_page_while_guest_is_redirected(): void
    {
        $this->get(route('admin.pos.index'))
            ->assertRedirect(route('admin.login'));

        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();

        $this->actingAs($staff)
            ->get(route('admin.pos.index'))
            ->assertStatus(200)
            ->assertSee('Bán tại quầy (POS)')
            ->assertSee('Cà phê sữa đá');

        $this->actingAs($admin)
            ->get(route('admin.pos.index'))
            ->assertStatus(200)
            ->assertSee('Bán tại quầy (POS)');
    }

    public function test_staff_can_search_customer_by_phone_without_exposing_voucher_count(): void
    {
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();

        $res = $this->actingAs($staff)
            ->getJson(route('admin.pos.customers.search', ['q' => '091234']))
            ->assertStatus(200)
            ->assertJsonCount(1, 'customers')
            ->assertJsonPath('customers.0.phone', '0912345678')
            ->assertJsonPath('customers.0.name', 'Phạm Thu Hà');

        $first = $res->json('customers.0');
        $this->assertArrayNotHasKey('unused_vouchers_count', $first);
    }

    public function test_cash_counter_order_calculates_server_price_change_queue_points_and_enters_waiting_column(): void
    {
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $customer = Customer::where('phone', '0912345678')->firstOrFail(); // 120 điểm, hạng Bạc x1.2
        $table = DiningTable::where('table_number', 2)->firstOrFail();
        $drink = Product::with('optionGroups.options')->where('name', 'Cà phê sữa đá')->firstOrFail(); // 29.000đ

        $sizeL = $drink->optionGroups->firstWhere('name', 'Chọn Size')->options->firstWhere('name', 'Size L'); // +7.000đ
        $sugar50 = $drink->optionGroups->firstWhere('name', 'Mức đường')->options->firstWhere('name', '50% đường');
        $iceLess = $drink->optionGroups->firstWhere('name', 'Mức đá')->options->firstWhere('name', 'Ít đá');
        $cheese = $drink->optionGroups->firstWhere('name', 'Topping thêm')->options->firstWhere('name', 'Kem cheese'); // +5.000đ

        // 1. Tiền khách đưa thiếu -> chặn 422
        $this->actingAs($staff)
            ->postJson(route('admin.pos.orders.store'), [
                'order_type' => 'dine_in',
                'table_id' => $table->id,
                'customer_id' => $customer->id,
                'payment_method' => 'cash',
                'amount_received' => 30000,
                'items' => [
                    [
                        'product_id' => $drink->id,
                        'quantity' => 1,
                        'option_ids' => [$sizeL->id, $sugar50->id, $iceLess->id, $cheese->id],
                    ],
                ],
            ])->assertStatus(422)
            ->assertJsonValidationErrors(['amount_received']);

        // 2. Tạo đơn tiền mặt hợp lệ (gửi kèm giá giả mạo 1đ nhưng server tự tính: (29k + 7k + 5k) * 2 = 82.000đ)
        $res = $this->actingAs($staff)
            ->postJson(route('admin.pos.orders.store'), [
                'order_type' => 'dine_in',
                'table_id' => $table->id,
                'customer_id' => $customer->id,
                'payment_method' => 'cash',
                'amount_received' => 100000,
                'client_request_id' => 'req-pos-cash-001',
                'items' => [
                    [
                        'product_id' => $drink->id,
                        'quantity' => 2,
                        'price' => 1,
                        'final_amount' => 1,
                        'note' => 'Ít sữa đặc',
                        'option_ids' => [$sizeL->id, $sugar50->id, $iceLess->id, $cheese->id],
                    ],
                ],
            ])->assertStatus(201)
            ->assertJsonPath('order.final_amount', 82000)
            ->assertJsonPath('order.amount_received', 100000)
            ->assertJsonPath('order.change_amount', 18000)
            ->assertJsonPath('order.payment_status', 'paid')
            ->assertJsonPath('order.payment_method', 'cash')
            ->assertJsonPath('order.preparation_status', 'waiting')
            ->assertJsonPath('order.queue_number', 1)
            ->assertJsonPath('order.points_earned', 9); // floor(82000 / 10000) = 8 -> floor(8 * 1.2) = 9

        $orderId = $res->json('order.id');
        $order = Order::findOrFail($orderId);
        $payment = Payment::where('order_id', $orderId)->firstOrFail();

        $this->assertSame($staff->id, $order->user_id);
        $this->assertSame($staff->id, $payment->user_id);
        $this->assertSame('occupied', $table->fresh()->status);
        $this->assertSame(129, $customer->fresh()->points);

        // Đơn tiền mặt phải xuất hiện ngay ở cột "Chờ pha chế" (waiting) trên Kanban
        $this->actingAs($staff)
            ->getJson(route('admin.barista.feed'))
            ->assertStatus(200)
            ->assertJsonPath('waiting.0.id', $orderId);

        // In Bill 80mm và Tem 50x30mm hoạt động bình thường
        $this->actingAs($staff)
            ->get(route('admin.orders.print', $orderId))
            ->assertStatus(200)
            ->assertSee('Size L (+7.000đ)')
            ->assertSee('Kem cheese (+5.000đ)');

        $this->actingAs($staff)
            ->get(route('admin.orders.labels', $orderId))
            ->assertStatus(200)
            ->assertSee('Ly 1/2')
            ->assertSee('Ly 2/2');
    }

    public function test_vietqr_takeaway_order_enters_awaiting_payment_and_confirm_payment_records_collector(): void
    {
        $creator = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $collector = User::where('email', 'staff2@coffee.test')->firstOrFail();
        $pastry = Product::where('name', 'Bánh Tiramisu cacao')->firstOrFail(); // 39.000đ

        $res = $this->actingAs($creator)
            ->postJson(route('admin.pos.orders.store'), [
                'order_type' => 'takeaway',
                'payment_method' => 'vietqr',
                'client_request_id' => 'req-pos-qr-001',
                'items' => [
                    ['product_id' => $pastry->id, 'quantity' => 1],
                ],
            ])->assertStatus(201)
            ->assertJsonPath('order.order_type', 'takeaway')
            ->assertJsonPath('order.table_id', null)
            ->assertJsonPath('order.queue_number', 1)
            ->assertJsonPath('order.payment_status', 'unpaid')
            ->assertJsonPath('order.payment_method', 'vietqr')
            ->assertJsonPath('order.final_amount', 39000);

        $this->assertNotEmpty($res->json('vietqr.qr_url'));
        $orderId = $res->json('order.id');

        // Đơn VietQR chưa thu tiền phải nằm ở cột "Chờ thu tiền" (awaiting_payment) trên Kanban
        $this->actingAs($collector)
            ->getJson(route('admin.barista.feed'))
            ->assertStatus(200)
            ->assertJsonPath('awaiting_payment.0.id', $orderId);

        // Nhân viên thứ 2 xác nhận thu tiền VietQR -> lưu user_id người tạo đơn là creator và người thu tiền là collector
        $this->actingAs($collector)
            ->postJson(route('admin.barista.confirm-payment', $orderId))
            ->assertStatus(200)
            ->assertJsonPath('order.payment_status', 'paid');

        $order = Order::findOrFail($orderId);
        $payment = Payment::where('order_id', $orderId)->firstOrFail();
        $this->assertSame($creator->id, $order->user_id);
        $this->assertSame($collector->id, $payment->user_id);

        // Sau khi thu tiền, đơn nhảy sang cột "Chờ pha chế" (waiting)
        $this->actingAs($collector)
            ->getJson(route('admin.barista.feed'))
            ->assertStatus(200)
            ->assertJsonCount(0, 'awaiting_payment')
            ->assertJsonPath('waiting.0.id', $orderId);
    }

    public function test_double_submit_with_same_client_request_id_does_not_create_duplicate_orders(): void
    {
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $pastry = Product::where('name', 'Bánh Tiramisu cacao')->firstOrFail();

        $payload = [
            'order_type' => 'takeaway',
            'payment_method' => 'cash',
            'amount_received' => 50000,
            'client_request_id' => 'req-pos-dedup-999',
            'items' => [
                ['product_id' => $pastry->id, 'quantity' => 1],
            ],
        ];

        $first = $this->actingAs($staff)->postJson(route('admin.pos.orders.store'), $payload)->assertStatus(201);
        $second = $this->actingAs($staff)->postJson(route('admin.pos.orders.store'), $payload)->assertStatus(201);

        $this->assertSame($first->json('order.id'), $second->json('order.id'));
        $this->assertTrue($second->json('deduplicated'));
        $this->assertSame(1, Order::count());
    }

    public function test_pos_rejects_out_of_stock_product(): void
    {
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $outProduct = Product::where('status', 'out_of_stock')->firstOrFail();

        $this->actingAs($staff)
            ->postJson(route('admin.pos.orders.store'), [
                'order_type' => 'takeaway',
                'payment_method' => 'cash',
                'amount_received' => 50000,
                'items' => [
                    ['product_id' => $outProduct->id, 'quantity' => 1],
                ],
            ])->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }
}

