<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FolderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_root_and_nested_folders(): void
    {
        $user = User::factory()->create();
        $parent = Folder::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post(route('folders.store'), ['name' => 'Filho', 'parent_id' => $parent->id])
            ->assertRedirect(route('folders.index'));

        $this->assertDatabaseHas('folders', [
            'user_id' => $user->id,
            'parent_id' => $parent->id,
            'name' => 'Filho',
        ]);
    }

    public function test_user_cannot_create_folder_in_other_users_parent(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->post(route('folders.store'), ['name' => 'X', 'parent_id' => $folder->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_deleting_folder_promotes_children_and_bookmarks_to_parent(): void
    {
        $user = User::factory()->create();
        $parent = Folder::factory()->create(['user_id' => $user->id, 'parent_id' => null]);
        $child = Folder::factory()->create(['user_id' => $user->id, 'parent_id' => $parent->id]);
        $bookmark = Bookmark::factory()->create([
            'user_id' => $user->id,
            'folder_id' => $parent->id,
        ]);

        $this->actingAs($user)
            ->delete(route('folders.destroy', $parent))
            ->assertRedirect(route('folders.index'));

        $this->assertDatabaseMissing('folders', ['id' => $parent->id]);
        $this->assertDatabaseHas('folders', ['id' => $child->id, 'parent_id' => null]);
        $this->assertDatabaseHas('bookmarks', ['id' => $bookmark->id, 'folder_id' => null]);
    }

    public function test_user_cannot_delete_other_users_folder(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->delete(route('folders.destroy', $folder))
            ->assertNotFound();
    }

    public function test_user_can_rename_own_folder(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $user->id, 'name' => 'Antigo']);

        $this->actingAs($user)
            ->put(route('folders.update', $folder), ['name' => 'Novo', 'parent_id' => null])
            ->assertRedirect(route('folders.index'));

        $this->assertDatabaseHas('folders', ['id' => $folder->id, 'name' => 'Novo']);
    }
}
