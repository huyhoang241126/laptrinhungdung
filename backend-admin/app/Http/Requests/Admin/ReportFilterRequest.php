<?php

namespace App\Http\Requests\Admin;

use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'payment_method' => ['nullable', 'in:all,vietqr,cash,voucher,card'],
            'order_type' => ['nullable', 'in:all,dine_in,takeaway'],
        ];
    }

    public function messages(): array
    {
        return [
            'from.date_format' => 'Ngày bắt đầu phải đúng định dạng YYYY-MM-DD.',
            'to.date_format' => 'Ngày kết thúc phải đúng định dạng YYYY-MM-DD.',
            'to.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
            'payment_method.in' => 'Phương thức thanh toán lọc không hợp lệ.',
            'order_type.in' => 'Loại đơn lọc không hợp lệ.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $defaults = ReportService::defaultDateRange();
            $from = $this->input('from') ?: $defaults['from'];
            $to = $this->input('to') ?: $defaults['to'];

            $fromDate = CarbonImmutable::createFromFormat('Y-m-d', $from, ReportService::REPORT_TIMEZONE)->startOfDay();
            $toDate = CarbonImmutable::createFromFormat('Y-m-d', $to, ReportService::REPORT_TIMEZONE)->startOfDay();

            if ($toDate->lt($fromDate)) {
                $validator->errors()->add('to', 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.');

                return;
            }

            $days = $fromDate->diffInDays($toDate) + 1;
            if ($days > ReportService::MAX_RANGE_DAYS) {
                $validator->errors()->add(
                    'to',
                    'Khoảng thời gian báo cáo tối đa là '.ReportService::MAX_RANGE_DAYS." ngày (bạn đang chọn {$days} ngày)."
                );
            }
        });
    }

    /**
     * @return array{from: string, to: string, payment_method: string, order_type: string}
     */
    public function resolvedFilters(): array
    {
        $defaults = ReportService::defaultDateRange();

        return [
            'from' => (string) ($this->validated('from') ?: $defaults['from']),
            'to' => (string) ($this->validated('to') ?: $defaults['to']),
            'payment_method' => (string) ($this->validated('payment_method') ?: 'all'),
            'order_type' => (string) ($this->validated('order_type') ?: 'all'),
        ];
    }
}
