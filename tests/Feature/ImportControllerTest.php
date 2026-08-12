<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_import_csv_file(): void
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->createWithContent(
            'bookmarks.csv',
            "url,title\nhttps://php.net,PHP\n"
        );

        $this->actingAs($user)
            ->post(route('import.store'), ['file' => $file])
            ->assertRedirect(route('import.show'));

        $this->assertDatabaseHas('bookmarks', ['user_id' => $user->id, 'title' => 'PHP']);
    }

    public function test_import_requires_file(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('import.store'))
            ->assertSessionHasErrors('file');
    }
}
