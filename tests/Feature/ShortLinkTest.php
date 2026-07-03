<?php

namespace Tests\Feature;

use App\Actions\ShortLinks\TrackShortLinkClick;
use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ShortLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_short_link_redirect_records_click_statistics(): void
    {
        $user = User::factory()->create();

        $shortLink = ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/page',
        ]);

        $this
            ->withHeaders([
                'Referer' => 'https://referrer.example/source',
                'User-Agent' => 'Feature test browser',
            ])
            ->get('/'.$shortLink->short_code)
            ->assertRedirect('https://example.com/page');

        $this->assertSame(1, $shortLink->clicks()->count());
        $click = $shortLink->clicks()->firstOrFail();

        $this->assertNotNull($click->clicked_at);
        $this->assertTrue($click->clicked_at->betweenIncluded(now()->subMinute(), now()->addMinute()));
        $this->assertDatabaseHas('short_links', [
            'id' => $shortLink->id,
            'clicks_count' => 1,
        ]);
        $this->assertNotNull($shortLink->refresh()->last_clicked_at);
        $this->assertDatabaseHas('link_clicks', [
            'short_link_id' => $shortLink->id,
            'ip_address' => '127.0.0.1',
            'referer' => 'https://referrer.example/source',
            'user_agent' => 'Feature test browser',
        ]);
    }

    public function test_clicks_count_matches_click_rows_after_redirects(): void
    {
        $shortLink = ShortLink::query()->create([
            'user_id' => User::factory()->create()->id,
            'original_url' => 'https://example.com/page',
        ]);

        $this->get('/'.$shortLink->short_code)->assertRedirect('https://example.com/page');
        $this->get('/'.$shortLink->short_code)->assertRedirect('https://example.com/page');
        $this->get('/'.$shortLink->short_code)->assertRedirect('https://example.com/page');

        $shortLink->refresh();

        $this->assertSame(3, $shortLink->clicks_count);
        $this->assertSame($shortLink->clicks_count, $shortLink->clicks()->count());
    }

    public function test_inactive_short_link_returns_not_found_without_recording_click(): void
    {
        $user = User::factory()->create();

        $shortLink = ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/page',
            'is_active' => false,
        ]);

        $this->get('/'.$shortLink->short_code)
            ->assertNotFound();

        $this->assertDatabaseHas('short_links', [
            'id' => $shortLink->id,
            'clicks_count' => 0,
        ]);
        $this->assertDatabaseMissing('link_clicks', [
            'short_link_id' => $shortLink->id,
        ]);
    }

    public function test_unknown_short_code_returns_not_found(): void
    {
        $this->get('/missing-code')
            ->assertNotFound();
    }

    public function test_expired_short_link_returns_not_found_without_recording_click(): void
    {
        $user = User::factory()->create();

        $shortLink = ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/page',
            'expires_at' => now()->subMinute(),
        ]);

        $this->get('/'.$shortLink->short_code)
            ->assertNotFound();

        $this->assertDatabaseHas('short_links', [
            'id' => $shortLink->id,
            'clicks_count' => 0,
            'last_clicked_at' => null,
        ]);
        $this->assertDatabaseMissing('link_clicks', [
            'short_link_id' => $shortLink->id,
        ]);
    }

    public function test_deleted_short_link_no_longer_redirects_and_clicks_are_deleted(): void
    {
        $shortLink = ShortLink::query()->create([
            'user_id' => User::factory()->create()->id,
            'original_url' => 'https://example.com/page',
        ]);
        $click = $shortLink->clicks()->create([
            'ip_address' => '127.0.0.1',
            'clicked_at' => now(),
        ]);

        $shortCode = $shortLink->short_code;

        $shortLink->delete();

        $this->assertSoftDeleted('short_links', [
            'id' => $shortLink->id,
        ]);
        $this->assertDatabaseMissing('link_clicks', [
            'id' => $click->id,
        ]);
        $this->get('/'.$shortCode)
            ->assertNotFound();
    }

    public function test_tracking_failure_is_logged_but_visitor_is_still_redirected(): void
    {
        Log::spy();

        $user = User::factory()->create();
        $shortLink = ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/page',
        ]);

        $this->mock(TrackShortLinkClick::class, function ($mock): void {
            $mock->shouldReceive('handle')
                ->once()
                ->andThrow(new RuntimeException('Click log failed'));
        });

        $this->get('/'.$shortLink->short_code)
            ->assertRedirect('https://example.com/page');

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'Failed to track short link click.'
                && $context['short_link_id'] === $shortLink->id
                && $context['short_code'] === $shortLink->short_code);
    }

    public function test_redirect_route_does_not_break_reserved_or_system_paths(): void
    {
        $this->get('/dashboard')
            ->assertRedirect('/dashboard/login');

        $this->get('/livewire/livewire.js')
            ->assertOk();

        $this->get('/storage/missing-file.txt')
            ->assertForbidden();

        $this->get('/admin')
            ->assertNotFound();
    }

    public function test_redirect_route_uses_rate_limiting(): void
    {
        $route = Route::getRoutes()->getByName('short-links.redirect');

        $this->assertContains('throttle:short-links.redirect', $route->gatherMiddleware());
    }
}
