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
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Stage2ServicesTest extends TestCase
{
    use RefreshDatabase;

    protected VietQrService $vietQrService;

    protected LoyaltyService $loyaltyService;

    protected PrepaidOrderService $prepaidOrderService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->vietQrService = app(VietQrService::class);
        $this->loyaltyService = app(LoyaltyService::class);
        $this->prepaidOrderService = app(PrepaidOrderService::class);
    }

    public function test_redeem_voucher_deducts_points_and_blocks_when_insufficient_points(): void
    {
        $richCustomer = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm
        $poorCustomer = Customer::where('phone', '0945678901')->firstOrFail(); // 0 điểm
        $voucher15k = Voucher::where('code', 'GIAM15K')->firstOrFail(); // 15 điểm

        // 1. Đổi thành công khi đủ điểm
        $cv = $this->loyaltyService->redeemVoucher($richCustomer, $voucher15k->id);
        $this->assertSame('unused', $cv->status);
        $this->assertSame(35, $richCustomer->fresh()->points);

        // 2. Bị chặn ValidationException (422) khi không đủ điểm
        $this->expectException(ValidationException::class);
        $this->loyaltyService->redeemVoucher($poorCustomer, $voucher15k->id);
    }

    public function test_create_prepaid_order_generates_vietqr_and_rejects_invalid_qr_or_out_of_stock(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $table = DiningTable::where('table_number', 1)->firstOrFail();
        $cfSuaDa = Product::where('name', 'Cà phê sữa đá')->firstOrFail(); // 29.000đ
        $outOfStock = Product::where('status', 'out_of_stock')->firstOrFail();

        // 1. Sai qr_token bị chặn
        try {
            $this->prepaidOrderService->createCustomerOrder($customer, 'INVALID_QR_TOKEN', [
                ['product_id' => $cfSuaDa->id, 'quantity' => 1],
            ]);
            $this->fail('Phải ném ValidationException khi sai qr_token.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('qr_token', $e->errors());
        }

        // 2. Đặt món out_of_stock bị chặn
        try {
            $this->prepaidOrderService->createCustomerOrder($customer, $table->qr_token, [
                ['product_id' => $outOfStock->id, 'quantity' => 1],
            ]);
            $this->fail('Phải ném ValidationException khi đặt món hết hàng.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('product_id', $e->errors());
        }

        // 3. Đặt 2 ly Cà phê sữa đá (kể cả truyền client price sai = 1đ vẫn lấy giá thật DB = 29.000đ)
        $result = $this->prepaidOrderService->createCustomerOrder(
            $customer,
            'COFFEE_QR|'.$table->qr_token,
            [
                ['product_id' => $cfSuaDa->id, 'quantity' => 1, 'price' => 1, 'note' => 'Ít đường'],
                ['product_id' => $cfSuaDa->id, 'quantity' => 1, 'price' => 1, 'note' => 'Ít đường'],
            ]
        );

        $order = $result['order'];
        $vietqr = $result['vietqr'];

        $this->assertMatchesRegularExpression('/^HD\d{8}-\d{4}$/', $order->order_code);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('waiting', $order->preparation_status);
        $this->assertSame(58000, $order->total_amount);
        $this->assertSame(58000, $order->final_amount);
        $this->assertCount(1, $order->items);
        $this->assertSame(2, $order->items->first()->quantity);

        $expectedContent = 'COFFEE '.str_replace('-', '', $order->order_code);
        $this->assertSame($expectedContent, $vietqr['transfer_content']);
        $this->assertSame(58000, $vietqr['amount']);
        $this->assertStringStartsWith('https://img.vietqr.io/image/MB-0123456789-compact2.png', $vietqr['qr_url']);
        $this->assertStringContainsString('amount=58000', $vietqr['qr_url']);
        $this->assertStringContainsString(urlencode($expectedContent), $vietqr['qr_url']);
    }

    public function test_confirm_payment_creates_payment_occupies_table_awards_points_and_prevents_double_confirm(): void
    {
        $customer = Customer::where('phone', '0945678901')->firstOrFail(); // 0 điểm
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $table = DiningTable::where('table_number', 3)->firstOrFail();
        $coldBrew = Product::where('name', 'Cold Brew cam sả')->firstOrFail(); // 45.000đ

        // Đặt 2 ly Cold Brew = 90.000đ -> dự kiến cộng 9 điểm
        $created = $this->prepaidOrderService->createCustomerOrder($customer, $table->qr_token, [
            ['product_id' => $coldBrew->id, 'quantity' => 2],
        ]);
        $order = $created['order'];

        // Khách báo đã chuyển khoản (auto_approve_demo = false -> pending_verification)
        $pendingOrder = $this->prepaidOrderService->markCustomerTransferred($order, $customer);
        $this->assertSame('pending_verification', $pendingOrder->payment_status);

        // Nhân viên xác nhận đã nhận tiền
        $paidOrder = $this->prepaidOrderService->confirmPayment($pendingOrder, $staff);
        $this->assertSame('paid', $paidOrder->payment_status);
        $this->assertSame('vietqr', $paidOrder->payment->payment_method);
        $this->assertSame(90000, $paidOrder->payment->amount);
        $this->assertSame('occupied', $table->fresh()->status);
        $this->assertSame(9, $paidOrder->points_earned);
        $this->assertSame(9, $customer->fresh()->points);

        // Chống bấm xác nhận thanh toán lần 2
        $this->expectException(ValidationException::class);
        $this->prepaidOrderService->confirmPayment($paidOrder, $staff);
    }

    public function test_auto_approve_demo_automatically_confirms_payment_and_awards_points(): void
    {
        BankSetting::current()->update(['auto_approve_demo' => true]);

        $customer = Customer::where('phone', '0945678901')->firstOrFail(); // 0 điểm
        $table = DiningTable::where('table_number', 4)->firstOrFail();
        $product = Product::where('name', 'Trà sen vàng macchiato')->firstOrFail(); // 45.000đ

        $created = $this->prepaidOrderService->createCustomerOrder($customer, $table->qr_token, [
            ['product_id' => $product->id, 'quantity' => 2], // 90.000đ -> +9 điểm
        ]);

        $approvedOrder = $this->prepaidOrderService->markCustomerTransferred($created['order'], $customer);

        $this->assertSame('paid', $approvedOrder->payment_status);
        $this->assertNotNull($approvedOrder->payment);
        $this->assertSame(9, $approvedOrder->points_earned);
        $this->assertSame(9, $customer->fresh()->points);
        $this->assertSame('occupied', $table->fresh()->status);
    }

    public function test_vouchers_fixed_percent_with_cap_and_free_item_zero_vnd_auto_paid(): void
    {
        $customer = Customer::where('phone', '0912345678')->firstOrFail(); // 120 điểm
        $table = DiningTable::where('table_number', 6)->firstOrFail();
        $sinhToDau = Product::where('name', 'Sinh tố dâu tây Đà Lạt')->firstOrFail(); // 49.000đ

        $voucherFixed = Voucher::where('code', 'GIAM15K')->firstOrFail(); // 15đ
        $voucherPercent = Voucher::where('code', 'GIAM25PT')->firstOrFail(); // 25đ, giảm 25% tối đa 30k
        $voucherFreeCf = Voucher::where('code', 'FREE_CFSD')->firstOrFail(); // 40đ, free Cà phê sữa đá (29k)

        $cvFixed = $this->loyaltyService->redeemVoucher($customer, $voucherFixed->id);
        $cvPercent = $this->loyaltyService->redeemVoucher($customer, $voucherPercent->id);
        $cvFree = $this->loyaltyService->redeemVoucher($customer, $voucherFreeCf->id);

        // Điểm còn lại: 120 - 15 - 25 - 40 = 40 điểm
        $this->assertSame(40, $customer->fresh()->points);

        // 1. Voucher Fixed 15k trên đơn 49.000đ -> còn 34.000đ
        $resFixed = $this->prepaidOrderService->createCustomerOrder(
            $customer,
            $table->qr_token,
            [['product_id' => $sinhToDau->id, 'quantity' => 1]],
            $cvFixed->id
        );
        $this->assertSame(15000, $resFixed['order']->discount_amount);
        $this->assertSame(34000, $resFixed['order']->final_amount);
        $this->assertSame('used', $cvFixed->fresh()->status);

        // 2. Voucher Percent 25% (trần 30.000đ) trên đơn 3 ly x 49.000đ = 147.000đ (25% là 36.750đ -> bị chặn trần 30.000đ)
        $resPercent = $this->prepaidOrderService->createCustomerOrder(
            $customer,
            $table->qr_token,
            [['product_id' => $sinhToDau->id, 'quantity' => 3]],
            $cvPercent->id
        );
        $this->assertSame(147000, $resPercent['order']->total_amount);
        $this->assertSame(30000, $resPercent['order']->discount_amount);
        $this->assertSame(117000, $resPercent['order']->final_amount);

        // 3. Voucher Free Item (giỏ hàng trống, chỉ đổi 1 ly Cà phê sữa đá miễn phí -> final_amount = 0đ, tự động paid qua voucher, không cần VietQR)
        $resFree = $this->prepaidOrderService->createCustomerOrder(
            $customer,
            $table->qr_token,
            [],
            $cvFree->id
        );
        $freeOrder = $resFree['order'];
        $this->assertNull($resFree['vietqr']);
        $this->assertSame(29000, $freeOrder->total_amount);
        $this->assertSame(29000, $freeOrder->discount_amount);
        $this->assertSame(0, $freeOrder->final_amount);
        $this->assertSame('paid', $freeOrder->payment_status);
        $this->assertSame('voucher', $freeOrder->payment->payment_method);
        $this->assertSame('occupied', $table->fresh()->status);
        $this->assertCount(1, $freeOrder->items);
        $this->assertSame('Cà phê sữa đá', $freeOrder->items->first()->product->name);
    }

    public function test_cancelling_unpaid_order_restores_customer_voucher_to_unused(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm
        $table = DiningTable::where('table_number', 7)->firstOrFail();
        $product = Product::where('name', 'Cold Brew cam sả')->firstOrFail(); // 45.000đ
        $voucher15k = Voucher::where('code', 'GIAM15K')->firstOrFail();

        $cv = $this->loyaltyService->redeemVoucher($customer, $voucher15k->id);

        $created = $this->prepaidOrderService->createCustomerOrder(
            $customer,
            $table->qr_token,
            [['product_id' => $product->id, 'quantity' => 1]],
            $cv->id
        );
        $this->assertSame('used', $cv->fresh()->status);

        // Khách hủy đơn khi chưa thanh toán -> voucher hoàn về 'unused'
        $cancelled = $this->prepaidOrderService->cancelOrder($created['order'], 'Đổi ý chọn món khác', $customer);
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame('cancelled', $cancelled->preparation_status);

        $cvFresh = $cv->fresh();
        $this->assertSame('unused', $cvFresh->status);
        $this->assertNull($cvFresh->used_at);
        $this->assertNull($cvFresh->order_id);
    }

    public function test_preparation_status_transitions_require_paid_order_and_complete_when_served(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $barista = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $table = DiningTable::where('table_number', 8)->firstOrFail();
        $product = Product::where('name', 'Bạc xỉu cốt dừa')->firstOrFail();

        $created = $this->prepaidOrderService->createCustomerOrder($customer, $table->qr_token, [
            ['product_id' => $product->id, 'quantity' => 1],
        ]);
        $order = $created['order'];

        // 1. Khi chưa paid mà chuyển sang preparing -> ném lỗi 422
        try {
            $this->prepaidOrderService->updatePreparationStatus($order, 'preparing', $barista);
            $this->fail('Phải chặn pha chế khi đơn chưa thanh toán.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('payment_status', $e->errors());
        }

        // 2. Xác nhận thanh toán xong -> waiting -> preparing -> served (completed)
        $paidOrder = $this->prepaidOrderService->confirmPayment($order, $barista);

        $preparingOrder = $this->prepaidOrderService->updatePreparationStatus($paidOrder, 'preparing', $barista);
        $this->assertSame('preparing', $preparingOrder->preparation_status);
        $this->assertSame($barista->id, $preparingOrder->barista_id);
        $this->assertSame('pending', $preparingOrder->status);

        $servedOrder = $this->prepaidOrderService->updatePreparationStatus($preparingOrder, 'served', $barista);
        $this->assertSame('served', $servedOrder->preparation_status);
        $this->assertSame('completed', $servedOrder->status);
    }
}

