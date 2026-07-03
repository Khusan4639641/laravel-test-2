<?php

namespace Database\Factories;

use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShortLink>
 */
class ShortLinkFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'original_url' => fake()->url(),
            'short_code' => fake()->unique()->regexify('[A-Za-z0-9]{6}'),
            'title' => fake()->optional()->sentence(3),
            'clicks_count' => 0,
            'is_active' => true,
            'last_clicked_at' => null,
            'expires_at' => null,
        ];
    }
}
