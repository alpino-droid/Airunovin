<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\event;
use App\Models\User;
use App\Models\Provinsi;
use App\Models\Kota;
use Database\Factories\eventFactory;
use Illuminate\Support\Facades\File;

class eventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Provinsi::count() === 0) {
            $this->call(ProvinsiSeeder::class);
        }

        if (Kota::count() === 0) {
            $this->call(KotaSeeder::class);
        }

        if (User::count() === 0) {
            $this->call(userSeeder::class);
        }

        // Pastikan folder poster event tersedia di storage
        $posterDir = storage_path('app/public/PosterEvent');
        File::ensureDirectoryExists($posterDir);

        $publicPosterDir = public_path('storage/PosterEvent');
        File::ensureDirectoryExists($publicPosterDir);

        event::query()->delete();

        $admin = User::where('status', 'admin')->first() ?? User::first();

        foreach (eventFactory::posterEvents() as $eventData) {
            event::create(array_merge($eventData, [
                'id_user' => $admin?->id ?? User::factory()->create()->id,
                'status' => 'diterima',
            ]));
        }
    }
}
