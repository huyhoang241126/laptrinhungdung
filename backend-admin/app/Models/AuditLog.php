<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    public const ACTION_LABELS = [
        'product.price_updated' => ['label' => 'Đổi giá món', 'badge' => 'bg-primary-subtle text-primary border border-primary-subtle'],
        'option.price_updated' => ['label' => 'Đổi phụ phí tùy chọn', 'badge' => 'bg-primary-subtle text-primary border border-primary-subtle'],
        'voucher.updated' => ['label' => 'Cập nhật Voucher', 'badge' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
        'voucher.deleted' => ['label' => 'Xóa Voucher', 'badge' => 'bg-danger-subtle text-danger border border-danger-subtle'],
        'customer.points_adjusted' => ['label' => 'Chỉnh điểm thủ công', 'badge' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
        'order.refunded' => ['label' => 'Hoàn tiền đơn hàng', 'badge' => 'bg-danger text-white'],
        'customer.lock_toggled' => ['label' => 'Khóa / Mở khóa khách', 'badge' => 'bg-secondary-subtle text-secondary-emphasis border'],
        'user.lock_toggled' => ['label' => 'Khóa / Mở khóa nhân viên', 'badge' => 'bg-dark text-white'],
        'customer.temporary_password_issued' => ['label' => 'Cấp mật khẩu tạm', 'badge' => 'bg-warning text-dark'],
        'bank_setting.updated' => ['label' => 'Cấu hình VietQR / Demo', 'badge' => 'bg-success-subtle text-success border border-success-subtle'],
        'report.exported' => ['label' => 'Xuất báo cáo CSV', 'badge' => 'bg-light text-dark border'],
    ];

    public const FIELD_LABELS = [
        'name' => 'Tên',
        'price' => 'Giá bán',
        'product' => 'Món',
        'group' => 'Nhóm tùy chọn',
        'extra_price' => 'Phụ phí',
        'code' => 'Mã',
        'type' => 'Loại',
        'discount_value' => 'Giá trị giảm',
        'max_discount' => 'Giảm tối đa',
        'free_product_id' => 'ID món tặng',
        'points_required' => 'Điểm đổi',
        'min_order_amount' => 'Đơn tối thiểu',
        'is_active' => 'Trạng thái kích hoạt',
        'deleted' => 'Đã xóa',
        'permanent' => 'Xóa vĩnh viễn',
        'points' => 'Số dư điểm',
        'delta' => 'Chênh lệch điểm',
        'order_code' => 'Mã đơn',
        'status' => 'Trạng thái đơn/TK',
        'payment_status' => 'Trạng thái TT',
        'refund_amount' => 'Số tiền hoàn',
        'points_clawed_back' => 'Điểm thu hồi',
        'points_shortfall' => 'Điểm thiếu',
        'phone' => 'SĐT',
        'email' => 'Email',
        'tokens_revoked' => 'Token thu hồi',
        'must_change_password' => 'Bắt buộc đổi MK',
        'bank_id' => 'Mã ngân hàng',
        'bank_name' => 'Ngân hàng',
        'account_no_masked' => 'Số TK (đã che)',
        'account_name' => 'Chủ tài khoản',
        'qr_template' => 'Mẫu QR',
        'auto_approve_demo' => 'Demo tự động duyệt',
        'format' => 'Định dạng',
        'from' => 'Từ ngày',
        'to' => 'Đến ngày',
        'payment_method' => 'Phương thức TT',
        'order_type' => 'Loại đơn',
        'orders_count' => 'Số đơn',
        'total_revenue' => 'Doanh thu',
    ];

    protected $fillable = [
        'actor_user_id',
        'actor_name',
        'action',
        'target_type',
        'target_id',
        'old_values',
        'new_values',
        'note',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'actor_user_id' => 'integer',
            'target_id' => 'integer',
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action]['label'] ?? $this->action;
    }

    public function actionBadgeClass(): string
    {
        return self::ACTION_LABELS[$this->action]['badge'] ?? 'bg-secondary text-white';
    }

    public static function fieldLabel(string $key): string
    {
        return self::FIELD_LABELS[$key] ?? $key;
    }

    public static function formatValue(string $key, mixed $value): string
    {
        if ($value === null) {
            return 'Không có';
        }
        if (is_bool($value)) {
            return $value ? 'Bật / Có' : 'Tắt / Không';
        }
        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        $moneyFields = ['price', 'extra_price', 'min_order_amount', 'max_discount', 'refund_amount', 'total_revenue'];
        if (in_array($key, $moneyFields, true) && is_numeric($value)) {
            return number_format((int) $value, 0, ',', '.').' đ';
        }

        if ($key === 'status') {
            return match ($value) {
                'active' => 'Hoạt động',
                'locked' => 'Đã khóa',
                'paid' => 'Đã thanh toán',
                'cancelled' => 'Đã hủy',
                'completed' => 'Hoàn tất',
                default => (string) $value,
            };
        }

        if ($key === 'payment_status') {
            return match ($value) {
                'paid' => 'Đã thanh toán',
                'refunded' => 'Đã hoàn tiền',
                'unpaid' => 'Chưa thanh toán',
                'pending_verification' => 'Chờ duyệt CK',
                default => (string) $value,
            };
        }

        return (string) $value;
    }
}
