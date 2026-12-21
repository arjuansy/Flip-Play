<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $coverUrl = null;
        if ($this->cover_path) {
            $coverUrl = str_starts_with($this->cover_path, 'http://') || str_starts_with($this->cover_path, 'https://')
                ? $this->cover_path
                : asset('storage/'.$this->cover_path);
        }

        return [
            'id' => $this->id,
            'judul' => $this->judul,
            'jenis' => $this->jenis,
            'genre' => $this->genre,
            'tahun' => $this->tahun,
            'rating' => $this->rating !== null ? (float) $this->rating : null,
            'status_rilis' => $this->status_rilis,
            'studio_author' => $this->studio_author,
            'format_info' => $this->format_info,
            'deskripsi' => $this->deskripsi,
            'is_available' => (bool) $this->is_available,
            'cover_path' => $this->cover_path,
            'cover_url' => $coverUrl,
            'file_url' => $coverUrl,
            'creator_id' => $this->creator_id,
            'creator' => $this->whenLoaded('creator', fn () => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'email' => $this->creator->email,
                'role' => $this->creator->role,
            ] : null),
            'pengguna' => $this->whenLoaded('penggunas', fn () => $this->penggunas->map(fn ($pengguna) => [
                'id' => $pengguna->id,
                'nama' => $pengguna->nama,
                'email' => $pengguna->email,
            ])),
            'users' => $this->whenLoaded('users', fn () => $this->users->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'saved_at' => $user->pivot?->created_at?->toISOString(),
            ])),
            'collection_count' => $this->whenLoaded('users', fn () => $this->users->count()),
            'saved_at' => $this->whenPivotLoaded('media_user', fn () => $this->pivot->created_at?->toISOString()),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
