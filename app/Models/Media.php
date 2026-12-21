<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Media extends Model
{
    protected $fillable = [
        'judul',
        'jenis',
        'genre',
        'tahun',
        'rating',
        'status_rilis',
        'studio_author',
        'format_info',
        'deskripsi',
        'cover_path',
        'creator_id',
        'is_available',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'rating' => 'float',
        'is_available' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'media_user')->withTimestamps();
    }

    public function penggunas(): BelongsToMany
    {
        return $this->belongsToMany(Pengguna::class, 'media_pengguna');
    }

    public function peminjamans(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }
}
