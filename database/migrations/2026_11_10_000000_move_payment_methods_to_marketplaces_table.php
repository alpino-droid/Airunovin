<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom payment_methods pada tabel marketplaces jika belum ada
        if (Schema::hasTable('marketplaces') && !Schema::hasColumn('marketplaces', 'payment_methods')) {
            Schema::table('marketplaces', function (Blueprint $table) {
                $table->json('payment_methods')->nullable()->after('logo');
            });
        }

        // 2. Beri default payment_methods untuk toko yang belum memiliki konfigurasi
        if (Schema::hasTable('marketplaces')) {
            DB::table('marketplaces')
                ->whereNull('payment_methods')
                ->update(['payment_methods' => json_encode(['Transfer Bank', 'QRIS', 'COD'])]);
        }

        // 3. Hapus kolom payment_methods dari tabel products jika masih ada
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'payment_methods')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('payment_methods');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'payment_methods')) {
            Schema::table('products', function (Blueprint $table) {
                $table->json('payment_methods')->nullable()->after('gambar');
            });
        }

        if (Schema::hasTable('marketplaces') && Schema::hasColumn('marketplaces', 'payment_methods')) {
            Schema::table('marketplaces', function (Blueprint $table) {
                $table->dropColumn('payment_methods');
            });
        }
    }
};
