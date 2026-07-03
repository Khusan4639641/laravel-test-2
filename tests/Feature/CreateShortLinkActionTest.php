<?php

namespace Tests\Feature;

use App\Actions\ShortLinks\CreateShortLink;
use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateShortLinkActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_short_link(): void
    {
        config(['app.url' => 'http://symfony14.local']);

        $user = User::factory()->create();

        $shortLink = app(CreateShortLink::class)->handle(
            user: $user,
            originalUrl: 'https://example.com/page',
            title: 'Example page',
        );

        $this->assertSame($user->id, $shortLink->user_id);
        $this->assertSame('https://example.com/page', $shortLink->original_url);
        $this->assertSame('Example page', $shortLink->title);
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]{6}$/', $shortLink->short_code);
        $this->assertSame('http://symfony14.local/'.$shortLink->short_code, $shortLink->short_url);
        $this->assertSame(0, $shortLink->clicks_count);
        $this->assertArrayHasKey('short_url', $shortLink->toArray());
    }

    public function test_original_url_is_required(): void
    {
        $this->assertInvalidOriginalUrl('');
    }

    public function test_original_url_must_be_valid_url(): void
    {
        $this->assertInvalidOriginalUrl('not-a-url');
    }

    public function test_generated_short_code_is_unique_for_created_links(): void
    {
        $user = User::factory()->create();

        $first = app(CreateShortLink::class)->handle($user, 'https://example.com/first');
        $second = app(CreateShortLink::class)->handle($user, 'https://example.com/second');

        $this->assertNotSame($first->short_code, $second->short_code);
        $this->assertDatabaseCount('short_links', 2);
    }

    public function test_authenticated_user_can_create_short_link_with_custom_alias(): void
    {
        $user = User::factory()->create();

        $shortLink = app(CreateShortLink::class)->handle(
            user: $user,
            originalUrl: 'https://example.com/page',
            customAlias: 'my-link_1',
        );

        $this->assertSame('my-link_1', $shortLink->short_code);

        $this->get('/my-link_1')
            ->assertRedirect('https://example.com/page');
    }

    public function test_create_page_requires_authentication(): void
    {
        $this->get('/dashboard/short-links/create')
            ->assertRedirect('/dashboard/login');
    }

    public function test_it_rejects_unsafe_or_relative_original_urls(): void
    {
        $user = User::factory()->create();
        $urls = [
            'javascript:alert(1)',
            'data:text/html;base64,PGgxPkJvb208L2gxPg==',
            'file:///etc/passwd',
            '/relative/path',
        ];

        foreach ($urls as $url) {
            try {
                app(CreateShortLink::class)->handle($user, $url);
                $this->fail('Unsafe URL was accepted: '.$url);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('original_url', $exception->errors());
                $this->assertContains('Введите корректный URL.', $exception->errors()['original_url']);
            }
        }

        $this->assertDatabaseCount('short_links', 0);
    }

    public function test_it_rejects_original_url_pointing_to_shortener_domain(): void
    {
        config(['app.url' => 'http://symfony14.local']);

        try {
            app(CreateShortLink::class)->handle(
                user: User::factory()->create(),
                originalUrl: 'http://symfony14.local/abc123',
            );
            $this->fail('Self-domain URL was accepted.');
        } catch (ValidationException $exception) {
            $this->assertContains('Введите корректный URL.', $exception->errors()['original_url']);
        }
    }

    public function test_it_rejects_reserved_and_duplicate_custom_aliases(): void
    {
        $user = User::factory()->create();

        ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/existing',
            'short_code' => 'taken',
        ]);

        foreach (['dashboard', 'taken'] as $alias) {
            try {
                app(CreateShortLink::class)->handle(
                    user: $user,
                    originalUrl: 'https://example.com/page',
                    customAlias: $alias,
                );
                $this->fail('Invalid alias was accepted: '.$alias);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('custom_alias', $exception->errors());
                $this->assertContains('Этот короткий код уже занят.', $exception->errors()['custom_alias']);
            }
        }
    }

    private function assertInvalidOriginalUrl(string $url): void
    {
        try {
            app(CreateShortLink::class)->handle(User::factory()->create(), $url);
            $this->fail('Invalid URL was accepted: '.$url);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('original_url', $exception->errors());
            $this->assertContains('Введите корректный URL.', $exception->errors()['original_url']);
        }
    }
}
