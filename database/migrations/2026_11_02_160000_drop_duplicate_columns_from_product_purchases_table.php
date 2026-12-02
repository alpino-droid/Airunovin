<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('product_purchases')) {
            Schema::table('product_purchases', function (Blueprint $table) {
                $columns = [
                    'nama_produk',
                    'gambar_produk',
                    'nama_penjual',
                    'harga_satuan',
                    'nama_pembeli',
                    'no_wa_pembeli',
                    'alamat_pembeli',
                ];

                $toDrop = [];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('product_purchases', $column)) {
                        $toDrop[] = $column;
                    }
                }

                if (!empty($toDrop)) {
                    $table->dropColumn($toDrop);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('product_purchases')) {
            Schema::table('product_purchases', function (Blueprint $table) {
                if (!Schema::hasColumn('product_purchases', 'nama_produk')) {
                    $table->string('nama_produk')->nullable();
                }
                if (!Schema::hasColumn('product_purchases', 'gambar_produk')) {
                    $table->string('gambar_produk')->nullable();
                }
                if (!Schema::hasColumn('product_purchases', 'nama_penjual')) {
                    $table->string('nama_penjual')->nullable();
                }
                if (!Schema::hasColumn('product_purchases', 'harga_satuan')) {
                    $table->unsignedBigInteger('harga_satuan')->default(0);
                }
                if (!Schema::hasColumn('product_purchases', 'nama_pembeli')) {
                    $table->string('nama_pembeli')->nullable();
                }
                if (!Schema::hasColumn('product_purchases', 'no_wa_pembeli')) {
                    $table->string('no_wa_pembeli')->nullable();
                }
                if (!Schema::hasColumn('product_purchases', 'alamat_pembeli')) {
                    $table->text('alamat_pembeli')->nullable();
                }
            });
        }
    }
};
