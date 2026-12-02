<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumComment extends Model
{
    use HasFactory;

    protected $table = 'forum_comments';

    protected $fillable = [
        'id_forum',
        'id_user',
        'comment',
        'img',
    ];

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

    /**
     * Topik forum induk
     */
    public function forum(): BelongsTo
    {
        return $this->belongsTo(Forum::class, 'id_forum');
    }

    /**
     * Penulis komentar
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /**
     * Accessor & Mutator alias content
     */
    public function getContentAttribute(): ?string
    {
        return $this->attributes['comment'] ?? null;
    }

    public function setContentAttribute($value): void
    {
        $this->attributes['comment'] = $value;
    }
}
