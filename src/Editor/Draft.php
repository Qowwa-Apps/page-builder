<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Editor;

use Illuminate\Support\Facades\Cache;
use Qowwa\PageBuilder\Content\Document;

/**
 * Unsaved editor state, shared with the canvas iframe so a reload never loses work.
 * Per user + page; discarded on save.
 */
final class Draft
{
    private static function key(int|string $userId, int|string $pageId): string
    {
        return "page-builder:draft:{$userId}:{$pageId}";
    }

    public static function put(int|string $userId, int|string $pageId, Document $document): void
    {
        Cache::put(self::key($userId, $pageId), $document->toArray(), now()->addHours(6));
    }

    public static function get(int|string $userId, int|string $pageId): ?Document
    {
        $data = Cache::get(self::key($userId, $pageId));

        return $data === null ? null : Document::fromArray($data);
    }

    public static function forget(int|string $userId, int|string $pageId): void
    {
        Cache::forget(self::key($userId, $pageId));
    }
}
