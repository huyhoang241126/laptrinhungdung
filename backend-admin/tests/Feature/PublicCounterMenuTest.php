<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCounterMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_menu_renders_non_empty_categories_hides_empty_and_soft_deleted_and_keeps_print_rules(): void
    {
        $coffeeCat = Category::create(['name' => 'Cà phê đặc biệt']);
        $emptyCat = Category::create(['name' => 'Danh mục trống']);
        $softDeletedCat = Category::create(['name' => 'Danh mục chỉ có món đã xóa']);

        Product::create([
            'category_id' => $coffeeCat->id,
            'name' => 'Cà phê Muối Huế',
            'description' => 'Đậm vị cà phê pha cùng kem muối béo nhẹ',
            'price' => 35000,
            'status' => 'available',
            'image_path' => 'products/ca-phe-muoi.jpg',
        ]);

        Product::create([
            'category_id' => $coffeeCat->id,
            'name' => 'Cold Brew Cam Vàng',
            'description' => 'Ủ lạnh 18 giờ thơm hương cam tươi',
            'price' => 45000,
            'status' => 'out_of_stock',
            'image_path' => null,
        ]);

        $deletedDish = Product::create([
            'category_id' => $softDeletedCat->id,
            'name' => 'Món đã xóa mềm',
            'description' => 'Không được xuất hiện',
            'price' => 29000,
            'status' => 'available',
        ]);
        $deletedDish->delete();

        $response = $this->get(route('public.menu'));

        $response->assertStatus(200)
            ->assertSee('Thực đơn tại quầy')
            ->assertSee('Cà phê đặc biệt')
            ->assertSee('Cà phê Muối Huế')
            ->assertSee('Đậm vị cà phê pha cùng kem muối béo nhẹ')
            ->assertSee('35.000đ')
            ->assertSee('products/ca-phe-muoi.jpg')
            ->assertSee('loading="eager"', false)
            ->assertSee('Cold Brew Cam Vàng')
            ->assertSee('45.000đ')
            ->assertSee('Tạm hết')
            // Danh mục không có món (hoặc chỉ có món đã xóa mềm) phải bị ẩn
            ->assertDontSee('Danh mục trống')
            ->assertDontSee('Danh mục chỉ có món đã xóa')
            ->assertDontSee('Món đã xóa mềm')
            // Không có mã QR trên bản menu
            ->assertDontSee('COFFEE_QR')
            ->assertDontSee('vietqr.io');

        // Đảm bảo quy tắc @media print luôn in đủ thực đơn (không bị bộ lọc ẩn) và hiện ảnh + nhãn Tạm hết rõ nét
        $html = $response->getContent();
        $this->assertStringContainsString('@media print', $html);
        $this->assertStringContainsString('.menu-item.is-filtered-out', $html);
        $this->assertStringContainsString('display: flex !important', $html);
        $this->assertStringContainsString('img.menu-thumb', $html);
        $this->assertStringContainsString('.badge-out-of-stock', $html);
    }

    public function test_public_menu_shows_configured_shop_info_and_hides_empty_fields_without_fake_defaults(): void
    {
        $cat = Category::create(['name' => 'Trà']);
        Product::create([
            'category_id' => $cat->id,
            'name' => 'Trà Ô Long Nhài',
            'price' => 32000,
            'status' => 'available',
        ]);

        // Khi chưa cấu hình shop_name / shop_address / shop_phone: ẩn địa chỉ & hotline, không bịa thông tin giả
        $emptySettingsResponse = $this->get(route('public.menu'));
        $emptySettingsResponse->assertStatus(200)
            ->assertSee('Thực đơn tại quầy')
            ->assertDontSee('Địa chỉ:')
            ->assertDontSee('Hotline:')
            ->assertDontSee('Khu Công Nghệ Cao')
            ->assertDontSee('1900 6868');

        // Chỉ điền Tên quán và Hotline, bỏ trống Địa chỉ -> Địa chỉ vẫn phải ẩn
        Setting::setValue('shop_name', 'Tiệm Cà Phê Phố Cổ', 'general');
        Setting::setValue('shop_phone', '0909888777', 'general');
        Setting::setValue('shop_address', '', 'general');

        $partialSettingsResponse = $this->get(route('public.menu'));
        $partialSettingsResponse->assertStatus(200)
            ->assertSee('Tiệm Cà Phê Phố Cổ')
            ->assertSee('Hotline: 0909888777')
            ->assertDontSee('Địa chỉ:');
    }

    public function test_category_with_identical_options_and_prices_merges_into_shared_box_and_excludes_inactive(): void
    {
        $cat = Category::create(['name' => 'Trà trái cây']);

        $drinkA = Product::create([
            'category_id' => $cat->id,
            'name' => 'Trà Đào Cam Sả',
            'price' => 39000,
            'status' => 'available',
        ]);
        $drinkB = Product::create([
            'category_id' => $cat->id,
            'name' => 'Trà Vải Hoa Hồng',
            'price' => 39000,
            'status' => 'available',
        ]);

        foreach ([$drinkA, $drinkB] as $drink) {
            $sizeGroup = ProductOptionGroup::create([
                'product_id' => $drink->id,
                'name' => 'Chọn Size',
                'type' => 'single',
                'is_required' => true,
                'min_select' => 1,
                'max_select' => 1,
                'sort_order' => 1,
                'is_active' => true,
            ]);
            ProductOption::create(['group_id' => $sizeGroup->id, 'name' => 'Size M', 'extra_price' => 0, 'is_active' => true, 'sort_order' => 1]);
            ProductOption::create(['group_id' => $sizeGroup->id, 'name' => 'Size L', 'extra_price' => 7000, 'is_active' => true, 'sort_order' => 2]);
            ProductOption::create(['group_id' => $sizeGroup->id, 'name' => 'Size XL (Đã tắt)', 'extra_price' => 15000, 'is_active' => false, 'sort_order' => 3]);

            $inactiveGroup = ProductOptionGroup::create([
                'product_id' => $drink->id,
                'name' => 'Nhóm Đá Đã Tắt',
                'type' => 'single',
                'is_required' => false,
                'min_select' => 0,
                'max_select' => 1,
                'sort_order' => 2,
                'is_active' => false,
            ]);
            ProductOption::create(['group_id' => $inactiveGroup->id, 'name' => 'Đá bi ẩn', 'extra_price' => 0, 'is_active' => true, 'sort_order' => 1]);
        }

        $html = $this->get(route('public.menu'))->assertStatus(200)->getContent();

        $this->assertStringContainsString("data-category-shared-options=\"{$cat->id}\"", $html);
        $this->assertStringContainsString('Chọn Size:', $html);
        $this->assertStringContainsString('Size L (+7.000đ)', $html);
        $this->assertStringNotContainsString("data-product-custom-options=\"{$drinkA->id}\"", $html);
        $this->assertStringNotContainsString("data-product-custom-options=\"{$drinkB->id}\"", $html);
        $this->assertStringNotContainsString('Size XL (Đã tắt)', $html);
        $this->assertStringNotContainsString('Nhóm Đá Đã Tắt', $html);
        $this->assertStringNotContainsString('Đá bi ẩn', $html);
    }

    public function test_category_does_not_merge_differing_option_prices_and_shows_differences_under_each_product(): void
    {
        // Trường hợp A: Danh mục 2 món, chung Mức đường nhưng giá nâng Size khác nhau -> không gộp Chọn Size, ghi riêng dưới từng món
        $twoDishCat = Category::create(['name' => 'Cà phê pha máy']);
        $espresso = Product::create([
            'category_id' => $twoDishCat->id,
            'name' => 'Espresso Nóng',
            'price' => 30000,
            'status' => 'available',
        ]);
        $latte = Product::create([
            'category_id' => $twoDishCat->id,
            'name' => 'Latte Hạnh Nhân',
            'price' => 45000,
            'status' => 'available',
        ]);

        foreach ([[$espresso, 7000], [$latte, 10000]] as [$drink, $sizeLPrice]) {
            $sizeGroup = ProductOptionGroup::create([
                'product_id' => $drink->id,
                'name' => 'Chọn Size',
                'type' => 'single',
                'is_required' => true,
                'min_select' => 1,
                'max_select' => 1,
                'sort_order' => 1,
                'is_active' => true,
            ]);
            ProductOption::create(['group_id' => $sizeGroup->id, 'name' => 'Size M', 'extra_price' => 0, 'is_active' => true, 'sort_order' => 1]);
            ProductOption::create(['group_id' => $sizeGroup->id, 'name' => 'Size L', 'extra_price' => $sizeLPrice, 'is_active' => true, 'sort_order' => 2]);

            $sugarGroup = ProductOptionGroup::create([
                'product_id' => $drink->id,
                'name' => 'Mức đường',
                'type' => 'single',
                'is_required' => true,
                'min_select' => 1,
                'max_select' => 1,
                'sort_order' => 2,
                'is_active' => true,
            ]);
            ProductOption::create(['group_id' => $sugarGroup->id, 'name' => '100% đường', 'extra_price' => 0, 'is_active' => true, 'sort_order' => 1]);
            ProductOption::create(['group_id' => $sugarGroup->id, 'name' => 'Ít đường', 'extra_price' => 0, 'is_active' => true, 'sort_order' => 2]);
        }

        // Trường hợp B: Danh mục 3 món — 2 món dùng chung Size L (+7.000đ), 1 món đặc biệt dùng Size L (+12.000đ) và thêm nhóm Sữa hạt riêng
        $threeDishCat = Category::create(['name' => 'Matcha & Đá xay']);
        $matcha1 = Product::create(['category_id' => $threeDishCat->id, 'name' => 'Matcha Latte', 'price' => 42000, 'status' => 'available']);
        $matcha2 = Product::create(['category_id' => $threeDishCat->id, 'name' => 'Matcha Kem Cheese', 'price' => 47000, 'status' => 'available']);
        $matchaSpecial = Product::create(['category_id' => $threeDishCat->id, 'name' => 'Matcha Uji Đặc Biệt', 'price' => 55000, 'status' => 'available']);

        foreach ([[$matcha1, 7000], [$matcha2, 7000], [$matchaSpecial, 12000]] as [$drink, $sizePrice]) {
            $g = ProductOptionGroup::create([
                'product_id' => $drink->id,
                'name' => 'Chọn Size',
                'type' => 'single',
                'is_required' => true,
                'min_select' => 1,
                'max_select' => 1,
                'sort_order' => 1,
                'is_active' => true,
            ]);
            ProductOption::create(['group_id' => $g->id, 'name' => 'Size M', 'extra_price' => 0, 'is_active' => true, 'sort_order' => 1]);
            ProductOption::create(['group_id' => $g->id, 'name' => 'Size L', 'extra_price' => $sizePrice, 'is_active' => true, 'sort_order' => 2]);
        }

        $specialMilk = ProductOptionGroup::create([
            'product_id' => $matchaSpecial->id,
            'name' => 'Chọn sữa',
            'type' => 'single',
            'is_required' => false,
            'min_select' => 0,
            'max_select' => 1,
            'sort_order' => 2,
            'is_active' => true,
        ]);
        ProductOption::create(['group_id' => $specialMilk->id, 'name' => 'Sữa yến mạch', 'extra_price' => 10000, 'is_active' => true, 'sort_order' => 1]);

        $html = $this->get(route('public.menu'))->assertStatus(200)->getContent();

        $catABlock = $this->extractBetween(
            $html,
            "<section class=\"menu-section\" data-category-id=\"{$twoDishCat->id}\">",
            '</section>'
        );
        $this->assertStringContainsString("data-category-shared-options=\"{$twoDishCat->id}\"", $catABlock);
        // Mức đường giống nhau -> nằm trong khung chung; Chọn Size khác giá -> không gộp ở khung chung
        $this->assertStringContainsString('Mức đường:', $this->extractSharedBox($catABlock, $twoDishCat->id));
        $this->assertStringNotContainsString('Chọn Size:', $this->extractSharedBox($catABlock, $twoDishCat->id));

        $espressoBlock = $this->extractBetween(
            $catABlock,
            "data-product-custom-options=\"{$espresso->id}\"",
            '</article>'
        );
        $latteBlock = $this->extractBetween(
            $catABlock,
            "data-product-custom-options=\"{$latte->id}\"",
            '</article>'
        );
        $this->assertStringContainsString('Size L (+7.000đ)', $espressoBlock);
        $this->assertStringContainsString('Size L (+10.000đ)', $latteBlock);

        // Kiểm tra Trường hợp B: 2 món đầu không hiện custom option; món thứ 3 hiện cả Size L (+12.000đ) và Sữa yến mạch (+10.000đ)
        $catBBlock = $this->extractBetween(
            $html,
            "<section class=\"menu-section\" data-category-id=\"{$threeDishCat->id}\">",
            '</section>'
        );
        $sharedB = $this->extractSharedBox($catBBlock, $threeDishCat->id);
        $this->assertStringContainsString('Size L (+7.000đ)', $sharedB);
        $this->assertStringNotContainsString("data-product-custom-options=\"{$matcha1->id}\"", $catBBlock);
        $this->assertStringNotContainsString("data-product-custom-options=\"{$matcha2->id}\"", $catBBlock);

        $specialBlock = $this->extractBetween(
            $catBBlock,
            "data-product-custom-options=\"{$matchaSpecial->id}\"",
            '</article>'
        );
        $this->assertStringContainsString('Size L (+12.000đ)', $specialBlock);
        $this->assertStringContainsString('Sữa yến mạch (+10.000đ)', $specialBlock);
    }

    public function test_pos_and_admin_products_pages_include_link_to_public_menu(): void
    {
        $this->seed(DatabaseSeeder::class);

        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();

        $menuUrl = route('public.menu');

        $this->actingAs($staff)
            ->get(route('admin.pos.index'))
            ->assertStatus(200)
            ->assertSee($menuUrl, false)
            ->assertSee('Menu tại quầy');

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertStatus(200)
            ->assertSee($menuUrl, false)
            ->assertSee('Xem / In Menu');
    }

    private function extractBetween(string $haystack, string $startMarker, string $endMarker): string
    {
        $startPos = strpos($haystack, $startMarker);
        $this->assertNotFalse($startPos, "Không tìm thấy mốc bắt đầu: {$startMarker}");

        $endPos = strpos($haystack, $endMarker, $startPos);
        $this->assertNotFalse($endPos, "Không tìm thấy mốc kết thúc: {$endMarker}");

        return substr($haystack, $startPos, $endPos - $startPos + strlen($endMarker));
    }

    private function extractSharedBox(string $sectionHtml, int $categoryId): string
    {
        $marker = "data-category-shared-options=\"{$categoryId}\"";
        $startPos = strpos($sectionHtml, $marker);
        $this->assertNotFalse($startPos, "Không tìm thấy khung tùy chọn chung của danh mục {$categoryId}");

        return substr($sectionHtml, $startPos);
    }
}
