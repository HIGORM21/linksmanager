@php($bookmark = $bookmark ?? null)
@php($initialTags = $bookmark ? $bookmark->tags->pluck('name')->all() : old('tags', ''))
@php($initialTags = is_array($initialTags) ? $initialTags : array_filter(explode(',', (string) $initialTags)))

<div x-data="tagSelector(@js($initialTags), @js($existingTags->pluck('name')->all()))" class="space-y-4">
    <div>
        <label for="url" class="block text-sm font-medium text-gray-700 dark:text-gray-300">URL</label>
        <input id="url" type="url" name="url" value="{{ old('url', $bookmark?->url) }}" required
               class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
        @error('url')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Título</label>
        <input id="title" type="text" name="title" value="{{ old('title', $bookmark?->title) }}" required
               class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
        @error('title')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Descrição</label>
        <textarea id="description" name="description" rows="3"
                  class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ old('description', $bookmark?->description) }}</textarea>
    </div>

    <div>
        <label for="folder_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Pasta</label>
        <select id="folder_id" name="folder_id"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            <option value="">Raiz</option>
            @foreach ($folders as $folder)
                <option value="{{ $folder->id }}" @selected(old('folder_id', $bookmark?->folder_id) == $folder->id)>{{ $folder->name }}</option>
            @endforeach
        </select>
        @error('folder_id')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>

    <div>
        <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tags</span>
        <div class="mt-1 flex flex-wrap gap-2">
            <template x-for="(tag, i) in tags" :key="i">
                <span class="inline-flex items-center gap-1 rounded-full bg-cyan-100 text-cyan-800 px-3 py-1 text-sm">
                    <span x-text="tag"></span>
                    <button type="button" @click="tags.splice(i, 1)" class="text-cyan-600">&times;</button>
                </span>
            </template>
        </div>
        <input type="text" x-model="input" @input="suggest"
               @keydown.enter.prevent="add" @keydown.comma.prevent="add"
               list="tag-suggestions" placeholder="Digite e pressione Enter"
               class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
        <datalist id="tag-suggestions">
            <template x-for="s in suggestions" :key="s">
                <option :value="s"></option>
            </template>
        </datalist>
        <input type="hidden" name="tags" x-bind:value="tags.join(',')">
    </div>

    <div class="flex items-center gap-6">
        <label class="inline-flex items-center">
            <input type="checkbox" name="is_favorite" value="1"
                   class="rounded border-gray-300 text-cyan-600" @checked(old('is_favorite', $bookmark?->is_favorite))>
            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Favorito</span>
        </label>
        <label class="inline-flex items-center">
            <input type="checkbox" name="is_read_later" value="1"
                   class="rounded border-gray-300 text-cyan-600" @checked(old('is_read_later', $bookmark?->is_read_later))>
            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Ler depois</span>
        </label>
    </div>
</div>
