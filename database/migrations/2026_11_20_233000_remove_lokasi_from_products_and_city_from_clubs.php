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
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'lokasi')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('lokasi');
            });
        }

        if (Schema::hasTable('clubs') && Schema::hasColumn('clubs', 'city')) {
            Schema::table('clubs', function (Blueprint $table) {
                $table->dropColumn('city');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'lokasi')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('lokasi')->nullable()->after('stok');
            });
        }

        if (Schema::hasTable('clubs') && !Schema::hasColumn('clubs', 'city')) {
            Schema::table('clubs', function (Blueprint $table) {
                $table->string('city')->nullable()->after('id_kota');
            });
        }
    }
};
