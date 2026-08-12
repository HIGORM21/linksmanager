<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Tags</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-black dark:bg-gray-800 p-6 rounded-lg shadow">
                <form method="POST" action="{{ route('tags.store') }}" class="mb-4 flex gap-2">
                    @csrf
                    <input type="text" name="name" placeholder="Nova tag" required
                           class="flex-1 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    <button class="rounded-md bg-cyan-600 px-3 py-1 text-white text-sm hover:bg-cyan-500">Adicionar</button>
                </form>
                <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($tags as $tag)
                        <li class="py-3 flex justify-between items-center" x-data="{ editing: false }">
                            <span class="text-gray-800 dark:text-gray-200">
                                <span x-show="!editing">
                                    {{ $tag->name }}
                                    <span class="text-sm text-gray-500">({{ $tag->bookmarks_count }} @choice('bookmark|bookmarks', $tag->bookmarks_count))</span>
                                </span>
                                <form x-show="editing" method="POST" action="{{ route('tags.update', $tag) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $tag->name }}" required
                                           class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                                    <button class="rounded-md bg-cyan-600 px-3 py-1 text-white text-sm hover:bg-cyan-500">Salvar</button>
                                    <button type="button" @click="editing = false" class="text-sm text-gray-500 hover:text-gray-400">Cancelar</button>
                                </form>
                            </span>
                            <span class="flex gap-3">
                                <button type="button" @click="editing = !editing"
                                        class="text-cyan-600 hover:text-cyan-500" x-show="!editing">Renomear</button>
                                <form method="POST" action="{{ route('tags.destroy', $tag) }}"
                                      onsubmit="return confirm('Excluir a tag "{{ $tag->name }}"? Ela será removida dos bookmarks.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-600 hover:text-red-500">Excluir</button>
                                </form>
                            </span>
                        </li>
                    @empty
                        <li class="py-3 text-gray-500">Nenhuma tag ainda.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
