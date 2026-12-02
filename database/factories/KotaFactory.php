<?php

namespace Database\Factories;

use App\Models\Kota;
use App\Models\Provinsi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kota>
 */
class KotaFactory extends Factory
{
    protected $model = Kota::class;

    public function definition(): array
    {
        $provinsi = Provinsi::inRandomOrder()->first() ?? Provinsi::factory()->create();

        return [
            'id_provinsi' => $provinsi->id,
            'kota' => fake()->unique()->city(),
        ];
    }
}
