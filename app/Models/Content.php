<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Content extends Model
{
    protected $fillable = [
        'creator_id',
        'title',
        'description',
        'image_url',
        'genre',
        'jenis',
        'tahun',
    ];

    protected $casts = [
        'tahun' => 'integer',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('creator_content', function (Builder $query) {
            $query->where('content_type', 'creator');
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }
}
