<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreSimpananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'anggota_id' => ['nullable', 'integer', 'exists:anggota,id'],
            'jenis_simpanan_id' => ['required', 'integer', 'exists:jenis_simpanan,id'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'periode' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'metode_bayar' => ['required', 'in:CASH,TRANSFER'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_simpanan_id.required' => 'Jenis simpanan wajib dipilih.',
            'nominal.required' => 'Nominal setoran wajib diisi.',
            'nominal.gt' => 'Nominal setoran harus lebih besar dari 0.',
            'periode.regex' => 'Format periode harus YYYY-MM.',
            'metode_bayar.required' => 'Metode bayar wajib dipilih.',
            'metode_bayar.in' => 'Metode bayar harus CASH atau TRANSFER.',
        ];
    }
}
