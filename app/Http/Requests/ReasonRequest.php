<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Alasan wajib saat menolak restoran (FR-36) atau pesanan (FR-20). */
class ReasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:5', 'max:255']];
    }

    public function messages(): array
    {
        return ['reason.required' => 'Alasan wajib diisi.'];
    }
}
