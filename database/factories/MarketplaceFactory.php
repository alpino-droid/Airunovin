<?php

namespace Database\Factories;

use App\Models\Marketplace;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Marketplace>
 */
class MarketplaceFactory extends Factory
{
    protected $model = Marketplace::class;

    /**
     * Daftar katalog toko marketplace resmi beserta logo statis di public/img/imgStatik/LogoMarketplace.
     */
    public static array $catalog = [
        [
            'nama' => 'Ronin Creative Works',
            'logo' => 'marketplace_logos/ronin-creative-works.jpg',
            'deskripsi' => 'Spesialis unit airsoft custom, part CNC presisi, dan perlengkapan upgrade berkualitas tinggi untuk pemain kompetitif maupun kolektor.',
            'payment_methods' => ['Transfer Bank', 'QRIS', 'GoPay', 'COD'],
            'saldo' => 1250000,
        ],
        [
            'nama' => 'Toysaurus Airsoft Gallery',
            'logo' => 'marketplace_logos/toysaurus-airsoft-gallery.png',
            'deskripsi' => 'Galeri lengkap unit airsoft AEG, GBB, spring, dan aksesoris original dengan layanan konsultasi setup untuk pemula hingga pro.',
            'payment_methods' => ['Transfer Bank', 'QRIS', 'DANA', 'COD'],
            'saldo' => 950000,
        ],
        [
            'nama' => 'Hosana Putra Airsoft',
            'logo' => 'marketplace_logos/hosana-putra-airsoft.png',
            'deskripsi' => 'Toko airsoft terpercaya menyediakan unit skirmish, sparepart internal, BB, gas, dan perlengkapan taktis lapangan siap pakai.',
            'payment_methods' => ['Transfer Bank', 'QRIS', 'COD'],
            'saldo' => 800000,
        ],
        [
            'nama' => 'Logan Tactical Store',
            'logo' => 'marketplace_logos/logan-tactical-store.png',
            'deskripsi' => 'Pusat perlengkapan tactical gear, plate carrier, helm, optic, dan aksesoris airsoft bergaya milsim dan speedsoft.',
            'payment_methods' => ['Transfer Bank', 'QRIS', 'GoPay', 'DANA', 'COD'],
            'saldo' => 1100000,
        ],
        [
            'nama' => 'Vanguard Tactical Airsoft',
            'logo' => 'marketplace_logos/vanguard-tactical.png',
            'deskripsi' => 'Penyedia perlengkapan airsoft, suku cadang upgrade performa, baterai LiPo, dan aksesoris taktis tangguh untuk segala medan.',
            'payment_methods' => ['Transfer Bank', 'QRIS', 'COD'],
            'saldo' => 700000,
        ],
        [
            'nama' => 'Maretactical',
            'logo' => 'marketplace_logos/maretactical.png',
            'deskripsi' => 'Your Trusted Airsoft Store — menyediakan berbagai unit replika, red dot, silencer, inner barrel, dan perlengkapan skirmish terpercaya.',
            'payment_methods' => ['Transfer Bank', 'QRIS', 'GoPay', 'COD'],
            'saldo' => 900000,
        ],
    ];

    public function definition(): array
    {
        $item = fake()->randomElement(self::$catalog);
        $availableUserId = User::whereDoesntHave('marketplace')
            ->where('status', '!=', 'admin')
            ->inRandomOrder()
            ->value('id');

        return [
            'id_user' => $availableUserId ?? User::factory(),
            'nama' => $item['nama'],
            'deskripsi' => $item['deskripsi'],
            'logo' => $item['logo'],
            'payment_methods' => $item['payment_methods'],
            'saldo' => $item['saldo'],
            'status' => 'diterima',
        ];
    }

    /**
     * State untuk memilih toko tertentu berdasarkan indeks katalog (0 - 5).
     */
    public function item(int $index): static
    {
        $item = self::$catalog[$index % count(self::$catalog)];

        return $this->state(fn () => [
            'nama' => $item['nama'],
            'deskripsi' => $item['deskripsi'],
            'logo' => $item['logo'],
            'payment_methods' => $item['payment_methods'],
            'saldo' => $item['saldo'],
            'status' => 'diterima',
        ]);
    }
}
