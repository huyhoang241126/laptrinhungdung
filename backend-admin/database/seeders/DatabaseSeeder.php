<?php

namespace Database\Seeders;

use App\Models\BankSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Services\LoyaltyService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tài khoản hệ thống: 1 Admin (admin@coffee.test / Admin@123), 2 Staff (staff1@coffee.test, staff2@coffee.test / Staff@123)
        User::updateOrCreate(
            ['email' => 'admin@coffee.test'],
            [
                'name' => 'Quản trị viên Coffee',
                'password' => Hash::make('Admin@123'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff1@coffee.test'],
            [
                'name' => 'Nguyễn Văn Phục Vụ 1',
                'password' => Hash::make('Staff@123'),
                'role' => 'staff',
                'status' => 'active',
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff2@coffee.test'],
            [
                'name' => 'Trần Thị Thu Ngân 2',
                'password' => Hash::make('Staff@123'),
                'role' => 'staff',
                'status' => 'active',
            ]
        );

        // 2. 4 Danh mục chuẩn: Cà phê, Trà trái cây, Sinh tố, Bánh ngọt
        $categoriesData = [
            'Cà phê' => 'Các dòng cà phê phin truyền thống, Espresso và Cold Brew đậm vị.',
            'Trà trái cây' => 'Trà hoa quả tươi mát, thanh nhiệt giải khát.',
            'Sinh tố' => 'Sinh tố trái cây tươi nguyên chất xay cùng sữa đặc.',
            'Bánh ngọt' => 'Bánh ngọt nướng mới mỗi ngày dùng kèm trà và cà phê.',
        ];

        $categories = [];
        foreach ($categoriesData as $name => $description) {
            $categories[$name] = Category::updateOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }

        // 3. 15 Món đồ uống mẫu kèm giá tiền chuẩn hóa VND (có 1 món ở trạng thái 'out_of_stock')
        $productsData = [
            // Danh mục 1: Cà phê (4 món — ID 2 là Cà phê sữa đá)
            ['category' => 'Cà phê', 'name' => 'Cà phê đen đá', 'price' => 25000, 'status' => 'available'],
            ['category' => 'Cà phê', 'name' => 'Cà phê sữa đá', 'price' => 29000, 'status' => 'available'],
            ['category' => 'Cà phê', 'name' => 'Bạc xỉu cốt dừa', 'price' => 35000, 'status' => 'available'],
            ['category' => 'Cà phê', 'name' => 'Cold Brew cam sả', 'price' => 45000, 'status' => 'available'],

            // Danh mục 2: Trà trái cây (4 món — ID 5 là Trà đào cam sả)
            ['category' => 'Trà trái cây', 'name' => 'Trà đào cam sả', 'price' => 39000, 'status' => 'available'],
            ['category' => 'Trà trái cây', 'name' => 'Trà vải hoa hồng', 'price' => 39000, 'status' => 'available'],
            ['category' => 'Trà trái cây', 'name' => 'Trà ổi hồng muối ớt', 'price' => 42000, 'status' => 'available'],
            ['category' => 'Trà trái cây', 'name' => 'Trà sen vàng macchiato', 'price' => 45000, 'status' => 'available'],

            // Danh mục 3: Sinh tố (3 món)
            ['category' => 'Sinh tố', 'name' => 'Sinh tố bơ sáp Đắk Lắk', 'price' => 45000, 'status' => 'available'],
            ['category' => 'Sinh tố', 'name' => 'Sinh tố xoài nhiệt đới', 'price' => 42000, 'status' => 'available'],
            ['category' => 'Sinh tố', 'name' => 'Sinh tố dâu tây Đà Lạt', 'price' => 49000, 'status' => 'available'],

            // Danh mục 4: Bánh ngọt (4 món — món số 15 out_of_stock)
            ['category' => 'Bánh ngọt', 'name' => 'Bánh Tiramisu cacao', 'price' => 39000, 'status' => 'available'],
            ['category' => 'Bánh ngọt', 'name' => 'Bánh Croissant bơ Pháp', 'price' => 32000, 'status' => 'available'],
            ['category' => 'Bánh ngọt', 'name' => 'Bánh Phô mai chanh dây', 'price' => 39000, 'status' => 'available'],
            ['category' => 'Bánh ngọt', 'name' => 'Bánh Mousse Socola Bỉ', 'price' => 45000, 'status' => 'out_of_stock'],
        ];

        $productsByName = [];
        foreach ($productsData as $item) {
            $productsByName[$item['name']] = Product::updateOrCreate(
                ['name' => $item['name']],
                [
                    'category_id' => $categories[$item['category']]->id,
                    'price' => $item['price'],
                    'status' => $item['status'],
                ]
            );
        }

        // 4. 10 Bàn ăn từ 1 đến 10 (tự động sinh qr_token riêng từng bàn nếu chưa có)
        $capacities = [2, 2, 4, 4, 4, 4, 6, 6, 8, 8];
        for ($i = 1; $i <= 10; $i++) {
            $table = DiningTable::where('table_number', $i)->first();
            if ($table) {
                $table->update([
                    'capacity' => $capacities[$i - 1],
                    'qr_token' => $table->qr_token ?: DiningTable::generateUniqueQrToken($i),
                ]);
            } else {
                DiningTable::create([
                    'table_number' => $i,
                    'capacity' => $capacities[$i - 1],
                    'status' => 'empty',
                    'qr_token' => DiningTable::generateUniqueQrToken($i),
                ]);
            }
        }

        // 5. 5 Khách hàng thành viên mẫu (mật khẩu mặc định '123456' mã hóa Bcrypt, sẵn điểm tích lũy)
        $defaultCustomerPassword = Hash::make('123456');
        $customersData = [
            ['name' => 'Lê Minh Hoàng', 'phone' => '0901234567', 'points' => 50],
            ['name' => 'Phạm Thu Hà', 'phone' => '0912345678', 'points' => 120],
            ['name' => 'Đặng Quốc Bảo', 'phone' => '0923456789', 'points' => 30],
            ['name' => 'Vũ Ngọc Ánh', 'phone' => '0934567890', 'points' => 15],
            ['name' => 'Hoàng Gia Huy', 'phone' => '0945678901', 'points' => 0],
        ];

        $loyaltyService = app(LoyaltyService::class);
        foreach ($customersData as $c) {
            $seededCustomer = Customer::updateOrCreate(
                ['phone' => $c['phone']],
                [
                    'name' => $c['name'],
                    'password' => $defaultCustomerPassword,
                    'status' => 'active',
                ]
            );
            $loyaltyService->ensureSeedInitialPoints($seededCustomer, (int) $c['points']);
        }

        // 6. 4 Gói Vouchers đổi thưởng mẫu (fixed, percent, free_item)
        $cfSuaDaId = $productsByName['Cà phê sữa đá']->id ?? 2;
        $traDaoCamSaId = $productsByName['Trà đào cam sả']->id ?? 5;

        $vouchersData = [
            [
                'code' => 'GIAM15K',
                'name' => 'Giảm 15.000đ cho đơn từ 40.000đ',
                'description' => 'Áp dụng giảm trực tiếp 15.000đ cho mọi hóa đơn có tạm tính từ 40.000đ trở lên.',
                'type' => 'fixed',
                'discount_value' => 15000,
                'max_discount' => null,
                'free_product_id' => null,
                'points_required' => 15,
                'min_order_amount' => 40000,
                'is_active' => true,
            ],
            [
                'code' => 'GIAM25PT',
                'name' => 'Giảm 25% tối đa 30.000đ cho đơn từ 60.000đ',
                'description' => 'Ưu đãi giảm 25% giá trị đơn hàng (tối đa 30.000đ) cho hóa đơn từ 60.000đ.',
                'type' => 'percent',
                'discount_value' => 25,
                'max_discount' => 30000,
                'free_product_id' => null,
                'points_required' => 25,
                'min_order_amount' => 60000,
                'is_active' => true,
            ],
            [
                'code' => 'FREE_CFSD',
                'name' => 'Đổi 1 ly Cà phê sữa đá miễn phí 0đ',
                'description' => 'Tặng miễn phí 1 ly Cà phê sữa đá đậm vị truyền thống giá 0đ.',
                'type' => 'free_item',
                'discount_value' => 0,
                'max_discount' => null,
                'free_product_id' => $cfSuaDaId,
                'points_required' => 40,
                'min_order_amount' => 0,
                'is_active' => true,
            ],
            [
                'code' => 'FREE_TDCS',
                'name' => 'Đổi 1 ly Trà đào cam sả miễn phí 0đ',
                'description' => 'Tặng miễn phí 1 ly Trà đào cam sả thanh mát giá 0đ.',
                'type' => 'free_item',
                'discount_value' => 0,
                'max_discount' => null,
                'free_product_id' => $traDaoCamSaId,
                'points_required' => 50,
                'min_order_amount' => 0,
                'is_active' => true,
            ],
        ];

        foreach ($vouchersData as $v) {
            Voucher::updateOrCreate(
                ['code' => $v['code']],
                $v
            );
        }

        // 7. 1 Dòng cấu hình tài khoản ngân hàng VietQR mặc định
        if (BankSetting::count() === 0) {
            BankSetting::create([
                'bank_id' => 'MB',
                'bank_name' => 'Ngân hàng TMCP Quân Đội (MB Bank)',
                'account_no' => '0123456789',
                'account_name' => 'COFFEE SHOP DEMO',
                'qr_template' => 'compact2',
                'auto_approve_demo' => false,
            ]);
        }

        // 8. Nhóm tùy chọn (Size, Mức đường, Mức đá, Topping) cho đồ uống; bánh ngọt không có nhóm
        $this->call(ProductOptionSeeder::class);

        // 9. Cấu hình vận hành hệ thống (Settings)
        $this->call(SettingSeeder::class);

        // 10. Dữ liệu gợi ý Món & Topping mẫu cho màn hình Tạo món
        $this->call(MenuSuggestionSeeder::class);
    }
}
