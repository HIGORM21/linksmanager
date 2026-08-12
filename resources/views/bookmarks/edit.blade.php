<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Editar bookmark</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('bookmarks.update', $bookmark) }}"
                  class="bg-black dark:bg-gray-800 p-6 rounded-lg shadow">
                @csrf
                @method('PUT')
                @include('bookmarks._form')
                <div class="mt-6 flex gap-3">
                    <button class="rounded-md bg-cyan-600 px-4 py-2 text-white hover:bg-cyan-500">Salvar</button>
                    <a href="{{ route('dashboard') }}" class="rounded-md bg-gray-200 px-4 py-2 text-gray-700 dark:bg-gray-700 dark:text-gray-200">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
