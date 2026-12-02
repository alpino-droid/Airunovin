<?php

namespace Tests\Feature;

use App\Models\GambarProduct;
use App\Models\JenisProduct;
use App\Models\Marketplace;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_table_uses_id_jenis_and_id_gambar_foreign_keys(): void
    {
        $this->assertTrue(Schema::hasTable('jenis_products'));
        $this->assertTrue(Schema::hasTable('gambar_products'));
        $this->assertTrue(Schema::hasColumn('products', 'id_jenis'));
        $this->assertTrue(Schema::hasColumn('products', 'id_gambar'));
        $this->assertFalse(Schema::hasColumn('products', 'jenis'));
        $this->assertFalse(Schema::hasColumn('products', 'gambar'));
        $this->assertFalse(Schema::hasColumn('users', 'city'));
    }

    public function test_product_crud_and_filtering_work_with_normalized_tables(): void
    {
        $seller = User::factory()->create();
        $marketplace = Marketplace::create([
            'id_user' => $seller->id,
            'nama' => 'Normalized Store',
            'status' => 'diterima',
        ]);

        $jenisId = Product::resolveJenisId('Unit');
        $gambarId = Product::createGambarId('Product/sample-unit.jpg');

        $product = Product::create([
            'id_user' => $seller->id,
            'id_marketplace' => $marketplace->id,
            'nama' => 'Normalized M4 Rifle',
            'harga' => 3100000,
            'merk' => 'Specna Arms',
            'unit' => 'rifle',
            'id_jenis' => $jenisId,
            'kondisi' => 'Baru',
            'stok' => 4,
            'id_gambar' => $gambarId,
            'status' => 'diterima',
        ]);

        $fresh = Product::findOrFail($product->id);
        $this->assertSame('Unit', $fresh->jenis);
        $this->assertSame('Product/sample-unit.jpg', $fresh->gambar);
        $this->assertInstanceOf(JenisProduct::class, $fresh->jenisProduct);
        $this->assertInstanceOf(GambarProduct::class, $fresh->gambarProduct);

        // Marketplace & detail pages render properly using normalized relations
        $this->get(route('marketplace', ['jenis' => 'unit']))
            ->assertOk()
            ->assertSee('Normalized M4 Rifle');

        $this->get(route('isiMarketplace', $fresh))
            ->assertOk()
            ->assertSee('Normalized M4 Rifle')
            ->assertSee('Unit');

        // Deleting product cleans up unreferenced GambarProduct record
        $this->actingAs($seller)
            ->delete(route('product.destroy', $fresh))
            ->assertRedirect(route('dashboardMarketplace'));

        $this->assertDatabaseMissing('products', ['id' => $fresh->id]);
        $this->assertDatabaseMissing('gambar_products', ['id' => $gambarId]);
        $this->assertDatabaseHas('jenis_products', ['id' => $jenisId, 'nama' => 'Unit']);
    }

    public function test_one_user_can_only_have_one_marketplace_and_product_auto_attaches(): void
    {
        $seller = User::factory()->create();

        $first = Marketplace::create([
            'id_user' => $seller->id,
            'nama' => 'Toko Tunggal',
            'status' => 'diterima',
        ]);

        // User tidak bisa membuat marketplace kedua
        $this->actingAs($seller)
            ->post(route('marketplace.store'), [
                'nama' => 'Toko Kedua',
            ])
            ->assertRedirect(route('dashboardMarketplace'))
            ->assertSessionHas('error');

        $this->assertSame(1, Marketplace::where('id_user', $seller->id)->count());

        // Tambah produk tanpa mengirim id_marketplace -> otomatis masuk ke Toko Tunggal
        $this->actingAs($seller)
            ->post(route('product.store'), [
                'nama' => 'Auto Attached Optic',
                'harga' => 450000,
                'merk' => 'Vector Optics',
                'aksesoris' => 'Red Dot',
                'kondisi' => 'Baru',
                'stok' => 3,
            ])
            ->assertRedirect(route('dashboardMarketplace'));

        $this->assertDatabaseHas('products', [
            'nama' => 'Auto Attached Optic',
            'id_user' => $seller->id,
            'id_marketplace' => $first->id,
        ]);

        // Pemilik toko tidak boleh bisa mengubah status tokonya sendiri menjadi diterima
        $first->update(['status' => 'panding']);
        $this->actingAs($seller)
            ->put(route('marketplace.update', $first), [
                'nama' => 'Toko Tunggal Updated',
                'status' => 'diterima',
            ])
            ->assertRedirect(route('dashboardMarketplace'));

        $this->assertSame('panding', $first->fresh()->status);
    }
}
