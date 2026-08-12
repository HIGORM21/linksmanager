<?php

namespace Tests\Unit;

use App\Models\Bookmark;
use App\Models\Folder;
use App\Models\Tag;
use App\Models\User;
use App\Services\ExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_exports_netscape_html_with_folders_and_tags(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $user->id]);
        $tag = Tag::factory()->create(['user_id' => $user->id]);
        $bookmark = Bookmark::factory()->create([
            'user_id' => $user->id, 'folder_id' => $folder->id, 'title' => 'Laravel',
        ]);
        $bookmark->tags()->attach($tag);

        $html = app(ExportService::class)->toNetscapeHtml($user);

        $this->assertStringContainsString('<!DOCTYPE NETSCAPE-Bookmark-file-1>', $html);
        $this->assertStringContainsString('Laravel', $html);
        $this->assertStringContainsString('href="'.$bookmark->url.'"', $html);
        $this->assertStringContainsString('TAGS="'.$tag->name.'"', $html);
    }

    public function test_exports_csv(): void
    {
        $user = User::factory()->create();
        $bookmark = Bookmark::factory()->create([
            'user_id' => $user->id, 'title' => 'PHP', 'url' => 'https://php.net',
            'is_favorite' => true, 'is_read_later' => false,
        ]);

        $csv = app(ExportService::class)->toCsv($user);

        $this->assertStringContainsString('url,title,description,tags,folder,is_favorite,is_read_later', $csv);
        $this->assertStringContainsString('https://php.net', $csv);
        $this->assertStringContainsString('PHP', $csv);
    }
}
