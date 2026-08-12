<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Exportar bookmarks</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
                <h3 class="font-semibold text-gray-800 dark:text-gray-200">Netscape HTML</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Formato compatível com Chrome, Firefox e outros navegadores (contém pastas e tags).
                </p>
                <form method="POST" action="{{ route('export.html') }}" class="mt-4">
                    @csrf
                    <button class="rounded-md bg-cyan-600 px-4 py-2 text-white hover:bg-cyan-500">Exportar HTML</button>
                </form>
            </div>

            <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
                <h3 class="font-semibold text-gray-800 dark:text-gray-200">CSV</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Planilha com colunas url, title, description, tags, folder, is_favorite, is_read_later.
                </p>
                <form method="POST" action="{{ route('export.csv') }}" class="mt-4">
                    @csrf
                    <button class="rounded-md bg-cyan-600 px-4 py-2 text-white hover:bg-cyan-500">Exportar CSV</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
