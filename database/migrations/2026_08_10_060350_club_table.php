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
        Schema::create('clubs', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('induk_organisasi');
            $table->text('deskripsi');
            $table->string('logo')->nullable();
            $table->unsignedBigInteger('id_provinsi')->nullable();
            $table->unsignedBigInteger('id_kota')->nullable();
            $table->string('gform_link')->nullable();
            $table->foreignId('id_user')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['panding', 'tolak', 'diterima'])->default('panding');
            $table->timestamps();
        });

        // Hubungkan foreign key id_club pada tabel users setelah tabel clubs dibuat
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'id_club')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreign('id_club')->references('id')->on('clubs')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'id_club')) {
            Schema::table('users', function (Blueprint $table) {
                try {
                    $table->dropForeign(['id_club']);
                } catch (\Throwable $e) {}
            });
        }
        Schema::dropIfExists('clubs');
    }
};
