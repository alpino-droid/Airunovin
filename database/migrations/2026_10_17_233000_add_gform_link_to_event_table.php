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
        if (Schema::hasTable('event') && !Schema::hasColumn('event', 'gform_link')) {
            Schema::table('event', function (Blueprint $table) {
                $table->string('gform_link')->nullable()->after('sumber');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('event') && Schema::hasColumn('event', 'gform_link')) {
            Schema::table('event', function (Blueprint $table) {
                $table->dropColumn('gform_link');
            });
        }
    }
};
