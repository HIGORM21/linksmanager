<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private function writeTemp(string $contents, string $ext): string
    {
        $path = tempnam(sys_get_temp_dir(), 'imp').'.'.$ext;
        file_put_contents($path, $contents);

        return $path;
    }

    public function test_imports_netscape_html_with_nested_folders(): void
    {
        $user = User::factory()->create();
        $html = <<<'HTML'
<!DOCTYPE NETSCAPE-Bookmark-file-1>
<DL><p>
    <DT><H3>Dev</H3>
    <DL><p>
        <DT><A HREF="https://laravel.com" ADD_DATE="123" TAGS="php,frameworks">Laravel</A>
    </DL><p>
    <DT><A HREF="https://php.net">PHP</A>
</DL><p>
HTML;

        $result = app(ImportService::class)->import($user->id, $this->writeTemp($html, 'html'), 'html');

        $this->assertSame(2, $result->imported);
        $this->assertSame(0, $result->errors);
        $this->assertDatabaseHas('folders', ['user_id' => $user->id, 'name' => 'Dev', 'parent_id' => null]);
        $this->assertDatabaseHas('bookmarks', ['user_id' => $user->id, 'title' => 'Laravel']);
        $this->assertDatabaseHas('bookmarks', ['user_id' => $user->id, 'title' => 'PHP']);
        $bookmark = $user->bookmarks()->where('title', 'Laravel')->first();
        $this->assertNotNull($bookmark->folder);
        $this->assertTrue($bookmark->tags->contains(fn ($t) => $t->slug === 'php'));
    }

    public function test_imports_csv(): void
    {
        $user = User::factory()->create();
        $csv = "url,title,description,tags,folder,is_favorite,is_read_later\n"
            ."https://php.net,PHP,Manual,backend,Root,0,1\n"
            ."not-a-url,Broken,,,,\n";

        $result = app(ImportService::class)->import($user->id, $this->writeTemp($csv, 'csv'), 'csv');

        $this->assertSame(1, $result->imported);
        $this->assertSame(1, $result->errors);
        $this->assertDatabaseHas('bookmarks', ['user_id' => $user->id, 'title' => 'PHP', 'is_read_later' => true]);
    }

    public function test_import_creates_folder_from_path(): void
    {
        $user = User::factory()->create();
        $csv = "url,title,tags,folder\nhttps://a.com,A,,Pai/Filho\n";

        app(ImportService::class)->import($user->id, $this->writeTemp($csv, 'csv'), 'csv');

        $parent = $user->folders()->where('name', 'Pai')->whereNull('parent_id')->first();
        $this->assertNotNull($parent);
        $this->assertDatabaseHas('folders', ['user_id' => $user->id, 'name' => 'Filho', 'parent_id' => $parent->id]);
    }
}
