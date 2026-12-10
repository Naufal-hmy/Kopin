<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class VerifySimpananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:POSTED,REJECTED'],
            'catatan' => ['required_if:status,REJECTED', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status verifikasi wajib diisi.',
            'status.in' => 'Status verifikasi harus POSTED atau REJECTED.',
            'catatan.required_if' => 'Alasan penolakan wajib diisi jika setoran ditolak.',
        ];
    }
}
