<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StageAProductOptionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_product_detail_api_returns_seeded_options_for_drinks_and_none_for_pastries(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        Sanctum::actingAs($customer);

        $drink = Product::where('name', 'Trà đào cam sả')->firstOrFail();
        $pastry = Product::where('name', 'Bánh Tiramisu cacao')->firstOrFail();

        $drinkRes = $this->getJson("/api/customer/products/{$drink->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $drink->id)
            ->assertJsonPath('data.has_options', true)
            ->assertJsonCount(4, 'data.option_groups');

        $groupNames = collect($drinkRes->json('data.option_groups'))->pluck('name')->all();
        $this->assertSame(['Chọn Size', 'Mức đường', 'Mức đá', 'Topping thêm'], $groupNames);

        $this->getJson("/api/customer/products/{$pastry->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $pastry->id)
            ->assertJsonPath('data.has_options', false)
            ->assertJsonCount(0, 'data.option_groups');
    }

    public function test_order_calculates_option_prices_merges_identical_option_sets_and_locks_snapshots(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $table = DiningTable::where('table_number', 1)->firstOrFail();
        $drink = Product::with('optionGroups.options')->where('name', 'Cà phê sữa đá')->firstOrFail(); // 29.000đ

        $sizeGroup = $drink->optionGroups->firstWhere('name', 'Chọn Size');
        $sugarGroup = $drink->optionGroups->firstWhere('name', 'Mức đường');
        $iceGroup = $drink->optionGroups->firstWhere('name', 'Mức đá');
        $toppingGroup = $drink->optionGroups->firstWhere('name', 'Topping thêm');

        $sizeM = $sizeGroup->options->firstWhere('name', 'Size M');
        $sizeL = $sizeGroup->options->firstWhere('name', 'Size L'); // +7.000đ
        $sugar50 = $sugarGroup->options->firstWhere('name', '50% đường');
        $iceLess = $iceGroup->options->firstWhere('name', 'Ít đá');
        $pearl = $toppingGroup->options->firstWhere('name', 'Trân châu đen'); // +5.000đ
        $cheese = $toppingGroup->options->firstWhere('name', 'Kem cheese'); // +5.000đ

        Sanctum::actingAs($customer);

        // 2 dòng cùng món + cùng bộ option (gửi ngược thứ tự ID) + cùng ghi chú -> gộp thành 1 dòng SL=2
        // 1 dòng khác bộ option (Size M) -> tách thành dòng thứ 2
        $res = $this->postJson('/api/customer/orders', [
            'qr_token' => $table->qr_token,
            'items' => [
                [
                    'product_id' => $drink->id,
                    'quantity' => 1,
                    'note' => 'Khuấy đều',
                    'option_ids' => [$sizeL->id, $sugar50->id, $iceLess->id, $pearl->id, $cheese->id],
                ],
                [
                    'product_id' => $drink->id,
                    'quantity' => 1,
                    'note' => 'Khuấy đều',
                    'option_ids' => [$cheese->id, $pearl->id, $iceLess->id, $sugar50->id, $sizeL->id],
                ],
                [
                    'product_id' => $drink->id,
                    'quantity' => 1,
                    'note' => 'Khuấy đều',
                    'option_ids' => [$sizeM->id, $sugar50->id, $iceLess->id],
                ],
            ],
        ])->assertStatus(201);

        // (29k + 7k + 5k + 5k) * 2 + 29k = 92k + 29k = 121.000đ
        $this->assertSame(121000, $res->json('order.total_amount'));
        $this->assertSame(121000, $res->json('order.final_amount'));
        $this->assertCount(2, $res->json('order.items'));
        $this->assertSame(2, $res->json('order.items.0.quantity'));
        $this->assertSame(46000, $res->json('order.items.0.price'));
        $this->assertSame(92000, $res->json('order.items.0.amount'));
        $this->assertCount(5, $res->json('order.items.0.options'));

        $orderId = $res->json('order.id');

        // Admin đổi tên và tăng giá Size L sau khi đơn đã đặt -> đơn cũ giữ nguyên snapshot
        $sizeL->update([
            'name' => 'Size Đại Mới',
            'extra_price' => 25000,
        ]);

        $detailRes = $this->getJson("/api/customer/orders/{$orderId}")->assertStatus(200);
        $firstItemOptions = collect($detailRes->json('data.items.0.options'));
        $lockedSizeOpt = $firstItemOptions->firstWhere('option_id', $sizeL->id);
        $this->assertSame('Size L', $lockedSizeOpt['option_name']);
        $this->assertSame(7000, $lockedSizeOpt['extra_price']);

        // Kanban feed và Bill 80mm hiển thị đúng thứ tự nhóm (Size L đầu tiên) và giá đã chốt
        $this->actingAs($staff)
            ->getJson(route('admin.barista.feed'))
            ->assertStatus(200)
            ->assertJsonPath('awaiting_payment.0.items.0.options.0.option_name', 'Size L');

        $this->actingAs($staff)
            ->get(route('admin.orders.print', $orderId))
            ->assertStatus(200)
            ->assertSee('Size L (+7.000đ)')
            ->assertSee('Trân châu đen (+5.000đ)')
            ->assertSee('Kem cheese (+5.000đ)')
            ->assertSee('50% đường');
    }

    public function test_server_ignores_tampered_client_price_and_extra_price(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $table = DiningTable::where('table_number', 3)->firstOrFail();
        $drink = Product::with('optionGroups.options')->where('name', 'Trà đào cam sả')->firstOrFail(); // 39.000đ

        $sizeL = $drink->optionGroups->firstWhere('name', 'Chọn Size')->options->firstWhere('name', 'Size L'); // +7.000đ
        $sugar = $drink->optionGroups->firstWhere('name', 'Mức đường')->options->firstWhere('name', '100% đường');
        $ice = $drink->optionGroups->firstWhere('name', 'Mức đá')->options->firstWhere('name', '100% đá');
        $jelly = $drink->optionGroups->firstWhere('name', 'Topping thêm')->options->firstWhere('name', 'Thạch trái cây'); // +5.000đ

        Sanctum::actingAs($customer);

        $res = $this->postJson('/api/customer/orders', [
            'qr_token' => $table->qr_token,
            'total_amount' => 1000,
            'final_amount' => 1000,
            'items' => [
                [
                    'product_id' => $drink->id,
                    'quantity' => 2,
                    'price' => 1,
                    'extra_price' => 0,
                    'amount' => 2,
                    'option_ids' => [$sizeL->id, $sugar->id, $ice->id, $jelly->id],
                ],
            ],
        ])->assertStatus(201);

        // Server tự tính: (39.000 + 7.000 + 5.000) * 2 = 102.000đ
        $this->assertSame(51000, $res->json('order.items.0.price'));
        $this->assertSame(102000, $res->json('order.total_amount'));
        $this->assertSame(102000, $res->json('order.final_amount'));
    }

    public function test_rejects_option_not_belonging_to_product_with_422(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $table = DiningTable::where('table_number', 2)->firstOrFail();

        $cfSuaDa = Product::with('optionGroups.options')->where('name', 'Cà phê sữa đá')->firstOrFail();
        $traDao = Product::with('optionGroups.options')->where('name', 'Trà đào cam sả')->firstOrFail();

        $cfSugar = $cfSuaDa->optionGroups->firstWhere('name', 'Mức đường')->options->firstWhere('name', '100% đường');
        $cfIce = $cfSuaDa->optionGroups->firstWhere('name', 'Mức đá')->options->firstWhere('name', '100% đá');
        $traDaoSizeL = $traDao->optionGroups->firstWhere('name', 'Chọn Size')->options->firstWhere('name', 'Size L');

        Sanctum::actingAs($customer);

        $this->postJson('/api/customer/orders', [
            'qr_token' => $table->qr_token,
            'items' => [
                [
                    'product_id' => $cfSuaDa->id,
                    'quantity' => 1,
                    'option_ids' => [$traDaoSizeL->id, $cfSugar->id, $cfIce->id],
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['option_ids']);
    }

    public function test_rejects_missing_required_option_group_with_422(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $table = DiningTable::where('table_number', 2)->firstOrFail();
        $cfSuaDa = Product::with('optionGroups.options')->where('name', 'Cà phê sữa đá')->firstOrFail();

        $cfSugar = $cfSuaDa->optionGroups->firstWhere('name', 'Mức đường')->options->firstWhere('name', '100% đường');
        $cfIce = $cfSuaDa->optionGroups->firstWhere('name', 'Mức đá')->options->firstWhere('name', '100% đá');

        Sanctum::actingAs($customer);

        // Thiếu nhóm bắt buộc "Chọn Size"
        $this->postJson('/api/customer/orders', [
            'qr_token' => $table->qr_token,
            'items' => [
                [
                    'product_id' => $cfSuaDa->id,
                    'quantity' => 1,
                    'option_ids' => [$cfSugar->id, $cfIce->id],
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['option_ids']);
    }

    public function test_rejects_exceeding_max_select_or_inactive_option_with_422(): void
    {
        $customer = Customer::where('phone', '0901234567')->firstOrFail();
        $table = DiningTable::where('table_number', 4)->firstOrFail();
        $cfSuaDa = Product::with('optionGroups.options')->where('name', 'Cà phê sữa đá')->firstOrFail();

        $cfSizeM = $cfSuaDa->optionGroups->firstWhere('name', 'Chọn Size')->options->firstWhere('name', 'Size M');
        $cfSizeL = $cfSuaDa->optionGroups->firstWhere('name', 'Chọn Size')->options->firstWhere('name', 'Size L');
        $cfSugar = $cfSuaDa->optionGroups->firstWhere('name', 'Mức đường')->options->firstWhere('name', '100% đường');
        $cfIce = $cfSuaDa->optionGroups->firstWhere('name', 'Mức đá')->options->firstWhere('name', '100% đá');
        $cfToppings = $cfSuaDa->optionGroups->firstWhere('name', 'Topping thêm')->options;

        Sanctum::actingAs($customer);

        // 1. Chọn cả 3 topping vượt max_select = 2
        $this->postJson('/api/customer/orders', [
            'qr_token' => $table->qr_token,
            'items' => [
                [
                    'product_id' => $cfSuaDa->id,
                    'quantity' => 1,
                    'option_ids' => [
                        $cfSizeM->id,
                        $cfSugar->id,
                        $cfIce->id,
                        $cfToppings[0]->id,
                        $cfToppings[1]->id,
                        $cfToppings[2]->id,
                    ],
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['option_ids']);

        // 2. Chọn 2 option trong nhóm single (cả Size M và Size L) -> 422
        $this->postJson('/api/customer/orders', [
            'qr_token' => $table->qr_token,
            'items' => [
                [
                    'product_id' => $cfSuaDa->id,
                    'quantity' => 1,
                    'option_ids' => [$cfSizeM->id, $cfSizeL->id, $cfSugar->id, $cfIce->id],
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['option_ids']);

        // 3. Tùy chọn bị tắt is_active = false -> 422
        $cfToppings[0]->update(['is_active' => false]);
        $this->postJson('/api/customer/orders', [
            'qr_token' => $table->qr_token,
            'items' => [
                [
                    'product_id' => $cfSuaDa->id,
                    'quantity' => 1,
                    'option_ids' => [$cfSizeM->id, $cfSugar->id, $cfIce->id, $cfToppings[0]->id],
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['option_ids']);
    }

    public function test_web_admin_can_manage_option_groups_and_options_while_staff_is_forbidden(): void
    {
        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $pastry = Product::where('name', 'Bánh Croissant bơ Pháp')->firstOrFail();

        $this->actingAs($staff)
            ->post(route('admin.products.option-groups.store', $pastry->id), [
                'name' => 'Hâm nóng bánh',
                'type' => 'single',
                'is_required' => 1,
                'min_select' => 1,
                'max_select' => 1,
            ])
            ->assertStatus(403);

        $this->actingAs($admin)
            ->post(route('admin.products.option-groups.store', $pastry->id), [
                'name' => 'Phục vụ kèm sốt',
                'type' => 'multiple',
                'is_required' => 0,
                'min_select' => 0,
                'max_select' => 2,
            ])
            ->assertRedirect(route('admin.products.edit', $pastry->id));

        $group = ProductOptionGroup::where('product_id', $pastry->id)
            ->where('name', 'Phục vụ kèm sốt')
            ->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.products.options.store', [$pastry->id, $group->id]), [
                'name' => 'Sốt bơ tỏi',
                'extra_price' => 6000,
                'is_default' => 0,
            ])
            ->assertRedirect(route('admin.products.edit', $pastry->id));

        $option = ProductOption::where('group_id', $group->id)->firstOrFail();
        $this->assertSame(6000, $option->extra_price);
        $this->assertTrue($option->is_active);

        $this->actingAs($admin)
            ->post(route('admin.products.options.toggle', [$pastry->id, $option->id]))
            ->assertRedirect(route('admin.products.edit', $pastry->id));
        $this->assertFalse($option->fresh()->is_active);

        $this->actingAs($admin)
            ->delete(route('admin.products.option-groups.destroy', [$pastry->id, $group->id]))
            ->assertRedirect(route('admin.products.edit', $pastry->id));
        $this->assertDatabaseMissing('product_option_groups', ['id' => $group->id]);
    }
}
