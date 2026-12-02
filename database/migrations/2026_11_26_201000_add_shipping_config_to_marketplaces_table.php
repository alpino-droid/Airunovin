<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('marketplaces', 'shipping_config')) {
            Schema::table('marketplaces', function (Blueprint $table) {
                $table->json('shipping_config')->nullable()->after('payment_methods');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('marketplaces', 'shipping_config')) {
            Schema::table('marketplaces', function (Blueprint $table) {
                $table->dropColumn('shipping_config');
            });
        }
    }
};
