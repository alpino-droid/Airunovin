<?php

namespace Database\Factories;

use App\Models\ForumComment;
use App\Models\Forum;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ForumComment>
 */
class ForumCommentFactory extends Factory
{
    protected $model = ForumComment::class;

    public function definition(): array
    {
        return [
            'id_forum' => Forum::inRandomOrder()->value('id') ?? Forum::factory(),
            'id_user' => User::inRandomOrder()->value('id') ?? User::factory(),
            'comment' => fake()->paragraph(1),
            'img' => null,
        ];
    }
}
