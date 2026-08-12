<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Folder;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_auth(): void
    {
        $this->get(route('dashboard'))->assertRedirect('/login');
    }

    public function test_dashboard_shows_only_own_bookmarks(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'Mine']);
        Bookmark::factory()->create(['user_id' => $other->id, 'title' => 'Other']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mine')
            ->assertDontSee('Other');
    }

    public function test_search_filters_bookmarks(): void
    {
        $user = User::factory()->create();
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'Laravel docs']);
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'PHP manual']);

        $this->actingAs($user)
            ->get(route('dashboard', ['q' => 'laravel']))
            ->assertOk()
            ->assertSee('Laravel docs')
            ->assertDontSee('PHP manual');
    }

    public function test_favorites_and_read_later_filters(): void
    {
        $user = User::factory()->create();
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'BkmkFav', 'is_favorite' => true]);
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'BkmkNormal']);
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'BkmkLater', 'is_read_later' => true]);

        $this->actingAs($user)->get(route('dashboard', ['favorites' => 1]))
            ->assertSee('BkmkFav')->assertDontSee('BkmkNormal');

        $this->actingAs($user)->get(route('dashboard', ['read_later' => 1]))
            ->assertSee('BkmkLater')->assertDontSee('BkmkFav');
    }

    public function test_filter_by_folder_and_tag(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $user->id]);
        $tag = Tag::factory()->create(['user_id' => $user->id]);
        $inFolder = Bookmark::factory()->create(['user_id' => $user->id, 'folder_id' => $folder->id, 'title' => 'InFolder']);
        $tagged = Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'Tagged']);
        $tagged->tags()->attach($tag);

        $this->actingAs($user)->get(route('dashboard', ['folder' => $folder->id]))
            ->assertSee('InFolder')->assertDontSee('Tagged');

        $this->actingAs($user)->get(route('dashboard', ['tag' => $tag->id]))
            ->assertSee('Tagged')->assertDontSee('InFolder');
    }

    public function test_filter_by_folder_validates_ownership(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $other->id]);
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'Solo']);

        $this->actingAs($user)->get(route('dashboard', ['folder' => $folder->id]))
            ->assertOk()
            ->assertSee('Solo');
    }
}
