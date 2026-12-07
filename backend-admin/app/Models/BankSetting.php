<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'bank_id',
        'bank_name',
        'account_no',
        'account_name',
        'qr_template',
        'auto_approve_demo',
    ];

    protected function casts(): array
    {
        return [
            'auto_approve_demo' => 'boolean',
        ];
    }

    /**
     * Lấy dòng cấu hình ngân hàng VietQR duy nhất của hệ thống (nếu chưa có sẽ tự khởi tạo mặc định).
     */
    public static function current(): self
    {
        return self::first() ?? self::create([
            'bank_id' => 'MB',
            'bank_name' => 'Ngân hàng TMCP Quân Đội (MB Bank)',
            'account_no' => '0123456789',
            'account_name' => 'COFFEE SHOP DEMO',
            'qr_template' => 'compact2',
            'auto_approve_demo' => false,
        ]);
    }
}

