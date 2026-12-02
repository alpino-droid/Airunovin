<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPurchase extends Model
{
    use HasFactory;

    protected $table = 'product_purchases';

    protected $fillable = [
        'id_user',
        'id_seller',
        'id_product',
        'id_marketplace',
        'order_code',
        'snap_token',
        'transaction_id',
        'payment_type',
        'jumlah',
        'biaya_pengiriman',
        'metode_pengiriman',
        'nama_kurir',
        'nomor_resi',
        'estimasi_pengiriman',
        'metode_pembayaran',
        'status',
        'catatan_penjual',
        'alasan_batal',
        'dibatalkan_oleh',
        'refund_status',
        'refunded_at',
        'is_escrow_released',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'biaya_pengiriman' => 'integer',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
            'is_escrow_released' => 'boolean',
        ];
    }

    /**
     * Scope query untuk join otomatis ke products, buyers, sellers, dan marketplaces
     */
    public function scopeWithDetails($query)
    {
        return $query
            ->leftJoin('products', 'product_purchases.id_product', '=', 'products.id')
            ->leftJoin('gambar_products', 'products.id_gambar', '=', 'gambar_products.id')
            ->leftJoin('users as buyers', 'product_purchases.id_user', '=', 'buyers.id')
            ->leftJoin('users as sellers', 'product_purchases.id_seller', '=', 'sellers.id')
            ->leftJoin('marketplaces', 'product_purchases.id_marketplace', '=', 'marketplaces.id')
            ->select(
                'product_purchases.*',
                'products.nama as nama_produk',
                'gambar_products.path as gambar_produk',
                'products.harga as harga_satuan',
                'buyers.nama as nama_pembeli',
                'buyers.phone as no_wa_pembeli',
                'buyers.alamat as alamat_pembeli',
                'sellers.phone as no_wa_penjual',
                \Illuminate\Support\Facades\DB::raw('COALESCE(marketplaces.nama, sellers.nama, "Penjual Airsoft") as nama_penjual')
            );
    }

    public function getNamaProdukAttribute(): ?string
    {
        return $this->attributes['nama_produk'] ?? $this->product?->nama;
    }

    public function getGambarProdukAttribute(): ?string
    {
        return $this->attributes['gambar_produk'] ?? $this->product?->gambar;
    }

    public function getHargaSatuanAttribute(): int
    {
        return (int) ($this->attributes['harga_satuan'] ?? $this->product?->harga ?? 0);
    }

    public function getTotalHargaAttribute(): int
    {
        return ((int) $this->jumlah * (int) $this->harga_satuan) + (int) ($this->biaya_pengiriman ?? 0);
    }

    public function getNamaPembeliAttribute(): ?string
    {
        return $this->attributes['nama_pembeli'] ?? $this->user?->nama;
    }

    public function getNoWaPembeliAttribute(): ?string
    {
        return $this->attributes['no_wa_pembeli'] ?? $this->user?->phone;
    }

    public function getAlamatPembeliAttribute(): ?string
    {
        return $this->attributes['alamat_pembeli'] ?? $this->user?->alamat;
    }

    public function getNamaPenjualAttribute(): ?string
    {
        return $this->attributes['nama_penjual'] ?? $this->marketplace?->nama ?? $this->seller?->nama ?? 'Penjual Airsoft';
    }

    public function getNoWaPenjualAttribute(): ?string
    {
        return $this->attributes['no_wa_penjual'] ?? $this->seller?->phone ?? $this->marketplace?->user?->phone;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_seller');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'id_product');
    }

    public function marketplace(): BelongsTo
    {
        return $this->belongsTo(Marketplace::class, 'id_marketplace');
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match (strtolower(trim($this->status ?? ''))) {
            'selesai', 'success' => 'bg-success',
            'menunggu diproses', 'diproses', 'proses', 'pending', 'panding' => 'bg-warning text-dark',
            'siap diambil', 'dikirim' => 'bg-info text-dark',
            'dibatalkan', 'batal' => 'bg-danger',
            default => 'bg-secondary',
        };
    }
}
