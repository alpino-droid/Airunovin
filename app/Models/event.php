<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class event extends Model
{
    use HasFactory;

    public const MAX_POSTERS = 3;

    protected $table = 'event';

    protected $fillable = [
        'id_user',
        'nama',
        'tanggal',
        'penyelenggara',
        'lokasi',
        'id_provinsi',
        'id_kota',
        'kota',
        'sumber',
        'gform_link',
        'htm',
        'kelasPertandingan',
        'deskripsi',
        'poster',
        'status',
    ];

    protected $casts = [
        'poster' => 'array',
        'tanggal' => 'date',
    ];

    public function setStatusAttribute($value): void
    {
        $val = strtolower(trim((string) $value));
        if ($val === 'pending') $val = 'panding';
        if ($val === 'terima' || $val === 'terimakasih' || $val === 'active') $val = 'diterima';
        if ($val === 'ditolak' || $val === 'inactive') $val = 'tolak';
        $this->attributes['status'] = in_array($val, ['panding', 'tolak', 'diterima']) ? $val : 'panding';
    }

    public function getPosterAttribute($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (is_array($decoded)) {
                return $decoded;
            }

            if (is_string($decoded) && $decoded !== '') {
                return [$decoded];
            }
        }

        return [];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function kota(): BelongsTo
    {
        return $this->belongsTo(Kota::class, 'id_kota');
    }

    public function provinsi(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class, 'id_provinsi');
    }

    public function getKotaNameAttribute(): ?string
    {
        return $this->kota?->kota;
    }

    public function setKotaAttribute($value): void
    {
        if (is_numeric($value)) {
            $this->attributes['id_kota'] = (int) $value;
        } elseif (is_string($value) && trim($value) !== '') {
            $cityName = trim($value);
            $provId = $this->attributes['id_provinsi'] ?? null;
            $kotaRecord = Kota::where('kota', $cityName)->first();
            if (!$kotaRecord && $provId) {
                $kotaRecord = Kota::create([
                    'id_provinsi' => $provId,
                    'kota' => $cityName,
                ]);
            }
            if ($kotaRecord) {
                $this->attributes['id_kota'] = $kotaRecord->id;
            }
        } elseif ($value === null) {
            $this->attributes['id_kota'] = null;
        }
    }

    public static function posterValidationRules(): array
    {
        return [
            'poster' => ['nullable', 'array', 'max:' . self::MAX_POSTERS],
            'poster.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ];
    }

    public static function maxPosterCount(): int
    {
        return self::MAX_POSTERS;
    }
}
