<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Folder;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookmarkControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_bookmark_with_folder_and_tags(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $user->id]);
        $tag = Tag::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('bookmarks.store'), [
            'url' => 'https://laravel.com',
            'title' => 'Laravel',
            'description' => 'Site oficial',
            'folder_id' => $folder->id,
            'tags' => 'php,nova-tag',
            'is_favorite' => '1',
            'is_read_later' => '1',
        ])->assertRedirect(route('dashboard'));

        $bookmark = $user->bookmarks()->first();
        $this->assertNotNull($bookmark);
        $this->assertEquals('https://laravel.com', $bookmark->url);
        $this->assertTrue($bookmark->is_favorite);
        $this->assertTrue($bookmark->is_read_later);
        $this->assertTrue($bookmark->tags->contains(fn ($t) => $t->slug === 'php'));
        $this->assertDatabaseHas('tags', ['user_id' => $user->id, 'slug' => 'nova-tag']);
    }

    public function test_user_can_update_and_delete_own_bookmark(): void
    {
        $user = User::factory()->create();
        $bookmark = Bookmark::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->put(route('bookmarks.update', $bookmark), [
                'url' => 'https://php.net',
                'title' => 'PHP',
                'description' => null,
                'folder_id' => null,
                'tags' => 'laravel',
            ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('bookmarks', ['id' => $bookmark->id, 'url' => 'https://php.net', 'title' => 'PHP']);

        $this->actingAs($user)
            ->delete(route('bookmarks.destroy', $bookmark))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('bookmarks', ['id' => $bookmark->id]);
    }

    public function test_user_cannot_edit_other_users_bookmark(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $bookmark = Bookmark::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->put(route('bookmarks.update', $bookmark), [
                'url' => 'https://x.com',
                'title' => 'X',
                'tags' => '',
            ])
            ->assertNotFound();
    }

    public function test_url_is_required_and_valid(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('bookmarks.store'), [
                'url' => 'not-a-url',
                'title' => 'X',
                'tags' => '',
            ])
            ->assertSessionHasErrors('url');
    }
}
