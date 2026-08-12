<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTagRequest;
use App\Http\Requests\StoreTagRequest;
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

    public function store(StoreTagRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->tags()->create([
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
