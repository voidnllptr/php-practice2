<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Video extends Model
{
    protected $fillable = [
        'nazvanie',
        'opisanie',
        'ssylka',
        'oblozhka',
        'dlitelnost',
        'dostup',
        'zablokirovano',
        'prichina_blokirovki',
        'kolichestvo_prosmotrov',
        'user_id'
    ];

    protected $casts = [
        'zablokirovano' => 'boolean',
        'kolichestvo_prosmotrov' => 'integer'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }

    public function likeCount(): int
    {
        return $this->likes()->where('tip', 'like')->count();
    }

    public function dislikeCount(): int
    {
        return $this->likes()->where('tip', 'dislike')->count();
    }

    public function isPublic(): bool
    {
        return $this->dostup === 'publichnoe';
    }

    public function isPrivate(): bool
    {
        return $this->dostup === 'privatnoe';
    }

    public function isUnlisted(): bool
    {
        return $this->dostup === 'po_ssylke';
    }
}