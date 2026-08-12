<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_download_html_export(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('export.html'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertSee('NETSCAPE-Bookmark-file-1');
    }

    public function test_user_can_download_csv_export(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('export.csv'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertSee('url,title,description');
    }
}
