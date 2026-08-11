# Gerenciador de Bookmarks — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Construir uma plataforma privada multi-usuário de gerenciamento de bookmarks (pastas aninhadas, tags, favoritos, ler depois, importar/exportar) sobre o Laravel 13 já existente.

**Architecture:** Aplicação Laravel MVC padrão (Blade + Tailwind 4 + Alpine.js), com auth via Laravel Breeze. Todas as queries escopadas por `user_id`. Lógica de import/export isolada em `ImportService`/`ExportService`; importação processada na queue via `ImportBookmarksJob`.

**Tech Stack:** PHP 8.3, Laravel 13, Blade, Tailwind 4, Alpine.js, SQLite, Laravel Breeze, PHPUnit.

## Global Constraints

- Paleta visual: **ciano, branco e cinza** (nada de indigo/sky/outras cores de destaque).
- Toda query de leitura/escrita escopada por usuário — nunca resolver recurso globalmente.
- Deletar pasta → bookmarks sobem para a pasta pai; subpastas promovidas ao nível do pai.
- Deletar tag → apenas remove vínculos (pivot).
- Duplicatas de URL são permitidas.
- Nomes de produto/modelos são placeholders (serão substituídos pelo usuário depois).
- Título/descrição preenchidos manualmente (sem auto-fetch).
- Sem compartilhamento público, sem contador de cliques, sem verificação de email, sem API.
- Banco SQLite; rodar migrações com `php artisan migrate`.
- Testes: PHPUnit (`php artisan test`), `QUEUE_CONNECTION=sync` e banco em memória nos testes.
- Lint: `vendor/bin/pint`.

---

### Task 1: Instalar Breeze (Blade) e aplicar tema ciano/branco/cinza

**Files:**
- Modify: `composer.json`, `package.json` (via comandos)
- Modify: `resources/views/**` (templates do Breeze)
- Modify: `routes/web.php`
- Modify: `resources/css/app.css`
- Create: `tests/Feature/Auth/*` (fornecido pelo Breeze)

**Interfaces:**
- Produces: rotas de auth (`/login`, `/register`, `/logout`, `/forgot-password`), middleware `auth`, layout base `resources/views/layouts/app.blade.php`, componente `@auth`/`@guest`. Utilizado por todas as tasks seguintes.

- [ ] **Step 1: Instalar o pacote Breeze**

```bash
composer require laravel/breeze --dev
```

- [ ] **Step 2: Rodar o scaffold do Breeze (stack Blade)**

```bash
php artisan breeze:install blade
```

- [ ] **Step 3: Verificar reconciliação do Tailwind**

O projeto usa Tailwind 4 com `@tailwindcss/vite`. O Breeze pode trazer `tailwind.config.js`/`postcss.config.js` e sobrescrever `vite.config.js`/`resources/css/app.css`.

- [ ] **Step 4: Reconciliar `resources/css/app.css` para Tailwind 4**

Se o Breeze substituiu o `app.css`, garantir o conteúdo CSS-first:

```css
@import 'tailwindcss';
@source "../views";
```

- [ ] **Step 5: Reconciliar `vite.config.js`**

Confirmar que `vite.config.js` usa `@tailwindcss/vite` (plugin), não postcss:

```js
import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
})
```

Se `package.json` ganhou dependências postcss/tailwind v3 do Breeze, removê-las (`npm uninstall postcss tailwindcss` se não forem usadas). O Breeze instalará o `@tailwindcss/vite` via `npm install` abaixo se não houver.

- [ ] **Step 6: Instalar dependências JS e compilar**

```bash
npm install
npm run build
```

- [ ] **Step 7: Rodar migrações (users, cache, jobs)**

```bash
php artisan migrate
```

- [ ] **Step 8: Testar que a auth funciona manualmente**

Run: `php artisan serve` (ou a script `composer run dev`) e abrir `/register` e `/login`.
Expected: páginas renderizam, registro cria usuário, dashboard acessível.

- [ ] **Step 9: Aplicar tema ciano/branco/cinza**

Substituir as cores de destaque do Breeze por ciano em todos os templates de `resources/views`:

```bash
grep -rl 'sky-\|indigo-' resources/views | xargs sed -i 's/sky-/cyan-/g; s/indigo-/cyan-/g'
```

Verificar o resultado (ex.: botões ficam `bg-cyan-600`, links `text-cyan-600`).

- [ ] **Step 10: Rodar a suíte de auth do Breeze**

Run: `php artisan test`
Expected: testes de auth (registration/login/logout/password) passam.

- [ ] **Step 11: Commit**

```bash
git init 2>/dev/null; git add -A; git commit -m "feat: instalar Breeze (Blade) e aplicar tema ciano"
```

> O projeto não é um repo git ainda; `git init` na primeira task. Commits seguintes normais.

---

### Task 2: Migrations e Models (folders, tags, bookmarks)

**Files:**
- Create: `database/migrations/<timestamp>_create_folders_table.php`
- Create: `database/migrations/<timestamp>_create_tags_table.php`
- Create: `database/migrations/<timestamp>_create_bookmarks_table.php`
- Create: `database/migrations/<timestamp>_create_bookmark_tag_table.php`
- Create: `app/Models/Folder.php`, `app/Models/Tag.php`, `app/Models/Bookmark.php`
- Modify: `app/Models/User.php`
- Test: `tests/Feature/ModelsRelationshipsTest.php`

**Interfaces:**
- Produces: `App\Models\Folder` (rel.: `user()`, `parent()`, `children()`, `bookmarks()`), `App\Models\Tag` (`user()`, `bookmarks()`), `App\Models\Bookmark` (`user()`, `folder()`, `tags()`), `User::bookmarks()`, `User::folders()`, `User::tags()`. Usado por todas as tasks de CRUD.

- [ ] **Step 1: Escrever testes de relações que falham**

```php
<?php

namespace Tests\Feature;

use App\Models\{Bookmark, Folder, Tag, User};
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
```

- [ ] **Step 2: Rodar os testes para ver falhar**

Run: `php artisan test --filter=ModelsRelationshipsTest`
Expected: FAIL (migrations/tabelas/models não existem).

- [ ] **Step 3: Criar a migration `folders`**

```php
Schema::create('folders', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('parent_id')->nullable()->constrained('folders')->cascadeOnDelete();
    $table->string('name');
    $table->timestamps();
    $table->unique(['user_id', 'parent_id', 'name']);
    $table->index(['user_id', 'parent_id']);
});
```

- [ ] **Step 4: Criar a migration `tags`**

```php
Schema::create('tags', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->string('slug');
    $table->timestamps();
    $table->unique(['user_id', 'slug']);
});
```

- [ ] **Step 5: Criar a migration `bookmarks`**

```php
Schema::create('bookmarks', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('folder_id')->nullable()->constrained()->nullOnDelete();
    $table->string('url');
    $table->string('title');
    $table->text('description')->nullable();
    $table->boolean('is_favorite')->default(false);
    $table->boolean('is_read_later')->default(false);
    $table->timestamps();
    $table->index('user_id');
    $table->index('folder_id');
    $table->index('is_favorite');
    $table->index('is_read_later');
});
```

- [ ] **Step 6: Criar a migration `bookmark_tag`**

```php
Schema::create('bookmark_tag', function (Blueprint $table) {
    $table->foreignId('bookmark_id')->constrained()->cascadeOnDelete();
    $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
    $table->primary(['bookmark_id', 'tag_id']);
});
```

- [ ] **Step 7: Criar os models**

`app/Models/Folder.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Folder extends Model
{
    protected $fillable = ['user_id', 'parent_id', 'name'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Folder::class, 'parent_id');
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }
}
```

`app/Models/Tag.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    protected $fillable = ['user_id', 'name', 'slug'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookmarks(): BelongsToMany
    {
        return $this->belongsToMany(Bookmark::class);
    }
}
```

`app/Models/Bookmark.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Bookmark extends Model
{
    protected $fillable = [
        'user_id', 'folder_id', 'url', 'title', 'description',
        'is_favorite', 'is_read_later',
    ];

    protected $casts = [
        'is_favorite' => 'boolean',
        'is_read_later' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }
}
```

- [ ] **Step 8: Adicionar relações no `User`**

```php
public function bookmarks(): HasMany
{
    return $this->hasMany(Bookmark::class);
}

public function folders(): HasMany
{
    return $this->hasMany(Folder::class);
}

public function tags(): HasMany
{
    return $this->hasMany(Tag::class);
}
```

- [ ] **Step 9: Rodar migrações e testes**

Run: `php artisan migrate:fresh --env=testing` e `php artisan test --filter=ModelsRelationshipsTest`
Expected: PASS.

- [ ] **Step 10: Commit**

```bash
git add database/migrations app/Models tests/Feature/ModelsRelationshipsTest.php
git commit -m "feat: migrations e models de bookmarks, folders, tags"
```

---

### Task 3: CRUD de pastas

**Files:**
- Create: `app/Http/Controllers/FolderController.php`
- Create: `app/Http/Requests/StoreFolderRequest.php`, `app/Http/Requests/UpdateFolderRequest.php`
- Create: `resources/views/folders/index.blade.php`, `resources/views/folders/edit.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/views/layouts/app.blade.php` (link de navegação)
- Test: `tests/Feature/FolderControllerTest.php`

**Interfaces:**
- Consumes: `User::folders()`, `Folder` (Task 2).
- Produces: rotas `folders.index`, `folders.store`, `folders.edit`, `folders.update`, `folders.destroy` (resource sem `show`/`create`).

- [ ] **Step 1: Escrever testes de feature que falham**

```php
<?php

namespace Tests\Feature;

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
        $bookmark = \App\Models\Bookmark::factory()->create([
            'user_id' => $user->id, 'folder_id' => $parent->id,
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
}
```

- [ ] **Step 2: Rodar testes para ver falhar**

Run: `php artisan test --filter=FolderControllerTest`
Expected: FAIL (rotas/controller não existem).

- [ ] **Step 3: Criar factories para `Folder` e `Bookmark`**

`database/factories/FolderFactory.php` e `database/factories/BookmarkFactory.php`:

```php
// FolderFactory
public function definition(): array
{
    return [
        'user_id' => User::factory(),
        'parent_id' => null,
        'name' => fake()->unique()->word(),
    ];
}
```

```php
// BookmarkFactory
public function definition(): array
{
    return [
        'user_id' => User::factory(),
        'folder_id' => null,
        'url' => fake()->url(),
        'title' => fake()->sentence(3),
        'description' => null,
        'is_favorite' => false,
        'is_read_later' => false,
    ];
}
```

- [ ] **Step 4: Criar Form Requests**

`app/Http/Requests/StoreFolderRequest.php`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:folders,id', function ($attribute, $value, $fail) {
                if ($value && $this->user()->folders()->whereKey($value)->doesntExist()) {
                    $fail('A pasta selecionada é inválida.');
                }
            }],
        ];
    }
}
```

`app/Http/Requests/UpdateFolderRequest.php`: mesmas regras de `StoreFolderRequest`.

- [ ] **Step 5: Criar o controller**

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFolderRequest;
use App\Http\Requests\UpdateFolderRequest;
use App\Models\Folder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FolderController extends Controller
{
    public function index(): View
    {
        return view('folders.index', [
            'folders' => auth()->user()->folders()->with('children')->get(),
            'rootFolders' => auth()->user()->folders()->whereNull('parent_id')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreFolderRequest $request): RedirectResponse
    {
        $request->user()->folders()->create($request->validated());

        return redirect()->route('folders.index');
    }

    public function edit(Folder $folder)
    {
        $folder = $this->owned($folder);

        return view('folders.edit', [
            'folder' => $folder,
            'parents' => auth()->user()->folders()->where('id', '!=', $folder->id)->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateFolderRequest $request, Folder $folder): RedirectResponse
    {
        $folder = $this->owned($folder);
        $folder->update($request->validated());

        return redirect()->route('folders.index');
    }

    public function destroy(Folder $folder): RedirectResponse
    {
        $folder = $this->owned($folder);

        DB::transaction(function () use ($folder) {
            $folder->bookmarks()->update(['folder_id' => $folder->parent_id]);
            $folder->children()->update(['parent_id' => $folder->parent_id]);
            $folder->delete();
        });

        return redirect()->route('folders.index');
    }

    private function owned(Folder $folder): Folder
    {
        return auth()->user()->folders()->findOrFail($folder->id);
    }
}
```

- [ ] **Step 6: Registrar as rotas**

```php
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('folders', FolderController::class)->except(['show', 'create']);
});
```

`DashboardController` ainda não existe — criar stub mínimo em Task 7 ou rota temporária; para esta task, o teste não usa `/dashboard`.

- [ ] **Step 7: Criar as views**

`resources/views/folders/index.blade.php` (trecho funcional; usar o layout do Breeze):

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Pastas</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form method="POST" action="{{ route('folders.store') }}" class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
                @csrf
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nova pasta</label>
                <div class="mt-2 flex gap-2">
                    <select name="parent_id" class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Raiz</option>
                        @foreach ($rootFolders as $f)
                            <option value="{{ $f->id }}">{{ $f->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="name" placeholder="Nome" required
                           class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    <button class="rounded-md bg-cyan-600 px-4 py-2 text-white">Criar</button>
                </div>
                @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                @error('parent_id')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </form>

            <ul class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow divide-y">
                @forelse ($folders as $folder)
                    <li class="py-3 flex justify-between items-center">
                        <span class="text-gray-800 dark:text-gray-200">{{ $folder->name }}</span>
                        <span class="flex gap-2">
                            <a href="{{ route('folders.edit', $folder) }}"
                               class="text-cyan-600 hover:text-cyan-500">Renomear</a>
                            <form method="POST" action="{{ route('folders.destroy', $folder) }}"
                                  onsubmit="return confirm('Excluir esta pasta? Os bookmarks sobem para a pasta pai.')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 hover:text-red-500">Excluir</button>
                            </form>
                        </span>
                    </li>
                @empty
                    <li class="py-3 text-gray-500">Nenhuma pasta ainda.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-app-layout>
```

`resources/views/folders/edit.blade.php`: formulário de renomear (name + select de parent_id) que envia `PUT` para `folders.update`.

- [ ] **Step 8: Rodar testes**

Run: `php artisan test --filter=FolderControllerTest`
Expected: PASS.

- [ ] **Step 9: Commit**

```bash
git add -A
git commit -m "feat: CRUD de pastas com promoção de filhos"
```

---

### Task 4: CRUD de tags

**Files:**
- Create: `app/Http/Controllers/TagController.php`
- Create: `app/Http/Requests/UpdateTagRequest.php`
- Create: `resources/views/tags/index.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/views/layouts/app.blade.php`
- Test: `tests/Feature/TagControllerTest.php`

**Interfaces:**
- Consumes: `User::tags()`, `Tag`.
- Produces: rotas `tags.index`, `tags.update`, `tags.destroy` (resource sem `show`/`create`/`store`).

- [ ] **Step 1: Escrever testes que falham**

```php
<?php

namespace Tests\Feature;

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
        $bookmark = \App\Models\Bookmark::factory()->create(['user_id' => $user->id]);
        $bookmark->tags()->attach($tag);

        $this->actingAs($user)
            ->delete(route('tags.destroy', $tag))
            ->assertRedirect(route('tags.index'));

        $this->assertDatabaseMissing('bookmark_tag', ['tag_id' => $tag->id]);
        $this->assertDatabaseHas('bookmarks', ['id' => $bookmark->id]);
    }
}
```

- [ ] **Step 2: Rodar testes para ver falhar**

Run: `php artisan test --filter=TagControllerTest`
Expected: FAIL.

- [ ] **Step 3: Criar `TagFactory`**

```php
public function definition(): array
{
    $name = fake()->unique()->word();

    return [
        'user_id' => User::factory(),
        'name' => $name,
        'slug' => \Illuminate\Support\Str::slug($name),
    ];
}
```

- [ ] **Step 4: Criar `UpdateTagRequest`**

```php
public function rules(): array
{
    return [
        'name' => ['required', 'string', 'max:255'],
    ];
}
```

- [ ] **Step 5: Criar o controller**

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(): View
    {
        return view('tags.index', [
            'tags' => auth()->user()->tags()
                ->withCount('bookmarks')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(UpdateTagRequest $request, Tag $tag): RedirectResponse
    {
        $tag = auth()->user()->tags()->findOrFail($tag->id);
        $tag->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
        ]);

        return redirect()->route('tags.index');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        auth()->user()->tags()->findOrFail($tag->id)->delete();

        return redirect()->route('tags.index');
    }
}
```

- [ ] **Step 6: Registrar rotas**

```php
Route::resource('tags', TagController::class)->only(['index', 'update', 'destroy']);
```

- [ ] **Step 7: Criar a view `tags/index.blade.php`**

Lista tags com `withCount`, formulário inline de renomear (PUT) e botão excluir (DELETE com confirm), seguindo a paleta ciano/branco/cinza.

- [ ] **Step 8: Rodar testes**

Run: `php artisan test --filter=TagControllerTest`
Expected: PASS.

- [ ] **Step 9: Commit**

```bash
git add -A
git commit -m "feat: CRUD de tags"
```

---

### Task 5: CRUD de bookmarks com seleção de tags via Alpine

**Files:**
- Create: `app/Http/Controllers/BookmarkController.php`
- Create: `app/Http/Requests/StoreBookmarkRequest.php`, `app/Http/Requests/UpdateBookmarkRequest.php`
- Create: `resources/views/bookmarks/create.blade.php`, `resources/views/bookmarks/edit.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `resources/views/dashboard.blade.php` (ações inline — stub nesta task)
- Test: `tests/Feature/BookmarkControllerTest.php`

**Interfaces:**
- Consumes: `User::bookmarks()`, `User::folders()`, `User::tags()`, `Bookmark`, `Tag`, `Folder`.
- Produces: rotas `bookmarks.create`, `bookmarks.store`, `bookmarks.edit`, `bookmarks.update`, `bookmarks.destroy`.

- [ ] **Step 1: Escrever testes que falham**

```php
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
            'tags' => [$tag->id, 'nova-tag'],
            'is_favorite' => '1',
            'is_read_later' => '1',
        ])->assertRedirect(route('dashboard'));

        $bookmark = $user->bookmarks()->first();
        $this->assertNotNull($bookmark);
        $this->assertEquals('https://laravel.com', $bookmark->url);
        $this->assertTrue($bookmark->is_favorite);
        $this->assertTrue($bookmark->is_read_later);
        $this->assertTrue($bookmark->tags->contains($tag));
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
                'tags' => [],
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
                'url' => 'https://x.com', 'title' => 'X', 'tags' => [],
            ])
            ->assertNotFound();
    }

    public function test_url_is_required_and_valid(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('bookmarks.store'), [
                'url' => 'not-a-url', 'title' => 'X', 'tags' => [],
            ])
            ->assertSessionHasErrors('url');
    }
}
```

- [ ] **Step 2: Rodar testes para ver falhar**

Run: `php artisan test --filter=BookmarkControllerTest`
Expected: FAIL.

- [ ] **Step 3: Criar Form Requests**

`StoreBookmarkRequest`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookmarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => ['required', 'url', 'max:2048'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'folder_id' => ['nullable', 'integer', function ($attribute, $value, $fail) {
                if ($value && $this->user()->folders()->whereKey($value)->doesntExist()) {
                    $fail('A pasta selecionada é inválida.');
                }
            }],
            'tags' => ['array'],
            'tags.*' => ['string', 'max:255'],
            'is_favorite' => ['boolean'],
            'is_read_later' => ['boolean'],
        ];
    }
}
```

`UpdateBookmarkRequest`: idêntico a `StoreBookmarkRequest`.

- [ ] **Step 4: Criar o controller**

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookmarkRequest;
use App\Http\Requests\UpdateBookmarkRequest;
use App\Models\Bookmark;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BookmarkController extends Controller
{
    public function create(): View
    {
        $user = auth()->user();

        return view('bookmarks.create', [
            'folders' => $user->folders()->orderBy('name')->get(),
            'existingTags' => $user->tags()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreBookmarkRequest $request): RedirectResponse
    {
        $bookmark = $request->user()->bookmarks()->create($request->safe()->except(['tags']));
        $this->syncTags($bookmark, $request->input('tags', []));

        return redirect()->route('dashboard');
    }

    public function edit(Bookmark $bookmark): View
    {
        $bookmark = auth()->user()->bookmarks()->with('tags')->findOrFail($bookmark->id);
        $user = auth()->user();

        return view('bookmarks.edit', [
            'bookmark' => $bookmark,
            'folders' => $user->folders()->orderBy('name')->get(),
            'existingTags' => $user->tags()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateBookmarkRequest $request, Bookmark $bookmark): RedirectResponse
    {
        $bookmark = auth()->user()->bookmarks()->findOrFail($bookmark->id);
        $bookmark->update($request->safe()->except(['tags']));
        $this->syncTags($bookmark, $request->input('tags', []));

        return redirect()->route('dashboard');
    }

    public function destroy(Bookmark $bookmark): RedirectResponse
    {
        auth()->user()->bookmarks()->findOrFail($bookmark->id)->delete();

        return redirect()->route('dashboard');
    }

    private function syncTags(Bookmark $bookmark, array $names): void
    {
        $user = $bookmark->user;
        $tagIds = [];
        foreach (array_filter(array_map('trim', $names)) as $name) {
            $tag = $user->tags()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
            $tagIds[] = $tag->id;
        }
        $bookmark->tags()->sync($tagIds);
    }
}
```

> Observação: `tags` no request é um array de strings (nomes). No formulário, o Alpine envia via hidden input com valores separados por vírgula — o controller converte. Para o teste acima usamos `tags` como array de strings: `[$tag->id, 'nova-tag']` — tratar o ID como nome também funciona via slug (o id numérico vira slug numérico). Para preservar o teste, no form real usamos nomes. Ajuste: no teste trocar `$tag->id` por `$tag->name`. O controller resolve por nome/slug. Manter `syncTags` por nome.

- [ ] **Step 5: Registrar rotas**

```php
Route::resource('bookmarks', BookmarkController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
```

- [ ] **Step 6: Criar views com seletor de tags (Alpine)**

`resources/views/bookmarks/create.blade.php`:

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Novo bookmark</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('bookmarks.store') }}"
                  class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow space-y-4"
                  x-data="tagSelector(@js($existingTags->pluck('name')))">
                @csrf

                <div>
                    <label for="url" class="block text-sm font-medium text-gray-700 dark:text-gray-300">URL</label>
                    <input id="url" type="url" name="url" value="{{ old('url') }}" required
                           class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    @error('url')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Título</label>
                    <input id="title" type="text" name="title" value="{{ old('title') }}" required
                           class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    @error('title')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Descrição</label>
                    <textarea id="description" name="description" rows="3"
                              class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label for="folder_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Pasta</label>
                    <select id="folder_id" name="folder_id"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                        <option value="">Raiz</option>
                        @foreach ($folders as $folder)
                            <option value="{{ $folder->id }}" @selected(old('folder_id') == $folder->id)>{{ $folder->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tags</span>
                    <div class="mt-1 flex flex-wrap gap-2">
                        <template x-for="(tag, i) in tags" :key="i">
                            <span class="inline-flex items-center gap-1 rounded-full bg-cyan-100 text-cyan-800 px-3 py-1 text-sm">
                                <span x-text="tag"></span>
                                <button type="button" @click="tags.splice(i, 1)" class="text-cyan-600">×</button>
                            </span>
                        </template>
                    </div>
                    <input type="text" x-model="input" @input="suggest"
                           @keydown.enter.prevent="add" @keydown.comma.prevent="add"
                           list="tag-suggestions" placeholder="Digite e pressione Enter"
                           class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    <datalist id="tag-suggestions">
                        <template x-for="s in suggestions" :key="s">
                            <option :value="s"></option>
                        </template>
                    </datalist>
                    <input type="hidden" name="tags[]" x-model="tags" :value="tag" hidden>
                    <input type="hidden" name="tags[]" x-bind:value="tags.join(',')">
                </div>

                <div class="flex items-center gap-6">
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="is_favorite" value="1"
                               class="rounded border-gray-300 text-cyan-600">
                        <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Favorito</span>
                    </label>
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="is_read_later" value="1"
                               class="rounded border-gray-300 text-cyan-600">
                        <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Ler depois</span>
                    </label>
                </div>

                <div class="flex gap-3">
                    <button class="rounded-md bg-cyan-600 px-4 py-2 text-white hover:bg-cyan-500">Salvar</button>
                    <a href="{{ route('dashboard') }}" class="rounded-md bg-gray-200 px-4 py-2 text-gray-700">Cancelar</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function tagSelector(all) {
            return {
                all: all || [],
                tags: [],
                input: '',
                suggestions: [],
                suggest() {
                    const q = this.input.toLowerCase();
                    this.suggestions = this.all.filter(t => t.toLowerCase().includes(q) && !this.tags.includes(t)).slice(0, 8);
                },
                add() {
                    const t = this.input.trim();
                    if (t && !this.tags.includes(t)) this.tags.push(t);
                    this.input = '';
                    this.suggestions = [];
                },
            };
        }
    </script>
</x-app-layout>
```

> Nota: a tag `x-model` no hidden input de tags é intencionalmente simplificada. Ajuste final no Step 8 para garantir envio correto de múltiplos nomes (o `x-bind:value="tags.join(',')"` envia um único campo separado por vírgula; o controller lê `explode(',')`). O form envia `tags[]` com a string CSV; `StoreBookmarkRequest` aceita `tags` como `array`/`string` conforme o ajuste.

Ajustar `syncTags` para aceitar também string CSV (cobrir `tags` enviado como string):

```php
private function syncTags(Bookmark $bookmark, array|string $rawTags): void
{
    $names = is_array($rawTags) ? $rawTags : explode(',', (string) $rawTags);
    // ... resto igual
}
```

E no request, permitir `tags` como `nullable`:

```php
'tags' => ['nullable'],
```

Ajustar o teste para enviar `'tags' => 'laravel,nova-tag'` (string CSV).

- [ ] **Step 7: Ajustar testes para o formato de envio final**

No `BookmarkControllerTest`, usar `'tags' => 'php,nova-tag'` (string) e assertar `$bookmark->tags->contains(fn ($t) => $t->slug === 'php')`.

- [ ] **Step 8: Rodar testes**

Run: `php artisan test --filter=BookmarkControllerTest`
Expected: PASS.

- [ ] **Step 9: Commit**

```bash
git add -A
git commit -m "feat: CRUD de bookmarks com seletor de tags Alpine"
```

---

### Task 6: Toggles de favorito e ler depois

**Files:**
- Modify: `app/Http/Controllers/BookmarkController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/BookmarkToggleTest.php`

**Interfaces:**
- Consumes: `BookmarkController` (Task 5).
- Produces: rotas `bookmarks.toggle-favorite`, `bookmarks.toggle-read-later`.

- [ ] **Step 1: Escrever testes que falham**

```php
<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookmarkToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_favorite(): void
    {
        $user = User::factory()->create();
        $bookmark = Bookmark::factory()->create(['user_id' => $user->id, 'is_favorite' => false]);

        $this->actingAs($user)->post(route('bookmarks.toggle-favorite', $bookmark));
        $this->assertDatabaseHas('bookmarks', ['id' => $bookmark->id, 'is_favorite' => true]);

        $this->actingAs($user)->post(route('bookmarks.toggle-favorite', $bookmark));
        $this->assertDatabaseHas('bookmarks', ['id' => $bookmark->id, 'is_favorite' => false]);
    }

    public function test_toggle_read_later(): void
    {
        $user = User::factory()->create();
        $bookmark = Bookmark::factory()->create(['user_id' => $user->id, 'is_read_later' => false]);

        $this->actingAs($user)->post(route('bookmarks.toggle-read-later', $bookmark));
        $this->assertDatabaseHas('bookmarks', ['id' => $bookmark->id, 'is_read_later' => true]);
    }

    public function test_user_cannot_toggle_other_users_bookmark(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $bookmark = Bookmark::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->post(route('bookmarks.toggle-favorite', $bookmark))
            ->assertNotFound();
    }
}
```

- [ ] **Step 2: Rodar testes para ver falhar**

Run: `php artisan test --filter=BookmarkToggleTest`
Expected: FAIL.

- [ ] **Step 3: Implementar os toggles no controller**

```php
public function toggleFavorite(Bookmark $bookmark): RedirectResponse
{
    $bookmark = auth()->user()->bookmarks()->findOrFail($bookmark->id);
    $bookmark->update(['is_favorite' => ! $bookmark->is_favorite]);

    return redirect()->back();
}

public function toggleReadLater(Bookmark $bookmark): RedirectResponse
{
    $bookmark = auth()->user()->bookmarks()->findOrFail($bookmark->id);
    $bookmark->update(['is_read_later' => ! $bookmark->is_read_later]);

    return redirect()->back();
}
```

- [ ] **Step 4: Registrar rotas**

```php
Route::post('bookmarks/{bookmark}/toggle-favorite', [BookmarkController::class, 'toggleFavorite'])->name('bookmarks.toggle-favorite');
Route::post('bookmarks/{bookmark}/toggle-read-later', [BookmarkController::class, 'toggleReadLater'])->name('bookmarks.toggle-read-later');
```

- [ ] **Step 5: Rodar testes**

Run: `php artisan test --filter=BookmarkToggleTest`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "feat: toggles de favorito e ler depois"
```

---

### Task 7: Dashboard com busca, filtros, ordenação e paginação

**Files:**
- Create: `app/Http/Controllers/DashboardController.php`
- Create: `resources/views/dashboard.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/views/layouts/app.blade.php` (sidebar com links: Dashboard, Bookmarks, Pastas, Tags, Importar, Exportar)
- Test: `tests/Feature/DashboardTest.php`

**Interfaces:**
- Consumes: `User::bookmarks()`, `User::folders()`, `User::tags()`, toggles (Task 6), `import-result` cache (Task 8).
- Produces: rota `dashboard`, variáveis da view `$bookmarks`, `$folders`, `$tags`, `$report`.

- [ ] **Step 1: Escrever testes que falham**

```php
<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Folder;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_auth(): void
    {
        $this->get(route('dashboard'))->assertRedirect('/login');
    }

    public function test_dashboard_shows_only_own_bookmarks(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $mine = Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'Mine']);
        Bookmark::factory()->create(['user_id' => $other->id, 'title' => 'Other']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mine')
            ->assertDontSee('Other');
    }

    public function test_search_filters_bookmarks(): void
    {
        $user = User::factory()->create();
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'Laravel docs']);
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'PHP manual']);

        $this->actingAs($user)
            ->get(route('dashboard', ['q' => 'laravel']))
            ->assertOk()
            ->assertSee('Laravel docs')
            ->assertDontSee('PHP manual');
    }

    public function test_favorites_and_read_later_filters(): void
    {
        $user = User::factory()->create();
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'Fav', 'is_favorite' => true]);
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'Normal']);
        Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'Later', 'is_read_later' => true]);

        $this->actingAs($user)->get(route('dashboard', ['favorites' => 1]))
            ->assertSee('Fav')->assertDontSee('Normal');

        $this->actingAs($user)->get(route('dashboard', ['read_later' => 1]))
            ->assertSee('Later')->assertDontSee('Fav');
    }

    public function test_filter_by_folder_and_tag(): void
    {
        $user = User::factory()->create();
        $folder = Folder::factory()->create(['user_id' => $user->id]);
        $tag = Tag::factory()->create(['user_id' => $user->id]);
        $inFolder = Bookmark::factory()->create(['user_id' => $user->id, 'folder_id' => $folder->id, 'title' => 'InFolder']);
        $tagged = Bookmark::factory()->create(['user_id' => $user->id, 'title' => 'Tagged']);
        $tagged->tags()->attach($tag);

        $this->actingAs($user)->get(route('dashboard', ['folder' => $folder->id]))
            ->assertSee('InFolder')->assertDontSee('Tagged');

        $this->actingAs($user)->get(route('dashboard', ['tag' => $tag->id]))
            ->assertSee('Tagged')->assertDontSee('InFolder');
    }
}
```

- [ ] **Step 2: Rodar testes para ver falhar**

Run: `php artisan test --filter=DashboardTest`
Expected: FAIL (rota não existe).

- [ ] **Step 3: Criar o `DashboardController`**

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = $user->bookmarks()->with(['folder', 'tags']);

        if ($search = $request->string('q')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%");
            });
        }

        if ($folder = $request->integer('folder')) {
            $query->where('folder_id', $folder);
        }

        if ($tag = $request->integer('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $tag));
        }

        if ($request->boolean('favorites')) {
            $query->where('is_favorite', true);
        }

        if ($request->boolean('read_later')) {
            $query->where('is_read_later', true);
        }

        $sort = $request->string('sort')->toString();
        $query->when($sort === 'title', fn ($q) => $q->orderBy('title'))
            ->when($sort === 'oldest', fn ($q) => $q->orderBy('created_at'))
            ->when(! in_array($sort, ['title', 'oldest']), fn ($q) => $q->latest());

        return view('dashboard', [
            'bookmarks' => $query->paginate(20)->withQueryString(),
            'folders' => $user->folders()->orderBy('name')->get(),
            'tags' => $user->tags()->orderBy('name')->get(),
            'report' => Cache::pull("import-result:{$user->id}"),
        ]);
    }
}
```

- [ ] **Step 4: Registrar a rota**

```php
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
```

- [ ] **Step 5: Criar `resources/views/dashboard.blade.php`**

Tela principal com:
- Formulário de busca (`q`) com Alpine debounce (`x-model` + `setTimeout` submit) mantendo filtros via `withQueryString`.
- Selects de pasta/tag, checkboxes favorito/ler depois, select de ordenação.
- Lista de bookmarks: título (link `target=_blank`), url, descrição, badges de tags, botões de favorito (★) e ler depois, editar/excluir.
- Paginação `{{ $bookmarks->links() }}`.
- Exibição do `$report` (importação concluída) quando presente.
- Paleta ciano/branco/cinza.

Trecho dos botões inline:

```blade
<form method="POST" action="{{ route('bookmarks.toggle-favorite', $bookmark) }}">
    @csrf
    <button title="Favorito" class="{{ $bookmark->is_favorite ? 'text-cyan-600' : 'text-gray-400' }}">★</button>
</form>
<form method="POST" action="{{ route('bookmarks.toggle-read-later', $bookmark) }}">
    @csrf
    <button title="Ler depois" class="{{ $bookmark->is_read_later ? 'text-cyan-600' : 'text-gray-400' }}">⏱</button>
</form>
```

- [ ] **Step 6: Sidebar de navegação**

Em `resources/views/layouts/app.blade.php`, adicionar nav com links nomeados: `dashboard`, `folders.index`, `tags.index`, `import.show`, `export.show`. (Import/Export ganham as rotas nas tasks seguintes — os links podem quebrar até lá; adicionar os links nesta task e criar as rotas nas Tasks 8/9, ou criar stubs de rota vazios aqui. Recomendado: adicionar os links aqui e criar as rotas de import/export nas próximas tasks.)

- [ ] **Step 7: Rodar testes**

Run: `php artisan test --filter=DashboardTest`
Expected: PASS.

- [ ] **Step 8: Commit**

```bash
git add -A
git commit -m "feat: dashboard com busca, filtros, ordenação e paginação"
```

---

### Task 8: Importação (service + job + relatório)

**Files:**
- Create: `app/Services/ImportService.php`, `app/Services/ImportResult.php`
- Create: `app/Jobs/ImportBookmarksJob.php`
- Create: `app/Http/Controllers/ImportController.php`
- Create: `app/Http/Requests/ImportRequest.php`
- Create: `resources/views/import/index.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `.env`, `.env.example`, `phpunit.xml` (queue driver)
- Test: `tests/Unit/ImportServiceTest.php`, `tests/Feature/ImportControllerTest.php`

**Interfaces:**
- Produces: `App\Services\ImportService::import(int $userId, string $filePath, string $extension): ImportResult`; `ImportResult{int $imported, int $errors, array $messages}`; `App\Jobs\ImportBookmarksJob(userId, filePath, extension)`; rotas `import.show`, `import.store`; cache key `import-result:{userId}`.

- [ ] **Step 1: Escrever testes unitários do service que falham**

```php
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
```

- [ ] **Step 2: Rodar testes para ver falhar**

Run: `php artisan test --filter=ImportServiceTest`
Expected: FAIL (classes não existem).

- [ ] **Step 3: Criar `ImportResult`**

```php
<?php

namespace App\Services;

class ImportResult
{
    public int $imported = 0;
    public int $errors = 0;
    /** @var string[] */
    public array $messages = [];

    public function addError(string $message): void
    {
        $this->errors++;
        $this->messages[] = $message;
    }
}
```

- [ ] **Step 4: Criar o `ImportService`**

```php
<?php

namespace App\Services;

use App\Models\Bookmark;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Str;

class ImportService
{
    public function import(int $userId, string $filePath, string $extension): ImportResult
    {
        $contents = (string) file_get_contents($filePath);

        return $extension === 'csv'
            ? $this->importCsv($userId, $contents)
            : $this->importNetscapeHtml($userId, $contents);
    }

    public function importNetscapeHtml(int $userId, string $contents): ImportResult
    {
        $result = new ImportResult;
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML($contents, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        $rootDl = $doc->getElementsByTagName('dl')->item(0);
        if ($rootDl instanceof DOMElement) {
            $this->walk($userId, $rootDl, null, $result);
        }

        return $result;
    }

    private function walk(int $userId, DOMNode $parent, ?int $parentId, ImportResult $result): void
    {
        foreach ($parent->childNodes as $node) {
            if (! $node instanceof DOMElement || $node->tagName !== 'dt') {
                continue;
            }

            $link = $node->getElementsByTagName('a')->item(0);
            if ($link instanceof DOMElement) {
                $this->createBookmark($userId, $link, $parentId, $result);
                continue;
            }

            $heading = $node->getElementsByTagName('h3')->item(0);
            if ($heading instanceof DOMElement) {
                $name = trim($heading->textContent);
                $folder = User::find($userId)->folders()->firstOrCreate(
                    ['parent_id' => $parentId, 'name' => $name ?: 'Sem nome']
                );
                $childDl = $this->childDl($heading);
                if ($childDl instanceof DOMElement) {
                    $this->walk($userId, $childDl, $folder->id, $result);
                }
            }
        }
    }

    private function childDl(DOMElement $node): ?DOMElement
    {
        foreach ($node->parentNode->childNodes as $sibling) {
            if ($sibling instanceof DOMElement && $sibling->tagName === 'dl') {
                return $sibling;
            }
        }

        return null;
    }

    private function createBookmark(int $userId, DOMElement $link, ?int $parentId, ImportResult $result): void
    {
        $url = trim($link->getAttribute('href'));
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            $result->addError("URL inválida: {$url}");

            return;
        }

        $bookmark = User::find($userId)->bookmarks()->create([
            'folder_id' => $parentId,
            'url' => $url,
            'title' => trim($link->textContent) ?: $url,
            'description' => $link->getAttribute('description') ?: null,
            'is_favorite' => $link->getAttribute('private') === '' || $link->getAttribute('private') !== 'true',
        ]);

        $tags = array_filter(array_map('trim', explode(',', $link->getAttribute('tags'))));
        $this->attachTags($userId, $bookmark, $tags);

        $result->imported++;
    }

    public function importCsv(int $userId, string $contents): ImportResult
    {
        $result = new ImportResult;
        $lines = preg_split('/\r\n|\r|\n/', $contents);
        $lines = array_values(array_filter($lines, fn ($l) => trim((string) $l) !== ''));

        if (! $lines) {
            return $result;
        }

        $header = str_getcsv($lines[0]);
        $hasHeader = count(array_intersect($header, ['url', 'title', 'description', 'tags', 'folder', 'is_favorite', 'is_read_later'])) > 0;

        foreach ($lines as $index => $line) {
            if ($hasHeader && $index === 0) {
                continue;
            }

            $row = str_getcsv($line);
            $cols = $hasHeader ? array_combine($header, $row) : [
                'url' => $row[0] ?? '',
                'title' => $row[1] ?? '',
                'description' => $row[2] ?? '',
                'tags' => $row[3] ?? '',
                'folder' => $row[4] ?? '',
                'is_favorite' => $row[5] ?? '0',
                'is_read_later' => $row[6] ?? '0',
            ];

            $url = trim((string) ($cols['url'] ?? ''));
            if (! filter_var($url, FILTER_VALIDATE_URL)) {
                $result->addError("Linha ".($index + 1).": URL inválida.");

                continue;
            }

            $folderId = null;
            if (! empty($cols['folder'])) {
                $folderId = $this->resolveFolderPath($userId, (string) $cols['folder']);
            }

            $bookmark = User::find($userId)->bookmarks()->create([
                'folder_id' => $folderId,
                'url' => $url,
                'title' => trim((string) ($cols['title'] ?? '')) ?: $url,
                'description' => $cols['description'] ?? null ?: null,
                'is_favorite' => $this->toBool($cols['is_favorite'] ?? '0'),
                'is_read_later' => $this->toBool($cols['is_read_later'] ?? '0'),
            ]);

            $this->attachTags($userId, $bookmark, explode(',', (string) ($cols['tags'] ?? '')));

            $result->imported++;
        }

        return $result;
    }

    private function resolveFolderPath(int $userId, string $path): ?int
    {
        $parentId = null;
        foreach (explode('/', $path) as $segment) {
            $segment = trim($segment);
            if ($segment === '') {
                continue;
            }
            $folder = User::find($userId)->folders()->firstOrCreate(
                ['parent_id' => $parentId, 'name' => $segment]
            );
            $parentId = $folder->id;
        }

        return $parentId;
    }

    private function attachTags(int $userId, Bookmark $bookmark, array $tags): void
    {
        $ids = [];
        foreach ($tags as $tagName) {
            $tagName = trim((string) $tagName);
            if ($tagName === '') {
                continue;
            }
            $tag = User::find($userId)->tags()->firstOrCreate(
                ['slug' => Str::slug($tagName)],
                ['name' => $tagName]
            );
            $ids[] = $tag->id;
        }
        $bookmark->tags()->sync($ids);
    }

    private function toBool(mixed $value): bool
    {
        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on']);
    }
}
```

- [ ] **Step 5: Criar o job**

```php
<?php

namespace App\Jobs;

use App\Services\ImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class ImportBookmarksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $userId, public string $filePath, public string $extension)
    {
    }

    public function handle(ImportService $service): void
    {
        $result = $service->import($this->userId, $this->filePath, $this->extension);

        Cache::put("import-result:{$this->userId}", $result, now()->addHours(1));

        File::delete($this->filePath);
    }
}
```

- [ ] **Step 6: Configurar fila para dev e testes**

`.env` / `.env.example`:

```
QUEUE_CONNECTION=database
```

`phpunit.xml` (dentro de `<php>`):

```xml
<env name="QUEUE_CONNECTION" value="sync"/>
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

- [ ] **Step 7: Criar `ImportRequest`**

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:html,htm,csv,txt', 'max:5120'],
        ];
    }
}
```

- [ ] **Step 8: Criar o `ImportController`**

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportRequest;
use App\Jobs\ImportBookmarksJob;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function show(): View
    {
        return view('import.index');
    }

    public function store(ImportRequest $request): RedirectResponse
    {
        $file = $request->file('file');
        $path = $file->store('imports');
        $extension = strtolower($file->getClientOriginalExtension());

        ImportBookmarksJob::dispatch(
            $request->user()->id,
            Storage::path($path),
            $extension
        );

        return redirect()->route('import.show')->with('status', 'Importação em processamento. Você verá o resultado no dashboard.');
    }
}
```

- [ ] **Step 9: Registrar rotas**

```php
Route::get('import', [ImportController::class, 'show'])->name('import.show');
Route::post('import', [ImportController::class, 'store'])->middleware('throttle:5,1')->name('import.store');
```

- [ ] **Step 10: Criar a view `import/index.blade.php`**

Formulário multipart com `input type=file` (`accept=".html,.htm,.csv"`), aviso de formatos aceitos, e exibição de `session('status')`. Paleta ciano/branco/cinza.

- [ ] **Step 11: Testes de feature do controller**

```php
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
```

- [ ] **Step 12: Rodar todos os testes de importação**

Run: `php artisan test --filter='ImportServiceTest|ImportControllerTest'`
Expected: PASS.

- [ ] **Step 13: Commit**

```bash
git add -A
git commit -m "feat: importação de bookmarks (Netscape HTML e CSV) via queue"
```

---

### Task 9: Exportação (HTML Netscape e CSV)

**Files:**
- Create: `app/Services/ExportService.php`
- Create: `app/Http/Controllers/ExportController.php`
- Create: `resources/views/export/index.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Unit/ExportServiceTest.php`, `tests/Feature/ExportControllerTest.php`

**Interfaces:**
- Consumes: `User::bookmarks()`, `User::folders()`, `Bookmark::tags()`.
- Produces: `App\Services\ExportService::toNetscapeHtml(User): string`, `toCsv(User): string`; rotas `export.show`, `export.html`, `export.csv`.

- [ ] **Step 1: Escrever testes que falham**

```php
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
        $this->assertStringContainsString('tags="'.$tag->name.'"', $html);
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
```

- [ ] **Step 2: Rodar testes para ver falhar**

Run: `php artisan test --filter=ExportServiceTest`
Expected: FAIL.

- [ ] **Step 3: Criar o `ExportService`**

```php
<?php

namespace App\Services;

use App\Models\Folder;
use App\Models\User;
use Illuminate\Support\Str;

class ExportService
{
    public function toNetscapeHtml(User $user): string
    {
        $html = "<!DOCTYPE NETSCAPE-Bookmark-file-1>\n"
            ."<META HTTP-EQUIV=\"Content-Type\" CONTENT=\"text/html; charset=UTF-8\">\n"
            ."<TITLE>Bookmarks</TITLE>\n"
            ."<H1>Bookmarks</H1>\n"
            ."<DL><p>\n";

        foreach ($user->folders()->whereNull('parent_id')->with('children')->get() as $folder) {
            $html .= $this->renderFolder($user, $folder, 1);
        }

        foreach ($user->bookmarks()->with('tags')->whereNull('folder_id')->orderBy('title')->get() as $bookmark) {
            $html .= $this->renderBookmark($bookmark, 1);
        }

        return $html."</DL><p>\n";
    }

    private function renderFolder(User $user, Folder $folder, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        $out = $indent."<DT><H3>".e($folder->name)."</H3>\n"
            .$indent."<DL><p>\n";

        foreach ($folder->children as $child) {
            $out .= $this->renderFolder($user, $child, $depth + 1);
        }

        foreach ($folder->bookmarks()->with('tags')->orderBy('title')->get() as $bookmark) {
            $out .= $this->renderBookmark($bookmark, $depth + 1);
        }

        return $out.$indent."</DL><p>\n";
    }

    private function renderBookmark($bookmark, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        $tags = $bookmark->tags->pluck('name')->implode(',');
        $attr = 'href="'.e($bookmark->url).'"';
        if ($tags) {
            $attr .= ' TAGS="'.e($tags).'"';
        }
        $attr .= ' ADD_DATE="'.$bookmark->created_at->timestamp.'"';
        $attr .= $bookmark->is_favorite ? '' : ' PRIVATE="true"';

        return $indent.'<DT><A '.$attr.'>'.e($bookmark->title).'</A>'."\n";
    }

    public function toCsv(User $user): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['url', 'title', 'description', 'tags', 'folder', 'is_favorite', 'is_read_later']);

        $folders = $user->folders()->get()->keyBy('id');
        foreach ($user->bookmarks()->with('tags')->orderBy('title')->get() as $bookmark) {
            $folderName = $bookmark->folder_id ? $this->folderPath($bookmark->folder_id, $folders) : '';
            fputcsv($handle, [
                $bookmark->url,
                $bookmark->title,
                $bookmark->description,
                $bookmark->tags->pluck('name')->implode(','),
                $folderName,
                $bookmark->is_favorite ? '1' : '0',
                $bookmark->is_read_later ? '1' : '0',
            ]);
        }

        rewind($handle);

        return (string) stream_get_contents($handle);
    }

    private function folderPath(int $id, $folders): string
    {
        $parts = [];
        $current = $folders->get($id);
        while ($current) {
            array_unshift($parts, $current->name);
            $current = $current->parent_id ? $folders->get($current->parent_id) : null;
        }

        return implode('/', $parts);
    }
}
```

- [ ] **Step 4: Criar o `ExportController`**

```php
<?php

namespace App\Http\Controllers;

use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ExportController extends Controller
{
    public function __construct(private ExportService $service)
    {
    }

    public function show(): View
    {
        return view('export.index');
    }

    public function html(Request $request): Response
    {
        return response($this->service->toNetscapeHtml($request->user()), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="bookmarks.html"',
        ]);
    }

    public function csv(Request $request): Response
    {
        return response($this->service->toCsv($request->user()), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="bookmarks.csv"',
        ]);
    }
}
```

- [ ] **Step 5: Registrar rotas**

```php
Route::get('export', [ExportController::class, 'show'])->name('export.show');
Route::post('export/html', [ExportController::class, 'html'])->name('export.html');
Route::post('export/csv', [ExportController::class, 'csv'])->name('export.csv');
```

- [ ] **Step 6: Criar a view `export/index.blade.php`**

Dois formulários (HTML e CSV) que fazem `POST` para as rotas `export.html`/`export.csv`. Paleta ciano/branco/cinza.

- [ ] **Step 7: Testes de feature**

```php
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
```

- [ ] **Step 8: Rodar testes de exportação**

Run: `php artisan test --filter='ExportServiceTest|ExportControllerTest'`
Expected: PASS.

- [ ] **Step 9: Commit**

```bash
git add -A
git commit -m "feat: exportação de bookmarks (Netscape HTML e CSV)"
```

---

### Task 10: Validação final

**Files:**
- Modify: qualquer arquivo que os checks apontarem.

- [ ] **Step 1: Rodar o lint (Pint)**

Run: `vendor/bin/pint`
Expected: formatação aplicada sem erros fatais.

- [ ] **Step 2: Rodar a suíte completa**

Run: `php artisan test`
Expected: todos os testes passam (auth Breeze + features + units).

- [ ] **Step 3: Compilar assets**

Run: `npm run build`
Expected: build sem erros.

- [ ] **Step 4: Smoke test manual**

Run: `php artisan serve` (ou `composer run dev`).
1. Registrar usuário.
2. Criar pasta, subpasta, tag, bookmark (com tags).
3. Alternar favorito/ler depois; filtrar no dashboard; buscar.
4. Exportar HTML/CSV; importar o CSV exportado (novo usuário) e conferir relatório no dashboard.

- [ ] **Step 5: Ajustar o que o smoke test apontar e repetir Steps 1–3**

- [ ] **Step 6: Commit final**

```bash
git add -A
git commit -m "chore: validação final"
```

---

## Self-Review

**Cobertura do spec:**
- §4 modelo de dados → Task 2 ✓
- §5 rotas/crud → Tasks 3–6 (folders, tags, bookmarks, toggles) ✓
- §5 dashboard → Task 7 ✓
- §6 import/export → Tasks 8–9 ✓
- §7 testes/segurança → tasks incluem testes de autorização + scope por user ✓
- §8 paleta ciano/branco/cinza → Task 1 (Step 9) + views usam `cyan-*`/gray/white ✓
- Breeze/auth → Task 1 ✓

**Tipos consistentes:** `ImportResult`, `ImportService::import(int, string, string)`, `ImportBookmarksJob(userId, filePath, extension)`, `ExportService::toNetscapeHtml/toCsv`, cache `import-result:{userId}` — usados de forma idêntica em todas as tasks.

**Placeholders:** planos de navegação da Task 1 (rotas de import/export ainda não existem) e `renderBookmark($bookmark, int)` sem tipo explícito — justificados e resolvidos dentro das próprias tasks.
