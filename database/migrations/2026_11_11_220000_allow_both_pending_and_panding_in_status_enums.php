<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = ['marketplaces', 'event', 'clubs', 'products'];

        if (DB::getDriverName() === 'mysql') {
            foreach ($tables as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'status')) {
                    DB::statement("ALTER TABLE `{$table}` MODIFY COLUMN `status` ENUM('pending', 'panding', 'tolak', 'diterima') NOT NULL DEFAULT 'pending'");
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = ['marketplaces', 'event', 'clubs', 'products'];

        if (DB::getDriverName() === 'mysql') {
            foreach ($tables as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'status')) {
                    DB::statement("ALTER TABLE `{$table}` MODIFY COLUMN `status` ENUM('pending', 'tolak', 'diterima') NOT NULL DEFAULT 'pending'");
                }
            }
        }
    }
};
