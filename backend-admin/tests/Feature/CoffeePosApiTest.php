<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CoffeePosApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_removed_fitlife_today_and_register_routes_return_404(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Hacker',
            'email' => 'hacker@coffee.test',
            'password' => '123456',
        ])->assertStatus(404);

        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        Sanctum::actingAs($staff);

        $this->getJson('/api/today')->assertStatus(404);
    }

    public function test_full_order_lifecycle_open_add_items_transfer_redeem_points_and_pay(): void
    {
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        Sanctum::actingAs($staff);

        $table1 = DiningTable::where('table_number', 1)->firstOrFail();
        $table2 = DiningTable::where('table_number', 2)->firstOrFail();
        $availableProduct = Product::where('status', 'available')->firstOrFail();
        $outOfStockProduct = Product::where('status', 'out_of_stock')->firstOrFail();
        $customer = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm

        // 1. Mở bàn 1
        $openRes = $this->postJson('/api/orders', [
            'table_id' => $table1->id,
        ])->assertStatus(201);

        $orderId = $openRes->json('data.id');
        $orderCode = $openRes->json('data.order_code');
        $this->assertMatchesRegularExpression('/^HD\d{8}-\d{4}$/', $orderCode);
        $this->assertSame('occupied', $table1->fresh()->status);

        // Mở lại bàn 1 đang có khách -> 409 Conflict
        $this->postJson('/api/orders', [
            'table_id' => $table1->id,
        ])->assertStatus(409);

        // 2. Gọi món hết hàng -> 422
        $this->postJson("/api/orders/{$orderId}/items", [
            'product_id' => $outOfStockProduct->id,
            'quantity' => 1,
        ])->assertStatus(422);

        // 3. Thêm món còn hàng (2 ly cùng ghi chú -> cộng dồn)
        $this->postJson("/api/orders/{$orderId}/items", [
            'product_id' => $availableProduct->id,
            'quantity' => 2,
            'note' => 'Ít đá',
        ])->assertStatus(200);

        $addAgainRes = $this->postJson("/api/orders/{$orderId}/items", [
            'product_id' => $availableProduct->id,
            'quantity' => 2,
            'note' => 'Ít đá',
        ])->assertStatus(200);

        $this->assertCount(1, $addAgainRes->json('data.items'));
        $this->assertSame(4, $addAgainRes->json('data.items.0.quantity'));
        $expectedSubtotal = 4 * $availableProduct->price;
        $this->assertSame($expectedSubtotal, $addAgainRes->json('data.total_amount'));

        // 4. Chuyển từ Bàn 1 sang Bàn 2
        $this->postJson("/api/orders/{$orderId}/transfer", [
            'target_table_id' => $table2->id,
        ])->assertStatus(200);

        $this->assertSame('empty', $table1->fresh()->status);
        $this->assertSame('occupied', $table2->fresh()->status);

        // 5. Gắn khách hàng thành viên và dùng 20 điểm (giảm 20.000đ)
        $this->putJson("/api/orders/{$orderId}/customer", [
            'customer_id' => $customer->id,
            'points_redeemed' => 20,
        ])->assertStatus(200)
            ->assertJsonPath('data.discount_amount', 20000);

        // 6. Thanh toán hóa đơn
        $expectedFinal = $expectedSubtotal - 20000;
        $expectedEarned = (int) floor($expectedFinal / 10000);

        $this->postJson("/api/orders/{$orderId}/pay", [
            'payment_method' => 'cash',
            'amount_received' => $expectedFinal + 10000,
            'points_redeemed' => 20,
            'customer_id' => $customer->id,
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.final_amount', $expectedFinal)
            ->assertJsonPath('data.payment.change_amount', 10000);

        // Bàn 2 trở về empty, điểm khách hàng cập nhật chuẩn: 50 - 20 + earned
        $this->assertSame('empty', $table2->fresh()->status);
        $this->assertSame(50 - 20 + $expectedEarned, $customer->fresh()->points);

        // 7. Kiểm tra lịch sử bán hàng hôm nay của nhân viên (/api/history/today)
        $this->getJson('/api/history/today')
            ->assertStatus(200)
            ->assertJsonPath('data.total_revenue', $expectedFinal)
            ->assertJsonPath('data.completed_orders_count', 1);
    }
}

