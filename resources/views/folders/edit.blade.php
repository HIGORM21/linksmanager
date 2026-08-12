<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Renomear pasta</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('folders.update', $folder) }}" class="bg-black dark:bg-gray-800 p-6 rounded-lg shadow space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nome</label>
                    <input type="text" name="name" value="{{ old('name', $folder->name) }}" required
                           class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Pasta pai</label>
                    <select name="parent_id" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">Raiz</option>
                        @foreach ($parents as $p)
                            <option value="{{ $p->id }}" @selected($folder->parent_id === $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    @error('parent_id')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="flex gap-3">
                    <button class="rounded-md bg-cyan-600 px-4 py-2 text-white hover:bg-cyan-500">Salvar</button>
                    <a href="{{ route('folders.index') }}" class="rounded-md px-4 py-2 text-gray-600 hover:text-gray-500">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
