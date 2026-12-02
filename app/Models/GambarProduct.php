<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GambarProduct extends Model
{
    use HasFactory;

    protected $table = 'gambar_products';

    protected $fillable = [
        'path',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'id_gambar');
    }

    public function getUrlAttribute(): string
    {
        if (!empty($this->path)) {
            if (str_starts_with($this->path, 'http')) {
                return $this->path;
            }
            return asset('storage/' . $this->path);
        }

        return asset('img/balnkLogo.png');
    }

    public function __toString(): string
    {
        return (string) ($this->attributes['path'] ?? '');
    }
}
