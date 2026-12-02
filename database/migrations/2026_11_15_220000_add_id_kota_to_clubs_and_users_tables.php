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
        if (Schema::hasTable('clubs') && !Schema::hasColumn('clubs', 'id_kota')) {
            Schema::table('clubs', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kota')->nullable()->after('id_provinsi');
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'id_kota')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kota')->nullable()->after('id_provinsi');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('clubs') && Schema::hasColumn('clubs', 'id_kota')) {
            Schema::table('clubs', function (Blueprint $table) {
                $table->dropColumn('id_kota');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'id_kota')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('id_kota');
            });
        }
    }
};
