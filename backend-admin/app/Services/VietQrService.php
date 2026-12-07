<?php

namespace App\Services;

use App\Models\BankSetting;
use App\Models\Order;

class VietQrService
{
    /**
     * Tạo nội dung chuyển khoản chuẩn không dấu, bỏ dấu gạch ngang.
     * Ví dụ: HD20261125-0001 -> COFFEE HD202611250001
     */
    public function buildTransferContent(string $orderCode): string
    {
        $cleanCode = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $orderCode));

        return 'COFFEE '.$cleanCode;
    }

    /**
     * Sinh đầy đủ dữ liệu VietQR chuẩn Napas 247 cho đơn hàng trả trước.
     */
    public function generateQrData(Order $order): array
    {
        $setting = BankSetting::current();
        $transferContent = $order->transfer_content ?: $this->buildTransferContent((string) $order->order_code);
        $amount = max(0, (int) $order->final_amount);

        $bankId = trim((string) $setting->bank_id);
        $accountNo = trim((string) $setting->account_no);
        $template = trim((string) ($setting->qr_template ?: 'compact2'));
        $accountName = trim((string) $setting->account_name);

        $qrUrl = sprintf(
            'https://img.vietqr.io/image/%s-%s-%s.png?amount=%d&addInfo=%s&accountName=%s',
            rawurlencode($bankId),
            rawurlencode($accountNo),
            rawurlencode($template),
            $amount,
            urlencode($transferContent),
            urlencode($accountName)
        );

        return [
            'qr_url' => $qrUrl,
            'bank_id' => $bankId,
            'bank_name' => $setting->bank_name,
            'account_no' => $accountNo,
            'account_name' => $accountName,
            'qr_template' => $template,
            'amount' => $amount,
            'transfer_content' => $transferContent,
        ];
    }

    /**
     * Sinh dữ liệu VietQR xem trước (Live Preview) trên trang cấu hình Web Admin.
     */
    public function generatePreviewQr(BankSetting $setting, int $sampleAmount = 50000): array
    {
        $amount = max(1000, $sampleAmount);
        $transferContent = 'COFFEE DEMO'.now()->format('Ymd');

        $bankId = trim((string) $setting->bank_id);
        $accountNo = trim((string) $setting->account_no);
        $template = trim((string) ($setting->qr_template ?: 'compact2'));
        $accountName = trim((string) $setting->account_name);

        $qrUrl = sprintf(
            'https://img.vietqr.io/image/%s-%s-%s.png?amount=%d&addInfo=%s&accountName=%s',
            rawurlencode($bankId),
            rawurlencode($accountNo),
            rawurlencode($template),
            $amount,
            urlencode($transferContent),
            urlencode($accountName)
        );

        return [
            'qr_url' => $qrUrl,
            'bank_id' => $bankId,
            'bank_name' => $setting->bank_name,
            'account_no' => $accountNo,
            'account_name' => $accountName,
            'qr_template' => $template,
            'amount' => $amount,
            'transfer_content' => $transferContent,
        ];
    }
}

