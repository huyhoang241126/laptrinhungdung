<?php

namespace Database\Seeders;

use App\Models\SuggestionDish;
use App\Models\SuggestionSize;
use App\Models\SuggestionTopping;
use App\Services\MenuSuggestionService;
use Illuminate\Database\Seeder;

class MenuSuggestionSeeder extends Seeder
{
    public function run(): void
    {
        $dishes = [
            // --- Trà sữa (Menu mẫu & Phổ biến theo ngành) ---
            [
                'name' => 'Trà sữa trân châu đường đen',
                'category_name' => 'Trà sữa',
                'description' => 'Hồng trà ủ đậm quyện sữa béo, đường đen nấu dẻo và trân châu dai mềm.',
                'price_min' => 35000,
                'price_max' => 48000,
                'suggested_price' => 42000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 7000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Trân châu đen', 'extra_price' => 7000, 'is_default' => true],
                    ['name' => 'Kem cheese', 'extra_price' => 10000, 'is_default' => false],
                    ['name' => 'Pudding trứng', 'extra_price' => 8000, 'is_default' => false],
                ],
                'source' => 'template',
                'popularity_score' => 98,
            ],
            [
                'name' => 'Trà sữa ô long nướng',
                'category_name' => 'Trà sữa',
                'description' => 'Trà ô long rang khói nhẹ kết hợp sữa tươi thanh béo, hậu vị thơm lâu.',
                'price_min' => 38000,
                'price_max' => 52000,
                'suggested_price' => 45000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 7000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Trân châu trắng', 'extra_price' => 7000, 'is_default' => false],
                    ['name' => 'Kem cheese', 'extra_price' => 10000, 'is_default' => false],
                    ['name' => 'Thạch dừa', 'extra_price' => 6000, 'is_default' => false],
                ],
                'source' => 'popular',
                'popularity_score' => 94,
            ],
            [
                'name' => 'Trà sữa matcha kem cheese',
                'category_name' => 'Trà sữa',
                'description' => 'Matcha Uji Nhật Bản vị chát thanh, phủ lớp kem cheese mặn béo mịn.',
                'price_min' => 42000,
                'price_max' => 55000,
                'suggested_price' => 48000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 8000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Kem cheese', 'extra_price' => 10000, 'is_default' => true],
                    ['name' => 'Trân châu trắng', 'extra_price' => 7000, 'is_default' => false],
                    ['name' => 'Pudding trứng', 'extra_price' => 8000, 'is_default' => false],
                ],
                'source' => 'popular',
                'popularity_score' => 91,
            ],
            [
                'name' => 'Sữa tươi trân châu đường đen',
                'category_name' => 'Trà sữa',
                'description' => 'Sữa tươi thanh trùng kết hợp trân châu nấu đường đen sóng sánh.',
                'price_min' => 38000,
                'price_max' => 50000,
                'suggested_price' => 45000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 7000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Trân châu đen', 'extra_price' => 7000, 'is_default' => true],
                    ['name' => 'Kem sữa', 'extra_price' => 9000, 'is_default' => false],
                    ['name' => 'Thạch phô mai', 'extra_price' => 8000, 'is_default' => false],
                ],
                'source' => 'template',
                'popularity_score' => 93,
            ],
            [
                'name' => 'Hồng trà sữa truyền thống',
                'category_name' => 'Trà sữa',
                'description' => 'Vị trà đen cổ điển đậm đà, cân bằng cùng bột sữa thơm béo.',
                'price_min' => 30000,
                'price_max' => 42000,
                'suggested_price' => 35000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 6000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Trân châu đen', 'extra_price' => 6000, 'is_default' => false],
                    ['name' => 'Pudding trứng', 'extra_price' => 8000, 'is_default' => false],
                    ['name' => 'Thạch dừa', 'extra_price' => 6000, 'is_default' => false],
                ],
                'source' => 'template',
                'popularity_score' => 88,
            ],

            // --- Cà phê ---
            [
                'name' => 'Cà phê muối',
                'category_name' => 'Cà phê',
                'description' => 'Cà phê phin đậm đà kết hợp lớp kem muối béo mặn hài hòa.',
                'price_min' => 32000,
                'price_max' => 45000,
                'suggested_price' => 39000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 7000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Kem muối', 'extra_price' => 8000, 'is_default' => true],
                    ['name' => 'Shot espresso', 'extra_price' => 10000, 'is_default' => false],
                ],
                'source' => 'popular',
                'popularity_score' => 97,
            ],
            [
                'name' => 'Cà phê trứng',
                'category_name' => 'Cà phê',
                'description' => 'Lòng đỏ trứng đánh bông mịn cùng mật ong phủ trên nền cà phê nóng.',
                'price_min' => 39000,
                'price_max' => 52000,
                'suggested_price' => 45000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 8000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Shot espresso', 'extra_price' => 10000, 'is_default' => false],
                    ['name' => 'Sốt socola', 'extra_price' => 5000, 'is_default' => false],
                ],
                'source' => 'template',
                'popularity_score' => 86,
            ],
            [
                'name' => 'Latte hạnh nhân',
                'category_name' => 'Cà phê',
                'description' => 'Espresso rang vừa hòa sữa nóng tạo hình và syrup hạnh nhân thơm dịu.',
                'price_min' => 42000,
                'price_max' => 55000,
                'suggested_price' => 48000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 8000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Shot espresso', 'extra_price' => 10000, 'is_default' => false],
                    ['name' => 'Sữa yến mạch', 'extra_price' => 10000, 'is_default' => false],
                    ['name' => 'Syrup vani', 'extra_price' => 6000, 'is_default' => false],
                ],
                'source' => 'popular',
                'popularity_score' => 84,
            ],
            [
                'name' => 'Caramel Macchiato',
                'category_name' => 'Cà phê',
                'description' => 'Sữa tươi đánh bọt mịn, espresso đậm vị và sốt caramel ngọt dịu.',
                'price_min' => 45000,
                'price_max' => 58000,
                'suggested_price' => 49000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 8000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Syrup caramel', 'extra_price' => 6000, 'is_default' => true],
                    ['name' => 'Kem sữa', 'extra_price' => 8000, 'is_default' => false],
                    ['name' => 'Shot espresso', 'extra_price' => 10000, 'is_default' => false],
                ],
                'source' => 'template',
                'popularity_score' => 89,
            ],
            [
                'name' => 'Americano cam tươi',
                'category_name' => 'Cà phê',
                'description' => 'Double espresso thanh mát hòa cùng nước cam vàng ép lạnh tự nhiên.',
                'price_min' => 42000,
                'price_max' => 55000,
                'suggested_price' => 46000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 7000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Shot espresso', 'extra_price' => 10000, 'is_default' => false],
                    ['name' => 'Đào miếng', 'extra_price' => 8000, 'is_default' => false],
                ],
                'source' => 'popular',
                'popularity_score' => 85,
            ],

            // --- Trà trái cây ---
            [
                'name' => 'Trà mãng cầu xiêm',
                'category_name' => 'Trà trái cây',
                'description' => 'Trà lài ướp hương nhẹ kết hợp mãng cầu xiêm dầm tươi chua ngọt mát lạnh.',
                'price_min' => 39000,
                'price_max' => 52000,
                'suggested_price' => 45000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 7000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Thạch trái cây', 'extra_price' => 6000, 'is_default' => false],
                    ['name' => 'Nha đam', 'extra_price' => 6000, 'is_default' => false],
                    ['name' => 'Trân châu trắng', 'extra_price' => 7000, 'is_default' => false],
                ],
                'source' => 'popular',
                'popularity_score' => 92,
            ],
            [
                'name' => 'Trà chanh giã tay',
                'category_name' => 'Trà trái cây',
                'description' => 'Chanh nước hoa giã tay giữ tinh dầu thơm nồng cùng trà lục thanh mát.',
                'price_min' => 30000,
                'price_max' => 42000,
                'suggested_price' => 35000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 6000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Thạch dừa', 'extra_price' => 6000, 'is_default' => false],
                    ['name' => 'Nha đam', 'extra_price' => 6000, 'is_default' => false],
                ],
                'source' => 'popular',
                'popularity_score' => 90,
            ],
            [
                'name' => 'Trà dâu tằm pha lê',
                'category_name' => 'Trà trái cây',
                'description' => 'Mứt dâu tằm Đà Lạt chua ngọt tự nhiên kết hợp trân châu trắng giòn.',
                'price_min' => 38000,
                'price_max' => 49000,
                'suggested_price' => 42000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 7000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Trân châu trắng', 'extra_price' => 7000, 'is_default' => true],
                    ['name' => 'Thạch trái cây', 'extra_price' => 6000, 'is_default' => false],
                ],
                'source' => 'template',
                'popularity_score' => 83,
            ],
            [
                'name' => 'Trà sen vàng kem cheese',
                'category_name' => 'Trà trái cây',
                'description' => 'Trà ô long thanh nhẹ dùng kèm hạt sen bùi bùi và lớp kem cheese béo.',
                'price_min' => 42000,
                'price_max' => 55000,
                'suggested_price' => 48000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 7000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Hạt sen', 'extra_price' => 8000, 'is_default' => true],
                    ['name' => 'Kem cheese', 'extra_price' => 10000, 'is_default' => false],
                    ['name' => 'Thạch dừa', 'extra_price' => 6000, 'is_default' => false],
                ],
                'source' => 'template',
                'popularity_score' => 87,
            ],

            // --- Sinh tố ---
            [
                'name' => 'Sinh tố việt quất sữa chua',
                'category_name' => 'Sinh tố',
                'description' => 'Việt quất xay mịn cùng sữa chua Hy Lạp thanh mát, bổ sung vitamin.',
                'price_min' => 42000,
                'price_max' => 55000,
                'suggested_price' => 48000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 8000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Trân châu trắng', 'extra_price' => 7000, 'is_default' => false],
                    ['name' => 'Thạch trái cây', 'extra_price' => 6000, 'is_default' => false],
                ],
                'source' => 'template',
                'popularity_score' => 80,
            ],
            [
                'name' => 'Sinh tố dừa sáp hạt điều',
                'category_name' => 'Sinh tố',
                'description' => 'Cơm dừa sáp dẻo béo xay cùng sữa đặc và hạt điều rang giòn.',
                'price_min' => 45000,
                'price_max' => 59000,
                'suggested_price' => 52000,
                'default_sizes' => [
                    ['name' => 'Size M', 'extra_price' => 0, 'is_default' => true],
                    ['name' => 'Size L', 'extra_price' => 8000, 'is_default' => false],
                ],
                'default_toppings' => [
                    ['name' => 'Kem tươi whipping', 'extra_price' => 7000, 'is_default' => false],
                    ['name' => 'Thạch dừa', 'extra_price' => 6000, 'is_default' => false],
                ],
                'source' => 'popular',
                'popularity_score' => 78,
            ],

            // --- Bánh ngọt ---
            [
                'name' => 'Bánh su kem bơ sữa',
                'category_name' => 'Bánh ngọt',
                'description' => 'Vỏ bánh choux mềm xốp, nhân kem custard vani mát lạnh không ngấy.',
                'price_min' => 28000,
                'price_max' => 39000,
                'suggested_price' => 35000,
                'default_sizes' => [],
                'default_toppings' => [
                    ['name' => 'Sốt socola', 'extra_price' => 5000, 'is_default' => false],
                    ['name' => 'Kem tươi whipping', 'extra_price' => 7000, 'is_default' => false],
                ],
                'source' => 'template',
                'popularity_score' => 82,
            ],
            [
                'name' => 'Bánh bông lan trứng muối',
                'category_name' => 'Bánh ngọt',
                'description' => 'Cốt bông lan mềm ẩm, sốt phô mai dầu trứng đậm đà và chà bông.',
                'price_min' => 35000,
                'price_max' => 49000,
                'suggested_price' => 42000,
                'default_sizes' => [],
                'default_toppings' => [
                    ['name' => 'Sốt phô mai thêm', 'extra_price' => 8000, 'is_default' => false],
                ],
                'source' => 'popular',
                'popularity_score' => 86,
            ],
        ];

        foreach ($dishes as $dish) {
            SuggestionDish::updateOrCreate(
                ['name' => $dish['name']],
                array_merge($dish, [
                    'normalized_name' => MenuSuggestionService::normalizeText($dish['name']),
                ])
            );
        }

        $toppings = [
            [
                'name' => 'Trân châu đen',
                'category_tags' => ['Trà sữa', 'Trà trái cây', 'Cà phê'],
                'dish_keywords' => ['tra sua', 'sua tuoi', 'duong den', 'hong tra', 'bac xiu', 'ca phe sua'],
                'suggested_price' => 7000,
                'popularity_score' => 99,
            ],
            [
                'name' => 'Trân châu trắng',
                'category_tags' => ['Trà sữa', 'Trà trái cây', 'Sinh tố'],
                'dish_keywords' => ['tra sua', 'o long', 'matcha', 'tra dao', 'tra vai', 'tra dau', 'mang cau'],
                'suggested_price' => 7000,
                'popularity_score' => 95,
            ],
            [
                'name' => 'Trân châu hoàng kim',
                'category_tags' => ['Trà sữa', 'Trà trái cây'],
                'dish_keywords' => ['tra sua', 'hong tra', 'o long', 'sua tuoi'],
                'suggested_price' => 8000,
                'popularity_score' => 88,
            ],
            [
                'name' => 'Pudding trứng',
                'category_tags' => ['Trà sữa'],
                'dish_keywords' => ['tra sua', 'hong tra', 'matcha', 'socola', 'duong den'],
                'suggested_price' => 8000,
                'popularity_score' => 92,
            ],
            [
                'name' => 'Thạch dừa',
                'category_tags' => ['Trà sữa', 'Trà trái cây', 'Sinh tố'],
                'dish_keywords' => ['tra sua', 'tra chanh', 'tra dao', 'tra vai', 'o long', 'sinh to'],
                'suggested_price' => 6000,
                'popularity_score' => 89,
            ],
            [
                'name' => 'Thạch trái cây',
                'category_tags' => ['Trà trái cây', 'Trà sữa', 'Sinh tố'],
                'dish_keywords' => ['tra trai cay', 'tra dao', 'tra vai', 'tra oi', 'mang cau', 'dau tay', 'viet quat', 'tra dau'],
                'suggested_price' => 6000,
                'popularity_score' => 87,
            ],
            [
                'name' => 'Thạch phô mai',
                'category_tags' => ['Trà sữa'],
                'dish_keywords' => ['tra sua', 'sua tuoi', 'matcha', 'hong tra'],
                'suggested_price' => 8000,
                'popularity_score' => 85,
            ],
            [
                'name' => 'Kem cheese',
                'category_tags' => ['Trà sữa', 'Trà trái cây', 'Cà phê'],
                'dish_keywords' => ['tra sua', 'matcha', 'o long', 'tra sen', 'macchiato', 'ca phe'],
                'suggested_price' => 10000,
                'popularity_score' => 96,
            ],
            [
                'name' => 'Kem sữa',
                'category_tags' => ['Cà phê', 'Trà sữa', 'Trà trái cây'],
                'dish_keywords' => ['ca phe', 'macchiato', 'tra sua', 'sua tuoi', 'bac xiu'],
                'suggested_price' => 8000,
                'popularity_score' => 90,
            ],
            [
                'name' => 'Kem muối',
                'category_tags' => ['Cà phê', 'Trà sữa'],
                'dish_keywords' => ['ca phe', 'muoi', 'bac xiu', 'cold brew', 'latte'],
                'suggested_price' => 8000,
                'popularity_score' => 94,
            ],
            [
                'name' => 'Shot espresso',
                'category_tags' => ['Cà phê'],
                'dish_keywords' => ['ca phe', 'espresso', 'latte', 'americano', 'bac xiu', 'macchiato', 'cold brew'],
                'suggested_price' => 10000,
                'popularity_score' => 97,
            ],
            [
                'name' => 'Syrup caramel',
                'category_tags' => ['Cà phê', 'Trà sữa'],
                'dish_keywords' => ['ca phe', 'latte', 'macchiato', 'caramel', 'bac xiu', 'su kem'],
                'suggested_price' => 6000,
                'popularity_score' => 84,
            ],
            [
                'name' => 'Syrup vani',
                'category_tags' => ['Cà phê', 'Trà sữa'],
                'dish_keywords' => ['ca phe', 'latte', 'cappuccino', 'espresso', 'bac xiu'],
                'suggested_price' => 6000,
                'popularity_score' => 81,
            ],
            [
                'name' => 'Syrup hazelnut',
                'category_tags' => ['Cà phê'],
                'dish_keywords' => ['ca phe', 'latte', 'espresso', 'americano', 'bac xiu'],
                'suggested_price' => 7000,
                'popularity_score' => 79,
            ],
            [
                'name' => 'Sữa yến mạch',
                'category_tags' => ['Cà phê', 'Trà sữa'],
                'dish_keywords' => ['latte', 'ca phe', 'matcha', 'espresso'],
                'suggested_price' => 10000,
                'popularity_score' => 77,
            ],
            [
                'name' => 'Đào miếng',
                'category_tags' => ['Trà trái cây', 'Cà phê'],
                'dish_keywords' => ['tra dao', 'cam sa', 'americano', 'tra trai cay'],
                'suggested_price' => 8000,
                'popularity_score' => 86,
            ],
            [
                'name' => 'Vải ngâm',
                'category_tags' => ['Trà trái cây'],
                'dish_keywords' => ['tra vai', 'hoa hong', 'tra trai cay'],
                'suggested_price' => 8000,
                'popularity_score' => 82,
            ],
            [
                'name' => 'Nha đam',
                'category_tags' => ['Trà trái cây', 'Sinh tố'],
                'dish_keywords' => ['tra chanh', 'mang cau', 'tra trai cay', 'oi hong', 'sinh to'],
                'suggested_price' => 6000,
                'popularity_score' => 83,
            ],
            [
                'name' => 'Hạt sen',
                'category_tags' => ['Trà trái cây', 'Trà sữa'],
                'dish_keywords' => ['tra sen', 'o long', 'macchiato'],
                'suggested_price' => 8000,
                'popularity_score' => 80,
            ],
            [
                'name' => 'Kem tươi whipping',
                'category_tags' => ['Sinh tố', 'Cà phê', 'Bánh ngọt'],
                'dish_keywords' => ['sinh to', 'bo', 'dau tay', 'dua', 'banh', 'su kem', 'mousse', 'chocolate'],
                'suggested_price' => 7000,
                'popularity_score' => 76,
            ],
            [
                'name' => 'Sốt socola',
                'category_tags' => ['Bánh ngọt', 'Cà phê', 'Sinh tố'],
                'dish_keywords' => ['banh', 'su kem', 'croissant', 'tiramisu', 'mousse', 'ca phe trung'],
                'suggested_price' => 5000,
                'popularity_score' => 75,
            ],
            [
                'name' => 'Sốt phô mai thêm',
                'category_tags' => ['Bánh ngọt'],
                'dish_keywords' => ['banh', 'bong lan', 'pho mai', 'croissant'],
                'suggested_price' => 8000,
                'popularity_score' => 74,
            ],
        ];

        foreach ($toppings as $topping) {
            SuggestionTopping::updateOrCreate(
                ['name' => $topping['name']],
                array_merge($topping, [
                    'normalized_name' => MenuSuggestionService::normalizeText($topping['name']),
                    'source' => 'template',
                ])
            );
        }

        // Gợi ý Size mặc định theo từng nhóm danh mục (drink / bakery / food)
        $sizes = [
            // Đồ uống
            ['category_group' => 'drink', 'category_tags' => ['Cà phê', 'Trà sữa', 'Trà trái cây', 'Sinh tố'], 'name' => 'Size S', 'default_extra_price' => 0, 'size_rank' => 1, 'reason' => 'Phổ biến với Đồ uống', 'popularity' => 82],
            ['category_group' => 'drink', 'category_tags' => ['Cà phê', 'Trà sữa', 'Trà trái cây', 'Sinh tố'], 'name' => 'Size M', 'default_extra_price' => 5000, 'size_rank' => 2, 'reason' => 'Phổ biến với Đồ uống', 'popularity' => 98],
            ['category_group' => 'drink', 'category_tags' => ['Cà phê', 'Trà sữa', 'Trà trái cây', 'Sinh tố'], 'name' => 'Size L', 'default_extra_price' => 10000, 'size_rank' => 3, 'reason' => 'Phổ biến với Đồ uống', 'popularity' => 95],
            ['category_group' => 'drink', 'category_tags' => ['Cà phê', 'Trà sữa', 'Trà trái cây', 'Sinh tố'], 'name' => 'Size XL', 'default_extra_price' => 15000, 'size_rank' => 4, 'reason' => 'Phổ biến với Đồ uống', 'popularity' => 70],

            // Bánh ngọt
            ['category_group' => 'bakery', 'category_tags' => ['Bánh ngọt'], 'name' => 'Miếng', 'default_extra_price' => 0, 'size_rank' => 1, 'reason' => 'Phổ biến với Bánh ngọt', 'popularity' => 96],
            ['category_group' => 'bakery', 'category_tags' => ['Bánh ngọt'], 'name' => 'Hộp 4 miếng', 'default_extra_price' => 90000, 'size_rank' => 2, 'reason' => 'Phổ biến với Bánh ngọt', 'popularity' => 85],
            ['category_group' => 'bakery', 'category_tags' => ['Bánh ngọt'], 'name' => 'Nguyên cái', 'default_extra_price' => 180000, 'size_rank' => 3, 'reason' => 'Phổ biến với Bánh ngọt', 'popularity' => 90],

            // Món ăn
            ['category_group' => 'food', 'category_tags' => ['Món ăn', 'Đồ ăn'], 'name' => 'Phần thường', 'default_extra_price' => 0, 'size_rank' => 1, 'reason' => 'Phổ biến với Món ăn', 'popularity' => 95],
            ['category_group' => 'food', 'category_tags' => ['Món ăn', 'Đồ ăn'], 'name' => 'Phần lớn', 'default_extra_price' => 15000, 'size_rank' => 2, 'reason' => 'Phổ biến với Món ăn', 'popularity' => 90],
            ['category_group' => 'food', 'category_tags' => ['Món ăn', 'Đồ ăn'], 'name' => 'Thêm trứng', 'default_extra_price' => 8000, 'size_rank' => 3, 'reason' => 'Phổ biến với Món ăn', 'popularity' => 86],
            ['category_group' => 'food', 'category_tags' => ['Món ăn', 'Đồ ăn'], 'name' => 'Thêm thịt', 'default_extra_price' => 18000, 'size_rank' => 4, 'reason' => 'Phổ biến với Món ăn', 'popularity' => 88],
        ];

        foreach ($sizes as $size) {
            $norm = MenuSuggestionService::normalizeText($size['name']);
            SuggestionSize::updateOrCreate(
                [
                    'category_group' => $size['category_group'],
                    'normalized_name' => $norm,
                ],
                array_merge($size, ['normalized_name' => $norm])
            );
        }
    }
}
