<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePosOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_type' => ['required', 'in:dine_in,takeaway'],
            'table_id' => [
                'required_if:order_type,dine_in',
                'nullable',
                'integer',
                Rule::exists('dining_tables', 'id'),
            ],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->whereNull('deleted_at'),
            ],
            'payment_method' => ['required', 'in:cash,vietqr'],
            'amount_received' => ['nullable', 'integer', 'min:0'],
            'client_request_id' => ['nullable', 'string', 'max:64'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
            'items.*.option_ids' => ['nullable', 'array'],
            'items.*.option_ids.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_type.required' => 'Vui lòng chọn hình thức phục vụ.',
            'order_type.in' => 'Hình thức phục vụ không hợp lệ.',
            'table_id.required_if' => 'Vui lòng chọn bàn phục vụ khi khách dùng tại quán.',
            'table_id.exists' => 'Bàn được chọn không tồn tại.',
            'customer_id.exists' => 'Khách hàng thành viên không tồn tại.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán tại quầy chỉ hỗ trợ Tiền mặt hoặc VietQR.',
            'amount_received.integer' => 'Số tiền khách đưa phải là số nguyên hợp lệ.',
            'amount_received.min' => 'Số tiền khách đưa không được âm.',
            'items.required' => 'Giỏ hàng tại quầy đang trống.',
            'items.min' => 'Vui lòng chọn ít nhất một món đồ uống.',
            'items.*.product_id.required' => 'Thiếu thông tin sản phẩm.',
            'items.*.quantity.required' => 'Vui lòng nhập số lượng món.',
            'items.*.quantity.min' => 'Số lượng mỗi món phải từ 1 trở lên.',
            'items.*.quantity.max' => 'Số lượng mỗi dòng tối đa 50.',
            'items.*.note.max' => 'Ghi chú món tối đa 255 ký tự.',
        ];
    }
}

