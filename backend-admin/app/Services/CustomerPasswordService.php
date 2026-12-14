<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class CustomerPasswordService
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}

    /**
     * Đổi mật khẩu khách hàng và thu hồi toàn bộ Sanctum token ở các thiết bị khác.
     *
     * @throws ValidationException
     */
    public function changePassword(
        Customer $customer,
        string $currentPassword,
        string $newPassword,
        ?PersonalAccessToken $currentToken = null,
    ): Customer {
        if (! Hash::check($currentPassword, $customer->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Mật khẩu hiện tại không chính xác.'],
            ]);
        }

        return DB::transaction(function () use ($customer, $newPassword, $currentToken) {
            /** @var Customer $locked */
            $locked = Customer::query()
                ->whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->forceFill([
                'password' => $newPassword,
                'must_change_password' => false,
            ])->save();

            // Giữ lại token hiện tại đang thực hiện thao tác đổi mật khẩu; xóa mọi token khác.
            if ($currentToken && $currentToken->id) {
                $locked->tokens()
                    ->where('id', '!=', $currentToken->id)
                    ->delete();
            }

            return $locked->fresh();
        });
    }

    /**
     * Sinh mật khẩu tạm ngẫu nhiên an toàn bằng random_int(), tránh ký tự dễ nhầm lẫn (0/O, 1/I/l).
     */
    public function generateTemporaryPassword(int $length = 10): string
    {
        $length = max(8, $length);
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghjkmnpqrstuvwxyz';
        $digits = '23456789';
        $all = $upper.$lower.$digits;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
        ];

        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        // Fisher-Yates shuffle bằng nguồn ngẫu nhiên mật mã.
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    /**
     * Admin cấp mật khẩu tạm cho khách hàng:
     * - Đặt must_change_password = true qua forceFill()
     * - Thu hồi toàn bộ Sanctum token hiện có
     * - Ghi AuditLog (không ghi mật khẩu tạm vào log hay DB)
     * - Trả về chuỗi mật khẩu tạm một lần duy nhất cho controller.
     */
    public function issueTemporaryPassword(
        Customer $customer,
        User $admin,
        ?string $ipAddress = null,
    ): string {
        $temporaryPassword = $this->generateTemporaryPassword(10);

        DB::transaction(function () use ($customer, $admin, $temporaryPassword, $ipAddress) {
            /** @var Customer $locked */
            $locked = Customer::query()
                ->whereKey($customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldMustChange = (bool) $locked->must_change_password;

            $locked->forceFill([
                'password' => $temporaryPassword,
                'must_change_password' => true,
            ])->save();

            $revokedCount = $locked->tokens()->delete();

            $this->auditLogService->record(
                actor: $admin,
                action: 'customer.temporary_password_issued',
                targetType: 'customer',
                targetId: (int) $locked->id,
                oldValues: ['must_change_password' => $oldMustChange],
                newValues: [
                    'must_change_password' => true,
                    'tokens_revoked' => (int) $revokedCount,
                ],
                note: "Cấp mật khẩu tạm cho khách hàng {$locked->name} ({$locked->phone})",
                ipAddress: $ipAddress,
            );
        });

        return $temporaryPassword;
    }
}

