<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Services\LoyaltyService;
use App\Services\OrderService;
use App\Services\PrepaidOrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Kiểm tra "khói" toàn bộ giao diện Web Admin /project/*:
 * - Tự động quét mọi route GET không tham số (trang mới như Thùng rác, Báo cáo được thêm sau cũng tự vào danh sách).
 * - Admin: 200 hoặc 302 hợp lệ, tuyệt đối không 500.
 * - Staff: trang admin.only trả 403, trang được phép trả 200.
 * - Khách chưa đăng nhập: chuyển hướng về trang đăng nhập.
 * - Trang có tham số được gọi với dữ liệu thật đủ các trường hợp khó.
 */
class WebUiSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $staff;

    /** @var array<string, Order> */
    protected array $orders = [];

    protected Customer $trashedCustomer;

    protected Voucher $trashedProductVoucher;

    protected Voucher $activeVoucherWithTrashedGift;

    protected Product $productWithOptions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $this->staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
    }

    public function test_admin_can_open_every_parameterless_project_page_without_server_error(): void
    {
        $this->seedEdgeCaseData();
        $routes = $this->parameterlessProjectRoutes();
        $this->assertGreaterThanOrEqual(20, count($routes), 'Số route GET /project/* bất thường, kiểm tra lại bộ quét.');

        foreach ($routes as $route) {
            $uri = '/'.ltrim($route->uri(), '/');
            $response = $this->actingAs($this->admin)->get($uri);
            $this->assertHealthyPage($response, $uri, [200, 302]);

            if ($response->status() === 302) {
                $this->assertRedirectTargetsHealthyPage($response, $uri, $this->admin);
            }
        }
    }

    public function test_staff_gets_403_on_admin_only_pages_and_200_on_allowed_pages(): void
    {
        $this->seedEdgeCaseData();
        $forbidden = [];
        $allowed = [];

        foreach ($this->parameterlessProjectRoutes() as $route) {
            $uri = '/'.ltrim($route->uri(), '/');
            $isAdminOnly = in_array('admin.only', $route->gatherMiddleware(), true);
            $response = $this->actingAs($this->staff)->get($uri);

            if ($route->getName() === 'admin.login') {
                // Đã đăng nhập mà mở lại trang login -> chuyển về màn hình Pha chế
                $response->assertRedirect(route('admin.barista.index'));

                continue;
            }

            if ($isAdminOnly) {
                $this->assertSame(403, $response->status(), "Staff phải bị chặn 403 tại {$uri}, nhận {$response->status()}.");
                $forbidden[] = $uri;
            } else {
                $this->assertHealthyPage($response, $uri, [200]);
                $allowed[] = $uri;
            }
        }

        // Bảo đảm bộ phân loại thực sự có cả 2 nhóm
        $this->assertContains('/project/barista', $allowed);
        $this->assertContains('/project/tables', $allowed);
        $this->assertContains('/project/products/trash', $forbidden);
        $this->assertContains('/project/customers/trash', $forbidden);
        $this->assertContains('/project', $forbidden);
    }

    public function test_guest_is_redirected_to_login_from_every_protected_page(): void
    {
        foreach ($this->parameterlessProjectRoutes() as $route) {
            $uri = '/'.ltrim($route->uri(), '/');

            if ($route->getName() === 'admin.login') {
                $this->get($uri)->assertOk()->assertSee('Đăng nhập', false);

                continue;
            }

            $response = $this->get($uri);
            $this->assertNotSame(500, $response->status(), "Lỗi 500 khi khách vãng lai mở {$uri}.");
            if (str_ends_with($uri, '/feed')) {
                $this->assertContains($response->status(), [302, 401], "Feed phải chặn khách chưa đăng nhập tại {$uri}.");
            } else {
                $response->assertRedirect(route('admin.login'));
            }
        }
    }

    public function test_detail_bill_label_and_ledger_pages_render_for_every_edge_case_order(): void
    {
        $this->seedEdgeCaseData();

        foreach ($this->orders as $label => $order) {
            $context = "đơn [{$label}] #{$order->id} {$order->order_code}";

            $show = $this->actingAs($this->admin)->get(route('admin.orders.show', $order->id));
            $this->assertHealthyPage($show, "chi tiết {$context}", [200]);
            $show->assertSee($order->order_code);

            $print = $this->actingAs($this->admin)->get(route('admin.orders.print', $order->id));
            $this->assertHealthyPage($print, "bill 80mm {$context}", [200]);
            $print->assertSee($order->order_code);

            $labels = $this->actingAs($this->admin)->get(route('admin.orders.labels', $order->id));
            $this->assertHealthyPage($labels, "tem ly {$context}", [200]);

            $firstItem = $order->items()->first();
            if ($firstItem) {
                $single = $this->actingAs($this->admin)->get(route('admin.orders.labels', ['id' => $order->id, 'item_id' => $firstItem->id]));
                $this->assertHealthyPage($single, "tem ly 1 dòng {$context}", [200]);
            }

            // Staff được in bill & tem nhưng không được xem trang chi tiết quản trị
            $this->assertHealthyPage($this->actingAs($this->staff)->get(route('admin.orders.print', $order->id)), "staff bill {$context}", [200]);
            $this->assertHealthyPage($this->actingAs($this->staff)->get(route('admin.orders.labels', $order->id)), "staff tem {$context}", [200]);
            $this->assertSame(403, $this->actingAs($this->staff)->get(route('admin.orders.show', $order->id))->status());
        }

        // Nội dung đặc thù từng trường hợp
        $this->actingAs($this->admin)->get(route('admin.orders.labels', $this->orders['options']->id))
            ->assertSee('Size L')->assertSee('50% đường')->assertSee('Ít đá');
        $this->actingAs($this->admin)->get(route('admin.orders.print', $this->orders['trashed_product']->id))
            ->assertSee('Trà đào cam sả');
        $this->actingAs($this->admin)->get(route('admin.orders.show', $this->orders['refunded']->id))
            ->assertSee('Hoàn tiền thử nghiệm smoke');

        // Sổ cái điểm: khách đang hoạt động và khách đã nằm trong thùng rác
        foreach (Customer::withTrashed()->get() as $customer) {
            $page = $this->actingAs($this->admin)->get(route('admin.customers.points', $customer->id));
            $this->assertHealthyPage($page, "sổ cái điểm khách #{$customer->id}", [200]);
        }
        $this->actingAs($this->admin)->get(route('admin.customers.points', $this->trashedCustomer->id))
            ->assertSee($this->trashedCustomer->name);

        // Trang sửa có dữ liệu: món có option, voucher đang hoạt động nhưng món tặng đã xóa mềm, nhân viên, QR bàn
        $this->assertHealthyPage($this->actingAs($this->admin)->get(route('admin.products.edit', $this->productWithOptions->id)), 'sửa món có option', [200]);
        $editVoucherResp = $this->actingAs($this->admin)->get(route('admin.vouchers.edit', $this->activeVoucherWithTrashedGift->id));
        $this->assertHealthyPage($editVoucherResp, 'sửa voucher tặng món đã xóa', [200]);
        $editVoucherResp->assertSee('Trà đào cam sả');
        // Voucher đã nằm trong thùng rác không mở form sửa trực tiếp (404 sạch, không 500)
        $this->assertSame(404, $this->actingAs($this->admin)->get(route('admin.vouchers.edit', $this->trashedProductVoucher->id))->status());
        $this->assertHealthyPage($this->actingAs($this->admin)->get(route('admin.users.edit', $this->staff->id)), 'sửa nhân viên', [200]);
        $table = DiningTable::firstOrFail();
        $this->assertHealthyPage($this->actingAs($this->admin)->get(route('admin.tables.qr-print', $table->id)), 'in QR bàn', [200]);
        $this->assertHealthyPage($this->actingAs($this->staff)->get(route('admin.tables.qr-print', $table->id)), 'staff in QR bàn', [200]);

        // Trang không tồn tại -> 404 sạch, không 500
        $this->assertSame(404, $this->actingAs($this->admin)->get(route('admin.orders.print', 999999))->status());
        $this->assertSame(404, $this->actingAs($this->admin)->get(route('admin.customers.points', 999999))->status());

        // Feed Kanban có đơn mang đi (không bàn) và đơn chờ thu tiền mặt
        $feed = $this->actingAs($this->staff)->getJson(route('admin.barista.feed'))->assertOk()
            ->assertJsonStructure(['server_time', 'awaiting_payment', 'waiting', 'preparing', 'recent_served']);
        $all = collect($feed->json('awaiting_payment'))
            ->merge($feed->json('waiting'))
            ->merge($feed->json('preparing'))
            ->merge($feed->json('recent_served'));
        $takeawayCard = $all->firstWhere('id', $this->orders['takeaway']->id);
        $this->assertNotNull($takeawayCard, 'Đơn mang đi phải xuất hiện trên Kanban.');
        $this->assertSame('takeaway', $takeawayCard['order_type']);
        $this->assertSame(0, $takeawayCard['table_number']);
        $cashCard = collect($feed->json('awaiting_payment'))->firstWhere('id', $this->orders['pending_cash']->id);
        $this->assertNotNull($cashCard);
        $this->assertSame('CHỜ THU TIỀN MẶT', $cashCard['payment_badge']);
    }

    /**
     * Dựng dữ liệu đủ các trường hợp khó cho giao diện.
     */
    protected function seedEdgeCaseData(): void
    {
        $prepaid = app(PrepaidOrderService::class);
        $loyalty = app(LoyaltyService::class);

        $hoang = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm
        $ha = Customer::where('phone', '0912345678')->firstOrFail(); // 120 điểm
        $bao = Customer::where('phone', '0923456789')->firstOrFail(); // 30 điểm

        $this->productWithOptions = Product::with('optionGroups.options')->where('name', 'Cà phê sữa đá')->firstOrFail();
        $drink = $this->productWithOptions;
        $optionIds = [
            $drink->optionGroups->firstWhere('name', 'Chọn Size')->options->firstWhere('name', 'Size L')->id,
            $drink->optionGroups->firstWhere('name', 'Mức đường')->options->firstWhere('name', '50% đường')->id,
            $drink->optionGroups->firstWhere('name', 'Mức đá')->options->firstWhere('name', 'Ít đá')->id,
        ];
        $table1 = DiningTable::where('table_number', 1)->firstOrFail();
        $table2 = DiningTable::where('table_number', 2)->firstOrFail();

        // 1. Đơn tại bàn có option, 2 ly, đã thanh toán
        $order = $prepaid->createCustomerOrder($hoang, $table1->qr_token, [
            ['product_id' => $drink->id, 'quantity' => 2, 'note' => 'Ít ngọt, mang ống hút giấy', 'option_ids' => $optionIds],
        ])['order'];
        $this->orders['options'] = $prepaid->confirmPayment($order, $this->staff)->fresh();

        // 2. Đơn mang đi (table_id null), VietQR đã thanh toán, đang pha chế
        $order = $prepaid->createCustomerOrder($ha, null, [
            ['product_id' => Product::where('name', 'Cold Brew cam sả')->value('id'), 'quantity' => 1],
        ], null, 'takeaway', 'vietqr')['order'];
        $order = $prepaid->confirmPayment($order, $this->staff);
        $this->orders['takeaway'] = $prepaid->updatePreparationStatus($order, 'preparing', $this->staff)->fresh();
        $this->assertNull($this->orders['takeaway']->table_id);

        // 3. Đơn đã thanh toán rồi hoàn tiền
        $order = $prepaid->createCustomerOrder($bao, $table2->qr_token, [
            ['product_id' => $drink->id, 'quantity' => 1],
        ])['order'];
        $order = $prepaid->confirmPayment($order, $this->staff);
        $this->orders['refunded'] = $prepaid->refundPaidOrder($order, $this->staff, 'Hoàn tiền thử nghiệm smoke')->fresh();

        // 4. Đơn mang đi chờ thu tiền mặt tại quầy
        $this->orders['pending_cash'] = $prepaid->createCustomerOrder($bao, null, [
            ['product_id' => $drink->id, 'quantity' => 1],
        ], null, 'takeaway', 'pending_cash')['order']->fresh();

        // 5. Đơn đổi voucher tặng món 0đ, rồi món tặng + voucher + khách đều bị xóa mềm
        $giftProduct = Product::where('name', 'Trà đào cam sả')->firstOrFail();
        $this->activeVoucherWithTrashedGift = Voucher::create([
            'code' => 'FREE_TDCS_2',
            'name' => 'Tặng Trà đào cam sả đợt 2',
            'type' => 'free_item',
            'discount_value' => 0,
            'free_product_id' => $giftProduct->id,
            'points_required' => 35,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);
        $this->trashedProductVoucher = Voucher::where('code', 'FREE_TDCS')->firstOrFail();
        $cv = $loyalty->redeemVoucher($ha->fresh(), $this->trashedProductVoucher->id);
        $order = $prepaid->createCustomerOrder($ha->fresh(), null, [
            ['product_id' => $giftProduct->id, 'quantity' => 1],
        ], $cv->id, 'takeaway', 'vietqr')['order'];
        if ($order->payment_status !== 'paid') {
            $order = $prepaid->confirmPayment($order, $this->staff);
        }
        $this->orders['trashed_product'] = $prepaid->updatePreparationStatus($order->fresh(), 'preparing', $this->staff)->fresh();
        $prepaid->updatePreparationStatus($this->orders['trashed_product'], 'served', $this->staff);
        $this->orders['trashed_product'] = $this->orders['trashed_product']->fresh();

        $this->actingAs($this->admin)->delete(route('admin.products.destroy', $giftProduct->id))->assertSessionHas('success');
        $this->actingAs($this->admin)->delete(route('admin.vouchers.destroy', $this->trashedProductVoucher->id))->assertSessionHas('success');
        $this->actingAs($this->admin)->delete(route('admin.customers.destroy', $ha->id))->assertSessionHas('success');
        $this->trashedCustomer = Customer::withTrashed()->findOrFail($ha->id);

        // 6. Đơn POS cũ của nhân viên tại bàn (luồng OrderService), đã thanh toán tiền mặt
        $orderService = app(OrderService::class);
        $posOrder = $orderService->open(DiningTable::where('table_number', 4)->firstOrFail(), $this->staff, null);
        $posOrder = $orderService->addItems($posOrder, [
            ['product_id' => Product::where('name', 'Cà phê đen đá')->value('id'), 'quantity' => 2, 'note' => null],
        ]);
        $this->orders['pos_cash'] = $orderService->pay($posOrder, $this->staff, [
            'payment_method' => 'cash',
            'amount_received' => 100000,
        ])->fresh();

        // 7. Một danh mục trong thùng rác (để trang Thùng rác danh mục có dữ liệu)
        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => 'Danh mục mùa cũ']);
        $oldCategoryId = \App\Models\Category::where('name', 'Danh mục mùa cũ')->value('id');
        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $oldCategoryId));

        $this->app['auth']->forgetGuards();
    }

    public function test_dashboard_renders_takeaway_dine_in_and_missing_table_labels_correctly(): void
    {
        $table = DiningTable::where('table_number', 3)->firstOrFail();

        $takeawayOrder = Order::create([
            'order_code' => 'HDTEST-TAKEAWAY-01',
            'order_type' => 'takeaway',
            'table_id' => null,
            'user_id' => $this->admin->id,
            'order_date' => now(),
            'total_amount' => 35000,
            'discount_amount' => 0,
            'final_amount' => 35000,
            'status' => 'completed',
            'payment_status' => 'paid',
            'preparation_status' => 'served',
        ]);

        $dineInOrder = Order::create([
            'order_code' => 'HDTEST-DINEIN-02',
            'order_type' => 'dine_in',
            'table_id' => $table->id,
            'user_id' => $this->admin->id,
            'order_date' => now()->subMinute(),
            'total_amount' => 45000,
            'discount_amount' => 0,
            'final_amount' => 45000,
            'status' => 'completed',
            'payment_status' => 'paid',
            'preparation_status' => 'served',
        ]);

        $missingTableOrder = Order::create([
            'order_code' => 'HDTEST-NOTABLE-03',
            'order_type' => 'dine_in',
            'table_id' => null,
            'user_id' => $this->admin->id,
            'order_date' => now()->subMinutes(2),
            'total_amount' => 25000,
            'discount_amount' => 0,
            'final_amount' => 25000,
            'status' => 'completed',
            'payment_status' => 'paid',
            'preparation_status' => 'served',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/HDTEST-TAKEAWAY-01.*?Mang đi/s', $html);
        $this->assertMatchesRegularExpression('/HDTEST-DINEIN-02.*?Bàn 3/s', $html);
        $this->assertMatchesRegularExpression('/HDTEST-NOTABLE-03.*?—/s', $html);
        $this->assertDoesNotMatchRegularExpression('/<td>\s*Bàn\s*<\/td>/u', $html);

        $this->assertNotNull($takeawayOrder->id);
        $this->assertNotNull($dineInOrder->id);
        $this->assertNotNull($missingTableOrder->id);
    }

    /**
     * @return array<int, RoutingRoute>
     */
    protected function parameterlessProjectRoutes(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $r) => in_array('GET', $r->methods(), true))
            ->filter(fn (RoutingRoute $r) => $r->uri() === 'project' || str_starts_with($r->uri(), 'project/'))
            ->reject(fn (RoutingRoute $r) => str_contains($r->uri(), '{'))
            ->values()
            ->all();
    }

    protected function assertHealthyPage(TestResponse $response, string $context, array $allowedStatuses): void
    {
        $status = $response->status();
        $this->assertNotSame(500, $status, "Lỗi 500 tại {$context}: ".mb_substr(strip_tags((string) $response->getContent()), 0, 400));
        $this->assertContains($status, $allowedStatuses, "Mã trạng thái {$status} không hợp lệ tại {$context}.");

        if ($status === 200) {
            $content = (string) $response->getContent();
            foreach (['ErrorException', 'Undefined variable', 'Undefined array key', 'Attempt to read property', 'Call to a member function', 'SQLSTATE'] as $marker) {
                $this->assertStringNotContainsString($marker, $content, "Trang {$context} chứa dấu hiệu lỗi \"{$marker}\".");
            }
        }
    }

    protected function assertRedirectTargetsHealthyPage(TestResponse $response, string $uri, User $user): void
    {
        $location = (string) $response->headers->get('Location');
        $this->assertNotSame('', $location, "Chuyển hướng rỗng tại {$uri}.");
        $this->assertStringStartsWith(rtrim(config('app.url'), '/'), $location, "Chuyển hướng ra ngoài ứng dụng tại {$uri}: {$location}");

        $path = parse_url($location, PHP_URL_PATH) ?: '/';
        $target = $this->actingAs($user)->get($path);
        $this->assertHealthyPage($target, "{$uri} -> {$path}", [200]);
    }
}

