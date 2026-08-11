<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_rename_own_tag(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->put(route('tags.update', $tag), ['name' => 'Laravel'])
            ->assertRedirect(route('tags.index'));

        $this->assertDatabaseHas('tags', ['id' => $tag->id, 'name' => 'Laravel', 'slug' => 'laravel']);
    }

    public function test_user_cannot_rename_other_users_tag(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $tag = Tag::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->put(route('tags.update', $tag), ['name' => 'X'])
            ->assertNotFound();
    }

    public function test_deleting_tag_removes_pivot_but_not_bookmark(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->create(['user_id' => $user->id]);
        $bookmark = Bookmark::factory()->create(['user_id' => $user->id]);
        $bookmark->tags()->attach($tag);

        $this->actingAs($user)
            ->delete(route('tags.destroy', $tag))
            ->assertRedirect(route('tags.index'));

        $this->assertDatabaseMissing('bookmark_tag', ['tag_id' => $tag->id]);
        $this->assertDatabaseHas('bookmarks', ['id' => $bookmark->id]);
    }
}
