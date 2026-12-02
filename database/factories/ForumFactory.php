<?php

namespace Database\Factories;

use App\Models\Forum;
use App\Models\User;
use App\Models\Club;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Forum>
 */
class ForumFactory extends Factory
{
    protected $model = Forum::class;

    public function definition(): array
    {
        return [
            'id_user' => User::inRandomOrder()->value('id') ?? User::factory(),
            'id_club' => fake()->boolean(60) ? (Club::inRandomOrder()->value('id') ?? null) : null,
            'content' => fake()->paragraphs(2, true),
            'category' => fake()->randomElement(['lounge', 'event', 'unit', 'gear', 'qna']),
            'img' => null,
            'pinned' => false,
            'likes' => fake()->numberBetween(0, 100),
        ];
    }

    public function pinned(): static
    {
        return $this->state(fn () => [
            'pinned' => true,
        ]);
    }
}
