<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BankSetting;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Stage3AuditLogTest extends TestCase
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

    public function test_audit_logs_page_is_admin_only_and_strictly_immutable(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $staff = User::where('role', 'staff')->firstOrFail();

        // Guest -> redirect về login
        $this->get(route('admin.audit-logs.index'))
            ->assertRedirect(route('admin.login'));

        // Staff -> 403 Forbidden
        $this->actingAs($staff)
            ->get(route('admin.audit-logs.index'))
            ->assertStatus(403);

        // Không tồn tại bất kỳ route POST/PUT/PATCH/DELETE nào cho audit-logs
        $mutatingRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_contains($r->uri(), 'audit-logs'))
            ->reject(fn ($r) => $r->methods() === ['GET', 'HEAD'] || in_array('GET', $r->methods(), true))
            ->values();
        $this->assertCount(0, $mutatingRoutes);

        // Admin mở trang -> 200, không có nút sửa/xóa
        $this->actingAs($admin)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('Nhật ký Thao tác Quản trị (Audit Log)')
            ->assertSee('Chỉ Admin')
            ->assertDontSee('name="_method" value="DELETE"', false)
            ->assertDontSee('name="_method" value="PUT"', false);

        // Gọi DELETE/PUT tới /project/audit-logs/1 -> bị chặn 404/405
        $this->actingAs($admin)
            ->delete('/project/audit-logs/1')
            ->assertStatus(404);
    }

    public function test_each_sensitive_event_records_exactly_one_audit_log_without_exposing_secrets(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $staff = User::where('role', 'staff')->firstOrFail();
        $staff2 = User::where('email', 'staff2@coffee.test')->firstOrFail();
        $product = Product::firstOrFail();
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $voucher = Voucher::where('code', 'GIAM15K')->firstOrFail();

        // 1. Đổi giá món -> sinh đúng 1 log; sửa mỗi tên giữ nguyên giá -> không sinh thêm log
        $oldPrice = (int) $product->price;
        $newPrice = $oldPrice + 7000;
        $this->actingAs($admin)
            ->put(route('admin.products.update', $product->id), [
                'category_id' => $product->category_id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $newPrice,
                'status' => $product->status,
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame(1, AuditLog::where('action', 'product.price_updated')->count());
        $priceLog = AuditLog::where('action', 'product.price_updated')->firstOrFail();
        $this->assertSame($admin->id, $priceLog->actor_user_id);
        $this->assertSame($oldPrice, $priceLog->old_values['price']);
        $this->assertSame($newPrice, $priceLog->new_values['price']);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product->id), [
                'category_id' => $product->category_id,
                'name' => $product->name.' Đặc Biệt',
                'description' => $product->description,
                'price' => $newPrice,
                'status' => $product->status,
            ])
            ->assertRedirect(route('admin.products.index'));
        $this->assertSame(1, AuditLog::where('action', 'product.price_updated')->count());

        // 2. Sửa & Xóa mềm voucher -> mỗi thao tác sinh đúng 1 log
        $this->actingAs($admin)
            ->put(route('admin.vouchers.update', $voucher->id), [
                'code' => $voucher->code,
                'name' => 'Giảm 20k mới',
                'type' => 'fixed',
                'discount_value' => 20000,
                'points_required' => 20,
                'min_order_amount' => 50000,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.vouchers.index'));
        $this->assertSame(1, AuditLog::where('action', 'voucher.updated')->count());

        $voucherToDelete = Voucher::create([
            'code' => 'DELTEST10',
            'name' => 'Voucher Test Delete',
            'type' => 'fixed',
            'discount_value' => 10000,
            'points_required' => 10,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);
        $this->actingAs($admin)
            ->delete(route('admin.vouchers.destroy', $voucherToDelete->id))
            ->assertRedirect(route('admin.vouchers.index'));
        $this->assertSame(1, AuditLog::where('action', 'voucher.deleted')->count());

        // 3. Chỉnh điểm thủ công -> sinh đúng 1 log
        $oldPoints = (int) $customer->points;
        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer->id), [
                'name' => $customer->name,
                'phone' => $customer->phone,
                'points' => $oldPoints + 35,
                'points_reason' => 'Bù điểm lỗi quét mã tại quầy',
            ])
            ->assertRedirect();
        $this->assertSame(1, AuditLog::where('action', 'customer.points_adjusted')->count());
        $pointLog = AuditLog::where('action', 'customer.points_adjusted')->firstOrFail();
        $this->assertSame($oldPoints, $pointLog->old_values['points']);
        $this->assertSame($oldPoints + 35, $pointLog->new_values['points']);
        $this->assertSame(35, $pointLog->new_values['delta']);
        $this->assertSame('Bù điểm lỗi quét mã tại quầy', $pointLog->note);

        // 4. Hoàn tiền -> sinh đúng 1 log (ngay cả khi nhân viên thao tác ở màn pha chế)
        $paidOrder = Order::create([
            'order_code' => 'HD-REFUND-AUDIT-1',
            'order_type' => 'takeaway',
            'queue_number' => 99,
            'user_id' => $staff->id,
            'customer_id' => $customer->id,
            'order_date' => now(),
            'status' => 'pending',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'preparation_status' => 'waiting',
            'total_amount' => 45000,
            'discount_amount' => 0,
            'final_amount' => 45000,
            'points_redeemed' => 0,
            'points_earned' => 4,
        ]);
        OrderItem::create([
            'order_id' => $paidOrder->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 45000,
            'amount' => 45000,
        ]);
        $this->actingAs($staff)
            ->post(route('admin.barista.refund', $paidOrder->id), [
                'reason' => 'Khách đổi ý trước khi pha chế',
            ])
            ->assertRedirect();
        $this->assertSame(1, AuditLog::where('action', 'order.refunded')->count());
        $refundLog = AuditLog::where('action', 'order.refunded')->firstOrFail();
        $this->assertSame($staff->id, $refundLog->actor_user_id);
        $this->assertSame(45000, $refundLog->new_values['refund_amount']);

        // 5. Khóa & mở khóa khách hàng -> 2 lần thao tác sinh 2 log
        $this->actingAs($admin)->post(route('admin.customers.toggle-lock', $customer->id))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.customers.toggle-lock', $customer->id))->assertRedirect();
        $this->assertSame(2, AuditLog::where('action', 'customer.lock_toggled')->count());

        // 6. Khóa & mở khóa nhân viên -> sinh log và không lộ mật khẩu khi cập nhật user
        $this->actingAs($admin)->post(route('admin.users.toggle-lock', $staff2->id))->assertRedirect();
        $this->actingAs($admin)->put(route('admin.users.update', $staff2->id), [
            'name' => $staff2->name,
            'email' => $staff2->email,
            'password' => 'SecretStaffPass#99',
            'role' => 'staff',
            'status' => 'active',
        ])->assertRedirect();
        $this->assertSame(2, AuditLog::where('action', 'user.lock_toggled')->count());

        // 7. Cấp mật khẩu tạm -> sinh đúng 1 log và không lộ mật khẩu
        $tempRes = $this->actingAs($admin)
            ->postJson(route('admin.customers.temporary-password', $customer->id))
            ->assertOk();
        $tempPwd = (string) $tempRes->json('temporary_password');
        $this->assertSame(1, AuditLog::where('action', 'customer.temporary_password_issued')->count());

        // 8. Đổi cấu hình ngân hàng + bật/tắt auto_approve_demo -> chỉ lưu số TK đã che
        $rawAccountNo = '098765432100';
        $this->actingAs($admin)
            ->put(route('admin.bank-settings.update'), [
                'bank_id' => 'MB',
                'bank_name' => 'MB Bank',
                'account_no' => $rawAccountNo,
                'account_name' => 'QUAN CA PHE',
                'qr_template' => 'compact2',
                'auto_approve_demo' => '1',
            ])
            ->assertRedirect(route('admin.bank-settings.edit'));
        $this->assertSame(1, AuditLog::where('action', 'bank_setting.updated')->count());
        $bankLog = AuditLog::where('action', 'bank_setting.updated')->firstOrFail();
        $this->assertSame('********2100', $bankLog->new_values['account_no_masked']);
        $this->assertTrue($bankLog->new_values['auto_approve_demo']);

        // 9. Xuất báo cáo CSV -> sinh đúng 1 log
        $this->actingAs($admin)
            ->get(route('admin.reports.export'))
            ->assertOk();
        $this->assertSame(1, AuditLog::where('action', 'report.exported')->count());

        // Kiểm tra toàn bộ audit_logs không hề chứa bí mật nhạy cảm
        $allLogsDump = json_encode(AuditLog::all()->toArray(), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('SecretStaffPass#99', (string) $allLogsDump);
        $this->assertStringNotContainsString($tempPwd, (string) $allLogsDump);
        $this->assertStringNotContainsString($rawAccountNo, (string) $allLogsDump);
        $this->assertStringNotContainsString('$2y$', (string) $allLogsDump);
    }

    public function test_audit_log_service_strips_sensitive_keys_and_masks_bank_accounts(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->assertSame('*****5678', AuditLogService::maskAccountNumber('01234 5678'));
        $this->assertSame('****', AuditLogService::maskAccountNumber('1234'));
        $this->assertNull(AuditLogService::maskAccountNumber('   '));

        /** @var AuditLogService $service */
        $service = app(AuditLogService::class);
        $log = $service->record(
            actor: $admin,
            action: 'security.test',
            targetType: 'customer',
            targetId: 1,
            oldValues: [
                'name' => 'Khách A',
                'password' => 'old-secret',
                'token' => 'tok-123',
                'account_no' => '999988887777',
            ],
            newValues: [
                'name' => 'Khách B',
                'hash' => '$2y$12$abcdefghijklmnopqrstuv',
                'nested' => [
                    'secret' => 'hidden',
                    'note_ok' => 'giữ lại',
                ],
            ],
        );

        $fresh = $log->fresh();
        $this->assertArrayNotHasKey('password', $fresh->old_values);
        $this->assertArrayNotHasKey('token', $fresh->old_values);
        $this->assertArrayNotHasKey('account_no', $fresh->old_values);
        $this->assertArrayNotHasKey('hash', $fresh->new_values);
        $this->assertArrayNotHasKey('secret', $fresh->new_values['nested']);
        $this->assertSame('giữ lại', $fresh->new_values['nested']['note_ok']);
    }

    public function test_audit_logs_filters_and_pagination_work_correctly(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $staff = User::where('role', 'staff')->firstOrFail();
        $service = app(AuditLogService::class);

        // Tạo 25 dòng log (22 dòng ngày 2026-12-10 của admin với product.price_updated,
        // và 3 dòng ngày 2026-12-14 của staff với order.refunded)
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 14, 0, 0, 'Asia/Ho_Chi_Minh'));
        for ($i = 1; $i <= 22; $i++) {
            $service->record(
                actor: $admin,
                action: 'product.price_updated',
                targetType: 'product',
                targetId: $i,
                oldValues: ['price' => 30000],
                newValues: ['price' => 30000 + ($i * 1000)],
                note: "Cập nhật giá món #{$i}",
            );
        }

        Carbon::setTestNow(Carbon::create(2026, 12, 14, 16, 0, 0, 'Asia/Ho_Chi_Minh'));
        for ($j = 1; $j <= 3; $j++) {
            $service->record(
                actor: $staff,
                action: 'order.refunded',
                targetType: 'order',
                targetId: $j,
                oldValues: ['payment_status' => 'paid'],
                newValues: ['payment_status' => 'refunded'],
                note: "Hoàn đơn #{$j}",
            );
        }

        // Phân trang: trang 1 = 20 dòng, trang 2 = 5 dòng
        $page1 = $this->actingAs($admin)->get(route('admin.audit-logs.index'));
        $page1->assertOk()->assertViewHas('logs', fn ($logs) => $logs->total() === 25 && $logs->count() === 20);

        $page2 = $this->actingAs($admin)->get(route('admin.audit-logs.index', ['page' => 2]));
        $page2->assertOk()->assertViewHas('logs', fn ($logs) => $logs->total() === 25 && $logs->count() === 5);

        // Lọc theo hành động + người thực hiện + khoảng ngày
        $filtered = $this->actingAs($admin)->get(route('admin.audit-logs.index', [
            'from' => '2026-12-14',
            'to' => '2026-12-14',
            'action' => 'order.refunded',
            'actor_user_id' => $staff->id,
        ]));
        $filtered->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->total() === 3)
            ->assertSee('Hoàn đơn #3')
            ->assertDontSee('Cập nhật giá món #1');
    }

    public function test_audit_logs_retain_actor_name_when_actor_user_is_locked_or_deleted(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $tempStaff = User::create([
            'name' => 'Nhân Viên Tạm',
            'email' => 'temp_actor@coffee.test',
            'password' => 'Temp@123',
            'role' => 'staff',
            'status' => 'active',
        ]);

        /** @var AuditLogService $service */
        $service = app(AuditLogService::class);
        $log = $service->record(
            actor: $tempStaff,
            action: 'order.refunded',
            targetType: 'order',
            targetId: 999,
            oldValues: ['payment_status' => 'paid'],
            newValues: ['payment_status' => 'refunded', 'refund_amount' => 35000],
            note: 'Kiểm thử giữ tên khi xóa user',
        );

        // Khóa tài khoản: log vẫn còn nguyên
        $this->actingAs($admin)
            ->post(route('admin.users.toggle-lock', $tempStaff->id))
            ->assertRedirect();
        $this->assertNotNull(AuditLog::find($log->id));

        // Xóa tài khoản user: khóa ngoại nullOnDelete() set actor_user_id = null nhưng KHÔNG xóa log và giữ nguyên actor_name
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $tempStaff->id))
            ->assertRedirect(route('admin.users.index'));
        $this->assertNull(User::find($tempStaff->id));

        $retained = AuditLog::find($log->id);
        $this->assertNotNull($retained);
        $this->assertNull($retained->actor_user_id);
        $this->assertSame('Nhân Viên Tạm', $retained->actor_name);

        $this->actingAs($admin)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('Nhân Viên Tạm')
            ->assertSee('Tài khoản đã xóa');
    }

    public function test_option_extra_price_change_records_option_price_updated_audit_log(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $option = ProductOption::with('group.product')->firstOrFail();
        $product = $option->group->product;

        $oldExtraPrice = (int) $option->extra_price;
        $newExtraPrice = $oldExtraPrice + 5000;

        // Đổi extra_price -> sinh đúng 1 dòng option.price_updated
        $this->actingAs($admin)
            ->put(route('admin.products.options.update', [$product->id, $option->id]), [
                'name' => $option->name,
                'extra_price' => $newExtraPrice,
                'is_default' => $option->is_default ? '1' : '0',
                'is_active' => '1',
                'sort_order' => $option->sort_order,
            ])
            ->assertRedirect(route('admin.products.edit', $product->id));

        $this->assertSame(1, AuditLog::where('action', 'option.price_updated')->count());
        $log = AuditLog::where('action', 'option.price_updated')->firstOrFail();
        $this->assertSame($admin->id, $log->actor_user_id);
        $this->assertSame('product_option', $log->target_type);
        $this->assertSame($option->id, $log->target_id);
        $this->assertSame($oldExtraPrice, $log->old_values['extra_price']);
        $this->assertSame($newExtraPrice, $log->new_values['extra_price']);

        // Chỉ đổi tên, giữ nguyên extra_price -> không sinh thêm log đổi phụ phí
        $this->actingAs($admin)
            ->put(route('admin.products.options.update', [$product->id, $option->id]), [
                'name' => $option->name.' Mới',
                'extra_price' => $newExtraPrice,
                'is_default' => $option->is_default ? '1' : '0',
                'is_active' => '1',
                'sort_order' => $option->sort_order,
            ])
            ->assertRedirect(route('admin.products.edit', $product->id));

        $this->assertSame(1, AuditLog::where('action', 'option.price_updated')->count());
    }
}
