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
        $this->syncTags($bookmark, $request->input('tags', ''));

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
        $this->syncTags($bookmark, $request->input('tags', ''));

        return redirect()->route('dashboard');
    }

    public function destroy(Bookmark $bookmark): RedirectResponse
    {
        auth()->user()->bookmarks()->findOrFail($bookmark->id)->delete();

        return redirect()->route('dashboard');
    }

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

    private function syncTags(Bookmark $bookmark, array|string|null $rawTags): void
    {
        $names = is_array($rawTags) ? $rawTags : explode(',', (string) ($rawTags ?? ''));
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
