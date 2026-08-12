<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Folder;
use App\Models\Tag;
use App\Models\User;
use App\Services\ExportService;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ImportExportRoundTripTest extends TestCase
{
    use RefreshDatabase;

    public function test_exported_csv_can_be_imported_by_another_user(): void
    {
        $owner = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $owner->id, 'name' => 'Dev']);
        $tag = Tag::factory()->create(['user_id' => $owner->id, 'name' => 'php']);
        $bookmark = Bookmark::factory()->create([
            'user_id' => $owner->id,
            'folder_id' => $folder->id,
            'title' => 'PHP Manual',
            'url' => 'https://php.net',
            'is_favorite' => true,
        ]);
        $bookmark->tags()->attach($tag);

        $csv = app(ExportService::class)->toCsv($owner);

        $target = User::factory()->create();
        $path = tempnam(sys_get_temp_dir(), 'exp').'.csv';
        file_put_contents($path, $csv);
        $result = app(ImportService::class)->import($target->id, $path, 'csv');
        unlink($path);

        $this->assertSame(1, $result->imported);
        $this->assertSame(0, $result->errors);
        $this->assertDatabaseHas('bookmarks', ['user_id' => $target->id, 'title' => 'PHP Manual', 'is_favorite' => true]);
        $this->assertDatabaseHas('folders', ['user_id' => $target->id, 'name' => 'Dev']);
        $this->assertTrue($target->bookmarks()->first()->tags->contains(fn ($t) => $t->slug === 'php'));
    }

    public function test_dashboard_shows_import_report_after_sync_job(): void
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->createWithContent('bookmarks.csv', "url,title\nhttps://php.net,PHP\n");

        $this->actingAs($user)->post(route('import.store'), ['file' => $file]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Importação concluída');
    }

    public function test_dashboard_shows_import_error_messages(): void
    {
        $user = User::factory()->create();
        Cache::put("import-result:{$user->id}", [
            'imported' => 0,
            'errors' => 2,
            'messages' => ['Linha 2: URL inválida.', 'Linha 5: URL inválida.'],
        ], now()->addHour());

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2 com erro')
            ->assertSee('Linha 2: URL inválida.')
            ->assertSee('Linha 5: URL inválida.');
    }
}
