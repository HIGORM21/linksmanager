<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFolderRequest;
use App\Http\Requests\UpdateFolderRequest;
use App\Models\Folder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FolderController extends Controller
{
    public function index(): View
    {
        return view('folders.index', [
            'folders' => auth()->user()->folders()->with('children')->get(),
            'rootFolders' => auth()->user()->folders()->whereNull('parent_id')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreFolderRequest $request): RedirectResponse
    {
        $request->user()->folders()->create($request->validated());

        return redirect()->route('folders.index');
    }

    public function edit(Folder $folder)
    {
        $folder = $this->owned($folder);

        return view('folders.edit', [
            'folder' => $folder,
            'parents' => auth()->user()->folders()->where('id', '!=', $folder->id)->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateFolderRequest $request, Folder $folder): RedirectResponse
    {
        $folder = $this->owned($folder);
        $folder->update($request->validated());

        return redirect()->route('folders.index');
    }

    public function destroy(Folder $folder): RedirectResponse
    {
        $folder = $this->owned($folder);

        DB::transaction(function () use ($folder) {
            $folder->bookmarks()->update(['folder_id' => $folder->parent_id]);
            $folder->children()->update(['parent_id' => $folder->parent_id]);
            $folder->delete();
        });

        return redirect()->route('folders.index');
    }

    private function owned(Folder $folder): Folder
    {
        return auth()->user()->folders()->findOrFail($folder->id);
    }
}
