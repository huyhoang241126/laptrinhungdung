<?php

namespace Tests\Feature;

use App\Models\BankSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Voucher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Stage1SchemaAndSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_v2_schema_migrations_models_and_seeder_work_completely(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. Kiểm tra 10 bàn đều có qr_token độc nhất
        $tables = DiningTable::orderBy('table_number')->get();
        $this->assertCount(10, $tables);
        $tokens = $tables->pluck('qr_token')->filter()->unique();
        $this->assertCount(10, $tokens);

        // Kiểm tra hàm regenerateQrToken() chống spam
        $firstTable = $tables->first();
        $oldToken = $firstTable->qr_token;
        $newToken = $firstTable->regenerateQrToken();
        $this->assertNotSame($oldToken, $newToken);
        $this->assertSame($newToken, $firstTable->fresh()->qr_token);

        // 2. Kiểm tra 5 khách hàng có mật khẩu Bcrypt '123456', status 'active' và tạo được Sanctum Token
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $this->assertTrue(Hash::check('123456', $customer->password));
        $this->assertSame('active', $customer->status);
        $this->assertFalse($customer->isLocked());

        $plainToken = $customer->createToken('customer-app')->plainTextToken;
        $this->assertNotEmpty($plainToken);
        $this->assertSame(1, $customer->tokens()->count());

        // 3. Kiểm tra 4 gói vouchers mẫu (fixed, percent, free_item)
        $this->assertSame(4, Voucher::count());
        $freeCfVoucher = Voucher::with('freeProduct')->where('code', 'FREE_CFSD')->firstOrFail();
        $this->assertSame('free_item', $freeCfVoucher->type);
        $this->assertSame('Cà phê sữa đá', $freeCfVoucher->freeProduct?->name);

        $freeTdVoucher = Voucher::with('freeProduct')->where('code', 'FREE_TDCS')->firstOrFail();
        $this->assertSame('free_item', $freeTdVoucher->type);
        $this->assertSame('Trà đào cam sả', $freeTdVoucher->freeProduct?->name);

        // 4. Kiểm tra cấu hình BankSetting mặc định
        $bank = BankSetting::current();
        $this->assertSame('MB', $bank->bank_id);
        $this->assertSame('0123456789', $bank->account_no);
        $this->assertSame('COFFEE SHOP DEMO', $bank->account_name);
        $this->assertSame('compact2', $bank->qr_template);
        $this->assertFalse($bank->auto_approve_demo);

        // 5. Kiểm tra đủ 7 danh mục, 50 sản phẩm có ảnh hợp lệ và nhóm tùy chọn tương ứng
        $this->assertSame(7, Category::count());
        $this->assertSame(50, Product::count());

        $products = Product::with(['category', 'optionGroups'])->get();
        foreach ($products as $product) {
            $this->assertNotEmpty($product->image_path, "Sản phẩm {$product->name} thiếu image_path");
            $this->assertTrue(
                Storage::disk('public')->exists($product->image_path),
                "Thiếu file ảnh public cho sản phẩm {$product->name}: {$product->image_path}"
            );

            if (str_contains(mb_strtolower((string) $product->category?->name, 'UTF-8'), 'bánh')) {
                $this->assertCount(0, $product->optionGroups);
            } else {
                $this->assertGreaterThanOrEqual(3, $product->optionGroups->count(), "Món đồ uống {$product->name} phải có >= 3 nhóm tùy chọn");
            }
        }
    }
}

