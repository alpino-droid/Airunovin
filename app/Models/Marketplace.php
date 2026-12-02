<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Marketplace extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_user',
        'nama',
        'deskripsi',
        'logo',
        'payment_methods',
        'shipping_config',
        'saldo',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'payment_methods' => 'array',
            'shipping_config' => 'array',
            'saldo' => 'integer',
        ];
    }

    public function setStatusAttribute($value): void
    {
        $val = strtolower(trim((string) $value));
        if ($val === 'pending') $val = 'panding';
        if ($val === 'terima' || $val === 'terimakasih' || $val === 'active') $val = 'diterima';
        if ($val === 'ditolak' || $val === 'inactive') $val = 'tolak';
        $this->attributes['status'] = in_array($val, ['panding', 'tolak', 'diterima']) ? $val : 'panding';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'id_marketplace');
    }

    public function getLogoUrlAttribute(): string
    {
        if ($this->logo) {
            if (str_starts_with($this->logo, 'http')) {
                return $this->logo;
            }
            return asset('storage/' . $this->logo);
        }
        return asset('img/balnkLogo.png');
    }

    public function getPaymentMethodsAttribute($value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded) && !empty($decoded)) {
                return $decoded;
            }
        }
        if (is_array($value) && !empty($value)) {
            return $value;
        }
        return ['Transfer Bank', 'QRIS', 'COD'];
    }

    public function getPaymentMethodsListAttribute(): array
    {
        return $this->payment_methods;
    }

    public function getResolvedShippingConfigAttribute(): array
    {
        return \App\Services\ShippingCalculator::resolveMarketplaceConfig($this);
    }
}
