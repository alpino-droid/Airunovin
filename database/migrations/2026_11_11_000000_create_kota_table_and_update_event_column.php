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
        // 1. Buat tabel kota jika belum ada
        if (!Schema::hasTable('kota')) {
            Schema::create('kota', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_provinsi')->constrained('provinsi')->onDelete('cascade');
                $table->string('kota');
                $table->timestamps();
            });
        }

        // 2. Tambah kolom id_kota pada tabel event jika belum ada
        if (Schema::hasTable('event') && !Schema::hasColumn('event', 'id_kota')) {
            Schema::table('event', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kota')->nullable()->after('id_provinsi');
            });
        }

        // 3. Migrasi data string kota lama ke tabel kota dan perbarui foreign key id_kota di event
        if (Schema::hasTable('event') && Schema::hasColumn('event', 'kota')) {
            $events = DB::table('event')->whereNotNull('kota')->get();
            foreach ($events as $evt) {
                if (!empty($evt->kota)) {
                    $provId = $evt->id_provinsi ?: 1;
                    $kotaRecord = DB::table('kota')
                        ->where('kota', $evt->kota)
                        ->first();

                    if (!$kotaRecord) {
                        $kotaId = DB::table('kota')->insertGetId([
                            'id_provinsi' => $provId,
                            'kota' => $evt->kota,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        $kotaId = $kotaRecord->id;
                    }

                    DB::table('event')
                        ->where('id', $evt->id)
                        ->update(['id_kota' => $kotaId]);
                }
            }

            // Hapus kolom kota lama dari tabel event
            Schema::table('event', function (Blueprint $table) {
                $table->dropColumn('kota');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('event') && !Schema::hasColumn('event', 'kota')) {
            Schema::table('event', function (Blueprint $table) {
                $table->string('kota')->nullable()->after('id_provinsi');
            });
        }

        if (Schema::hasTable('event') && Schema::hasColumn('event', 'id_kota')) {
            Schema::table('event', function (Blueprint $table) {
                $table->dropColumn('id_kota');
            });
        }

        Schema::dropIfExists('kota');
    }
};
