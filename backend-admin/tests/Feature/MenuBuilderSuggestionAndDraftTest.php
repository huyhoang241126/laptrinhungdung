<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MenuBuilderSuggestionAndDraftTest extends TestCase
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

    public function test_dish_suggestions_combine_existing_template_and_popular_with_accent_insensitive_search(): void
    {
        // Gõ không dấu "tra sua" -> tìm được các món mẫu & phổ biến theo ngành
        $res = $this->actingAs($this->admin)
            ->getJson('/suggestions/dishes?q=tra+sua')
            ->assertOk();

        $items = collect($res->json('data'));
        $this->assertTrue($items->contains(fn (array $d) => $d['name'] === 'Trà sữa trân châu đường đen'));

        $milkTea = $items->firstWhere('name', 'Trà sữa trân châu đường đen');
        $this->assertNotEmpty($milkTea['description']);
        $this->assertGreaterThan(0, $milkTea['price_min']);
        $this->assertGreaterThanOrEqual($milkTea['price_min'], $milkTea['price_max']);
        $this->assertNotEmpty($milkTea['sizes']);
        $this->assertNotEmpty($milkTea['toppings']);
        $this->assertNotNull($milkTea['category_id']);

        // Gõ "ca phe" -> trả về cả món đã tạo trước đó ("Cà phê sữa đá") và món mẫu/phổ biến ("Cà phê muối")
        $coffeeRes = $this->actingAs($this->admin)
            ->getJson('/project/suggestions/dishes?q=ca+phe')
            ->assertOk();

        $coffeeItems = collect($coffeeRes->json('data'));
        $existingCoffee = $coffeeItems->firstWhere('name', 'Cà phê sữa đá');
        $this->assertNotNull($existingCoffee);
        $this->assertSame('existing', $existingCoffee['source']);
        $this->assertTrue($existingCoffee['already_exists']);
        $this->assertNotEmpty($existingCoffee['sizes']);
        $this->assertNotEmpty($existingCoffee['toppings']);
        $this->assertTrue($coffeeItems->contains(fn (array $d) => $d['name'] === 'Cà phê muối'));

        // API Sanctum /api/suggestions/dishes
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->admin);
        $this->getJson('/api/suggestions/dishes?q=muoi')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Cà phê muối');
    }

    public function test_topping_suggestions_respect_priority_sales_exclusion_search_and_category_fallback(): void
    {
        $coffeeCat = Category::where('name', 'Cà phê')->firstOrFail();
        $coffeeProduct = Product::where('name', 'Cà phê đen đá')->firstOrFail();
        $customer = Customer::firstOrFail();

        // Tạo dữ liệu bán thật 3 ly kèm topping "Thạch trái cây" trong danh mục Cà phê
        $order = Order::create([
            'order_code' => 'HD20261130-9901',
            'user_id' => $this->staff->id,
            'customer_id' => $customer->id,
            'order_date' => now(),
            'total_amount' => 90000,
            'discount_amount' => 0,
            'final_amount' => 90000,
            'status' => 'completed',
            'payment_status' => 'paid',
            'preparation_status' => 'served',
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $coffeeProduct->id,
            'quantity' => 3,
            'price' => 30000,
            'amount' => 90000,
        ]);
        OrderItemOption::create([
            'order_item_id' => $item->id,
            'group_name' => 'Topping thêm',
            'option_name' => 'Thạch trái cây',
            'extra_price' => 5000,
        ]);

        // 1. Gợi ý cho Trà sữa trân châu đường đen: ưu tiên món -> danh mục -> khác
        $milkTeaRes = $this->actingAs($this->admin)
            ->getJson('/suggestions/toppings?dish='.urlencode('Trà sữa trân châu đường đen'))
            ->assertOk();

        $milkTeaToppings = collect($milkTeaRes->json('data'));
        $first = $milkTeaToppings->first();
        $this->assertSame('dish_match', $first['priority_group']);
        $this->assertFalse($milkTeaRes->json('meta.fallback_used'));

        $tiers = $milkTeaToppings->pluck('priority_tier')->all();
        $sortedTiers = $tiers;
        sort($sortedTiers);
        $this->assertSame($sortedTiers, $tiers, 'Danh sách gợi ý phải sắp xếp đúng thứ tự priority_tier 1 -> 2 -> 3.');

        // 2. Gợi ý cho Cà phê (có sales_count = 3 ở "Thạch trái cây" trong danh mục Cà phê)
        $coffeeToppingRes = $this->actingAs($this->admin)
            ->getJson('/suggestions/toppings?dish='.urlencode('Cà phê muối').'&category='.$coffeeCat->id)
            ->assertOk();
        $coffeeToppings = collect($coffeeToppingRes->json('data'));
        $thachTraiCay = $coffeeToppings->firstWhere('name', 'Thạch trái cây');
        $this->assertNotNull($thachTraiCay);
        $this->assertSame('category_popular', $thachTraiCay['priority_group']);
        $this->assertGreaterThanOrEqual(3, $thachTraiCay['sales_count']);

        // 3. Ẩn topping đã thêm qua exclude và lọc qua ô tìm kiếm
        $excludedRes = $this->actingAs($this->admin)
            ->getJson('/suggestions/toppings?dish='.urlencode('Trà sữa').'&exclude='.urlencode('Trân châu đen,Kem cheese'))
            ->assertOk();
        $excludedNames = collect($excludedRes->json('data'))->pluck('name');
        $this->assertFalse($excludedNames->contains('Trân châu đen'));
        $this->assertFalse($excludedNames->contains('Kem cheese'));

        $searchRes = $this->actingAs($this->admin)
            ->getJson('/suggestions/toppings?q=trung')
            ->assertOk();
        $this->assertTrue(collect($searchRes->json('data'))->contains(fn (array $t) => $t['name'] === 'Pudding trứng'));

        // 4. Fallback khi tên món hoàn toàn mới chưa có từ khóa gợi ý -> fallback về topping phổ biến theo danh mục
        $fruitCat = Category::where('name', 'Trà trái cây')->firstOrFail();
        $fallbackRes = $this->actingAs($this->admin)
            ->getJson('/suggestions/toppings?dish='.urlencode('Đồ uống bí mật mùa đông XYZ').'&category='.$fruitCat->id)
            ->assertOk();
        $this->assertTrue($fallbackRes->json('meta.fallback_used'));
        $this->assertNotEmpty($fallbackRes->json('meta.fallback_message'));
        $this->assertSame('category_popular', $fallbackRes->json('data.0.priority_group'));
    }

    public function test_atomic_store_creates_dish_description_zero_price_sizes_and_ordered_draft_toppings(): void
    {
        Storage::fake('public');
        $category = Category::where('name', 'Trà trái cây')->firstOrFail();
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $pngFile = UploadedFile::fake()->createWithContent('tra-sua-duong-den.png', $pngBinary);

        $draftSizes = [
            ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
            ['name' => 'Size L', 'extra_price' => 7000, 'is_default' => false],
        ];
        $draftToppings = [
            ['name' => 'Kem cheese', 'extra_price' => 10000, 'is_default' => false],
            ['name' => 'Trân châu đường đen', 'extra_price' => 7000, 'is_default' => true],
            ['name' => 'Pudding trứng', 'extra_price' => 8000, 'is_default' => false],
        ];

        $res = $this->actingAs($this->admin)
            ->postJson(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Trà sữa thử nghiệm 0đ',
                'description' => 'Món thử nghiệm giá 0đ kèm 3 topping nháp theo đúng thứ tự.',
                'price' => 0,
                'status' => 'available',
                'image' => $pngFile,
                'include_sugar_ice' => '1',
                'draft_sizes' => json_encode($draftSizes, JSON_UNESCAPED_UNICODE),
                'draft_toppings' => json_encode($draftToppings, JSON_UNESCAPED_UNICODE),
            ])
            ->assertStatus(201)
            ->assertJsonPath('toppings_count', 3)
            ->assertJsonPath('sizes_count', 2);

        $product = Product::with('optionGroups.options')->findOrFail($res->json('product_id'));
        $this->assertSame(0, $product->price);
        $this->assertSame('Món thử nghiệm giá 0đ kèm 3 topping nháp theo đúng thứ tự.', $product->description);
        $this->assertNotNull($product->image_path);
        $this->assertTrue(Storage::disk('public')->exists($product->image_path));

        $toppingGroup = $product->optionGroups->firstWhere('name', 'Topping thêm');
        $this->assertNotNull($toppingGroup);
        $this->assertSame('multiple', $toppingGroup->type);
        $this->assertSame(['Kem cheese', 'Trân châu đường đen', 'Pudding trứng'], $toppingGroup->options->pluck('name')->all());
        $this->assertSame([false, true, false], $toppingGroup->options->pluck('is_default')->all());
        $this->assertSame([1, 2, 3], $toppingGroup->options->pluck('sort_order')->all());

        // Kiểm tra nhóm Đường / Đá / Size đều được tạo trong cùng transaction
        $this->assertNotNull($product->optionGroups->firstWhere('name', 'Chọn Size'));
        $this->assertNotNull($product->optionGroups->firstWhere('name', 'Mức đường'));
        $this->assertNotNull($product->optionGroups->firstWhere('name', 'Mức đá'));

        // Customer API trả về mô tả sản phẩm
        $customer = Customer::firstOrFail();
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($customer);
        $this->getJson("/api/customer/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.description', 'Món thử nghiệm giá 0đ kèm 3 topping nháp theo đúng thứ tự.');
    }

    public function test_validation_rejects_duplicate_toppings_and_negative_prices_atomically(): void
    {
        $category = Category::firstOrFail();
        $beforeCount = Product::count();

        // Trùng tên topping (khác hoa thường / khoảng trắng) -> 422, không tạo món
        $this->actingAs($this->admin)
            ->postJson(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Món lỗi trùng topping',
                'price' => 35000,
                'status' => 'available',
                'draft_toppings' => json_encode([
                    ['name' => 'Trân châu đen', 'extra_price' => 5000, 'is_default' => false],
                    ['name' => '  trân  châu Đen ', 'extra_price' => 7000, 'is_default' => false],
                ], JSON_UNESCAPED_UNICODE),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('draft_toppings');

        // Giá âm -> 422
        $this->actingAs($this->admin)
            ->postJson(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Món lỗi giá âm',
                'price' => -5000,
                'status' => 'available',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('price');

        $this->assertSame($beforeCount, Product::count());
    }

    public function test_transaction_rollback_reverts_product_and_deletes_uploaded_image_when_option_creation_fails(): void
    {
        Storage::fake('public');
        $category = Category::firstOrFail();
        $beforeCount = Product::count();
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $pngFile = UploadedFile::fake()->createWithContent('rollback-test.png', $pngBinary);

        // Giả lập lỗi bất ngờ đúng lúc ghi bảng product_options -> DB phải rollback cả món vừa tạo và xóa file ảnh
        ProductOption::creating(function () {
            throw new \RuntimeException('Simulated failure while saving draft toppings.');
        });

        $thrown = false;
        try {
            $this->withoutExceptionHandling()
                ->actingAs($this->admin)
                ->postJson(route('admin.products.store'), [
                    'category_id' => $category->id,
                    'name' => 'Món phải rollback hoàn toàn',
                    'price' => 40000,
                    'status' => 'available',
                    'image' => $pngFile,
                    'draft_toppings' => json_encode([
                        ['name' => 'Kem cheese', 'extra_price' => 10000, 'is_default' => true],
                    ], JSON_UNESCAPED_UNICODE),
                ]);
        } catch (\RuntimeException $e) {
            $thrown = true;
            $this->assertSame('Simulated failure while saving draft toppings.', $e->getMessage());
        } finally {
            ProductOption::flushEventListeners();
        }
        $this->assertTrue($thrown);

        $this->assertSame($beforeCount, Product::count());
        $this->assertDatabaseMissing('products', ['name' => 'Món phải rollback hoàn toàn']);
        $this->assertSame([], Storage::disk('public')->allFiles('products'));
    }

    public function test_staff_and_guest_cannot_access_admin_suggestion_endpoints(): void
    {
        $this->get('/suggestions/dishes')->assertRedirect(route('admin.login'));
        $this->get('/suggestions/toppings')->assertRedirect(route('admin.login'));

        $this->actingAs($this->staff)->get('/suggestions/dishes')->assertStatus(403);
        $this->actingAs($this->staff)->get('/suggestions/toppings')->assertStatus(403);
        $this->actingAs($this->staff)->get('/project/suggestions/dishes')->assertStatus(403);
        $this->actingAs($this->staff)->get('/project/suggestions/toppings')->assertStatus(403);

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->staff);
        $this->getJson('/api/suggestions/dishes')->assertStatus(403);
        $this->getJson('/api/suggestions/toppings')->assertStatus(403);
    }

    public function test_create_product_page_renders_separated_modules_and_draft_containers(): void
    {
        $res = $this->actingAs($this->admin)->get(route('admin.products.create'))->assertOk();
        $res->assertSee('createProductForm', false)
            ->assertSee('dishAutocompleteDropdown', false)
            ->assertSee('toppingSuggestionPanel', false)
            ->assertSee('js/menu-builder/suggestion-service.js', false)
            ->assertSee('js/menu-builder/topping-draft-manager.js', false)
            ->assertSee('js/menu-builder/dish-form-controller.js', false);
    }
}
