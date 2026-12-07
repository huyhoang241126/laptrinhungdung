<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityAndAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_staff_cannot_modify_customer_points_directly_but_admin_can(): void
    {
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $customer = Customer::where('phone', '0901234567')->firstOrFail(); // 50 điểm

        // 1. Staff sửa tên khách hàng (không truyền points) -> 200 OK
        Sanctum::actingAs($staff);
        $this->putJson("/api/customers/{$customer->id}", [
            'name' => 'Lê Minh Hoàng (Đã cập nhật)',
        ])->assertStatus(200);

        // 2. Staff cố tình truyền 'points' để tự cộng điểm cho người quen -> 403 Forbidden
        $this->putJson("/api/customers/{$customer->id}", [
            'name' => 'Lê Minh Hoàng',
            'points' => 9999,
        ])->assertStatus(403);

        $this->assertSame(50, $customer->fresh()->points);

        // 3. Admin chỉnh sửa trực tiếp trường 'points' -> 200 OK
        Sanctum::actingAs($admin);
        $this->putJson("/api/customers/{$customer->id}", [
            'name' => 'Lê Minh Hoàng VIP',
            'points' => 250,
        ])->assertStatus(200)
            ->assertJsonPath('data.points', 250);

        $this->assertSame(250, $customer->fresh()->points);
    }

    public function test_completing_reservation_automatically_opens_table_and_creates_pending_order(): void
    {
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();
        Sanctum::actingAs($staff);

        $table = DiningTable::where('table_number', 5)->firstOrFail();
        $this->assertSame('empty', $table->status);

        $reservation = Reservation::create([
            'customer_name' => 'Nguyễn Đặt Bàn',
            'customer_phone' => '0988777666',
            'guest_count' => 4,
            'table_id' => $table->id,
            'reservation_time' => now()->addMinutes(30),
            'status' => 'confirmed',
        ]);

        $res = $this->patchJson("/api/reservations/{$reservation->id}/status", [
            'status' => 'completed',
        ])->assertStatus(200);

        $this->assertSame('completed', $reservation->fresh()->status);
        $this->assertSame('occupied', $table->fresh()->status);
        $this->assertNotNull($res->json('data.order.id'));
        $this->assertSame('pending', $res->json('data.order.status'));
        $this->assertSame($table->id, $res->json('data.order.table_id'));
    }

    public function test_locking_staff_on_web_admin_revokes_all_sanctum_tokens(): void
    {
        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $staff = User::where('email', 'staff1@coffee.test')->firstOrFail();

        // Tạo 2 token đăng nhập trên thiết bị di động cho nhân viên
        $staff->createToken('device-1');
        $staff->createToken('device-2');
        $this->assertSame(2, $staff->tokens()->count());

        // Admin khóa tài khoản nhân viên trên Web Admin
        $this->actingAs($admin)
            ->post(route('admin.users.toggle-lock', $staff->id))
            ->assertRedirect();

        $this->assertSame('locked', $staff->fresh()->status);
        $this->assertSame(0, $staff->tokens()->count());
    }

    public function test_product_image_upload_blocks_svg_and_returns_relative_image_path_in_api(): void
    {
        Storage::fake('public');

        $admin = User::where('email', 'admin@coffee.test')->firstOrFail();
        $category = Category::firstOrFail();

        // 1. Upload file .svg độc hại -> Bị chặn (Session errors)
        $svgFile = UploadedFile::fake()->create('malicious.svg', 10, 'image/svg+xml');
        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Món टेस्ट SVG',
                'price' => 30000,
                'status' => 'available',
                'image' => $svgFile,
            ])
            ->assertSessionHasErrors('image');

        // 2. Upload ảnh PNG hợp lệ (binary PNG thật, không phụ thuộc extension GD) -> Thành công và lưu đường dẫn tương đối
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $pngFile = UploadedFile::fake()->createWithContent('ca-phe-sua.png', $pngBinary);
        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Cà phê Sữa Đặc Biệt',
                'price' => 38000,
                'status' => 'available',
                'image' => $pngFile,
            ])
            ->assertRedirect(route('admin.products.index'));

        // Kiểm tra API trả về image_path tương đối và has_image = true
        Sanctum::actingAs($admin);
        $apiRes = $this->getJson('/api/products?search=Đặc Biệt')->assertStatus(200);
        $productData = $apiRes->json('data.0');

        $this->assertTrue($productData['has_image']);
        $this->assertStringStartsWith('products/', $productData['image_path']);
        $this->assertStringNotContainsString('http://', $productData['image_path']);
    }
}
