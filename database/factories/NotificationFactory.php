<?php

namespace Database\Factories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'id_user' => User::inRandomOrder()->value('id') ?? User::factory(),
            'title' => fake()->sentence(4),
            'message' => fake()->sentence(12),
            'type' => fake()->randomElement(['Event', 'Marketplace', 'Club', 'Sistem', 'Akun']),
            'category' => fake()->randomElement(['buyer', 'seller', 'all']),
            'link' => url('/'),
            'icon' => fake()->randomElement(['bi-bell', 'bi-calendar-check', 'bi-bag-plus', 'bi-shield-check', 'bi-cart-check']),
            'read_at' => fake()->boolean(40) ? now() : null,
        ];
    }

    public function unread(): static
    {
        return $this->state(fn () => [
            'read_at' => null,
        ]);
    }

    public function read(): static
    {
        return $this->state(fn () => [
            'read_at' => now(),
        ]);
    }
}
