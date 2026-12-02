<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role_club')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE users MODIFY role_club VARCHAR(50) NULL DEFAULT NULL");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role_club')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE users MODIFY role_club ENUM('pemilik', 'member') NULL DEFAULT NULL");
            }
        }
    }
};
