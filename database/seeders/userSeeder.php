<?php

namespace Database\Seeders;

use App\Models\Provinsi;
use App\Models\User;
use Illuminate\Database\Seeder;

class userSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Provinsi::count() === 0) {
            $this->call(ProvinsiSeeder::class);
        }

        $defaultProvinsi = Provinsi::where('provinsi', 'DKI Jakarta')->first() ?? Provinsi::first();
        $defaultProvinsiId = $defaultProvinsi?->id;

        $jakartaKota = \App\Models\Kota::where('kota', 'like', '%Jakarta%')->first();
        $defaultKotaId = $jakartaKota?->id;

        User::firstOrCreate(
            ['email' => 'admin@airunovin.com'],
            [
                'username' => 'admin',
                'nama' => 'Administrator',
                'password' => \Illuminate\Support\Facades\Hash::make('admin123'),
                'phone' => '081234567890',
                'id_provinsi' => $defaultProvinsiId,
                'id_kota' => $defaultKotaId,
                'status' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['email' => 'user@airunovin.com'],
            [
                'username' => 'airsofter_user',
                'nama' => 'Pengguna Airunovin',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
                'phone' => '081234567891',
                'id_provinsi' => $defaultProvinsiId,
                'id_kota' => $defaultKotaId,
                'status' => 'user',
            ]
        );

        User::factory(5)->create();
    }
}
