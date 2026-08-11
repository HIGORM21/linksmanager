<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Folder;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_owns_its_bookmarks_folders_and_tags(): void
    {
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Dev']);
        $tag = Tag::create(['user_id' => $user->id, 'name' => 'php', 'slug' => 'php']);
        $bookmark = Bookmark::create([
            'user_id' => $user->id,
            'folder_id' => $folder->id,
            'url' => 'https://example.com',
            'title' => 'Example',
        ]);
        $bookmark->tags()->attach($tag);

        $this->assertTrue($user->bookmarks->contains($bookmark));
        $this->assertTrue($user->folders->contains($folder));
        $this->assertTrue($user->tags->contains($tag));
        $this->assertTrue($bookmark->tags->contains($tag));
        $this->assertEquals($folder->id, $bookmark->folder->id);
    }

    public function test_nested_folders(): void
    {
        $user = User::factory()->create();
        $parent = Folder::create(['user_id' => $user->id, 'name' => 'Parent']);
        $child = Folder::create(['user_id' => $user->id, 'parent_id' => $parent->id, 'name' => 'Child']);

        $this->assertTrue($parent->children->contains($child));
        $this->assertEquals($parent->id, $child->parent->id);
    }

    public function test_deleting_user_cascades(): void
    {
        $user = User::factory()->create();
        Folder::create(['user_id' => $user->id, 'name' => 'A']);
        Tag::create(['user_id' => $user->id, 'name' => 't', 'slug' => 't']);
        Bookmark::create(['user_id' => $user->id, 'url' => 'https://a.com', 'title' => 'A']);

        $user->delete();

        $this->assertDatabaseMissing('folders', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('tags', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('bookmarks', ['user_id' => $user->id]);
    }
}
