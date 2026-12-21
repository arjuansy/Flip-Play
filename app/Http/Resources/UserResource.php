<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'media' => $this->whenLoaded('media', fn () => $this->media->map(fn ($media) => [
                'id' => $media->id,
                'title' => $media->title,
                'jenis' => $media->jenis,
                'genre' => $media->genre,
                'tahun' => $media->tahun,
                'is_available' => $media->is_available,
            ])),
            'peminjaman' => LoanResource::collection($this->whenLoaded('loans')),
        ];
    }
}
