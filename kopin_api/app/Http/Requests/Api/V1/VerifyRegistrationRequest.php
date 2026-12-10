<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class VerifyRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:ACTIVE,REJECTED'],
            'alasan' => ['required_if:status,REJECTED', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status keputusan wajib diisi.',
            'status.in' => 'Status keputusan harus ACTIVE atau REJECTED.',
            'alasan.required_if' => 'Alasan penolakan wajib diisi jika pendaftaran ditolak.',
        ];
    }
}
