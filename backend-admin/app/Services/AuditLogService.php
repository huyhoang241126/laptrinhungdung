<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogService
{
    /**
     * Danh sách khóa nhạy cảm không bao giờ được phép lưu vào audit_logs.
     */
    public const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'temporary_password',
        'token',
        'plain_text_token',
        'access_token',
        'remember_token',
        'secret',
        'hash',
        'api_key',
        'account_no',
    ];

    /**
     * Che bớt số tài khoản ngân hàng, chỉ giữ tối đa 4 chữ số cuối.
     */
    public static function maskAccountNumber(?string $accountNo): ?string
    {
        if ($accountNo === null) {
            return null;
        }

        $clean = preg_replace('/\s+/', '', trim($accountNo));
        if ($clean === null || $clean === '') {
            return null;
        }

        $len = strlen($clean);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return str_repeat('*', $len - 4).substr($clean, -4);
    }

    /**
     * Đệ quy loại bỏ toàn bộ trường nhạy cảm (password, token, hash, account_no thô) khỏi payload log.
     */
    public function sanitizePayload(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $sanitized = [];
        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            if (in_array($normalizedKey, self::SENSITIVE_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizePayload($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * Ghi nhật ký thao tác quản trị (tự động loại bỏ trường nhạy cảm).
     */
    public function record(
        ?User $actor,
        string $action,
        string $targetType,
        ?int $targetId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $note = null,
        ?string $ipAddress = null,
    ): AuditLog {
        return AuditLog::create([
            'actor_user_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'old_values' => $this->sanitizePayload($oldValues),
            'new_values' => $this->sanitizePayload($newValues),
            'note' => $note !== null ? mb_substr($note, 0, 255, 'UTF-8') : null,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
