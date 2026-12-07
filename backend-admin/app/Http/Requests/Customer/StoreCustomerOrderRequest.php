<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_type' => ['nullable', 'in:dine_in,takeaway'],
            'qr_token' => ['required_unless:order_type,takeaway', 'nullable', 'string', 'max:100'],
            'payment_method' => ['nullable', 'in:vietqr,cash,pending_cash'],
            'customer_voucher_id' => ['nullable', 'integer'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
            'items.*.option_ids' => ['sometimes', 'array'],
            'items.*.option_ids.*' => ['integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_type.in' => 'Hình thức đặt món không hợp lệ (chỉ nhận tại bàn hoặc mang đi).',
            'qr_token.required_unless' => 'Vui lòng quét mã QR tại bàn trước khi đặt món.',
            'payment_method.in' => 'Phương thức thanh toán không hợp lệ (VietQR hoặc Tiền mặt tại quầy).',
            'items.*.product_id.required' => 'Thiếu mã đồ uống trong giỏ hàng.',
            'items.*.quantity.min' => 'Số lượng mỗi món tối thiểu là 1.',
            'items.*.quantity.max' => 'Số lượng mỗi món tối đa là 50.',
            'items.*.option_ids.array' => 'Danh sách tùy chọn món không đúng định dạng mảng.',
            'items.*.option_ids.*.integer' => 'Mã tùy chọn món phải là số nguyên hợp lệ.',
        ];
    }
}
