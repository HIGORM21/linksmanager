<?php

namespace App\Services;

use App\Models\Bookmark;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Str;

class ImportService
{
    public function import(int $userId, string $filePath, string $extension): ImportResult
    {
        $contents = (string) file_get_contents($filePath);

        return $extension === 'csv'
            ? $this->importCsv($userId, $contents)
            : $this->importNetscapeHtml($userId, $contents);
    }

    public function importNetscapeHtml(int $userId, string $contents): ImportResult
    {
        $result = new ImportResult;
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML($contents, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        $rootDl = $doc->getElementsByTagName('dl')->item(0);
        if ($rootDl instanceof DOMElement) {
            $this->walk($userId, $rootDl, null, $result);
        }

        return $result;
    }

    private function walk(int $userId, DOMNode $parent, ?int $parentId, ImportResult $result): void
    {
        foreach ($parent->childNodes as $node) {
            if (! $node instanceof DOMElement || $node->tagName !== 'dt') {
                continue;
            }

            $link = null;
            $heading = null;
            foreach ($node->childNodes as $child) {
                if (! $child instanceof DOMElement) {
                    continue;
                }
                if ($child->tagName === 'a') {
                    $link = $child;
                    break;
                }
                if ($child->tagName === 'h3') {
                    $heading = $child;
                }
            }

            if ($link instanceof DOMElement) {
                $this->createBookmark($userId, $link, $parentId, $result);

                continue;
            }

            if ($heading instanceof DOMElement) {
                $name = trim($heading->textContent);
                $folder = User::find($userId)->folders()->firstOrCreate(
                    ['parent_id' => $parentId, 'name' => $name ?: 'Sem nome']
                );
                $childDl = $this->childDl($heading);
                if ($childDl instanceof DOMElement) {
                    $this->walk($userId, $childDl, $folder->id, $result);
                }
            }
        }
    }

    private function childDl(DOMElement $node): ?DOMElement
    {
        foreach ($node->parentNode->childNodes as $sibling) {
            if ($sibling instanceof DOMElement && $sibling->tagName === 'dl') {
                return $sibling;
            }
        }

        $sibling = $node->parentNode;
        while (($sibling = $sibling->nextSibling) !== null) {
            if ($sibling instanceof DOMElement) {
                return $sibling->tagName === 'dl' ? $sibling : null;
            }
        }

        return null;
    }

    private function createBookmark(int $userId, DOMElement $link, ?int $parentId, ImportResult $result): void
    {
        $url = trim($link->getAttribute('href'));
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            $result->addError("URL inválida: {$url}");

            return;
        }

        $bookmark = User::find($userId)->bookmarks()->create([
            'folder_id' => $parentId,
            'url' => $url,
            'title' => trim($link->textContent) ?: $url,
            'description' => $link->getAttribute('description') ?: null,
            'is_favorite' => $link->getAttribute('private') === '' || $link->getAttribute('private') !== 'true',
        ]);

        $tags = array_filter(array_map('trim', explode(',', $link->getAttribute('tags'))));
        $this->attachTags($userId, $bookmark, $tags);

        $result->imported++;
    }

    public function importCsv(int $userId, string $contents): ImportResult
    {
        $result = new ImportResult;
        $lines = preg_split('/\r\n|\r|\n/', $contents);
        $lines = array_values(array_filter($lines, fn ($l) => trim((string) $l) !== ''));

        if (! $lines) {
            return $result;
        }

        $header = str_getcsv($lines[0]);
        $hasHeader = count(array_intersect($header, ['url', 'title', 'description', 'tags', 'folder', 'is_favorite', 'is_read_later'])) > 0;

        foreach ($lines as $index => $line) {
            if ($hasHeader && $index === 0) {
                continue;
            }

            $row = str_getcsv($line);
            $cols = $hasHeader
                ? array_combine($header, array_pad($row, count($header), ''))
                : [
                    'url' => $row[0] ?? '',
                    'title' => $row[1] ?? '',
                    'description' => $row[2] ?? '',
                    'tags' => $row[3] ?? '',
                    'folder' => $row[4] ?? '',
                    'is_favorite' => $row[5] ?? '0',
                    'is_read_later' => $row[6] ?? '0',
                ];

            $url = trim((string) ($cols['url'] ?? ''));
            if (! filter_var($url, FILTER_VALIDATE_URL)) {
                $result->addError('Linha '.($index + 1).': URL inválida.');

                continue;
            }

            $folderId = null;
            if (! empty($cols['folder'])) {
                $folderId = $this->resolveFolderPath($userId, (string) $cols['folder']);
            }

            $bookmark = User::find($userId)->bookmarks()->create([
                'folder_id' => $folderId,
                'url' => $url,
                'title' => trim((string) ($cols['title'] ?? '')) ?: $url,
                'description' => $cols['description'] ?? null ?: null,
                'is_favorite' => $this->toBool($cols['is_favorite'] ?? '0'),
                'is_read_later' => $this->toBool($cols['is_read_later'] ?? '0'),
            ]);

            $this->attachTags($userId, $bookmark, explode(',', (string) ($cols['tags'] ?? '')));

            $result->imported++;
        }

        return $result;
    }

    private function resolveFolderPath(int $userId, string $path): ?int
    {
        $parentId = null;
        foreach (explode('/', $path) as $segment) {
            $segment = trim($segment);
            if ($segment === '') {
                continue;
            }
            $folder = User::find($userId)->folders()->firstOrCreate(
                ['parent_id' => $parentId, 'name' => $segment]
            );
            $parentId = $folder->id;
        }

        return $parentId;
    }

    private function attachTags(int $userId, Bookmark $bookmark, array $tags): void
    {
        $ids = [];
        foreach ($tags as $tagName) {
            $tagName = trim((string) $tagName);
            if ($tagName === '') {
                continue;
            }
            $tag = User::find($userId)->tags()->firstOrCreate(
                ['slug' => Str::slug($tagName)],
                ['name' => $tagName]
            );
            $ids[] = $tag->id;
        }
        $bookmark->tags()->sync($ids);
    }

    private function toBool(mixed $value): bool
    {
        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on']);
    }
}
