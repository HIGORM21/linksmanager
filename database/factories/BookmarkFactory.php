<?php

namespace Database\Factories;

use App\Models\Bookmark;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bookmark>
 */
class BookmarkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'folder_id' => null,
            'url' => fake()->url(),
            'title' => fake()->sentence(3),
            'description' => null,
            'is_favorite' => false,
            'is_read_later' => false,
        ];
    }
}
