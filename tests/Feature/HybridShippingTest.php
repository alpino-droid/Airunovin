<?php

namespace Tests\Feature;

use App\Models\Kota;
use App\Models\Marketplace;
use App\Models\Product;
use App\Models\ProductPurchase;
use App\Models\Provinsi;
use App\Models\User;
use App\Services\ShippingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HybridShippingTest extends TestCase
{
    use RefreshDatabase;

    private function seedLocations(): array
    {
        $provJabar = Provinsi::create(['provinsi' => 'Jawa Barat']);
        $provJatim = Provinsi::create(['provinsi' => 'Jawa Timur']);

        $kotaBandung = Kota::create(['id_provinsi' => $provJabar->id, 'kota' => 'Bandung']);
        $kotaBekasi = Kota::create(['id_provinsi' => $provJabar->id, 'kota' => 'Bekasi']);
        $kotaSurabaya = Kota::create(['id_provinsi' => $provJatim->id, 'kota' => 'Surabaya']);

        return compact('provJabar', 'provJatim', 'kotaBandung', 'kotaBekasi', 'kotaSurabaya');
    }

    public function test_default_zone_based_shipping_rates_apply_automatically(): void
    {
        $loc = $this->seedLocations();

        $seller = User::factory()->create([
            'id_provinsi' => $loc['provJabar']->id,
            'id_kota' => $loc['kotaBandung']->id,
        ]);

        $marketplace = Marketplace::create([
            'id_user' => $seller->id,
            'nama' => 'Bandung Tactical',
            'status' => 'diterima',
        ]);

        // Same city: Bandung -> Bandung
        $sameCity = ShippingCalculator::calculate(
            $marketplace,
            $seller,
            ShippingCalculator::METHOD_REGULAR,
            $loc['provJabar']->id,
            $loc['kotaBandung']->id
        );
        $this->assertSame('same_city', $sameCity['zone']);
        $this->assertSame(15000, $sameCity['cost']);

        // Same province: Bandung -> Bekasi
        $sameProv = ShippingCalculator::calculate(
            $marketplace,
            $seller,
            ShippingCalculator::METHOD_REGULAR,
            $loc['provJabar']->id,
            $loc['kotaBekasi']->id
        );
        $this->assertSame('same_province', $sameProv['zone']);
        $this->assertSame(25000, $sameProv['cost']);

        // Inter-province: Bandung -> Surabaya
        $interProv = ShippingCalculator::calculate(
            $marketplace,
            $seller,
            ShippingCalculator::METHOD_EXPRESS,
            $loc['provJatim']->id,
            $loc['kotaSurabaya']->id
        );
        $this->assertSame('inter_province', $interProv['zone']);
        $this->assertSame(55000, $interProv['cost']);
    }

    public function test_seller_can_customize_shipping_methods_and_rates_within_bounds(): void
    {
        $loc = $this->seedLocations();
        $seller = User::factory()->create([
            'id_provinsi' => $loc['provJabar']->id,
            'id_kota' => $loc['kotaBandung']->id,
        ]);

        $marketplace = Marketplace::create([
            'id_user' => $seller->id,
            'nama' => 'Custom Ship Store',
            'payment_methods' => ['Transfer Bank', 'QRIS'],
            'status' => 'diterima',
        ]);

        // Out-of-bounds rate (> 500,000) should fail validation
        $this->actingAs($seller)
            ->put(route('marketplace.update', $marketplace), [
                'nama' => 'Custom Ship Store',
                'payment_methods' => ['Transfer Bank', 'QRIS'],
                'shipping_methods' => [ShippingCalculator::METHOD_REGULAR],
                'shipping_rates' => [
                    ShippingCalculator::METHOD_REGULAR => [
                        'same_city' => 600000,
                        'same_province' => 20000,
                        'inter_province' => 45000,
                    ],
                ],
            ])
            ->assertSessionHasErrors('shipping_rates.' . ShippingCalculator::METHOD_REGULAR . '.same_city');

        // Valid custom rates should persist
        $this->actingAs($seller)
            ->put(route('marketplace.update', $marketplace), [
                'nama' => 'Custom Ship Store',
                'payment_methods' => ['Transfer Bank', 'QRIS'],
                'shipping_methods' => [ShippingCalculator::METHOD_REGULAR],
                'shipping_rates' => [
                    ShippingCalculator::METHOD_REGULAR => [
                        'same_city' => 10000,
                        'same_province' => 22000,
                        'inter_province' => 48000,
                    ],
                ],
            ])
            ->assertRedirect(route('dashboardMarketplace'));

        $marketplace->refresh();
        $resolved = ShippingCalculator::resolveMarketplaceConfig($marketplace);
        $this->assertSame([ShippingCalculator::METHOD_REGULAR], $resolved['methods']);
        $this->assertSame(10000, $resolved['rates'][ShippingCalculator::METHOD_REGULAR]['same_city']);
        $this->assertSame(48000, $resolved['rates'][ShippingCalculator::METHOD_REGULAR]['inter_province']);
    }

    public function test_checkout_recalculates_shipping_on_backend_and_rejects_disabled_methods(): void
    {
        $loc = $this->seedLocations();

        $seller = User::factory()->create([
            'id_provinsi' => $loc['provJabar']->id,
            'id_kota' => $loc['kotaBandung']->id,
        ]);

        $buyer = User::factory()->create([
            'id_provinsi' => $loc['provJatim']->id,
            'id_kota' => $loc['kotaSurabaya']->id,
        ]);

        $marketplace = Marketplace::create([
            'id_user' => $seller->id,
            'nama' => 'Secure Store',
            'payment_methods' => ['Transfer Bank', 'QRIS'],
            'shipping_config' => [
                'methods' => [ShippingCalculator::METHOD_REGULAR],
                'rates' => [
                    ShippingCalculator::METHOD_REGULAR => [
                        'same_city' => 12000,
                        'same_province' => 20000,
                        'inter_province' => 45000,
                    ],
                ],
            ],
            'status' => 'diterima',
        ]);

        $product = Product::create([
            'id_user' => $seller->id,
            'id_marketplace' => $marketplace->id,
            'nama' => 'M4 AEG Custom',
            'harga' => 2500000,
            'merk' => 'Tokyo Marui',
            'id_jenis' => Product::resolveJenisId('Unit'),
            'kondisi' => 'Baru',
            'stok' => 5,
            'status' => 'diterima',
        ]);

        // Disabled method (Express) must be rejected with 422
        $this->actingAs($buyer)
            ->postJson(route('product.buy', $product), [
                'quantity' => 1,
                'delivery_method' => ShippingCalculator::METHOD_EXPRESS,
                'payment_method' => 'Transfer Bank',
                'buyer_name' => 'Buyer One',
                'buyer_phone' => '08123456789',
                'buyer_address' => 'Jl. Test Surabaya',
                'buyer_provinsi_id' => $loc['provJatim']->id,
                'buyer_kota_id' => $loc['kotaSurabaya']->id,
            ])
            ->assertStatus(422);

        // Tampered delivery_cost = 0 must be ignored; backend enforces 45000 (inter-province custom rate)
        $response = $this->actingAs($buyer)
            ->postJson(route('product.buy', $product), [
                'quantity' => 1,
                'delivery_method' => ShippingCalculator::METHOD_REGULAR,
                'delivery_cost' => 0,
                'payment_method' => 'Transfer Bank',
                'buyer_name' => 'Buyer One',
                'buyer_phone' => '08123456789',
                'buyer_address' => 'Jl. Test Surabaya',
                'buyer_provinsi_id' => $loc['provJatim']->id,
                'buyer_kota_id' => $loc['kotaSurabaya']->id,
            ]);

        $response->assertOk();
        $purchase = ProductPurchase::latest('id')->first();
        $this->assertNotNull($purchase);
        $this->assertSame(45000, (int) $purchase->biaya_pengiriman);
        $this->assertSame(ShippingCalculator::METHOD_REGULAR, $purchase->metode_pengiriman);
    }
}
