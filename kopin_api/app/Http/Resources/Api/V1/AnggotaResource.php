<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnggotaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'nomor_anggota' => $this->nomor_anggota,
            'nik' => $this->nik,
            'tempat_lahir' => $this->tempat_lahir,
            'tanggal_lahir' => $this->tanggal_lahir?->toDateString(),
            'jenis_kelamin' => $this->jenis_kelamin,
            'alamat' => $this->alamat,
            'pekerjaan' => $this->pekerjaan,
            'tanggal_gabung' => $this->tanggal_gabung?->toDateString(),
            'status_keanggotaan' => $this->status_keanggotaan?->value ?? $this->status_keanggotaan,
            'diverifikasi_oleh' => $this->diverifikasi_oleh,
            'diverifikasi_pada' => $this->diverifikasi_pada?->toIso8601String(),
            'alasan_penolakan' => $this->alasan_penolakan,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'nama' => $this->user->nama,
                'email' => $this->user->email,
                'no_telepon' => $this->user->no_telepon,
                'status' => $this->user->status?->value ?? $this->user->status,
            ]),
            'verifikator' => $this->whenLoaded('verifikator', fn () => $this->verifikator ? [
                'id' => $this->verifikator->id,
                'nama' => $this->verifikator->nama,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
