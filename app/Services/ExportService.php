<?php

namespace App\Services;

use App\Models\Folder;
use App\Models\User;

class ExportService
{
    public function toNetscapeHtml(User $user): string
    {
        $html = "<!DOCTYPE NETSCAPE-Bookmark-file-1>\n"
            ."<META HTTP-EQUIV=\"Content-Type\" CONTENT=\"text/html; charset=UTF-8\">\n"
            ."<TITLE>Bookmarks</TITLE>\n"
            ."<H1>Bookmarks</H1>\n"
            ."<DL><p>\n";

        foreach ($user->folders()->whereNull('parent_id')->with('children')->get() as $folder) {
            $html .= $this->renderFolder($user, $folder, 1);
        }

        foreach ($user->bookmarks()->with('tags')->whereNull('folder_id')->orderBy('title')->get() as $bookmark) {
            $html .= $this->renderBookmark($bookmark, 1);
        }

        return $html."</DL><p>\n";
    }

    private function renderFolder(User $user, Folder $folder, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        $out = $indent.'<DT><H3>'.e($folder->name)."</H3>\n"
            .$indent."<DL><p>\n";

        foreach ($folder->children as $child) {
            $out .= $this->renderFolder($user, $child, $depth + 1);
        }

        foreach ($folder->bookmarks()->with('tags')->orderBy('title')->get() as $bookmark) {
            $out .= $this->renderBookmark($bookmark, $depth + 1);
        }

        return $out.$indent."</DL><p>\n";
    }

    private function renderBookmark($bookmark, int $depth): string
    {
        $indent = str_repeat('    ', $depth);
        $tags = $bookmark->tags->pluck('name')->implode(',');
        $attr = 'href="'.e($bookmark->url).'"';
        if ($tags) {
            $attr .= ' TAGS="'.e($tags).'"';
        }
        $attr .= ' ADD_DATE="'.$bookmark->created_at->timestamp.'"';
        $attr .= $bookmark->is_favorite ? '' : ' PRIVATE="true"';

        return $indent.'<DT><A '.$attr.'>'.e($bookmark->title).'</A>'."\n";
    }

    public function toCsv(User $user): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['url', 'title', 'description', 'tags', 'folder', 'is_favorite', 'is_read_later']);

        $folders = $user->folders()->get()->keyBy('id');
        foreach ($user->bookmarks()->with('tags')->orderBy('title')->get() as $bookmark) {
            $folderName = $bookmark->folder_id ? $this->folderPath($bookmark->folder_id, $folders) : '';
            fputcsv($handle, [
                $bookmark->url,
                $bookmark->title,
                $bookmark->description,
                $bookmark->tags->pluck('name')->implode(','),
                $folderName,
                $bookmark->is_favorite ? '1' : '0',
                $bookmark->is_read_later ? '1' : '0',
            ]);
        }

        rewind($handle);

        return (string) stream_get_contents($handle);
    }

    private function folderPath(int $id, $folders): string
    {
        $parts = [];
        $current = $folders->get($id);
        while ($current) {
            array_unshift($parts, $current->name);
            $current = $current->parent_id ? $folders->get($current->parent_id) : null;
        }

        return implode('/', $parts);
    }
}
