<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Services\LoyaltyService;
use App\Services\PrepaidOrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StageTrashSoftDeletesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $this->staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
    }

    public function test_soft_delete_and_restore_for_four_modules_with_conflict_detection(): void
    {
        // ---- Product ----
        $product = Product::where('name', 'Cold Brew cam sả')->firstOrFail();
        $this->actingAs($this->admin)
            ->delete(route('admin.products.destroy', $product->id))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success');
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        // Tạo lại món mới trùng tên với món đã xóa mềm -> cho phép
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'category_id' => $product->category_id,
            'name' => 'Cold Brew cam sả',
            'price' => 49000,
            'status' => 'available',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.products.index'));
        $newProduct = Product::where('name', 'Cold Brew cam sả')->firstOrFail();
        $this->assertNotSame($product->id, $newProduct->id);

        // Khôi phục món cũ khi tên đang trùng món đang bán -> báo lỗi tiếng Việt
        $this->actingAs($this->admin)
            ->post(route('admin.products.restore', $product->id))
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Không thể khôi phục món'));
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        // Đổi tên món mới rồi khôi phục -> thành công
        $newProduct->update(['name' => 'Cold Brew cam sả (mới)']);
        $this->actingAs($this->admin)
            ->post(route('admin.products.restore', $product->id))
            ->assertSessionHas('success');
        $this->assertNotSoftDeleted('products', ['id' => $product->id]);

        // ---- Category ----
        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => 'Bánh mùa thu']);
        $category = Category::where('name', 'Bánh mùa thu')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category->id))->assertSessionHas('success');
        $this->assertSoftDeleted('categories', ['id' => $category->id]);

        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => 'Bánh mùa thu'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)
            ->post(route('admin.categories.restore', $category->id))
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Không thể khôi phục danh mục'));
        Category::where('name', 'Bánh mùa thu')->whereKeyNot($category->id)->firstOrFail()->forceDelete();
        $this->actingAs($this->admin)->post(route('admin.categories.restore', $category->id))->assertSessionHas('success');
        $this->assertNotSoftDeleted('categories', ['id' => $category->id]);

        // ---- Voucher (chưa có khách giữ mã unused) ----
        $voucher = Voucher::where('code', 'GIAM25PT')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('admin.vouchers.destroy', $voucher->id))->assertSessionHas('success');
        $this->assertSoftDeleted('vouchers', ['id' => $voucher->id]);
        $this->actingAs($this->admin)->post(route('admin.vouchers.restore', $voucher->id))->assertSessionHas('success');
        $this->assertNotSoftDeleted('vouchers', ['id' => $voucher->id]);

        // ---- Customer ----
        $customer = Customer::where('phone', '0945678901')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('admin.customers.destroy', $customer->id))->assertSessionHas('success');
        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
        $this->actingAs($this->admin)->post(route('admin.customers.restore', $customer->id))->assertSessionHas('success');
        $this->assertNotSoftDeleted('customers', ['id' => $customer->id]);

        // Khách đã xóa mềm, có khách mới đăng ký lại SĐT -> khôi phục bị chặn
        $customer->delete();
        $this->postJson('/api/customer/register', [
            'name' => 'Khách mới dùng lại số',
            'phone' => '0945678901',
            'password' => '654321',
        ])->assertStatus(201);
        $this->actingAs($this->admin)
            ->post(route('admin.customers.restore', $customer->id))
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'đã được đăng ký bởi một tài khoản đang hoạt động khác'));
    }

    public function test_force_delete_blocked_when_referenced_and_allowed_when_clean(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $product = Product::where('name', 'Cà phê sữa đá')->firstOrFail();
        $this->createPaidOrder($customer, $product);

        // Product có hóa đơn -> chặn xóa vĩnh viễn
        $product->delete();
        $this->actingAs($this->admin)
            ->delete(route('admin.products.force-destroy', $product->id))
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Không thể xóa vĩnh viễn món'));
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        // Category còn món tham chiếu -> chặn
        $category = Category::findOrFail($product->category_id);
        $category->delete();
        $this->actingAs($this->admin)
            ->delete(route('admin.categories.force-destroy', $category->id))
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Không thể xóa vĩnh viễn danh mục'));
        $this->assertSoftDeleted('categories', ['id' => $category->id]);

        // Customer có đơn hàng + sổ cái -> chặn
        $customer->delete();
        $this->actingAs($this->admin)
            ->delete(route('admin.customers.force-destroy', $customer->id))
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Không thể xóa vĩnh viễn khách hàng'));
        $this->assertSoftDeleted('customers', ['id' => $customer->id]);

        // Voucher đã có lượt đổi -> chặn
        $holder = Customer::where('phone', '0912345678')->firstOrFail();
        $redeemed = Voucher::where('code', 'GIAM15K')->firstOrFail();
        $cv = app(LoyaltyService::class)->redeemVoucher($holder, $redeemed->id);
        // Khách đang giữ mã unused -> chặn cả xóa mềm
        $this->actingAs($this->admin)
            ->delete(route('admin.vouchers.destroy', $redeemed->id))
            ->assertSessionHas('error');
        $cv->update(['status' => 'used']);
        $this->actingAs($this->admin)->delete(route('admin.vouchers.destroy', $redeemed->id))->assertSessionHas('success');
        $this->actingAs($this->admin)
            ->delete(route('admin.vouchers.force-destroy', $redeemed->id))
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Không thể xóa vĩnh viễn voucher'));
        $this->assertSoftDeleted('vouchers', ['id' => $redeemed->id]);

        // Bản ghi sạch (không tham chiếu) -> xóa vĩnh viễn thành công
        $cleanCategory = Category::create(['name' => 'Danh mục thử xóa']);
        $cleanProduct = Product::create(['category_id' => $cleanCategory->id, 'name' => 'Món thử xóa', 'price' => 20000, 'status' => 'available']);
        $cleanVoucher = Voucher::create(['code' => 'XOA_THU', 'name' => 'Voucher thử', 'type' => 'fixed', 'discount_value' => 5000, 'points_required' => 5, 'min_order_amount' => 0, 'is_active' => true]);
        $cleanCustomer = Customer::create(['name' => 'Khách thử xóa', 'phone' => '0999000111', 'password' => '123456', 'status' => 'active']);

        $cleanProduct->delete();
        $this->actingAs($this->admin)->delete(route('admin.products.force-destroy', $cleanProduct->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('products', ['id' => $cleanProduct->id]);

        $cleanCategory->delete();
        $this->actingAs($this->admin)->delete(route('admin.categories.force-destroy', $cleanCategory->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $cleanCategory->id]);

        $cleanVoucher->delete();
        $this->actingAs($this->admin)->delete(route('admin.vouchers.force-destroy', $cleanVoucher->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('vouchers', ['id' => $cleanVoucher->id]);

        $cleanCustomer->delete();
        $this->actingAs($this->admin)->delete(route('admin.customers.force-destroy', $cleanCustomer->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('customers', ['id' => $cleanCustomer->id]);
    }

    public function test_historical_order_still_renders_everywhere_after_product_customer_voucher_soft_deleted(): void
    {
        $customer = Customer::where('phone', '0912345678')->firstOrFail(); // 120 điểm
        $product = Product::with('optionGroups.options')->where('name', 'Cà phê sữa đá')->firstOrFail();
        $voucher = Voucher::where('code', 'GIAM15K')->firstOrFail();
        $cv = app(LoyaltyService::class)->redeemVoucher($customer, $voucher->id);

        $order = $this->createPaidOrder($customer, $product, $this->pickOptions($product), $cv->id, 'dine_in', 2);

        // Sản phẩm + voucher bị xóa mềm trước
        $this->actingAs($this->admin)->delete(route('admin.products.destroy', $product->id))->assertSessionHas('success');
        $this->actingAs($this->admin)->delete(route('admin.vouchers.destroy', $voucher->id))->assertSessionHas('success');

        // Mobile: lịch sử & chi tiết đơn vẫn hiển thị tên món đã xóa mềm
        Sanctum::actingAs($customer->fresh());
        $detail = $this->getJson("/api/customer/orders/{$order->id}")->assertOk();
        $this->assertStringContainsString('Cà phê sữa đá', json_encode($detail->json(), JSON_UNESCAPED_UNICODE));
        $history = $this->getJson('/api/customer/orders')->assertOk();
        $this->assertStringContainsString('Cà phê sữa đá', json_encode($history->json(), JSON_UNESCAPED_UNICODE));
        $wallet = $this->getJson('/api/customer/my-vouchers')->assertOk();
        $this->assertStringContainsString('GIAM15K', json_encode($wallet->json(), JSON_UNESCAPED_UNICODE));

        // Sau đó khách hàng cũng bị xóa mềm
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin)->delete(route('admin.customers.destroy', $customer->id))->assertSessionHas('success');

        $this->actingAs($this->admin)->get(route('admin.orders.show', $order->id))
            ->assertOk()->assertSee('Cà phê sữa đá')->assertSee($customer->name);
        $this->actingAs($this->admin)->get(route('admin.orders.print', $order->id))
            ->assertOk()->assertSee('Cà phê sữa đá');
        $this->actingAs($this->admin)->get(route('admin.orders.labels', $order->id))
            ->assertOk()->assertSee('Cà phê sữa đá')->assertSee('Size L');
        $this->actingAs($this->admin)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.customers.points', $customer->id))->assertOk()->assertSee($customer->name);

        $feed = $this->actingAs($this->staff)->getJson(route('admin.barista.feed'))->assertOk();
        $card = collect($feed->json('waiting'))->firstWhere('id', $order->id);
        $this->assertNotNull($card);
        $this->assertSame('Cà phê sữa đá', $card['items'][0]['product_name']);
        $this->assertSame($customer->name, $card['customer_name']);
        $this->assertSame('GIAM15K', $card['voucher_code']);

        // Staff in bill & tem ly cho đơn cũ
        $this->actingAs($this->staff)->get(route('admin.orders.print', $order->id))->assertOk();
        $this->actingAs($this->staff)->get(route('admin.orders.labels', $order->id))->assertOk();
    }

    public function test_soft_deleted_customer_tokens_revoked_login_blocked_ledger_kept_and_phone_reusable(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $product = Product::where('name', 'Cà phê sữa đá')->firstOrFail();
        $order = $this->createPaidOrder($customer, $product);

        $token = $this->postJson('/api/customer/login', ['phone' => '0901234567', 'password' => '123456'])
            ->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/customer/profile')->assertOk();
        $this->assertGreaterThan(0, $customer->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin)->delete(route('admin.customers.destroy', $customer->id))->assertSessionHas('success');

        $this->assertSame(0, $customer->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/customer/profile')->assertStatus(401);

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/customer/login', ['phone' => '0901234567', 'password' => '123456'])
            ->assertStatus(403);

        // Đơn hàng và sổ cái vẫn nguyên vẹn, tổng giao dịch = số dư
        $trashed = Customer::withTrashed()->findOrFail($customer->id);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'customer_id' => $customer->id]);
        $this->assertSame((int) $trashed->points, (int) PointTransaction::where('customer_id', $customer->id)->sum('points'));
        $this->assertGreaterThan(0, PointTransaction::where('customer_id', $customer->id)->count());

        // Đăng ký lại đúng số điện thoại cũ -> thành công, đăng nhập được tài khoản mới
        $this->app['auth']->forgetGuards();
        $res = $this->postJson('/api/customer/register', [
            'name' => 'Lê Minh Hoàng (tài khoản mới)',
            'phone' => '0901234567',
            'password' => 'matkhau9',
        ])->assertStatus(201);
        $this->assertNotSame($customer->id, $res->json('customer.id') ?? $res->json('data.customer.id'));
        $this->assertSame(1, Customer::where('phone', '0901234567')->count());
        $this->assertSame(2, Customer::withTrashed()->where('phone', '0901234567')->count());

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/customer/login', ['phone' => '0901234567', 'password' => 'matkhau9'])->assertOk();
    }

    public function test_soft_deleted_product_and_category_hidden_from_catalog_and_navbar_shows_count(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $product = Product::where('name', 'Cold Brew cam sả')->firstOrFail();

        Sanctum::actingAs($customer);
        $this->assertTrue($this->catalogNames()->contains('Cold Brew cam sả'));

        $product->delete();
        $this->assertFalse($this->catalogNames()->contains('Cold Brew cam sả'));
        $this->getJson("/api/customer/products/{$product->id}")->assertNotFound();

        // Không đặt được món đã xóa mềm
        $blocked = $this->postJson('/api/customer/orders', [
            'order_type' => 'takeaway',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);
        $this->assertContains($blocked->status(), [404, 422]);
        $this->assertSame(0, Order::whereHas('items', fn ($q) => $q->where('product_id', $product->id))->count());

        // Xóa mềm danh mục -> các món thuộc danh mục cũng ẩn khỏi thực đơn
        $other = Product::where('name', 'Cà phê sữa đá')->firstOrFail();
        Category::findOrFail($other->category_id)->delete();
        $this->assertFalse($this->catalogNames()->contains('Cà phê sữa đá'));
        $categoryIds = collect($this->getJson('/api/customer/categories')->assertOk()->json('data'))->pluck('id');
        $this->assertFalse($categoryIds->contains($other->category_id));

        // Badge thùng rác trên thanh điều hướng
        $this->app['auth']->forgetGuards();
        $html = $this->actingAs($this->admin)->get(route('admin.products.index'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/data-testid="nav-trash-count">\s*2\s*</', $html);
        $this->actingAs($this->admin)->get(route('admin.products.trash'))->assertOk()->assertSee('Cold Brew cam sả');
    }

    protected function catalogNames()
    {
        return collect($this->getJson('/api/customer/products')->assertOk()->json('data'))->pluck('name');
    }

    /**
     * Chọn Size L + 50% đường + Ít đá (đủ các nhóm bắt buộc).
     */
    protected function pickOptions(Product $product): array
    {
        $product->loadMissing('optionGroups.options');

        return [
            $product->optionGroups->firstWhere('name', 'Chọn Size')->options->firstWhere('name', 'Size L')->id,
            $product->optionGroups->firstWhere('name', 'Mức đường')->options->firstWhere('name', '50% đường')->id,
            $product->optionGroups->firstWhere('name', 'Mức đá')->options->firstWhere('name', 'Ít đá')->id,
        ];
    }

    /**
     * Tạo đơn đặt món qua Service thật rồi xác nhận thanh toán bởi nhân viên.
     */
    protected function createPaidOrder(Customer $customer, Product $product, array $optionIds = [], ?int $customerVoucherId = null, string $orderType = 'dine_in', int $quantity = 1): Order
    {
        $table = DiningTable::where('table_number', 3)->firstOrFail();
        $item = ['product_id' => $product->id, 'quantity' => $quantity, 'note' => 'Ít ngọt'];
        if ($optionIds !== []) {
            $item['option_ids'] = $optionIds;
        }

        $created = app(PrepaidOrderService::class)->createCustomerOrder(
            $customer,
            $orderType === 'takeaway' ? null : $table->qr_token,
            [$item],
            $customerVoucherId,
            $orderType,
            'vietqr'
        );

        $order = $created['order'];
        if ($order->payment_status !== 'paid') {
            $order = app(PrepaidOrderService::class)->confirmPayment($order, $this->staff);
        }

        return $order->fresh();
    }
}
