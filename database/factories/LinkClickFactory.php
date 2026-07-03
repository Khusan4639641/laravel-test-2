<?php

namespace Database\Factories;

use App\Models\LinkClick;
use App\Models\ShortLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LinkClick>
 */
class LinkClickFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'short_link_id' => ShortLink::factory(),
            'ip_address' => fake()->ipv6(),
            'user_agent' => fake()->userAgent(),
            'referer' => fake()->optional()->url(),
            'clicked_at' => fake()->dateTimeBetween('-30 days'),
        ];
    }
}
