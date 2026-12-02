<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Club extends Model
{
    use HasFactory;
    /**
     * Nama tabel di database
     */
    protected $table = 'clubs';

    /**
     * Kolom yang boleh diisi (mass assignable)
     */
    protected $fillable = [
        'nama',
        'induk_organisasi',
        'deskripsi',
        'logo',
        'id_provinsi',
        'id_kota',
        'gform_link',
        'id_user',
        'status',
    ];

    public function setStatusAttribute($value): void
    {
        $val = strtolower(trim((string) $value));
        if ($val === 'pending') $val = 'panding';
        if ($val === 'terima' || $val === 'terimakasih' || $val === 'active') $val = 'diterima';
        if ($val === 'ditolak' || $val === 'inactive') $val = 'tolak';
        $this->attributes['status'] = in_array($val, ['panding', 'tolak', 'diterima']) ? $val : 'panding';
    }

    // ==========================================
    // RELASI
    // ==========================================

    /**
     * Relasi ke User (Pemilik Club)
     * Club dimiliki oleh 1 User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /**
     * Seluruh anggota resmi klub (pemilik + member resmi yang sudah diverifikasi)
     */
    public function members(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(User::class, 'id_club')->whereIn('role_club', ['pemilik', 'member']);
    }

    /**
     * Hanya member resmi klub
     */
    public function regularMembers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(User::class, 'id_club')->where('role_club', 'member');
    }

    /**
     * Calon member yang telah mengajukan pendaftaran dan menunggu verifikasi pemilik
     */
    public function pendingMembers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(User::class, 'id_club')->where('role_club', 'pending');
    }

    /**
     * Diskusi forum khusus klub
     */
    public function forums(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Forum::class, 'id_club');
    }

    public function provinsi(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class, 'id_provinsi');
    }

    public function kota(): BelongsTo
    {
        return $this->belongsTo(Kota::class, 'id_kota');
    }

    public function getCityAttribute($value = null)
    {
        return $this->kota?->kota ?? $value;
    }

    public function setCityAttribute($value): void
    {
        if (is_numeric($value)) {
            $this->attributes['id_kota'] = (int) $value;
            $k = Kota::find((int) $value);
            if ($k && (!isset($this->attributes['id_provinsi']) || !$this->attributes['id_provinsi'])) {
                $this->attributes['id_provinsi'] = $k->id_provinsi;
            }
        } elseif (!empty($value)) {
            $cityName = trim((string) $value);
            $k = Kota::where('kota', $cityName)->first();
            if (!$k && !empty($this->attributes['id_provinsi'])) {
                $k = Kota::create([
                    'id_provinsi' => $this->attributes['id_provinsi'],
                    'kota' => $cityName,
                ]);
            }
            if ($k) {
                $this->attributes['id_kota'] = $k->id;
            }
        }
    }

    public function setIdKotaAttribute($value): void
    {
        $this->attributes['id_kota'] = $value ? (int) $value : null;
    }

    // ==========================================
    // ACCESSOR
    // ==========================================

    /**
     * Mendapatkan URL logo club
     * Jika logo ada di storage, return URL-nya
     * Jika tidak, return gambar default
     */
    public function getLogoUrlAttribute()
    {
        if ($this->logo) {
            if (str_starts_with($this->logo, 'http')) {
                return $this->logo;
            }
            return asset('storage/' . $this->logo);
        }
        
        return asset('img/balnkLogo.png');
    }

    /**
     * Mendapatkan singkatan deskripsi
     * Untuk ditampilkan di card/list
     */
    public function getShortDescriptionAttribute($length = 100)
    {
        if (strlen($this->deskripsi) > $length) {
            return substr($this->deskripsi, 0, $length) . '...';
        }
        return $this->deskripsi;
    }

    // ==========================================
    // METHOD BANTUAN
    // ==========================================

    /**
     * Cek apakah user adalah pemilik club
     */
    public function isOwner(User $user): bool
    {
        return $this->id_user === $user->id;
    }

    /**
     * Cek apakah user bisa mengedit club
     * Hanya pemilik yang bisa mengedit
     */
    public function canEdit(User $user): bool
    {
        return $this->id_user === $user->id;
    }
}