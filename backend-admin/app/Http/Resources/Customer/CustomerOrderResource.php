<?php

namespace App\Http\Resources\Customer;

use App\Services\VietQrService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tableData = null;
        if ($this->relationLoaded('table') && $this->table) {
            $tableData = [
                'id' => $this->table->id,
                'table_number' => (int) $this->table->table_number,
                'capacity' => (int) $this->table->capacity,
            ];
        }

        $itemsData = [];
        if ($this->relationLoaded('items')) {
            foreach ($this->items as $item) {
                $cleanPath = ($item->relationLoaded('product') && $item->product?->image_path)
                    ? ltrim((string) $item->product->image_path, '/')
                    : null;

                $optionsData = [];
                if ($item->relationLoaded('options')) {
                    foreach ($item->options as $opt) {
                        $optionsData[] = [
                            'id' => (int) $opt->id,
                            'option_id' => $opt->option_id !== null ? (int) $opt->option_id : null,
                            'group_name' => $opt->group_name,
                            'option_name' => $opt->option_name,
                            'extra_price' => (int) $opt->extra_price,
                        ];
                    }
                }

                $itemsData[] = [
                    'id' => $item->id,
                    'product_id' => (int) $item->product_id,
                    'product_name' => $item->product?->name,
                    'quantity' => (int) $item->quantity,
                    'price' => (int) $item->price,
                    'amount' => (int) $item->amount,
                    'note' => $item->note,
                    'options' => $optionsData,
                    'image_path' => $cleanPath,
                    'has_image' => ! empty($cleanPath),
                ];
            }
        }

        $paymentData = null;
        if ($this->relationLoaded('payment') && $this->payment) {
            $paymentData = [
                'payment_method' => $this->payment->payment_method,
                'amount' => (int) $this->payment->amount,
                'amount_received' => (int) $this->payment->amount_received,
                'change_amount' => (int) $this->payment->change_amount,
                'payment_time' => $this->payment->payment_time?->toIso8601String(),
            ];
        }

        $refundData = null;
        if ($this->relationLoaded('refund') && $this->refund) {
            $refundData = [
                'id' => (int) $this->refund->id,
                'amount' => (int) $this->refund->amount,
                'points_clawed_back' => (int) $this->refund->points_clawed_back,
                'points_shortfall' => (int) $this->refund->points_shortfall,
                'reason' => $this->refund->reason,
                'refunded_by_name' => $this->refund->relationLoaded('staff') ? $this->refund->staff?->name : null,
                'created_at' => $this->refund->created_at?->toIso8601String(),
            ];
        }

        $customerVoucherData = null;
        if ($this->relationLoaded('customerVoucher') && $this->customerVoucher) {
            $customerVoucherData = (new CustomerVoucherResource($this->customerVoucher))->resolve($request);
        }

        $orderPaymentMethod = $this->payment_method ?? ($this->payment?->payment_method ?? 'vietqr');

        $shouldIncludeVietQr = $this->payment_status !== 'paid'
            && $this->payment_status !== 'refunded'
            && $this->status !== 'cancelled'
            && (int) $this->final_amount > 0
            && $orderPaymentMethod === 'vietqr';

        $vietQrData = $shouldIncludeVietQr
            ? app(VietQrService::class)->generateQrData($this->resource)
            : null;

        $now = now();
        $estimatedWaitMinutes = null;
        if (
            $this->estimated_ready_at !== null
            && $this->status !== 'cancelled'
            && $this->preparation_status !== 'served'
        ) {
            $secondsDiff = $now->diffInSeconds($this->estimated_ready_at, false);
            $estimatedWaitMinutes = max(0, (int) ceil($secondsDiff / 60));
        }

        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'order_type' => $this->order_type ?? 'dine_in',
            'queue_number' => $this->queue_number !== null ? (int) $this->queue_number : null,
            'order_date' => $this->order_date?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'server_time' => $now->toIso8601String(),
            'estimated_ready_at' => $this->estimated_ready_at?->toIso8601String(),
            'estimated_wait_minutes' => $estimatedWaitMinutes,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'payment_method' => $orderPaymentMethod,
            'preparation_status' => $this->preparation_status,
            'total_amount' => (int) $this->total_amount,
            'discount_amount' => (int) $this->discount_amount,
            'final_amount' => (int) $this->final_amount,
            'points_earned' => (int) $this->points_earned,
            'transfer_content' => $this->transfer_content,
            'cancel_reason' => $this->cancel_reason,
            'table' => $tableData,
            'items' => $itemsData,
            'payment' => $paymentData,
            'refund' => $refundData,
            'customer_voucher' => $customerVoucherData,
            'vietqr' => $vietQrData,
        ];
    }
}
