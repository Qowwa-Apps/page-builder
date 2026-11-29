<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Editor;

use Illuminate\Support\Facades\Cache;
use Qowwa\PageBuilder\Content\Document;

/**
 * Undo/redo stacks of document snapshots, per user + page, kept in the cache next to the Draft
 * so the Livewire payload stays small. One entry per user action.
 */
final class History
{
    public const LIMIT = 50;

    public function __construct(private readonly int|string $userId, private readonly int|string $pageId) {}

    /** Record the state BEFORE a change. Any new change invalidates the redo stack. */
    public function push(Document $before): void
    {
        $state = $this->state();
        $state['past'][] = $before->toArray();
        $state['past'] = array_slice($state['past'], -self::LIMIT);
        $state['future'] = [];
        $this->store($state);
    }

    public function undo(Document $current): ?Document
    {
        $state = $this->state();
        if ($state['past'] === []) {
            return null;
        }
        $previous = array_pop($state['past']);
        $state['future'][] = $current->toArray();
        $this->store($state);

        return Document::fromArray($previous);
    }

    public function redo(Document $current): ?Document
    {
        $state = $this->state();
        if ($state['future'] === []) {
            return null;
        }
        $next = array_pop($state['future']);
        $state['past'][] = $current->toArray();
        $this->store($state);

        return Document::fromArray($next);
    }

    public function canUndo(): bool
    {
        return $this->state()['past'] !== [];
    }

    public function canRedo(): bool
    {
        return $this->state()['future'] !== [];
    }

    public function clear(): void
    {
        Cache::forget($this->key());
    }

    /** @return array{past: list<array<string, mixed>>, future: list<array<string, mixed>>} */
    private function state(): array
    {
        return Cache::get($this->key(), ['past' => [], 'future' => []]);
    }

    private function store(array $state): void
    {
        Cache::put($this->key(), $state, now()->addHours(6));
    }

    private function key(): string
    {
        return "page-builder:history:{$this->userId}:{$this->pageId}";
    }
}
