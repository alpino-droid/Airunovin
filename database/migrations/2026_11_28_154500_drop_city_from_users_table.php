<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'city')) {
            return;
        }

        // Migrasi data lama dari users.city ke users.id_kota jika id_kota masih kosong
        if (Schema::hasTable('kota') && Schema::hasColumn('users', 'id_kota')) {
            $users = DB::table('users')
                ->select('id', 'city', 'id_kota', 'id_provinsi')
                ->whereNull('id_kota')
                ->whereNotNull('city')
                ->where('city', '!=', '')
                ->get();

            foreach ($users as $u) {
                $cityName = trim((string) $u->city);
                if ($cityName === '') {
                    continue;
                }

                $kota = DB::table('kota')->where('kota', $cityName)->first()
                    ?? DB::table('kota')->where('kota', 'like', '%' . $cityName . '%')->first();

                if (!$kota && is_numeric($u->id_provinsi)) {
                    $provExists = DB::table('provinsi')->where('id', (int) $u->id_provinsi)->exists();
                    if ($provExists) {
                        $newId = DB::table('kota')->insertGetId([
                            'id_provinsi' => (int) $u->id_provinsi,
                            'kota' => $cityName,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        DB::table('users')->where('id', $u->id)->update(['id_kota' => $newId]);
                    }
                } elseif ($kota) {
                    DB::table('users')->where('id', $u->id)->update(['id_kota' => $kota->id]);
                }
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('city');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'city')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('city')->nullable()->after('id_kota');
            });

            if (Schema::hasTable('kota') && Schema::hasColumn('users', 'id_kota')) {
                $users = DB::table('users')->whereNotNull('id_kota')->select('id', 'id_kota')->get();
                foreach ($users as $u) {
                    $k = DB::table('kota')->where('id', $u->id_kota)->first();
                    if ($k) {
                        DB::table('users')->where('id', $u->id)->update(['city' => $k->kota]);
                    }
                }
            }
        }
    }
};
