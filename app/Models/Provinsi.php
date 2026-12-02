<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Provinsi extends Model
{
    use HasFactory;

    protected $table = 'provinsi';

    protected $fillable = [
        'provinsi',
    ];

    public function kota(): HasMany
    {
        return $this->hasMany(Kota::class, 'id_provinsi');
    }

    public function __toString(): string
    {
        return (string) ($this->attributes['provinsi'] ?? '');
    }
}
