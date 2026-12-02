<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Provinsi;
use App\Models\Kota;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $provinsi = Provinsi::inRandomOrder()->first();
        $kota = null;

        if ($provinsi) {
            $kota = Kota::where('id_provinsi', $provinsi->id)->inRandomOrder()->first();
        }

        return [
            'username' => fake()->unique()->userName(),
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => '08' . fake()->numerify('##########'),
            'id_provinsi' => $provinsi?->id,
            'id_kota' => $kota?->id,
            'status' => 'user',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * State untuk akun Administrator.
     */
    public function admin(): static
    {
        return $this->state(fn () => [
            'status' => 'admin',
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn () => [
            'email_verified_at' => null,
        ]);
    }
}
