<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\CafeCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CafeCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_recalculate_caps_discount_at_50_percent_and_never_allows_negative_final_amount(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $table = DiningTable::create(['table_number' => 1, 'capacity' => 4, 'status' => 'occupied']);
        $customer = Customer::create(['name' => 'Khách VIP', 'phone' => '0909999999', 'points' => 500]);
        $category = Category::create(['name' => 'Cà phê']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cà phê sữa',
            'price' => 50000,
            'status' => 'available',
        ]);

        // Tạo đơn tổng tiền 100.000đ nhưng gán points_redeemed = 200 điểm (tương đương 200.000đ)
        $order = Order::create([
            'order_code' => 'HD20261124-0001',
            'user_id' => $staff->id,
            'table_id' => $table->id,
            'customer_id' => $customer->id,
            'order_date' => now(),
            'status' => 'pending',
            'points_redeemed' => 200,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 50000,
            'amount' => 100000,
        ]);

        $calculator = app(CafeCalculator::class);
        $calculator->recalculate($order);

        $order->refresh();

        // Tổng 100.000đ, giảm tối đa 50% = 50.000đ, final_amount = 50.000đ (>= 0), điểm tích lũy = 5 điểm
        $this->assertSame(100000, $order->total_amount);
        $this->assertSame(50000, $order->discount_amount);
        $this->assertSame(50000, $order->final_amount);
        $this->assertGreaterThanOrEqual(0, $order->final_amount);
        $this->assertSame(5, $order->points_earned);
        $this->assertSame(50, $calculator->maxRedeemablePoints(100000, 500));
    }
}

