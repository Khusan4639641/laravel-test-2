<?php

namespace Tests\Feature;

use App\Filament\Widgets\LastClicksWidget;
use App\Filament\Widgets\TotalClicksWidget;
use App\Filament\Widgets\TotalLinksWidget;
use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class FilamentDashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_total_links_widget_is_scoped_to_authenticated_user(): void
    {
        [$user] = $this->seedWidgetData();

        $this->actingAs($user);

        $stat = $this->firstStat(new TotalLinksWidget);

        $this->assertSame(2, $stat->getValue());
    }

    public function test_total_clicks_widget_sums_only_authenticated_user_links(): void
    {
        [$user] = $this->seedWidgetData();

        $this->actingAs($user);

        $stat = $this->firstStat(new TotalClicksWidget);

        $this->assertSame(8, (int) $stat->getValue());
    }

    public function test_last_clicks_widget_shows_only_authenticated_user_clicks(): void
    {
        [$user, $ownLink, $otherLink] = $this->seedWidgetData();

        $ownLink->clicks()->create([
            'ip_address' => '127.0.0.1',
            'clicked_at' => now(),
        ]);
        $otherLink->clicks()->create([
            'ip_address' => '192.0.2.1',
            'clicked_at' => now()->addSecond(),
        ]);

        $this->actingAs($user);

        $clicks = LastClicksWidget::lastClicksQuery()->get();

        $this->assertCount(1, $clicks);
        $this->assertSame('127.0.0.1', $clicks->first()->ip_address);
    }

    private function firstStat(object $widget): mixed
    {
        $method = new ReflectionMethod($widget, 'getStats');
        $method->setAccessible(true);

        return $method->invoke($widget)[0];
    }

    private function seedWidgetData(): array
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownLink = ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/one',
        ]);
        $ownLink->forceFill(['clicks_count' => 5])->save();

        $secondOwnLink = ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/two',
        ]);
        $secondOwnLink->forceFill(['clicks_count' => 3])->save();

        $otherLink = ShortLink::query()->create([
            'user_id' => $otherUser->id,
            'original_url' => 'https://example.com/other',
        ]);
        $otherLink->forceFill(['clicks_count' => 100])->save();

        return [$user, $ownLink, $otherLink];
    }
}
