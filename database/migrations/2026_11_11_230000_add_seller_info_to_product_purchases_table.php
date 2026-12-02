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
                if (!Schema::hasColumn('product_purchases', 'nama_kurir')) {
                    $table->string('nama_kurir')->nullable()->after('metode_pengiriman');
                }
                if (!Schema::hasColumn('product_purchases', 'nomor_resi')) {
                    $table->string('nomor_resi')->nullable()->after('nama_kurir');
                }
                if (!Schema::hasColumn('product_purchases', 'catatan_penjual')) {
                    $table->text('catatan_penjual')->nullable()->after('status');
                }
                if (!Schema::hasColumn('product_purchases', 'estimasi_pengiriman')) {
                    $table->string('estimasi_pengiriman')->nullable()->after('nomor_resi');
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
                $columns = ['nama_kurir', 'nomor_resi', 'estimasi_pengiriman', 'catatan_penjual'];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('product_purchases', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
