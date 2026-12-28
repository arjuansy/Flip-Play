<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaRatingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'media_id' => $this->media_id,
            'user_id' => $this->user_id,
            'score' => (int) $this->score,
            'score_label' => $this->score_label,
            'review' => $this->review,
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'role' => $this->user->role,
            ] : null),
            'media' => $this->whenLoaded('media', function () {
                if (! $this->media) {
                    return null;
                }

                $coverUrl = null;
                if ($this->media->cover_path) {
                    $coverUrl = str_starts_with($this->media->cover_path, 'http://') || str_starts_with($this->media->cover_path, 'https://')
                        ? $this->media->cover_path
                        : asset('storage/'.$this->media->cover_path);
                }

                return [
                    'id' => $this->media->id,
                    'judul' => $this->media->judul,
                    'jenis' => $this->media->jenis,
                    'genre' => $this->media->genre,
                    'tahun' => $this->media->tahun,
                    'cover_url' => $coverUrl,
                ];
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
