<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Pastas</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form method="POST" action="{{ route('folders.store') }}" class="bg-black dark:bg-gray-800 p-6 rounded-lg shadow">
                @csrf
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nova pasta</label>
                <div class="mt-2 flex flex-wrap gap-2">
                    <select name="parent_id" class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Raiz</option>
                        @foreach ($rootFolders as $f)
                            <option value="{{ $f->id }}">{{ $f->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="Nome" required
                           class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    <button class="rounded-md bg-cyan-600 px-4 py-2 text-white hover:bg-cyan-500">Criar</button>
                </div>
                @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                @error('parent_id')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </form>

            <div class="bg-black dark:bg-gray-800 p-6 rounded-lg shadow">
                <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($folders as $folder)
                        <li class="py-3 flex justify-between items-center">
                            <span class="text-gray-800 dark:text-gray-200">
                                {{ $folder->name }}
                                @if ($folder->parent_id)
                                    <span class="text-sm text-gray-500">(em {{ optional($folder->parent)->name ?: '...' }})</span>
                                @endif
                                @foreach ($folder->children as $child)
                                    <div class="ms-6 text-sm text-gray-500 dark:text-gray-400">
                                        └ {{ $child->name }}
                                    </div>
                                @endforeach
                            </span>
                            <span class="flex gap-3">
                                <a href="{{ route('folders.edit', $folder) }}"
                                   class="text-cyan-600 hover:text-cyan-500">Renomear</a>
                                <form method="POST" action="{{ route('folders.destroy', $folder) }}"
                                      onsubmit="return confirm('Excluir esta pasta? Os bookmarks sobem para a pasta pai.')">
                                    @csrf
                                    @method('DELETE')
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
    </div>
</x-app-layout>
