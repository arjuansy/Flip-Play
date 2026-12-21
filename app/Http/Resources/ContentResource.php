<?php

namespace App\Http\Resources;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'genre' => $this->genre,
            'jenis' => $this->jenis,
            'tahun' => $this->tahun,
            'image_url' => $this->image_url,
            'creator_id' => $this->creator_id,
            'type' => $this->content_type,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        if ($this->resource instanceof Media) {
            $data += [
                'is_available' => $this->is_available,
                'pengguna' => $this->whenLoaded('penggunas', fn () => $this->penggunas->map(fn ($user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ])),
            ];
        }

        return $data;
    }
}
