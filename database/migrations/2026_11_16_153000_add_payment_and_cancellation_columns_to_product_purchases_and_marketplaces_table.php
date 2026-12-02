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
                if (!Schema::hasColumn('product_purchases', 'transaction_id')) {
                    $table->string('transaction_id')->nullable()->after('snap_token');
                }
                if (!Schema::hasColumn('product_purchases', 'payment_type')) {
                    $table->string('payment_type', 50)->nullable()->after('metode_pembayaran');
                }
                if (!Schema::hasColumn('product_purchases', 'paid_at')) {
                    $table->timestamp('paid_at')->nullable()->after('status');
                }
                if (!Schema::hasColumn('product_purchases', 'alasan_batal')) {
                    $table->text('alasan_batal')->nullable()->after('catatan_penjual');
                }
                if (!Schema::hasColumn('product_purchases', 'dibatalkan_oleh')) {
                    $table->string('dibatalkan_oleh', 50)->nullable()->after('alasan_batal');
                }
                if (!Schema::hasColumn('product_purchases', 'refund_status')) {
                    $table->string('refund_status', 50)->default('none')->after('dibatalkan_oleh');
                }
                if (!Schema::hasColumn('product_purchases', 'refunded_at')) {
                    $table->timestamp('refunded_at')->nullable()->after('refund_status');
                }
                if (!Schema::hasColumn('product_purchases', 'is_escrow_released')) {
                    $table->boolean('is_escrow_released')->default(false)->after('refunded_at');
                }
            });
        }

        if (Schema::hasTable('marketplaces')) {
            Schema::table('marketplaces', function (Blueprint $table) {
                if (!Schema::hasColumn('marketplaces', 'saldo')) {
                    $table->unsignedBigInteger('saldo')->default(0)->after('payment_methods');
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
                $columns = [
                    'transaction_id',
                    'payment_type',
                    'paid_at',
                    'alasan_batal',
                    'dibatalkan_oleh',
                    'refund_status',
                    'refunded_at',
                    'is_escrow_released',
                ];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('product_purchases', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('marketplaces')) {
            Schema::table('marketplaces', function (Blueprint $table) {
                if (Schema::hasColumn('marketplaces', 'saldo')) {
                    $table->dropColumn('saldo');
                }
            });
        }
    }
};
