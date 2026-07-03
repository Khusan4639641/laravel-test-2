<?php

namespace Tests\Feature;

use App\Filament\Resources\ShortLinkResource;
use App\Filament\Resources\ShortLinkResource\Pages\CreateShortLink;
use App\Filament\Resources\ShortLinkResource\Pages\ListShortLinks;
use App\Filament\Resources\ShortLinkResource\Pages\ViewShortLink;
use App\Filament\Resources\ShortLinkResource\RelationManagers\ClicksRelationManager;
use App\Models\ShortLink;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Tables\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentShortLinkResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('dashboard'));
    }

    public function test_short_link_resource_page_loads_for_authenticated_user(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard/short-links')
            ->assertOk();
    }

    public function test_short_link_resource_is_scoped_to_authenticated_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownLink = ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/own',
        ]);
        $otherLink = ShortLink::query()->create([
            'user_id' => $otherUser->id,
            'original_url' => 'https://example.com/other',
        ]);

        $this->actingAs($user);

        $records = ShortLinkResource::getEloquentQuery()->pluck('id');

        $this->assertTrue($records->contains($ownLink->id));
        $this->assertFalse($records->contains($otherLink->id));
    }

    public function test_short_link_resource_table_shows_only_authenticated_users_links(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownLink = ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/own',
        ]);
        $otherLink = ShortLink::query()->create([
            'user_id' => $otherUser->id,
            'original_url' => 'https://example.com/other',
        ]);

        $this->actingAs($user);

        Livewire::test(ListShortLinks::class)
            ->assertCanSeeTableRecords([$ownLink])
            ->assertCanNotSeeTableRecords([$otherLink]);
    }

    public function test_short_link_resource_create_page_creates_link_for_authenticated_user(): void
    {
        config(['app.url' => 'http://symfony14.local']);

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(CreateShortLink::class)
            ->fillForm([
                'title' => 'Example page',
                'original_url' => 'https://example.com/page',
                'is_active' => true,
            ])
            ->set('data.user_id', $otherUser->id)
            ->call('create')
            ->assertHasNoFormErrors();

        $shortLink = ShortLink::query()->sole();

        $this->assertSame($user->id, $shortLink->user_id);
        $this->assertNotSame($otherUser->id, $shortLink->user_id);
        $this->assertSame('https://example.com/page', $shortLink->original_url);
        $this->assertSame('http://symfony14.local/'.$shortLink->short_code, $shortLink->short_url);
    }

    public function test_user_can_delete_own_link_through_filament_resource(): void
    {
        $shortLink = ShortLink::query()->create([
            'user_id' => User::factory()->create()->id,
            'original_url' => 'https://example.com/page',
        ]);
        $click = $shortLink->clicks()->create([
            'ip_address' => '127.0.0.1',
            'clicked_at' => now(),
        ]);

        $this->actingAs($shortLink->user);

        Livewire::test(ListShortLinks::class)
            ->callTableAction(DeleteAction::class, $shortLink);

        $this->assertSoftDeleted('short_links', [
            'id' => $shortLink->id,
        ]);
        $this->assertDatabaseMissing('link_clicks', [
            'id' => $click->id,
        ]);
    }

    public function test_short_link_view_page_shows_total_clicks(): void
    {
        $shortLink = ShortLink::query()->create([
            'user_id' => User::factory()->create()->id,
            'original_url' => 'https://example.com/page',
        ]);
        $shortLink->forceFill(['clicks_count' => 2])->save();

        $this->actingAs($shortLink->user);

        Livewire::test(ViewShortLink::class, [
            'record' => $shortLink->getRouteKey(),
        ])
            ->assertSuccessful()
            ->assertSee('Всего кликов')
            ->assertSee('2');
    }

    public function test_clicks_relation_manager_lists_click_ip_and_clicked_at_for_link(): void
    {
        $shortLink = ShortLink::query()->create([
            'user_id' => User::factory()->create()->id,
            'original_url' => 'https://example.com/page',
        ]);
        $otherLink = ShortLink::query()->create([
            'user_id' => User::factory()->create()->id,
            'original_url' => 'https://example.com/other',
        ]);
        $clickedAt = now()->setMicrosecond(0);
        $click = $shortLink->clicks()->create([
            'ip_address' => '203.0.113.10',
            'user_agent' => 'Feature test browser',
            'clicked_at' => $clickedAt,
        ]);
        $otherClick = $otherLink->clicks()->create([
            'ip_address' => '198.51.100.25',
            'clicked_at' => $clickedAt->copy()->addMinute(),
        ]);

        $this->actingAs($shortLink->user);

        Livewire::test(ClicksRelationManager::class, [
            'ownerRecord' => $shortLink,
            'pageClass' => ViewShortLink::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$click])
            ->assertCanNotSeeTableRecords([$otherClick])
            ->assertSee('203.0.113.10')
            ->assertSee($clickedAt->format('Y-m-d H:i:s'));
    }
}
