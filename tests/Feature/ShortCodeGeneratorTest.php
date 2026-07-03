<?php

namespace Tests\Feature;

use App\Models\ShortLink;
use App\Models\User;
use App\Services\ShortLinks\ShortCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ShortCodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_six_character_code_from_safe_alphabet(): void
    {
        $code = app(ShortCodeGenerator::class)->generate();

        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]{6}$/', $code);
    }

    public function test_it_retries_ten_times_then_uses_eight_character_code(): void
    {
        $user = User::factory()->create();

        ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/page',
            'short_code' => 'abc123',
        ]);

        $generator = new ShortCodeGenerator(
            randomizer: fn (int $length): string => $length === 6 ? 'abc123' : 'A7xPq9Z1',
        );

        $this->assertSame('A7xPq9Z1', $generator->generate());
    }

    public function test_it_throws_exception_when_all_attempts_collide(): void
    {
        $user = User::factory()->create();

        ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/one',
            'short_code' => 'abc123',
        ]);
        ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/two',
            'short_code' => 'A7xPq9Z1',
        ]);

        $generator = new ShortCodeGenerator(
            randomizer: fn (int $length): string => $length === 6 ? 'abc123' : 'A7xPq9Z1',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to generate a unique short code');

        $generator->generate();
    }
}
