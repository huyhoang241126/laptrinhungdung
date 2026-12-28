<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SizeAndOptionSuggestionTest extends TestCase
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

    public function test_size_suggestions_use_historical_category_step_and_category_group_presets(): void
    {
        // 1. Cà phê (có sẵn sản phẩm mẫu Size M +0 / Size L +7000 -> chênh trung bình 7.000đ)
        $coffeeCat = Category::where('name', 'Cà phê')->firstOrFail();
        $resCoffee = $this->actingAs($this->admin)
            ->getJson("/suggestions/sizes?category={$coffeeCat->id}&dish=".urlencode('Cà phê muối'))
            ->assertOk();

        $this->assertSame('drink', $resCoffee->json('meta.categoryGroup'));
        $this->assertSame(7000, $resCoffee->json('meta.averageStep'));
        $coffeeSizes = collect($resCoffee->json('data'))->keyBy('name');
        $this->assertSame(0, $coffeeSizes['Size S']['extraPrice']);
        $this->assertSame(7000, $coffeeSizes['Size M']['extraPrice']);
        $this->assertSame(14000, $coffeeSizes['Size L']['extraPrice']);
        $this->assertArrayHasKey('reason', $coffeeSizes['Size M']);
        $this->assertArrayHasKey('popularity', $coffeeSizes['Size M']);

        // 2. Danh mục đồ uống mới hoàn toàn (chưa có dữ liệu lịch sử) -> dùng mặc định +0 / +5000 / +10000
        $herbalTeaCat = Category::create(['name' => 'Trà thảo mộc']);
        $resHerbalTea = $this->actingAs($this->admin)
            ->getJson("/suggestions/sizes?category={$herbalTeaCat->id}")
            ->assertOk();
        $this->assertSame(0, $resHerbalTea->json('meta.averageStep'));
        $herbalTeaSizes = collect($resHerbalTea->json('data'))->keyBy('name');
        $this->assertSame(0, $herbalTeaSizes['Size S']['extraPrice']);
        $this->assertSame(5000, $herbalTeaSizes['Size M']['extraPrice']);
        $this->assertSame(10000, $herbalTeaSizes['Size L']['extraPrice']);

        // 3. Bánh ngọt -> Miếng (+0), Hộp 4 miếng, Nguyên cái & lý do "Phổ biến với Bánh ngọt"
        $bakeryCat = Category::where('name', 'Bánh ngọt')->firstOrFail();
        $resBakery = $this->actingAs($this->admin)
            ->getJson("/project/suggestions/sizes?category={$bakeryCat->id}")
            ->assertOk();
        $this->assertSame('bakery', $resBakery->json('meta.categoryGroup'));
        $bakerySizes = collect($resBakery->json('data'));
        $this->assertTrue($bakerySizes->contains(fn (array $s) => $s['name'] === 'Miếng' && $s['reason'] === 'Phổ biến với Bánh ngọt'));
        $this->assertTrue($bakerySizes->contains(fn (array $s) => $s['name'] === 'Nguyên cái'));

        // 4. Món ăn -> Phần thường, Phần lớn, Thêm trứng, Thêm thịt
        $foodCat = Category::create(['name' => 'Món ăn nhẹ']);
        $resFood = $this->actingAs($this->admin)
            ->getJson("/suggestions/sizes?category={$foodCat->id}&q=phan")
            ->assertOk();
        $this->assertSame('food', $resFood->json('meta.categoryGroup'));
        $foodNames = collect($resFood->json('data'))->pluck('name');
        $this->assertTrue($foodNames->contains('Phần thường'));
        $this->assertTrue($foodNames->contains('Phần lớn'));
        $this->assertFalse($foodNames->contains('Thêm trứng'));
    }

    public function test_options_suggestions_toggle_sugar_ice_by_category(): void
    {
        $coffeeCat = Category::where('name', 'Cà phê')->firstOrFail();
        $bakeryCat = Category::where('name', 'Bánh ngọt')->firstOrFail();
        $foodCat = Category::create(['name' => 'Món ăn']);

        $this->actingAs($this->admin)
            ->getJson("/suggestions/options?category={$coffeeCat->id}")
            ->assertOk()
            ->assertJsonPath('sugarIce', true)
            ->assertJsonPath('categoryGroup', 'drink')
            ->assertJsonCount(4, 'levels')
            ->assertJsonCount(4, 'iceLevels');

        $this->actingAs($this->admin)
            ->getJson("/suggestions/options?category={$bakeryCat->id}")
            ->assertOk()
            ->assertJsonPath('sugarIce', false)
            ->assertJsonPath('categoryGroup', 'bakery');

        $this->actingAs($this->admin)
            ->getJson("/project/suggestions/options?category={$foodCat->id}")
            ->assertOk()
            ->assertJsonPath('sugarIce', false)
            ->assertJsonPath('categoryGroup', 'food');
    }

    public function test_atomic_store_enforces_max_6_sizes_and_persists_customized_sugar_ice_levels(): void
    {
        $coffeeCat = Category::where('name', 'Cà phê')->firstOrFail();

        // Quá giới hạn 6 size (7 size) -> 422
        $sevenSizes = [];
        for ($i = 1; $i <= 7; $i++) {
            $sevenSizes[] = ['name' => "Size {$i}", 'extra_price' => $i * 5000, 'is_default' => $i === 1];
        }

        $this->actingAs($this->admin)
            ->postJson(route('admin.products.store'), [
                'category_id' => $coffeeCat->id,
                'name' => 'Món quá giới hạn size',
                'price' => 30000,
                'status' => 'available',
                'draft_sizes' => json_encode($sevenSizes, JSON_UNESCAPED_UNICODE),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('draft_sizes');

        // Lưu thành công với 6 size + mức đường/đá tùy chỉnh (chỉ 3 mức đường, 2 mức đá)
        $sixSizes = array_slice($sevenSizes, 0, 6);
        $customSugar = [
            ['name' => '70% đường', 'extra_price' => 0, 'is_default' => false],
            ['name' => '30% đường', 'extra_price' => 0, 'is_default' => true],
            ['name' => '0% đường', 'extra_price' => 0, 'is_default' => false],
        ];
        $customIce = [
            ['name' => 'Ít đá', 'extra_price' => 0, 'is_default' => true],
            ['name' => 'Đá riêng', 'extra_price' => 0, 'is_default' => false],
        ];

        $res = $this->actingAs($this->admin)
            ->postJson(route('admin.products.store'), [
                'category_id' => $coffeeCat->id,
                'name' => 'Trà ô long 6 size chuẩn',
                'price' => 35000,
                'status' => 'available',
                'include_sugar_ice' => '1',
                'draft_sizes' => json_encode($sixSizes, JSON_UNESCAPED_UNICODE),
                'draft_sugar_levels' => json_encode($customSugar, JSON_UNESCAPED_UNICODE),
                'draft_ice_levels' => json_encode($customIce, JSON_UNESCAPED_UNICODE),
            ])
            ->assertStatus(201);

        $product = Product::with('optionGroups.options')->findOrFail($res->json('product_id'));
        $sizeGroup = $product->optionGroups->firstWhere('name', 'Chọn Size');
        $sugarGroup = $product->optionGroups->firstWhere('name', 'Mức đường');
        $iceGroup = $product->optionGroups->firstWhere('name', 'Mức đá');

        $this->assertCount(6, $sizeGroup->options);
        $this->assertSame(['70% đường', '30% đường', '0% đường'], $sugarGroup->options->pluck('name')->all());
        $this->assertSame([false, true, false], $sugarGroup->options->pluck('is_default')->all());
        $this->assertSame(['Ít đá', 'Đá riêng'], $iceGroup->options->pluck('name')->all());

        // Tạo bánh ngọt với include_sugar_ice = 0 và không có size -> không sinh nhóm Size/Đường/Đá
        $bakeryCat = Category::where('name', 'Bánh ngọt')->firstOrFail();
        $cakeRes = $this->actingAs($this->admin)
            ->postJson(route('admin.products.store'), [
                'category_id' => $bakeryCat->id,
                'name' => 'Bánh tart trứng giá gốc',
                'price' => 28000,
                'status' => 'available',
                'include_sugar_ice' => '0',
                'draft_sizes' => json_encode([], JSON_UNESCAPED_UNICODE),
            ])
            ->assertStatus(201);

        $cake = Product::with('optionGroups')->findOrFail($cakeRes->json('product_id'));
        $this->assertCount(0, $cake->optionGroups);
    }

    public function test_size_and_option_suggestion_endpoints_enforce_admin_authorization_and_render_ui(): void
    {
        $this->get('/suggestions/sizes')->assertRedirect(route('admin.login'));
        $this->get('/suggestions/options')->assertRedirect(route('admin.login'));

        $this->actingAs($this->staff)->get('/suggestions/sizes')->assertStatus(403);
        $this->actingAs($this->staff)->get('/suggestions/options')->assertStatus(403);
        $this->actingAs($this->staff)->get('/project/suggestions/sizes')->assertStatus(403);
        $this->actingAs($this->staff)->get('/project/suggestions/options')->assertStatus(403);

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->staff);
        $this->getJson('/api/suggestions/sizes')->assertStatus(403);
        $this->getJson('/api/suggestions/options')->assertStatus(403);

        $this->app['auth']->forgetGuards();
        $html = $this->actingAs($this->admin)->get(route('admin.products.create'))->assertOk()->getContent();
        $this->assertStringContainsString('size-option-draft-manager.js', $html);
        $this->assertStringContainsString('sizeSuggestionChipsContainer', $html);
        $this->assertStringContainsString('sugarIceCustomizePanel', $html);
        $this->assertStringContainsString('applySuggestedSizeSetBtn', $html);
    }
}

