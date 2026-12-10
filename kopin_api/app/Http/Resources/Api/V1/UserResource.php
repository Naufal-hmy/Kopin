<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'email' => $this->email,
            'no_telepon' => $this->no_telepon,
            'status' => $this->status?->value ?? $this->status,
            'role' => $this->whenLoaded('role', fn () => [
                'id' => $this->role->id,
                'nama' => $this->role->nama,
                'deskripsi' => $this->role->deskripsi,
            ]),
            'anggota' => $this->whenLoaded('anggota', fn () => $this->anggota
                ? new AnggotaResource($this->anggota)
                : null
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
