<?php

namespace Tests\Feature;

use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShortLinkPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_own_short_link(): void
    {
        $user = User::factory()->create();
        $shortLink = ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/page',
        ]);

        $this->assertTrue($user->can('viewAny', ShortLink::class));
        $this->assertTrue($user->can('create', ShortLink::class));
        $this->assertTrue($user->can('view', $shortLink));
        $this->assertTrue($user->can('update', $shortLink));
        $this->assertTrue($user->can('delete', $shortLink));
        $this->assertFalse($user->can('restore', $shortLink));
        $this->assertFalse($user->can('forceDelete', $shortLink));
    }

    public function test_user_cannot_manage_another_users_short_link(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $shortLink = ShortLink::query()->create([
            'user_id' => $otherUser->id,
            'original_url' => 'https://example.com/page',
        ]);

        $this->assertFalse($user->can('view', $shortLink));
        $this->assertFalse($user->can('update', $shortLink));
        $this->assertFalse($user->can('delete', $shortLink));
    }

    public function test_filament_direct_access_to_another_users_link_is_forbidden(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $shortLink = ShortLink::query()->create([
            'user_id' => $otherUser->id,
            'original_url' => 'https://example.com/page',
        ]);

        $this->actingAs($user)
            ->get('/dashboard/short-links/'.$shortLink->id)
            ->assertForbidden();

        $this->actingAs($user)
            ->get('/dashboard/short-links/'.$shortLink->id.'/edit')
            ->assertForbidden();
    }

    public function test_user_cannot_see_another_users_click_statistics(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $shortLink = ShortLink::query()->create([
            'user_id' => $otherUser->id,
            'original_url' => 'https://example.com/page',
        ]);
        $shortLink->clicks()->create([
            'ip_address' => '203.0.113.77',
            'clicked_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/dashboard/short-links/'.$shortLink->id)
            ->assertForbidden()
            ->assertDontSee('203.0.113.77');
    }
}
