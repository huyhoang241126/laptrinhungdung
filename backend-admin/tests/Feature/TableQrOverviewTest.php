<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableQrOverviewTest extends TestCase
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

    public function test_guest_is_redirected_while_staff_and_admin_can_fetch_current_table_orders(): void
    {
        $table = DiningTable::where('table_number', 1)->firstOrFail();

        $this->get(route('admin.tables.current-orders', $table->id))
            ->assertRedirect(route('admin.login'));

        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();

        $this->actingAs($staff)
            ->getJson(route('admin.tables.current-orders', $table->id))
            ->assertStatus(200)
            ->assertJsonPath('table.id', $table->id)
            ->assertJsonPath('summary.mode', 'empty')
            ->assertJsonCount(0, 'orders');

        $this->actingAs($admin)
            ->getJson(route('admin.tables.current-orders', $table->id))
            ->assertStatus(200)
            ->assertJsonPath('table.table_number', 1);
    }

    public function test_occupied_table_waiting_food_returns_items_options_and_wait_duration_on_card_and_modal_api(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 14:30:00'));

        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $table = DiningTable::where('table_number', 2)->firstOrFail();
        $product = Product::where('name', 'Cà phê sữa đá')->firstOrFail();

        $paidAt = Carbon::parse('2026-12-07 14:12:00'); // Đã chờ 18 phút (>= 15 -> is_overdue)
        $table->update([
            'status' => 'occupied',
            'occupied_at' => $paidAt,
        ]);

        $order = Order::create([
            'order_code' => 'HD20261207-9001',
            'order_type' => 'dine_in',
            'queue_number' => 11,
            'user_id' => $staff->id,
            'table_id' => $table->id,
            'order_date' => $paidAt,
            'estimated_ready_at' => Carbon::parse('2026-12-07 14:20:00'),
            'status' => 'pending',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'preparation_status' => 'waiting',
            'total_amount' => 76000,
            'discount_amount' => 0,
            'final_amount' => 76000,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'user_id' => $staff->id,
            'payment_method' => 'cash',
            'amount' => 76000,
            'amount_received' => 100000,
            'change_amount' => 24000,
            'payment_time' => $paidAt,
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 38000,
            'amount' => 76000,
            'note' => 'Ít ngọt thôi',
        ]);

        OrderItemOption::create([
            'order_item_id' => $item->id,
            'option_id' => null,
            'group_name' => 'Chọn Size',
            'option_name' => 'Size L',
            'extra_price' => 7000,
        ]);

        // 1. Trang /project/tables hiển thị nút Xem món + thẻ bàn bấm được + tóm tắt số món & thời gian chờ
        $this->actingAs($staff)
            ->get(route('admin.tables.index'))
            ->assertStatus(200)
            ->assertSee(route('admin.tables.current-orders', $table->id), false)
            ->assertSee('js-open-table-orders')
            ->assertSee('Xem món (2)')
            ->assertSee('2 món · Chờ')
            ->assertSee('18 phút');

        // 2. API khi nhấn vào thẻ bàn trả đủ món, tùy chọn, ghi chú và thời gian chờ
        $this->actingAs($staff)
            ->getJson(route('admin.tables.current-orders', $table->id))
            ->assertStatus(200)
            ->assertJsonPath('summary.mode', 'waiting_food')
            ->assertJsonPath('summary.total_items_count', 2)
            ->assertJsonPath('summary.wait_minutes', 18)
            ->assertJsonPath('summary.wait_label', '18 phút')
            ->assertJsonPath('summary.is_overdue', true)
            ->assertJsonPath('summary.estimated_ready_label', '14:20')
            ->assertJsonPath('orders.0.order_code', 'HD20261207-9001')
            ->assertJsonPath('orders.0.status_label', 'Chờ pha chế')
            ->assertJsonPath('orders.0.items.0.product_name', 'Cà phê sữa đá')
            ->assertJsonPath('orders.0.items.0.quantity', 2)
            ->assertJsonPath('orders.0.items.0.note', 'Ít ngọt thôi')
            ->assertJsonPath('orders.0.items.0.options.0.option_name', 'Size L');
    }

    public function test_vietqr_order_created_just_before_occupied_at_is_still_shown_and_old_or_cancelled_orders_are_excluded(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 15:00:00'));

        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $table = DiningTable::where('table_number', 3)->firstOrFail();
        $coffee = Product::where('name', 'Cà phê đen đá')->firstOrFail();
        $tea = Product::where('name', 'Trà đào cam sả')->firstOrFail();

        $sessionStart = Carbon::parse('2026-12-07 14:40:00');
        $table->update([
            'status' => 'occupied',
            'occupied_at' => $sessionStart,
        ]);

        // Đơn cũ của khách phiên trước (tạo và thanh toán trước occupied_at) -> KHÔNG được hiển thị
        $oldOrder = Order::create([
            'order_code' => 'HD20261207-9010',
            'order_type' => 'dine_in',
            'queue_number' => 1,
            'user_id' => $staff->id,
            'table_id' => $table->id,
            'order_date' => Carbon::parse('2026-12-07 12:00:00'),
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'preparation_status' => 'served',
            'total_amount' => 29000,
            'discount_amount' => 0,
            'final_amount' => 29000,
        ]);
        Payment::create([
            'order_id' => $oldOrder->id,
            'user_id' => $staff->id,
            'payment_method' => 'cash',
            'amount' => 29000,
            'amount_received' => 29000,
            'change_amount' => 0,
            'payment_time' => Carbon::parse('2026-12-07 12:00:00'),
        ]);
        OrderItem::create([
            'order_id' => $oldOrder->id,
            'product_id' => $coffee->id,
            'quantity' => 1,
            'price' => 29000,
            'amount' => 29000,
        ]);

        // Đơn đã hủy trong phiên -> KHÔNG được hiển thị
        $cancelledOrder = Order::create([
            'order_code' => 'HD20261207-9011',
            'order_type' => 'dine_in',
            'queue_number' => 2,
            'user_id' => $staff->id,
            'table_id' => $table->id,
            'order_date' => Carbon::parse('2026-12-07 14:45:00'),
            'status' => 'cancelled',
            'payment_status' => 'unpaid',
            'payment_method' => 'pending_vietqr',
            'preparation_status' => 'cancelled',
            'total_amount' => 29000,
            'discount_amount' => 0,
            'final_amount' => 29000,
        ]);
        OrderItem::create([
            'order_id' => $cancelledOrder->id,
            'product_id' => $coffee->id,
            'quantity' => 1,
            'price' => 29000,
            'amount' => 29000,
        ]);

        // Đơn đã hoàn tiền trong phiên -> KHÔNG được hiển thị
        $refundedOrder = Order::create([
            'order_code' => 'HD20261207-9012',
            'order_type' => 'dine_in',
            'queue_number' => 3,
            'user_id' => $staff->id,
            'table_id' => $table->id,
            'order_date' => Carbon::parse('2026-12-07 14:46:00'),
            'status' => 'completed',
            'payment_status' => 'refunded',
            'payment_method' => 'vietqr',
            'preparation_status' => 'served',
            'total_amount' => 29000,
            'discount_amount' => 0,
            'final_amount' => 29000,
        ]);
        OrderItem::create([
            'order_id' => $refundedOrder->id,
            'product_id' => $coffee->id,
            'quantity' => 1,
            'price' => 29000,
            'amount' => 29000,
        ]);

        // Đơn VietQR của phiên hiện tại: order_date trước occupied_at 2 phút, xác nhận thanh toán lúc occupied_at + 1 phút
        $vietqrOrder = Order::create([
            'order_code' => 'HD20261207-9013',
            'order_type' => 'dine_in',
            'queue_number' => 4,
            'user_id' => $staff->id,
            'table_id' => $table->id,
            'order_date' => Carbon::parse('2026-12-07 14:38:00'),
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'vietqr',
            'preparation_status' => 'served',
            'total_amount' => 39000,
            'discount_amount' => 0,
            'final_amount' => 39000,
        ]);
        Payment::create([
            'order_id' => $vietqrOrder->id,
            'user_id' => $staff->id,
            'payment_method' => 'vietqr',
            'amount' => 39000,
            'amount_received' => 39000,
            'change_amount' => 0,
            'payment_time' => Carbon::parse('2026-12-07 14:41:00'),
        ]);
        OrderItem::create([
            'order_id' => $vietqrOrder->id,
            'product_id' => $tea->id,
            'quantity' => 1,
            'price' => 39000,
            'amount' => 39000,
        ]);

        // Vì đơn hợp lệ duy nhất đã served, summary chuyển sang mode 'all_served' với thời gian ngồi = 20 phút (tính từ occupied_at 14:40 -> 15:00)
        $res = $this->actingAs($staff)
            ->getJson(route('admin.tables.current-orders', $table->id))
            ->assertStatus(200)
            ->assertJsonPath('summary.mode', 'all_served')
            ->assertJsonPath('summary.wait_minutes', 20)
            ->assertJsonPath('summary.wait_label', '20 phút')
            ->assertJsonCount(1, 'orders')
            ->assertJsonPath('orders.0.order_code', 'HD20261207-9013')
            ->assertJsonPath('orders.0.status_label', 'Đã lên món')
            ->assertJsonPath('orders.0.items.0.product_name', 'Trà đào cam sả');

        $payloadString = json_encode($res->json());
        $this->assertStringNotContainsString('HD20261207-9010', $payloadString);
        $this->assertStringNotContainsString('HD20261207-9011', $payloadString);
        $this->assertStringNotContainsString('HD20261207-9012', $payloadString);
    }
}
