<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerVoucher;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Services\ReportService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Stage3ReportsTest extends TestCase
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

    protected function clearSeededOrders(): void
    {
        DB::table('refunds')->delete();
        DB::table('payments')->delete();
        DB::table('order_item_options')->delete();
        DB::table('order_items')->delete();
        DB::table('orders')->delete();
    }

    protected function createOrderWithItem(
        User $actor,
        Product $product,
        array $orderOverrides,
        int $quantity = 1,
        ?int $unitPrice = null,
    ): Order {
        $unitPrice ??= (int) $product->price;
        $lineAmount = $unitPrice * $quantity;
        $discount = (int) ($orderOverrides['discount_amount'] ?? 0);
        $final = (int) ($orderOverrides['final_amount'] ?? max(0, $lineAmount - $discount));

        $order = Order::create(array_merge([
            'order_code' => 'ORD-RPT-'.uniqid(),
            'order_type' => 'dine_in',
            'queue_number' => 1,
            'user_id' => $actor->id,
            'table_id' => null,
            'customer_id' => null,
            'customer_voucher_id' => null,
            'order_date' => now('Asia/Ho_Chi_Minh'),
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'preparation_status' => 'served',
            'total_amount' => $lineAmount,
            'discount_amount' => $discount,
            'final_amount' => $final,
            'points_redeemed' => 0,
            'points_earned' => 0,
        ], $orderOverrides));

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'price' => $unitPrice,
            'amount' => $lineAmount,
        ]);

        return $order;
    }

    public function test_reports_pages_and_export_require_admin_and_block_staff_with_403(): void
    {
        $staff = User::where('role', 'staff')->firstOrFail();

        $this->get(route('admin.reports.index'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.reports.export'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($staff)
            ->get(route('admin.reports.index'))
            ->assertStatus(403);

        $this->actingAs($staff)
            ->get(route('admin.reports.export'))
            ->assertStatus(403);

        $this->assertSame(0, AuditLog::where('action', 'report.exported')->count());
    }

    public function test_report_calculations_exclude_unpaid_cancelled_refunded_use_snapshots_and_match_dashboard(): void
    {
        $this->clearSeededOrders();

        $fixedNow = Carbon::create(2026, 12, 14, 14, 0, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($fixedNow);

        $admin = User::where('role', 'admin')->firstOrFail();
        $table = DiningTable::firstOrFail();
        $customer = Customer::where('phone', '0912345678')->firstOrFail();
        $voucher = Voucher::where('code', 'GIAM15K')->firstOrFail();
        $customerVoucher = CustomerVoucher::create([
            'customer_id' => $customer->id,
            'voucher_id' => $voucher->id,
            'status' => 'used',
            'redeemed_at' => $fixedNow->copy()->subHour(),
            'used_at' => $fixedNow,
        ]);

        $products = Product::orderBy('id')->take(2)->get();
        $productA = $products[0];
        $productB = $products[1];
        $productA->update(['price' => 45000]);
        $productB->update(['price' => 30000]);

        // 1. Đơn VietQR đã thanh toán tại bàn, có voucher 15.000 -> final = 30.000
        $this->createOrderWithItem($admin, $productA, [
            'order_type' => 'dine_in',
            'table_id' => $table->id,
            'customer_id' => $customer->id,
            'customer_voucher_id' => $customerVoucher->id,
            'payment_status' => 'paid',
            'payment_method' => 'vietqr',
            'status' => 'pending',
            'preparation_status' => 'preparing',
            'discount_amount' => 15000,
            'final_amount' => 30000,
        ], 1, 45000);

        // Đổi giá sản phẩm A trên menu sau khi tạo đơn -> báo cáo KHÔNG được tính lại theo giá mới
        $productA->update(['price' => 99000]);

        // 2. Đơn Tiền mặt đã thanh toán mang đi (2x productB) -> final = 60.000; sau đó xóa mềm productB
        $this->createOrderWithItem($admin, $productB, [
            'order_type' => 'takeaway',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'status' => 'completed',
            'preparation_status' => 'served',
            'discount_amount' => 0,
            'final_amount' => 60000,
        ], 2, 30000);
        $productB->delete();

        // 3. Đơn đã hoàn tiền (phải bị loại)
        $this->createOrderWithItem($admin, $productA, [
            'order_type' => 'dine_in',
            'table_id' => $table->id,
            'status' => 'cancelled',
            'payment_status' => 'refunded',
            'payment_method' => 'vietqr',
            'final_amount' => 100000,
        ], 1, 100000);

        // 4. Đơn đã hủy (phải bị loại)
        $this->createOrderWithItem($admin, $productA, [
            'order_type' => 'takeaway',
            'status' => 'cancelled',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'final_amount' => 80000,
        ], 1, 80000);

        // 5. Đơn chưa thanh toán (phải bị loại)
        $this->createOrderWithItem($admin, $productA, [
            'order_type' => 'dine_in',
            'table_id' => $table->id,
            'status' => 'pending',
            'payment_status' => 'pending_verification',
            'payment_method' => 'vietqr',
            'final_amount' => 70000,
        ], 1, 70000);

        /** @var ReportService $reportService */
        $reportService = app(ReportService::class);
        $today = $fixedNow->format('Y-m-d');

        $allReport = $reportService->buildReport([
            'from' => $today,
            'to' => $today,
            'payment_method' => 'all',
            'order_type' => 'all',
        ]);

        $this->assertSame(2, $allReport['summary']['orders_count']);
        $this->assertSame(90000, $allReport['summary']['total_revenue']);
        $this->assertSame(45000, $allReport['summary']['average_order_value']);
        $this->assertSame(15000, $allReport['summary']['total_discount']);
        $this->assertSame(15000, $allReport['summary']['voucher_discount']);

        // Top món giữ nguyên cả productB đã xóa mềm và snapshot doanh thu productA = 45.000 (không bị nâng lên 99.000)
        $this->assertCount(2, $allReport['top_products']);
        $this->assertSame($productB->id, $allReport['top_products'][0]['product_id']);
        $this->assertTrue($allReport['top_products'][0]['is_deleted']);
        $this->assertSame(2, $allReport['top_products'][0]['total_quantity']);
        $this->assertSame(60000, $allReport['top_products'][0]['total_revenue']);

        $this->assertSame($productA->id, $allReport['top_products'][1]['product_id']);
        $this->assertFalse($allReport['top_products'][1]['is_deleted']);
        $this->assertSame(45000, $allReport['top_products'][1]['total_revenue']);

        // Lọc theo payment_method & order_type
        $vietqrOnly = $reportService->buildReport([
            'from' => $today,
            'to' => $today,
            'payment_method' => 'vietqr',
            'order_type' => 'all',
        ]);
        $this->assertSame(1, $vietqrOnly['summary']['orders_count']);
        $this->assertSame(30000, $vietqrOnly['summary']['total_revenue']);

        $takeawayOnly = $reportService->buildReport([
            'from' => $today,
            'to' => $today,
            'payment_method' => 'all',
            'order_type' => 'takeaway',
        ]);
        $this->assertSame(1, $takeawayOnly['summary']['orders_count']);
        $this->assertSame(60000, $takeawayOnly['summary']['total_revenue']);

        // Đối chiếu thống nhất với Dashboard hôm nay
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['today_revenue'] === 90000 && $stats['today_paid_orders'] === 2;
            });

        // Giao diện /project/reports hiển thị đúng số liệu và badge Đã xóa mềm
        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['from' => $today, 'to' => $today]))
            ->assertOk()
            ->assertSee('90.000 đ')
            ->assertSee('Đã xóa mềm');

        // Khoảng ngày > 366 ngày bị từ chối validation
        $this->actingAs($admin)
            ->from(route('admin.reports.index'))
            ->get(route('admin.reports.index', [
                'from' => '2025-01-01',
                'to' => '2026-01-05',
            ]))
            ->assertSessionHasErrors('to');
    }

    public function test_report_groups_orders_strictly_by_asia_ho_chi_minh_timezone_boundaries(): void
    {
        $this->assertSame('Asia/Ho_Chi_Minh', config('app.timezone'));
        $this->clearSeededOrders();

        $admin = User::where('role', 'admin')->firstOrFail();
        $product = Product::firstOrFail();

        // 1. Khi app.timezone là Asia/Ho_Chi_Minh: 23:59:30 ngày 14/12 và 00:00:30 ngày 15/12
        $this->createOrderWithItem($admin, $product, [
            'order_date' => '2026-12-14 23:59:30',
            'final_amount' => 40000,
        ], 1, 40000);

        $this->createOrderWithItem($admin, $product, [
            'order_date' => '2026-12-15 00:00:30',
            'final_amount' => 55000,
        ], 1, 55000);

        /** @var ReportService $reportService */
        $reportService = app(ReportService::class);
        $report = $reportService->buildReport([
            'from' => '2026-12-14',
            'to' => '2026-12-15',
            'payment_method' => 'all',
            'order_type' => 'all',
        ]);

        $daily = collect($report['daily'])->keyBy('date');
        $hourly = collect($report['hourly'])->keyBy('hour');

        $this->assertSame(40000, $daily->get('2026-12-14')['revenue']);
        $this->assertSame(55000, $daily->get('2026-12-15')['revenue']);
        $this->assertSame(40000, $hourly->get(23)['revenue']);
        $this->assertSame(55000, $hourly->get(0)['revenue']);

        // 2. Kể cả khi DB lưu dưới múi giờ UTC (16:59:30 & 17:00:30 cùng ngày 14/12 UTC),
        // ReportService vẫn quy đổi sang Asia/Ho_Chi_Minh để tách 2 ngày 14/12 và 15/12 đúng chuẩn
        $this->clearSeededOrders();
        config(['app.timezone' => 'UTC']);

        $this->createOrderWithItem($admin, $product, [
            'order_date' => '2026-12-14 16:59:30',
            'final_amount' => 42000,
        ], 1, 42000);

        $this->createOrderWithItem($admin, $product, [
            'order_date' => '2026-12-14 17:00:30',
            'final_amount' => 58000,
        ], 1, 58000);

        $utcConvertedReport = $reportService->buildReport([
            'from' => '2026-12-14',
            'to' => '2026-12-15',
            'payment_method' => 'all',
            'order_type' => 'all',
        ]);

        $dailyUtc = collect($utcConvertedReport['daily'])->keyBy('date');
        $hourlyUtc = collect($utcConvertedReport['hourly'])->keyBy('hour');

        $this->assertSame(42000, $dailyUtc->get('2026-12-14')['revenue']);
        $this->assertSame(58000, $dailyUtc->get('2026-12-15')['revenue']);
        $this->assertSame(42000, $hourlyUtc->get(23)['revenue']);
        $this->assertSame(58000, $hourlyUtc->get(0)['revenue']);
    }

    public function test_csv_export_contains_utf8_bom_prevents_csv_injection_and_records_audit_log(): void
    {
        $this->clearSeededOrders();

        $fixedNow = Carbon::create(2026, 12, 14, 10, 30, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($fixedNow);

        $admin = User::where('role', 'admin')->firstOrFail();
        $categoryId = DB::table('categories')->value('id');

        $evilNames = [
            '=SUM(A1:A2)',
            "+CMD|'/C calc'!A0",
            '-1+1',
            '@HYPERLINK("http://evil.example","click")',
            'Cà phê sữa đá đặc biệt',
        ];

        $order = Order::create([
            'order_code' => 'ORD-CSV-001',
            'order_type' => 'dine_in',
            'queue_number' => 1,
            'user_id' => $admin->id,
            'order_date' => $fixedNow,
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'preparation_status' => 'served',
            'total_amount' => 150000,
            'discount_amount' => 0,
            'final_amount' => 150000,
            'points_redeemed' => 0,
            'points_earned' => 0,
        ]);

        foreach ($evilNames as $idx => $name) {
            $product = Product::create([
                'category_id' => $categoryId,
                'name' => $name,
                'price' => 30000,
                'status' => 'available',
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => 30000,
                'amount' => 30000,
            ]);
        }

        $today = $fixedNow->format('Y-m-d');
        $response = $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->get(route('admin.reports.export', [
                'from' => $today,
                'to' => $today,
                'payment_method' => 'cash',
                'order_type' => 'dine_in',
            ]));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename="bao-cao-doanh-thu-', (string) $response->headers->get('Content-Disposition'));

        $csvContent = (string) $response->getContent();

        // 1. Có UTF-8 BOM ở đầu file
        $this->assertTrue(str_starts_with($csvContent, "\xEF\xBB\xBF"));

        // 2. Chống CSV Injection: các ô bắt đầu bằng =, +, -, @ được thêm tiền tố '
        $this->assertStringContainsString("'=SUM(A1:A2)", $csvContent);
        $this->assertStringContainsString("'+CMD", $csvContent);
        $this->assertStringContainsString("'-1+1", $csvContent);
        $this->assertStringContainsString("'@HYPERLINK", $csvContent);
        $this->assertStringContainsString('Cà phê sữa đá đặc biệt', $csvContent);

        // 3. Ghi audit_logs cho lần xuất báo cáo
        $audit = AuditLog::where('action', 'report.exported')
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($admin->id, $audit->actor_user_id);
        $this->assertSame('report', $audit->target_type);
        $this->assertSame('10.20.30.40', $audit->ip_address);
        $this->assertSame('csv', $audit->new_values['format']);
        $this->assertSame($today, $audit->new_values['from']);
        $this->assertSame($today, $audit->new_values['to']);
        $this->assertSame('cash', $audit->new_values['payment_method']);
        $this->assertSame('dine_in', $audit->new_values['order_type']);
        $this->assertSame(1, $audit->new_values['orders_count']);
        $this->assertSame(150000, $audit->new_values['total_revenue']);
    }

    public function test_dashboard_and_reports_load_local_chart_js_without_cdn(): void
    {
        $this->assertFileExists(public_path('js/vendor/chart.umd.min.js'));

        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('js/vendor/chart.umd.min.js')
            ->assertDontSee('cdn.jsdelivr.net/npm/chart.js');

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('js/vendor/chart.umd.min.js')
            ->assertDontSee('cdn.jsdelivr.net/npm/chart.js');
    }

    public function test_revenue_scope_truth_table_for_served_paid_refunded_cancelled_and_unpaid_orders(): void
    {
        $this->clearSeededOrders();

        $fixedNow = Carbon::create(2026, 12, 14, 15, 0, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($fixedNow);

        $admin = User::where('role', 'admin')->firstOrFail();
        $product = Product::firstOrFail();

        // ĐƯỢC TÍNH: served + paid (completed + paid) = 40.000
        $this->createOrderWithItem($admin, $product, [
            'status' => 'completed',
            'preparation_status' => 'served',
            'payment_status' => 'paid',
            'final_amount' => 40000,
        ], 1, 40000);

        // ĐƯỢC TÍNH: preparing + paid (pending + paid) = 35.000
        $this->createOrderWithItem($admin, $product, [
            'status' => 'pending',
            'preparation_status' => 'preparing',
            'payment_status' => 'paid',
            'final_amount' => 35000,
        ], 1, 35000);

        // KHÔNG TÍNH: served + refunded (90.000)
        $this->createOrderWithItem($admin, $product, [
            'status' => 'completed',
            'preparation_status' => 'served',
            'payment_status' => 'refunded',
            'final_amount' => 90000,
        ], 1, 90000);

        // KHÔNG TÍNH: cancelled + paid (80.000)
        $this->createOrderWithItem($admin, $product, [
            'status' => 'cancelled',
            'preparation_status' => 'cancelled',
            'payment_status' => 'paid',
            'final_amount' => 80000,
        ], 1, 80000);

        // KHÔNG TÍNH: cancelled + unpaid (70.000)
        $this->createOrderWithItem($admin, $product, [
            'status' => 'cancelled',
            'preparation_status' => 'cancelled',
            'payment_status' => 'unpaid',
            'final_amount' => 70000,
        ], 1, 70000);

        // KHÔNG TÍNH: pending + unpaid (60.000)
        $this->createOrderWithItem($admin, $product, [
            'status' => 'pending',
            'preparation_status' => 'waiting',
            'payment_status' => 'unpaid',
            'final_amount' => 60000,
        ], 1, 60000);

        // KHÔNG TÍNH: completed/served + unpaid bất thường (50.000)
        $this->createOrderWithItem($admin, $product, [
            'status' => 'completed',
            'preparation_status' => 'served',
            'payment_status' => 'unpaid',
            'final_amount' => 50000,
        ], 1, 50000);

        /** @var ReportService $reportService */
        $reportService = app(ReportService::class);
        $today = $fixedNow->format('Y-m-d');
        $report = $reportService->buildReport([
            'from' => $today,
            'to' => $today,
            'payment_method' => 'all',
            'order_type' => 'all',
        ]);

        $this->assertSame(2, $report['summary']['orders_count']);
        $this->assertSame(75000, $report['summary']['total_revenue']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['today_revenue'] === 75000 && $stats['today_paid_orders'] === 2);
    }

    public function test_customer_order_api_returns_iso8601_with_timezone_offset_for_expires_at_and_server_time(): void
    {
        $fixedNow = Carbon::create(2026, 12, 14, 15, 30, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($fixedNow);

        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $product = Product::where('status', 'available')->firstOrFail();
        $token = $customer->createToken('mobile-test')->plainTextToken;

        $res = $this->withToken($token)
            ->postJson('/api/customer/orders', [
                'order_type' => 'takeaway',
                'payment_method' => 'vietqr',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1],
                ],
            ]);

        $res->assertStatus(201);

        $orderDate = (string) $res->json('order.order_date');
        $expiresAt = (string) $res->json('order.expires_at');
        $serverTime = (string) $res->json('order.server_time');

        $isoWithOffsetPattern = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+07:00$/';
        $this->assertMatchesRegularExpression($isoWithOffsetPattern, $orderDate);
        $this->assertMatchesRegularExpression($isoWithOffsetPattern, $expiresAt);
        $this->assertMatchesRegularExpression($isoWithOffsetPattern, $serverTime);

        $remainingSeconds = Carbon::parse($expiresAt)->timestamp - Carbon::parse($serverTime)->timestamp;
        $this->assertSame(600, $remainingSeconds);
    }

    public function test_paid_pos_api_order_appears_in_both_dashboard_and_reports(): void
    {
        $this->clearSeededOrders();

        $fixedNow = Carbon::create(2026, 12, 14, 14, 20, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($fixedNow);

        $admin = User::where('role', 'admin')->firstOrFail();
        $staff = User::where('role', 'staff')->firstOrFail();
        $staffToken = $staff->createToken('pos-staff')->plainTextToken;
        $table = DiningTable::where('status', 'empty')->firstOrFail();
        $product = Product::where('status', 'available')->firstOrFail();

        // 1. Nhân viên mở bàn qua POS API
        $openRes = $this->withToken($staffToken)
            ->postJson('/api/orders', ['table_id' => $table->id])
            ->assertStatus(201);
        $orderId = $openRes->json('data.id');

        // 2. Thêm 2 ly qua POS API
        $this->app['auth']->forgetGuards();
        $this->withToken($staffToken)
            ->postJson("/api/orders/{$orderId}/items", [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertOk();

        // Chưa thu tiền: Dashboard & Báo cáo phải = 0
        /** @var ReportService $reportService */
        $reportService = app(ReportService::class);
        $today = $fixedNow->format('Y-m-d');
        $beforePay = $reportService->buildReport([
            'from' => $today,
            'to' => $today,
            'payment_method' => 'all',
            'order_type' => 'all',
        ]);
        $this->assertSame(0, $beforePay['summary']['orders_count']);
        $this->assertSame(0, $beforePay['summary']['total_revenue']);

        // 3. Nhân viên thu tiền mặt qua POS API
        $expectedAmount = 2 * (int) $product->price;
        $this->app['auth']->forgetGuards();
        $payRes = $this->withToken($staffToken)
            ->postJson("/api/orders/{$orderId}/pay", [
                'payment_method' => 'cash',
                'amount_received' => $expectedAmount,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $order = Order::findOrFail($orderId);
        $this->assertSame('completed', $order->status);
        $this->assertSame('paid', $order->payment_status);

        // 4. Sau thu tiền: cả Dashboard lẫn Báo cáo đều tính đúng đơn POS này
        $afterPay = $reportService->buildReport([
            'from' => $today,
            'to' => $today,
            'payment_method' => 'all',
            'order_type' => 'all',
        ]);
        $this->assertSame(1, $afterPay['summary']['orders_count']);
        $this->assertSame($expectedAmount, $afterPay['summary']['total_revenue']);

        $this->app['auth']->forgetGuards();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['today_revenue'] === $expectedAmount && $stats['today_paid_orders'] === 1);
    }

    public function test_expire_unpaid_orders_command_respects_exact_boundary_with_carbon_set_test_now(): void
    {
        $this->clearSeededOrders();

        // Tạo đơn lúc 23:55:00 (+07:00) ngày 14/12 -> expires_at = 2026-12-15 00:05:00 (+07:00)
        $createdAt = Carbon::create(2026, 12, 14, 23, 55, 0, 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($createdAt);

        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $product = Product::where('status', 'available')->firstOrFail();
        $token = $customer->createToken('expire-boundary')->plainTextToken;

        $createRes = $this->withToken($token)
            ->postJson('/api/customer/orders', [
                'order_type' => 'takeaway',
                'payment_method' => 'vietqr',
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->assertStatus(201);

        $orderId = (int) $createRes->json('order.id');
        $order = Order::findOrFail($orderId);
        $this->assertSame('2026-12-15 00:05:00', $order->expires_at->timezone('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'));

        // Còn 1 giây trước hạn (00:04:59): KHÔNG được hủy
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 0, 4, 59, 'Asia/Ho_Chi_Minh'));
        Artisan::call('orders:expire-unpaid');
        $order->refresh();
        $this->assertSame('pending', $order->status);
        $this->assertSame('unpaid', $order->payment_status);

        // Chạm đúng hạn (00:05:00): TỰ ĐỘNG HỦY
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 0, 5, 0, 'Asia/Ho_Chi_Minh'));
        Artisan::call('orders:expire-unpaid');
        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('Quá hạn thanh toán', $order->cancel_reason);
    }
}
