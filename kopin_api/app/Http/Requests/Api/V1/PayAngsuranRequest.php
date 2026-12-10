<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class PayAngsuranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nominal' => ['required', 'numeric', 'gt:0'],
            'metode' => ['required', 'in:CASH,TRANSFER'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'nominal.required' => 'Nominal pembayaran wajib diisi.',
            'nominal.gt' => 'Nominal pembayaran harus lebih besar dari 0.',
            'metode.required' => 'Metode pembayaran wajib dipilih.',
            'metode.in' => 'Metode pembayaran harus CASH atau TRANSFER.',
        ];
    }
}
