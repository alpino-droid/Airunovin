<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Forum extends Model
{
    use HasFactory;

    protected $table = 'forum';

    protected $fillable = [
        'id_user',
        'id_club',
        'content',
        'category',
        'img',
        'pinned',
        'likes',
    ];

    protected function casts(): array
    {
        return [
            'pinned' => 'boolean',
            'likes' => 'integer',
        ];
    }

    protected $appends = ['img_url', 'time_ago'];

    public function getImgUrlAttribute(): ?string
    {
        if (empty($this->img)) return null;
        if (str_starts_with($this->img, 'http://') || str_starts_with($this->img, 'https://')) {
            return $this->img;
        }
        return asset('storage/' . ltrim($this->img, '/'));
    }

    public function getTimeAgoAttribute(): string
    {
        return $this->created_at ? $this->created_at->diffForHumans() : 'Baru saja';
    }

    public function scopeForClub($query, $clubId)
    {
        return $query->where('id_club', $clubId);
    }

    public function scopePublicGeneral($query)
    {
        return $query->whereNull('id_club');
    }

    public function isClubPrivate(): bool
    {
        return !empty($this->id_club);
    }

    /**
     * Penulis topik forum
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /**
     * Relasi ke model Club (opsional/nullable)
     */
    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'id_club');
    }

    /**
     * Relasi ke komentar forum
     */
    public function comments(): HasMany
    {
        return $this->hasMany(ForumComment::class, 'id_forum');
    }

    /**
     * Komentar terbaru
     */
    public function latestComments(): HasMany
    {
        return $this->hasMany(ForumComment::class, 'id_forum')->latest();
    }

    /**
     * Alias posts untuk kompatibilitas
     */
    public function posts(): HasMany
    {
        return $this->comments();
    }
}
