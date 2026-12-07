<?php

namespace Tests\Feature;

use App\Models\BankSetting;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Services\LoyaltyService;
use App\Services\PrepaidOrderService;
use App\Services\VietQrService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Stage4WebAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_web_role_permissions_for_staff_and_admin(): void
    {
        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();

        // 1. Staff đăng nhập Web được chuyển thẳng vào /project/barista
        $this->post(route('admin.login.submit'), [
            'email' => 'staff1@coffee.test',
            'password' => 'Staff@123',
        ])->assertRedirect(route('admin.barista.index'));

        // Staff vào được /project/barista và /project/tables
        $this->actingAs($staff)->get(route('admin.barista.index'))->assertStatus(200);
        $this->actingAs($staff)->get(route('admin.tables.index'))->assertStatus(200);

        // Staff bị chặn 403 khi vào /project/bank-settings hoặc /project/vouchers hoặc Dashboard Admin
        $this->actingAs($staff)->get(route('admin.bank-settings.edit'))->assertStatus(403);
        $this->actingAs($staff)->get(route('admin.vouchers.index'))->assertStatus(403);
        $this->actingAs($staff)->get(route('admin.dashboard'))->assertStatus(403);

        // 2. Admin truy cập được toàn bộ
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.barista.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.vouchers.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.bank-settings.edit'))->assertStatus(200);
    }

    public function test_barista_feed_confirm_payment_preparation_transitions_cancel_and_80mm_bill_print(): void
    {
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $customer = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm
        $table = DiningTable::where('table_number', 1)->firstOrFail();
        $coldBrew = Product::where('name', 'Cold Brew cam sả')->firstOrFail(); // 45.000đ
        $voucher15k = Voucher::where('code', 'GIAM15K')->firstOrFail(); // 15 điểm

        $loyalty = app(LoyaltyService::class);
        $prepaid = app(PrepaidOrderService::class);

        // Đổi voucher & tạo đơn 1 (2 ly x 45k = 90k - 15k = 75k -> +7 điểm khi paid)
        $cv1 = $loyalty->redeemVoucher($customer, $voucher15k->id);
        $order1 = $prepaid->createCustomerOrder($customer->fresh(), $table->qr_token, [
            ['product_id' => $coldBrew->id, 'quantity' => 2, 'note' => 'Ít đá, thêm cam'],
        ], $cv1->id)['order'];

        // Tạo đơn 2 để kiểm tra hủy đơn hoàn voucher
        $cv2 = $loyalty->redeemVoucher($customer->fresh(), $voucher15k->id);
        $order2 = $prepaid->createCustomerOrder($customer->fresh(), $table->qr_token, [
            ['product_id' => $coldBrew->id, 'quantity' => 1],
        ], $cv2->id)['order'];

        // 1. Feed ban đầu có 2 đơn ở awaiting_payment
        $this->actingAs($staff)
            ->getJson(route('admin.barista.feed'))
            ->assertStatus(200)
            ->assertJsonCount(2, 'awaiting_payment')
            ->assertJsonCount(0, 'waiting');

        // 2. Nhân viên bấm xác nhận đã nhận tiền cho order1 -> chuyển sang paid + waiting + cộng 7 điểm
        $pointsBefore = $customer->fresh()->points;
        $this->actingAs($staff)
            ->postJson(route('admin.barista.confirm-payment', $order1->id))
            ->assertStatus(200)
            ->assertJsonPath('order.payment_status', 'paid');

        $this->assertSame($pointsBefore + 7, $customer->fresh()->points);

        // 3. Chuyển trạng thái pha chế: waiting -> preparing -> served
        $this->actingAs($staff)
            ->postJson(route('admin.barista.status', $order1->id), ['status' => 'preparing'])
            ->assertStatus(200)
            ->assertJsonPath('order.preparation_status', 'preparing');

        $this->actingAs($staff)
            ->postJson(route('admin.barista.status', $order1->id), ['status' => 'served'])
            ->assertStatus(200)
            ->assertJsonPath('order.preparation_status', 'served')
            ->assertJsonPath('order.status', 'completed');

        // 4. Hủy đơn order2 -> hoàn voucher cv2 về 'unused'
        $this->actingAs($staff)
            ->postJson(route('admin.barista.cancel', $order2->id), ['reason' => 'Khách báo nhầm bàn'])
            ->assertStatus(200)
            ->assertJsonPath('order.status', 'cancelled');

        $this->assertSame('unused', $cv2->fresh()->status);

        // 5. Trang In Bill 80mm hiển thị đầy đủ mã đơn, tên món, ghi chú, mã voucher GIAM15K và trạng thái ĐÃ THANH TOÁN VIETQR
        $this->actingAs($staff)
            ->get(route('admin.orders.print', $order1->id))
            ->assertStatus(200)
            ->assertSee($order1->order_code)
            ->assertSee('Cold Brew cam sả')
            ->assertSee('Ít đá, thêm cam')
            ->assertSee('GIAM15K')
            ->assertSee('ĐÃ THANH TOÁN VIETQR');
    }

    public function test_table_qr_print_regenerate_qr_and_release_table(): void
    {
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $table = DiningTable::where('table_number', 4)->firstOrFail();
        $table->update(['status' => 'occupied']);
        $oldQrToken = $table->qr_token;

        // Trang in QR 1 bàn và tất cả bàn trả 200
        $this->actingAs($staff)->get(route('admin.tables.qr-print', $table->id))
            ->assertStatus(200)
            ->assertSee('BÀN SỐ 4');
        $this->actingAs($staff)->get(route('admin.tables.qr-print-all'))->assertStatus(200);

        // Làm mới mã QR chống spam
        $this->actingAs($staff)
            ->post(route('admin.tables.regenerate-qr', $table->id))
            ->assertRedirect();
        $this->assertNotSame($oldQrToken, $table->fresh()->qr_token);

        // Trả bàn về empty
        $this->actingAs($staff)
            ->post(route('admin.tables.release', $table->id))
            ->assertRedirect();
        $this->assertSame('empty', $table->fresh()->status);
    }

    public function test_voucher_crud_toggle_and_safe_delete_protection(): void
    {
        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $customer = Customer::where('phone', '0912345678')->firstOrFail();

        // 1. Tạo voucher mới
        $this->actingAs($admin)
            ->post(route('admin.vouchers.store'), [
                'code' => 'GIAM20K_NEW',
                'name' => 'Giảm 20k đơn từ 50k',
                'type' => 'fixed',
                'discount_value' => 20000,
                'points_required' => 20,
                'min_order_amount' => 50000,
                'is_active' => 1,
            ])->assertRedirect(route('admin.vouchers.index'));

        $voucher = Voucher::where('code', 'GIAM20K_NEW')->firstOrFail();

        // 2. Toggle trạng thái is_active
        $this->actingAs($admin)->post(route('admin.vouchers.toggle', $voucher->id))->assertRedirect();
        $this->assertFalse($voucher->fresh()->is_active);

        // Mở lại để khách đổi thử
        $this->actingAs($admin)->post(route('admin.vouchers.toggle', $voucher->id))->assertRedirect();
        app(LoyaltyService::class)->redeemVoucher($customer, $voucher->id);

        // 3. Đã có khách đổi -> không cho xóa cứng
        $this->actingAs($admin)
            ->delete(route('admin.vouchers.destroy', $voucher->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('vouchers', ['id' => $voucher->id]);
    }

    public function test_bank_settings_update_and_customer_lock_revokes_sanctum_tokens(): void
    {
        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $customer = Customer::where('phone', '0901234567')->firstOrFail();

        // 1. Cập nhật cấu hình ngân hàng VietQR + bật auto_approve_demo
        $this->actingAs($admin)
            ->put(route('admin.bank-settings.update'), [
                'bank_id' => 'VCB',
                'account_no' => '9988776655',
                'account_name' => 'QUAN CA PHE TEST',
                'qr_template' => 'compact2',
                'auto_approve_demo' => '1',
            ])->assertRedirect(route('admin.bank-settings.edit'));

        $setting = BankSetting::current()->fresh();
        $this->assertSame('VCB', $setting->bank_id);
        $this->assertSame('9988776655', $setting->account_no);
        $this->assertTrue($setting->auto_approve_demo);

        $preview = app(VietQrService::class)->generatePreviewQr($setting, 50000);
        $this->assertStringStartsWith('https://img.vietqr.io/image/VCB-9988776655-compact2.png', $preview['qr_url']);

        // 2. Admin khóa khách hàng trên Web Admin -> tự thu hồi toàn bộ Sanctum tokens của khách
        $customer->createToken('customer-phone-1');
        $customer->createToken('customer-phone-2');
        $this->assertSame(2, $customer->tokens()->count());

        $this->actingAs($admin)
            ->post(route('admin.customers.toggle-lock', $customer->id))
            ->assertRedirect();

        $this->assertSame('locked', $customer->fresh()->status);
        $this->assertSame(0, $customer->tokens()->count());
    }
}

