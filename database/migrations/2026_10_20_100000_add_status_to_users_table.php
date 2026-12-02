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
        if (!Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('status', ['user', 'admin'])->default('user')->after('alamat');
            });

            // Set akun admin default jika ada di database
            DB::table('users')
                ->where('username', 'admin')
                ->orWhere('email', 'admin@example.com')
                ->orWhere('email', 'admin@airunovin.com')
                ->orWhere('id', 1)
                ->update(['status' => 'admin']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};
