<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->returned_at ? 'dikembalikan' : 'dipinjam',
            'borrowed_at' => $this->borrowed_at,
            'returned_at' => $this->returned_at,
            'pengguna' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'nama' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'media' => $this->whenLoaded('media', fn () => [
                'id' => $this->media->id,
                'title' => $this->media->title,
                'jenis' => $this->media->jenis,
                'is_available' => $this->media->is_available,
            ]),
        ];
    }
}
