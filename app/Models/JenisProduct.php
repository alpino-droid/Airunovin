<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisProduct extends Model
{
    use HasFactory;

    protected $table = 'jenis_products';

    protected $fillable = [
        'nama',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'id_jenis');
    }

    public function __toString(): string
    {
        return (string) ($this->attributes['nama'] ?? '');
    }
}
