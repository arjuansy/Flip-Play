<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaRating extends Model
{
    public const SCORE_LABELS = [
        1 => 'Sangat Buruk',
        2 => 'Buruk',
        3 => 'Cukup',
        4 => 'Baik',
        5 => 'Sangat Baik',
    ];

    protected $fillable = [
        'user_id',
        'media_id',
        'score',
        'review',
    ];

    protected $casts = [
        'score' => 'integer',
    ];

    public function getScoreLabelAttribute(): string
    {
        return self::SCORE_LABELS[(int) $this->score] ?? '';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
