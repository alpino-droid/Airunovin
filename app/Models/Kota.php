<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kota extends Model
{
    use HasFactory;

    protected $table = 'kota';

    protected $fillable = [
        'id_provinsi',
        'kota',
    ];

    public function provinsi(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class, 'id_provinsi');
    }

    public function events(): HasMany
    {
        return $this->hasMany(event::class, 'id_kota');
    }

    public function clubs(): HasMany
    {
        return $this->hasMany(Club::class, 'id_kota');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'id_kota');
    }

    public function __toString(): string
    {
        return (string) ($this->attributes['kota'] ?? '');
    }
}
