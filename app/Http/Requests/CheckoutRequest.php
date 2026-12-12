<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'orders' => ['required', 'array'],
            'orders.*.order_type' => ['required', Rule::in(['dine_in', 'takeaway'])],
            // Nomor meja wajib untuk dine-in (FR-12, TC-07)
            'orders.*.table_number' => ['nullable', 'required_if:orders.*.order_type,dine_in', 'string', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'orders.*.table_number.required_if' => 'Nomor meja wajib diisi.',
            'orders.*.order_type.required' => 'Pilih tipe pesanan.',
        ];
    }
}
