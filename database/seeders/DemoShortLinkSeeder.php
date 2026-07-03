<?php

namespace Database\Seeders;

use App\Models\ShortLink;
use App\Models\User;
use Database\Factories\LinkClickFactory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoShortLinkSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $user = User::query()->updateOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('password'),
            ],
        );

        ShortLink::factory()
            ->count(3)
            ->for($user)
            ->create()
            ->each(function (ShortLink $shortLink): void {
                $clicks = LinkClickFactory::new()
                    ->count(random_int(1, 5))
                    ->for($shortLink)
                    ->create();

                $shortLink->forceFill([
                    'clicks_count' => $clicks->count(),
                    'last_clicked_at' => $clicks->max('clicked_at'),
                ])->save();
            });
    }
}
