<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $appends = [
        'profile_picture_url',
        'name',
        'city',
    ];

    /**
     * Kolom yang boleh diisi (mass assignable)
     */
    protected $fillable = [
        'id_club',
        'role_club', // enum: 'pemilik', 'member'
        'username',
        'email',
        'password',
        'nama',
        'name',
        'profile_picture',
        'phone',
        'id_provinsi',
        'id_kota',
        'province',
        'alamat',
        'status', // enum: 'user', 'admin'
    ];

    /**
     * Kolom yang disembunyikan
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casting tipe data
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ==========================================
    // ACCESSOR
    // ==========================================

    public function getNamaAttribute($value)
    {
        return $value ?: $this->username;
    }

    public function getNameAttribute()
    {
        return $this->nama ?: $this->username;
    }

    public function setNameAttribute($value): void
    {
        $this->attributes['nama'] = $value;
        if (empty($this->attributes['username'])) {
            $this->attributes['username'] = $value;
        }
    }

    /**
     * Accessor untuk mendapatkan URL foto profil
     * Default: public/img/blankPhotoProfile.png
     */
    public function getProfilePictureUrlAttribute()
    {
        if ($this->profile_picture) {
            if (str_starts_with($this->profile_picture, 'http')) {
                return $this->profile_picture;
            }
            return asset('storage/' . $this->profile_picture);
        }
        
        return asset('img/blankPhotoProfile.png');
    }

    public function getProvinceAttribute($value)
    {
        if ($value) {
            return $value;
        }
        return $this->provinsi?->provinsi;
    }

    // ==========================================
    // RELASI
    // ==========================================

    public function provinsi(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Provinsi::class, 'id_provinsi');
    }

    public function kota(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Kota::class, 'id_kota');
    }

    public function getCityAttribute(): ?string
    {
        return $this->kota?->kota;
    }

    public function setCityAttribute($value): void
    {
        if (is_numeric($value)) {
            $this->attributes['id_kota'] = (int) $value;
            $k = Kota::find((int) $value);
            if ($k && (empty($this->attributes['id_provinsi']))) {
                $this->attributes['id_provinsi'] = $k->id_provinsi;
            }
        } elseif (!empty($value)) {
            $cityName = trim((string) $value);
            $k = Kota::where('kota', $cityName)->first();
            if (!$k && !empty($this->attributes['id_provinsi']) && is_numeric($this->attributes['id_provinsi'])) {
                $k = Kota::create([
                    'id_provinsi' => (int) $this->attributes['id_provinsi'],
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

    /**
     * Relasi ke Club tempat user bernaung (sebagai pemilik atau member)
     */
    public function club(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Club::class, 'id_club');
    }

    /**
     * Relasi ke Club (sebagai pembuat/pemilik)
     * User memiliki banyak Club
     */
    public function ownedClubs(): HasMany
    {
        return $this->hasMany(Club::class, 'id_user');
    }

    /**
     * Relasi ke Event (sebagai pembuat)
     * User membuat banyak Event
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Relasi ke Marketplace (sebagai pemilik)
     * User memiliki banyak Marketplace
     */
    public function marketplaces(): HasMany
    {
        return $this->hasMany(Marketplace::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'id_user');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(ProductPurchase::class, 'id_user')->latest();
    }

    public function forums(): HasMany
    {
        return $this->hasMany(Forum::class, 'id_user');
    }

    public function forumComments(): HasMany
    {
        return $this->hasMany(ForumComment::class, 'id_user');
    }

    /**
     * Cek apakah user adalah admin
     */
    public function isAdmin(): bool
    {
        return ($this->status === 'admin') 
            || ($this->role === 'admin') 
            || $this->email === 'admin@example.com' 
            || $this->email === 'admin@airunovin.com' 
            || $this->username === 'admin';
    }

    /**
     * Cek apakah user adalah pemilik club
     */
    public function isOwnerOf(Club $club): bool
    {
        return $club->id_user === $this->id || ($this->id_club === $club->id && $this->role_club === 'pemilik');
    }

    /**
     * Cek apakah user adalah pemilik klub aktif
     */
    public function isClubOwner(): bool
    {
        return $this->role_club === 'pemilik' && !empty($this->id_club);
    }

    /**
     * Cek apakah user adalah member klub resmi
     */
    public function isClubMember(): bool
    {
        return $this->role_club === 'member' && !empty($this->id_club);
    }

    /**
     * Cek apakah user sedang dalam status pengajuan (pending) ke klub
     */
    public function isPendingClubMember($clubId = null): bool
    {
        if ($clubId !== null) {
            $id = $clubId instanceof Club ? $clubId->id : (int) $clubId;
            return !empty($this->id_club) && (int) $this->id_club === $id && $this->role_club === 'pending';
        }
        return $this->role_club === 'pending' && !empty($this->id_club);
    }

    /**
     * Cek apakah user terdaftar resmi di klub tertentu (baik sebagai pemilik atau member)
     */
    public function isMemberOfClub($club): bool
    {
        $clubId = $club instanceof Club ? $club->id : (int) $club;
        if (!empty($this->id_club) && (int) $this->id_club === $clubId && in_array($this->role_club, ['pemilik', 'member'])) {
            return true;
        }
        if ($club instanceof Club && $this->isOwnerOf($club)) {
            return true;
        }
        return false;
    }

    /**
     * Cek apakah user berhak mengakses forum klub ini
     * Hanya pemilik klub atau member resmi klub bersangkutan (atau admin)
     */
    public function canAccessClubForum(Club $club): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        return $this->isOwnerOf($club) || $this->isMemberOfClub($club);
    }

    /**
     * Cek apakah user bisa mengedit club
     * Hanya pemilik club yang bisa mengedit
     */
    public function canEditClub(Club $club): bool
    {
        return $club->id_user === $this->id;
    }

    /**
     * Cek apakah user bisa mengedit event
     * Hanya pembuat event yang bisa mengedit
     */
    public function canEditEvent(Event $event): bool
    {
        return $event->user_id === $this->id;
    }

    /**
     * Cek apakah user bisa mengedit marketplace
     * Hanya pemilik marketplace yang bisa mengedit
     */
    public function canEditMarketplace(Marketplace $marketplace): bool
    {
        return $marketplace->id_user === $this->id;
    }
}