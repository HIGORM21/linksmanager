<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Importar bookmarks</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-6 bg-cyan-50 border-l-4 border-cyan-600 p-4 rounded-md text-cyan-900">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-black dark:bg-gray-800 p-6 rounded-lg shadow">
                <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label for="file" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Arquivo</label>
                        <input id="file" type="file" name="file" accept=".html,.htm,.csv,.txt" required
                               class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-300 file:mr-4 file:rounded-md file:border-0 file:bg-cyan-600 file:px-4 file:py-2 file:text-white hover:file:bg-cyan-500">
                        @error('file')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Formatos aceitos: Netscape HTML (exportado por Chrome/Firefox) e CSV
                        com cabeçalho <code class="text-cyan-600">url,title,description,tags,folder,is_favorite,is_read_later</code>.
                    </p>

                    <div>
                        <button class="rounded-md bg-cyan-600 px-4 py-2 text-white hover:bg-cyan-500">Importar</button>
                        <a href="{{ route('dashboard') }}" class="ml-2 rounded-md bg-gray-200 px-4 py-2 text-gray-700">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
