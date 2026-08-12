<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'higor@example.com'],
            ['name' => 'higor', 'password' => 'coxinha']
        );

        $trabalho = $user->folders()->firstOrCreate(['parent_id' => null, 'name' => 'Trabalho']);
        $frontend = $user->folders()->firstOrCreate(['parent_id' => $trabalho->id, 'name' => 'Frontend']);
        $backend = $user->folders()->firstOrCreate(['parent_id' => $trabalho->id, 'name' => 'Backend']);
        $pessoal = $user->folders()->firstOrCreate(['parent_id' => null, 'name' => 'Pessoal']);

        $tags = [];
        foreach (['php' => 'PHP', 'laravel' => 'Laravel', 'web' => 'Web', 'estudo' => 'Estudo'] as $slug => $name) {
            $tags[$slug] = $user->tags()->firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $bookmarks = [
            ['url' => 'https://laravel.com', 'title' => 'Laravel', 'description' => 'Framework PHP', 'folder' => $backend, 'tags' => ['laravel', 'php'], 'favorite' => true, 'later' => false],
            ['url' => 'https://php.net', 'title' => 'PHP Manual', 'description' => 'Documentação oficial', 'folder' => $backend, 'tags' => ['php'], 'favorite' => false, 'later' => false],
            ['url' => 'https://github.com', 'title' => 'GitHub', 'description' => 'Repositórios', 'folder' => $backend, 'tags' => ['php', 'laravel'], 'favorite' => true, 'later' => false],
            ['url' => 'https://www.postgresql.org', 'title' => 'PostgreSQL', 'description' => 'Banco de dados', 'folder' => $backend, 'tags' => ['php'], 'favorite' => false, 'later' => true],
            ['url' => 'https://tailwindcss.com', 'title' => 'Tailwind CSS', 'description' => 'Framework de estilos', 'folder' => $frontend, 'tags' => ['web'], 'favorite' => false, 'later' => false],
            ['url' => 'https://vitejs.dev', 'title' => 'Vite', 'description' => 'Build tool', 'folder' => $frontend, 'tags' => ['web'], 'favorite' => true, 'later' => false],
            ['url' => 'https://developer.mozilla.org', 'title' => 'MDN Web Docs', 'description' => 'Referência de web', 'folder' => $pessoal, 'tags' => ['web'], 'favorite' => true, 'later' => false],
            ['url' => 'https://www.freecodecamp.org', 'title' => 'FreeCodeCamp', 'description' => 'Cursos gratuitos', 'folder' => $pessoal, 'tags' => ['estudo'], 'favorite' => false, 'later' => true],
            ['url' => 'https://www.youtube.com', 'title' => 'YouTube', 'description' => null, 'folder' => $pessoal, 'tags' => [], 'favorite' => false, 'later' => false],
            ['url' => 'https://open.spotify.com', 'title' => 'Spotify', 'description' => null, 'folder' => $pessoal, 'tags' => [], 'favorite' => false, 'later' => true],
        ];

        foreach ($bookmarks as $data) {
            $bookmark = $user->bookmarks()->firstOrCreate(
                ['url' => $data['url']],
                [
                    'folder_id' => $data['folder']->id,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'is_favorite' => $data['favorite'],
                    'is_read_later' => $data['later'],
                ]
            );
            $bookmark->tags()->sync(array_map(fn ($slug) => $tags[$slug]->id, $data['tags']));
        }
    }
}
