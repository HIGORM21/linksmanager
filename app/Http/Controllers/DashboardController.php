<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = $user->bookmarks()->with(['folder', 'tags']);

        if ($search = $request->string('q')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%");
            });
        }

        if ($folder = $request->integer('folder')) {
            if ($user->folders()->whereKey($folder)->exists()) {
                $query->where('folder_id', $folder);
            }
        }

        if ($tag = $request->integer('tag')) {
            if ($user->tags()->whereKey($tag)->exists()) {
                $query->whereHas('tags', fn ($q) => $q->where('tags.id', $tag));
            }
        }

        if ($request->boolean('favorites')) {
            $query->where('is_favorite', true);
        }

        if ($request->boolean('read_later')) {
            $query->where('is_read_later', true);
        }

        $sort = $request->string('sort')->toString();
        $query->when($sort === 'title', fn ($q) => $q->orderBy('title'))
            ->when($sort === 'oldest', fn ($q) => $q->orderBy('created_at'))
            ->when(! in_array($sort, ['title', 'oldest']), fn ($q) => $q->latest());

        return view('dashboard', [
            'bookmarks' => $query->paginate(20)->withQueryString(),
            'folders' => $user->folders()->orderBy('name')->get(),
            'tags' => $user->tags()->orderBy('name')->get(),
            'report' => Cache::pull("import-result:{$user->id}"),
        ]);
    }
}
