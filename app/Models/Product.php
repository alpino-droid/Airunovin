<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    protected $with = ['jenisProduct', 'gambarProduct'];

    protected $appends = ['jenis', 'gambar'];

    protected $fillable = [
        'id_user',
        'id_marketplace',
        'nama',
        'harga',
        'merk',
        'unit',
        'sparepart',
        'aksesoris',
        'id_jenis',
        'kondisi',
        'stok',
        'deskripsi',
        'id_gambar',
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

    public function setUnitAttribute($value): void
    {
        if (empty($value)) {
            $this->attributes['unit'] = null;
            return;
        }

        $val = strtolower(trim((string) $value));
        if (str_contains($val, 'shotgun') || str_contains($val, 'shootgun')) {
            $val = 'shootgun';
        } elseif (str_contains($val, 'machine') || str_contains($val, 'macine')) {
            $val = 'macinegun';
        } elseif (str_contains($val, 'sniper')) {
            $val = 'sniper';
        } elseif (str_contains($val, 'handgun') || str_contains($val, 'pistol')) {
            $val = 'handgun';
        } elseif (str_contains($val, 'rifle')) {
            $val = 'rifle';
        }

        $this->attributes['unit'] = in_array($val, ['rifle', 'shootgun', 'macinegun', 'sniper', 'handgun']) ? $val : null;
    }

    public function getJenisAttribute(): ?string
    {
        if ($this->jenisProduct && !empty($this->jenisProduct->nama)) {
            return $this->jenisProduct->nama;
        }
        return $this->unit ? 'Unit' : ($this->sparepart ? 'Sparepart' : ($this->aksesoris ? 'Aksesoris' : $this->merk));
    }

    public function getGambarAttribute(): ?string
    {
        return $this->gambarProduct?->path;
    }

    public function jenisProduct(): BelongsTo
    {
        return $this->belongsTo(JenisProduct::class, 'id_jenis');
    }

    public function gambarProduct(): BelongsTo
    {
        return $this->belongsTo(GambarProduct::class, 'id_gambar');
    }

    public static function resolveJenisId(?string $nama): ?int
    {
        $clean = trim((string) $nama);
        if ($clean === '') {
            return null;
        }

        return JenisProduct::firstOrCreate(['nama' => $clean])->id;
    }

    public static function createGambarId(?string $path): ?int
    {
        $clean = trim((string) $path);
        if ($clean === '') {
            return null;
        }

        return GambarProduct::create(['path' => $clean])->id;
    }

    public function deleteGambarFileAndRecord(): void
    {
        $gambarRecord = $this->gambarProduct;
        if (!$gambarRecord) {
            return;
        }

        $path = $gambarRecord->path;
        $otherRefs = self::where('id_gambar', $gambarRecord->id)->where('id', '!=', $this->id)->exists();

        if (!$otherRefs) {
            if ($path && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
            $gambarRecord->delete();
        }
    }

    /**
     * Mengambil metode pembayaran yang berlaku dari toko/marketplace pemilik produk
     */
    public function getPaymentMethodsAttribute(): array
    {
        $pm = $this->marketplace?->payment_methods;
        if (is_array($pm)) return $pm;
        if (is_string($pm)) return json_decode($pm, true) ?: ['Transfer Bank', 'QRIS', 'COD'];
        return ['Transfer Bank', 'QRIS', 'COD'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function marketplace(): BelongsTo
    {
        return $this->belongsTo(Marketplace::class, 'id_marketplace');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(ProductPurchase::class, 'id_product');
    }

    /**
     * Lokasi produk diperoleh secara dinamis dari join/relasi FK id_user
     */
    public function getLokasiAttribute(): ?string
    {
        return $this->user?->kota?->kota 
            ?? $this->user?->city 
            ?? $this->user?->provinsi?->provinsi 
            ?? 'Indonesia';
    }

    /**
     * Scope untuk melakukan join dengan tabel users dan kota melalui FK id_user
     */
    public function scopeWithUserLocation($query)
    {
        return $query->leftJoin('users', 'products.id_user', '=', 'users.id')
                     ->leftJoin('kota', 'users.id_kota', '=', 'kota.id')
                     ->select('products.*')
                     ->addSelect('kota.kota as lokasi_kota');
    }
}
