<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookmarkToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_favorite(): void
    {
        $user = User::factory()->create();
        $bookmark = Bookmark::factory()->create(['user_id' => $user->id, 'is_favorite' => false]);

        $this->actingAs($user)->post(route('bookmarks.toggle-favorite', $bookmark));
        $this->assertDatabaseHas('bookmarks', ['id' => $bookmark->id, 'is_favorite' => true]);

        $this->actingAs($user)->post(route('bookmarks.toggle-favorite', $bookmark));
        $this->assertDatabaseHas('bookmarks', ['id' => $bookmark->id, 'is_favorite' => false]);
    }

    public function test_toggle_read_later(): void
    {
        $user = User::factory()->create();
        $bookmark = Bookmark::factory()->create(['user_id' => $user->id, 'is_read_later' => false]);

        $this->actingAs($user)->post(route('bookmarks.toggle-read-later', $bookmark));
        $this->assertDatabaseHas('bookmarks', ['id' => $bookmark->id, 'is_read_later' => true]);

        $this->actingAs($user)->post(route('bookmarks.toggle-read-later', $bookmark));
        $this->assertDatabaseHas('bookmarks', ['id' => $bookmark->id, 'is_read_later' => false]);
    }

    public function test_user_cannot_toggle_other_users_bookmark(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $bookmark = Bookmark::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->post(route('bookmarks.toggle-favorite', $bookmark))
            ->assertNotFound();
    }
}
