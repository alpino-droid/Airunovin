<?php

namespace Database\Seeders;

use App\Models\Marketplace;
use App\Models\User;
use Database\Factories\MarketplaceFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class MarketplaceSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Salin berkas logo dari public/img/imgStatik/LogoMarketplace ke storage publik
        $sourceDir = public_path('img/imgStatik/LogoMarketplace');
        $targetDir = storage_path('app/public/marketplace_logos');

        if (File::isDirectory($sourceDir)) {
            File::ensureDirectoryExists($targetDir);
            foreach (File::files($sourceDir) as $file) {
                File::copy($file->getPathname(), $targetDir . DIRECTORY_SEPARATOR . $file->getFilename());
            }
        }

        // 2. Pastikan jumlah user non-admin cukup untuk seluruh katalog toko (1 user = 1 marketplace)
        $catalog = MarketplaceFactory::$catalog;
        $needed = count($catalog);

        if (User::count() === 0) {
            $this->call(userSeeder::class);
        }

        $users = User::query()->where('status', '!=', 'admin')->orderBy('id')->take($needed)->get();
        if ($users->count() < $needed) {
            $missing = $needed - $users->count();
            $extra = User::factory()->count($missing)->create();
            $users = $users->concat($extra);
        }

        // 3. Seed setiap toko dari katalog MarketplaceFactory
        foreach ($catalog as $index => $item) {
            $user = $users[$index] ?? null;
            if (!$user) {
                continue;
            }

            Marketplace::updateOrCreate(
                ['id_user' => $user->id],
                [
                    'nama' => $item['nama'],
                    'deskripsi' => $item['deskripsi'],
                    'logo' => $item['logo'],
                    'payment_methods' => $item['payment_methods'],
                    'saldo' => $item['saldo'],
                    'status' => 'diterima',
                ]
            );
        }
    }
}
