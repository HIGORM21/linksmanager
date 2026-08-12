<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Dashboard') }}
            </h2>
            <a href="{{ route('bookmarks.create') }}"
               class="rounded-md bg-cyan-600 px-4 py-2 text-sm text-white hover:bg-cyan-500">
                Novo bookmark
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($report)
                <div class="bg-cyan-50 border-l-4 border-cyan-600 p-4 rounded-md text-cyan-900">
                    Importação concluída: {{ $report['imported'] }} importados, {{ $report['errors'] }} com erro.
                    @if ($report['errors'] > 0 && $report['messages'])
                        <ul class="mt-2 list-disc list-inside text-sm">
                            @foreach (array_slice($report['messages'], 0, 20) as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                        @if (count($report['messages']) > 20)
                            <p class="mt-1 text-xs">… e mais {{ count($report['messages']) - 20 }} erros.</p>
                        @endif
                    @endif
                </div>
            @endif

            <form method="GET" action="{{ route('dashboard') }}" x-data="{ q: '{{ request('q') }}' }"
                  class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow grid gap-4 md:grid-cols-5">
                <div class="md:col-span-2">
                    <label for="q" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Buscar</label>
                    <input id="q" type="text" name="q" x-model="q" x-on:input.debounce.500ms="q && this.$el.closest('form').submit()"
                           value="{{ request('q') }}" placeholder="Título, URL ou descrição"
                           class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                </div>
                <div>
                    <label for="folder" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Pasta</label>
                    <select id="folder" name="folder" onchange="this.form.submit()"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Todas</option>
                        @foreach ($folders as $folder)
                            <option value="{{ $folder->id }}" @selected(request('folder') == $folder->id)>{{ $folder->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tag" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tag</label>
                    <select id="tag" name="tag" onchange="this.form.submit()"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Todas</option>
                        @foreach ($tags as $tag)
                            <option value="{{ $tag->id }}" @selected(request('tag') == $tag->id)>{{ $tag->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Ordenar</label>
                    <select id="sort" name="sort" onchange="this.form.submit()"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="recent" @selected(request('sort') === 'recent')>Mais recentes</option>
                        <option value="oldest" @selected(request('sort') === 'oldest')>Mais antigos</option>
                        <option value="title" @selected(request('sort') === 'title')>Título (A–Z)</option>
                    </select>
                </div>
                <div class="md:col-span-2 flex items-end gap-6">
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="favorites" value="1" onchange="this.form.submit()"
                               @checked(request()->boolean('favorites'))
                               class="rounded border-gray-300 text-cyan-600">
                        <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Favoritos</span>
                    </label>
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="read_later" value="1" onchange="this.form.submit()"
                               @checked(request()->boolean('read_later'))
                               class="rounded border-gray-300 text-cyan-600">
                        <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Ler depois</span>
                    </label>
                    <a href="{{ route('dashboard') }}" class="text-sm text-gray-500 hover:text-gray-400">Limpar filtros</a>
                </div>
            </form>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($bookmarks as $bookmark)
                    <div class="p-6 flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <a href="{{ $bookmark->url }}" target="_blank" rel="noopener"
                               class="font-semibold text-gray-900 dark:text-gray-100 hover:text-cyan-600">
                                {{ $bookmark->title }}
                            </a>
                            <p class="text-sm text-gray-500 truncate">{{ $bookmark->url }}</p>
                            @if ($bookmark->description)
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $bookmark->description }}</p>
                            @endif
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                @if ($bookmark->folder)
                                    <span class="inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-700 px-3 py-0.5 text-xs text-gray-600 dark:text-gray-300">
                                        📁 {{ $bookmark->folder->name }}
                                    </span>
                                @endif
                                @foreach ($bookmark->tags as $tag)
                                    <span class="inline-flex items-center rounded-full bg-cyan-100 text-cyan-800 px-3 py-0.5 text-xs">
                                        #{{ $tag->name }}
                                    </span>
                                @endforeach
                                @if ($bookmark->is_read_later)
                                    <span class="inline-flex items-center rounded-full bg-gray-200 dark:bg-gray-700 px-3 py-0.5 text-xs text-gray-700 dark:text-gray-300">
                                        Ler depois
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('bookmarks.toggle-favorite', $bookmark) }}">
                                @csrf
                                <button title="Favorito" class="{{ $bookmark->is_favorite ? 'text-cyan-600' : 'text-gray-400 hover:text-gray-500' }} text-xl leading-none">★</button>
                            </form>
                            <form method="POST" action="{{ route('bookmarks.toggle-read-later', $bookmark) }}">
                                @csrf
                                <button title="Ler depois" class="{{ $bookmark->is_read_later ? 'text-cyan-600' : 'text-gray-400 hover:text-gray-500' }} text-xl leading-none">⏱</button>
                            </form>
                            <a href="{{ route('bookmarks.edit', $bookmark) }}" class="text-cyan-600 hover:text-cyan-500">Editar</a>
                            <form method="POST" action="{{ route('bookmarks.destroy', $bookmark) }}"
                                  onsubmit="return confirm('Excluir este bookmark?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-600 hover:text-red-500">Excluir</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-gray-500">Nenhum bookmark encontrado.</div>
                @endforelse
            </div>

            @if ($bookmarks->hasPages())
                <div>{{ $bookmarks->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
