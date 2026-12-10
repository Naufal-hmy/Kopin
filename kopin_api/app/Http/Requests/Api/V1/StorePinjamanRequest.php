<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StorePinjamanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pengaturan_pinjaman_id' => ['nullable', 'integer', 'exists:pengaturan_pinjaman,id'],
            'nominal_pokok' => ['required', 'integer', 'min:1'],
            'tenor_bulan' => ['required', 'integer', 'min:1'],
            'tujuan' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'nominal_pokok.required' => 'Nominal pokok pinjaman wajib diisi.',
            'tenor_bulan.required' => 'Tenor pinjaman wajib diisi.',
            'tujuan.required' => 'Tujuan pinjaman wajib diisi.',
        ];
    }
}
