<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class DecidePinjamanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status_pengajuan' => ['required', 'in:APPROVED,REJECTED'],
            'alasan_keputusan' => ['required_if:status_pengajuan,REJECTED', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status_pengajuan.required' => 'Keputusan pengajuan wajib diisi.',
            'status_pengajuan.in' => 'Keputusan pengajuan harus APPROVED atau REJECTED.',
            'alasan_keputusan.required_if' => 'Alasan penolakan wajib diisi.',
        ];
    }
}
