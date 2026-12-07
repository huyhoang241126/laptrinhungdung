<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreOptionGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:single,multiple'],
            'is_required' => ['nullable', 'boolean'],
            'min_select' => ['required', 'integer', 'min:0', 'max:20'],
            'max_select' => ['required', 'integer', 'min:1', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên nhóm tùy chọn.',
            'type.in' => 'Loại chọn phải là Chọn 1 (single) hoặc Chọn nhiều (multiple).',
            'min_select.min' => 'Số lượng chọn tối thiểu không hợp lệ.',
            'max_select.min' => 'Số lượng chọn tối đa phải lớn hơn hoặc bằng 1.',
        ];
    }
}

