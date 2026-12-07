<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'extra_price' => ['required', 'integer', 'min:0', 'max:500000'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên tùy chọn.',
            'extra_price.required' => 'Vui lòng nhập giá cộng thêm (0 nếu miễn phí).',
            'extra_price.min' => 'Giá cộng thêm không được nhỏ hơn 0đ.',
        ];
    }
}

