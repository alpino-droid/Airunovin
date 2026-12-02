<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('marketplaces') || !Schema::hasColumn('marketplaces', 'id_user')) {
            return;
        }

        // Bersihkan duplikat jika sebelumnya ada user yang memiliki >1 marketplace
        $duplicateUserIds = DB::table('marketplaces')
            ->select('id_user')
            ->whereNotNull('id_user')
            ->groupBy('id_user')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('id_user');

        foreach ($duplicateUserIds as $userId) {
            $ids = DB::table('marketplaces')
                ->where('id_user', $userId)
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $keepId = array_shift($ids);
            if (!empty($ids) && $keepId) {
                if (Schema::hasTable('products') && Schema::hasColumn('products', 'id_marketplace')) {
                    DB::table('products')->whereIn('id_marketplace', $ids)->update(['id_marketplace' => $keepId]);
                }
                if (Schema::hasTable('product_purchases') && Schema::hasColumn('product_purchases', 'id_marketplace')) {
                    DB::table('product_purchases')->whereIn('id_marketplace', $ids)->update(['id_marketplace' => $keepId]);
                }
                DB::table('marketplaces')->whereIn('id', $ids)->delete();
            }
        }

        Schema::table('marketplaces', function (Blueprint $table) {
            $table->unique('id_user', 'marketplaces_id_user_unique');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('marketplaces')) {
            Schema::table('marketplaces', function (Blueprint $table) {
                $table->dropUnique('marketplaces_id_user_unique');
            });
        }
    }
};
