<?php

namespace Database\Factories;

use App\Models\ProductPurchase;
use App\Models\Product;
use App\Models\Marketplace;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductPurchase>
 */
class ProductPurchaseFactory extends Factory
{
    protected $model = ProductPurchase::class;

    public function definition(): array
    {
        $product = Product::inRandomOrder()->first() ?? Product::factory()->create();
        $buyer = User::inRandomOrder()->first() ?? User::factory()->create();
        $seller = $product->marketplace?->user ?? ($product->user ?? User::factory()->create());

        return [
            'id_user' => $buyer->id,
            'id_seller' => $seller->id,
            'id_product' => $product->id,
            'id_marketplace' => $product->id_marketplace,
            'order_code' => 'ORD-' . strtoupper(Str::random(10)),
            'snap_token' => null,
            'transaction_id' => null,
            'jumlah' => fake()->numberBetween(1, 3),
            'biaya_pengiriman' => fake()->randomElement([15000, 20000, 25000, 30000]),
            'metode_pengiriman' => fake()->randomElement(['JNE Reguler', 'J&T Express', 'SiCepat BEST', 'Ambil Ditempat (COD)']),
            'nama_kurir' => 'Kurir Ekspedisi',
            'nomor_resi' => 'RESI' . strtoupper(Str::random(10)),
            'estimasi_pengiriman' => '2-4 Hari Kerja',
            'metode_pembayaran' => fake()->randomElement(['transfer', 'midtrans', 'cod']),
            'payment_type' => 'bank_transfer',
            'status' => 'pending',
            'paid_at' => null,
            'refund_status' => 'none',
            'is_escrow_released' => false,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => 'dibayar',
            'paid_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => 'selesai',
            'paid_at' => now()->subDays(2),
            'is_escrow_released' => true,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => 'dibatalkan',
            'alasan_batal' => 'Dibatalkan oleh pembeli sebelum pembayaran.',
            'dibatalkan_oleh' => 'pembeli',
        ]);
    }
}
