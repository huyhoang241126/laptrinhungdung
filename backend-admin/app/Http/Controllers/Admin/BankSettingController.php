<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankSetting;
use App\Services\AuditLogService;
use App\Services\VietQrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BankSettingController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService,
    ) {}
    public const SUPPORTED_BANKS = [
        'MB' => 'Ngân hàng TMCP Quân Đội (MB Bank)',
        'VCB' => 'Ngân hàng TMCP Ngoại Thương Việt Nam (Vietcombank)',
        'TCB' => 'Ngân hàng TMCP Kỹ Thương Việt Nam (Techcombank)',
        'BIDV' => 'Ngân hàng TMCP Đầu Tư và Phát Triển Việt Nam (BIDV)',
        'ACB' => 'Ngân hàng TMCP Á Châu (ACB)',
        'VPB' => 'Ngân hàng TMCP Việt Nam Thịnh Vượng (VPBank)',
        'TPB' => 'Ngân hàng TMCP Tiên Phong (TPBank)',
        'VIB' => 'Ngân hàng TMCP Quốc Tế Việt Nam (VIB)',
        'MSB' => 'Ngân hàng TMCP Hàng Hải Việt Nam (MSB)',
        'OCB' => 'Ngân hàng TMCP Phương Đông (OCB)',
        'CTG' => 'Ngân hàng TMCP Công Thương Việt Nam (VietinBank)',
        'SHB' => 'Ngân hàng TMCP Sài Gòn - Hà Nội (SHB)',
        'HDB' => 'Ngân hàng TMCP Phát Triển TP.HCM (HDBank)',
    ];

    public function edit(VietQrService $vietQrService): View
    {
        $bankSetting = BankSetting::current();
        $banks = self::SUPPORTED_BANKS;
        $previewQr = $vietQrService->generatePreviewQr($bankSetting, 50000);

        return view('admin.bank_settings.edit', compact('bankSetting', 'banks', 'previewQr'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bank_id' => ['required', 'string', 'max:20'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'account_no' => ['required', 'string', 'max:50'],
            'account_name' => ['required', 'string', 'max:100'],
            'qr_template' => ['required', 'in:compact2,compact,qr_only,print'],
            'auto_approve_demo' => ['nullable', 'boolean'],
        ], [
            'bank_id.required' => 'Vui lòng chọn ngân hàng thụ hưởng.',
            'account_no.required' => 'Vui lòng nhập số tài khoản ngân hàng.',
            'account_name.required' => 'Vui lòng nhập tên chủ tài khoản.',
            'qr_template.in' => 'Mẫu hiển thị mã VietQR không hợp lệ.',
        ]);

        $bankId = strtoupper(trim($validated['bank_id']));
        $bankName = ! empty($validated['bank_name'])
            ? trim($validated['bank_name'])
            : (self::SUPPORTED_BANKS[$bankId] ?? $bankId);

        $setting = BankSetting::current();
        $oldSnapshot = [
            'bank_id' => $setting->bank_id,
            'bank_name' => $setting->bank_name,
            'account_no_masked' => AuditLogService::maskAccountNumber($setting->account_no),
            'account_name' => $setting->account_name,
            'qr_template' => $setting->qr_template,
            'auto_approve_demo' => (bool) $setting->auto_approve_demo,
        ];

        $newAccountNo = (string) preg_replace('/\s+/', '', $validated['account_no']);
        $newAccountName = strtoupper(trim($validated['account_name']));
        $newAutoApprove = $request->boolean('auto_approve_demo');

        DB::transaction(function () use ($request, $setting, $bankId, $bankName, $newAccountNo, $newAccountName, $validated, $newAutoApprove, $oldSnapshot) {
            $setting->update([
                'bank_id' => $bankId,
                'bank_name' => $bankName,
                'account_no' => $newAccountNo,
                'account_name' => $newAccountName,
                'qr_template' => $validated['qr_template'],
                'auto_approve_demo' => $newAutoApprove,
            ]);

            $newSnapshot = [
                'bank_id' => $setting->bank_id,
                'bank_name' => $setting->bank_name,
                'account_no_masked' => AuditLogService::maskAccountNumber($setting->account_no),
                'account_name' => $setting->account_name,
                'qr_template' => $setting->qr_template,
                'auto_approve_demo' => (bool) $setting->auto_approve_demo,
            ];

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'bank_setting.updated',
                targetType: 'bank_setting',
                targetId: (int) $setting->id,
                oldValues: $oldSnapshot,
                newValues: $newSnapshot,
                note: 'Cập nhật cấu hình VietQR'.($oldSnapshot['auto_approve_demo'] !== $newSnapshot['auto_approve_demo']
                    ? ($newSnapshot['auto_approve_demo'] ? ' (Bật Demo tự duyệt)' : ' (Tắt Demo tự duyệt)')
                    : ''),
                ipAddress: $request->ip(),
            );
        });

        return redirect()->route('admin.bank-settings.edit')
            ->with('success', 'Đã lưu cấu hình tài khoản ngân hàng VietQR thành công.');
    }
}

