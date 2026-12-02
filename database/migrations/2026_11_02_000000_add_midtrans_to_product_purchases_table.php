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
                if (!Schema::hasColumn('product_purchases', 'snap_token')) {
                    $table->string('snap_token')->nullable()->after('order_code');
                }
                if (!Schema::hasColumn('product_purchases', 'transaction_id')) {
                    $table->string('transaction_id')->nullable()->after('snap_token');
                }
                if (!Schema::hasColumn('product_purchases', 'payment_type')) {
                    $table->string('payment_type', 50)->nullable()->after('metode_pembayaran');
                }
                if (!Schema::hasColumn('product_purchases', 'paid_at')) {
                    $table->timestamp('paid_at')->nullable()->after('status');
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
                $columns = ['snap_token', 'transaction_id', 'payment_type', 'paid_at'];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('product_purchases', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
