<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogService
{
    /**
     * Ghi nhật ký thao tác quản trị (không bao giờ lưu mật khẩu hoặc secret thô).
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
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'note' => $note,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
