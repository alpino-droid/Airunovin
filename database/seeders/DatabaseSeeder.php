<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            ProvinsiSeeder::class,
            KotaSeeder::class,
            userSeeder::class,
            clubSeeder::class,
            MarketplaceSeeder::class,
            ProductSeeder::class,
            eventSeeder::class,
            NotificationSeeder::class,
            ForumSeeder::class,
        ]);
    }
}
