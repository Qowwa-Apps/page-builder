<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Content;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Immutable value object for a page's node tree: rows > columns > blocks.
 *
 * Every mutating method returns a new Document, so the Livewire editor
 * can swap state atomically and tests can compare before/after.
 *
 * @phpstan-type Node array{id: string, type: string, v?: int, props: array<string, mixed>, children?: list<array<string, mixed>>}
 */
final class Document implements Arrayable
{
    public const SCHEMA_VERSION = 1;

    public const GRID = 12;

    public const BREAKPOINTS = ['base', 'md', 'lg'];

    /** @param list<array<string, mixed>> $rows */
    private function __construct(public readonly array $rows = []) {}

    public static function empty(): self
    {
        return new self([]);
    }

    /** @param array<string, mixed>|null $data */
    public static function fromArray(?array $data): self
    {
        return new self(array_values($data['nodes'] ?? []));
    }

    public function toArray(): array
    {
        return ['version' => self::SCHEMA_VERSION, 'nodes' => $this->rows];
    }

    public function isEmpty(): bool
    {
        return $this->rows === [];
    }

    // ---- factories for nodes ------------------------------------------------

    /** @param array<string, mixed> $props @return array<string, mixed> */
    public static function newBlock(string $type, array $props = [], int $version = 1): array
    {
        return ['id' => (string) Str::ulid(), 'type' => $type, 'v' => $version, 'props' => $props];
    }

    /** @param array<int|string, int>|int $span */
    public static function newColumn(array|int $span = self::GRID, array $children = []): array
    {
        $span = is_int($span) ? ['base' => 12, 'md' => $span] : $span;

        return ['id' => (string) Str::ulid(), 'type' => 'column', 'props' => ['span' => $span], 'children' => $children];
    }

    /** @param list<int> $spans */
    public static function newRow(array $spans = [self::GRID], array $props = []): array
    {
        return [
            'id' => (string) Str::ulid(),
            'type' => 'row',
            'props' => $props,
            'children' => array_map(fn (int $s) => self::newColumn($s), $spans),
        ];
    }

    // ---- reading ------------------------------------------------------------

    /** @return array<string, mixed>|null */
    public function find(string $id): ?array
    {
        $path = $this->pathTo($id);

        return $path === null ? null : $this->get($path);
    }

    public function has(string $id): bool
    {
        return $this->pathTo($id) !== null;
    }

    /** Id of the row that contains (or is) the given node. */
    public function rowIdOf(string $id): ?string
    {
        $path = $this->pathTo($id);

        return $path === null ? null : $this->rows[$path[0]]['id'];
    }

    /** Effective span of a column at a breakpoint (falls back to smaller breakpoints). */
    public static function effectiveSpan(array $column, string $breakpoint = 'md'): int
    {
        $span = $column['props']['span'] ?? [];
        $span = is_int($span) ? ['base' => $span] : $span;
        $order = array_slice(self::BREAKPOINTS, 0, array_search($breakpoint, self::BREAKPOINTS, true) + 1);
        $value = self::GRID;
        foreach ($order as $bp) {
            if (isset($span[$bp])) {
                $value = (int) $span[$bp];
            }
        }

        return max(1, min(self::GRID, $value));
    }

    // ---- mutations ----------------------------------------------------------

    /** @param array<string, mixed>|null $row */
    public function addRow(?array $row = null, ?int $index = null): self
    {
        $rows = $this->rows;
        $index = $index === null ? count($rows) : max(0, min($index, count($rows)));
        array_splice($rows, $index, 0, [$row ?? self::newRow()]);

        return new self($rows);
    }

    /** Appends a column and spreads the row evenly (at every breakpoint that is set). */
    public function addColumn(string $rowId): self
    {
        $path = $this->requirePath($rowId, 'row');
        $row = $this->get($path);
        if (count($row['children']) >= self::GRID) {
            throw new InvalidArgumentException('A row can hold at most '.self::GRID.' columns.');
        }
        $row['children'][] = self::newColumn(1);
        $count = count($row['children']);
        $base = intdiv(self::GRID, $count);
        foreach ($row['children'] as $i => &$col) {
            $span = $base + ($i === $count - 1 ? self::GRID % $count : 0);
            $col['props']['span'] = ['base' => 12, 'md' => $span];
        }
        unset($col);

        return $this->set($path, $row);
    }

    /**
     * Moves the boundary between this column and its neighbour so the row total is preserved.
     * The last column resizes against its previous sibling.
     */
    public function resizeColumn(string $columnId, int $span, string $breakpoint = 'md'): self
    {
        $path = $this->requirePath($columnId, 'column');
        $rowPath = array_slice($path, 0, 1);
        $row = $this->get($rowPath);
        $cols = $row['children'];
        $i = end($path);
        $count = count($cols);

        if ($count === 1) {
            $cols[0]['props']['span'][$breakpoint] = max(1, min(self::GRID, $span));
        } else {
            [$a, $b] = $i < $count - 1 ? [$i, $i + 1] : [$i - 1, $i];
            $total = self::effectiveSpan($cols[$a], $breakpoint) + self::effectiveSpan($cols[$b], $breakpoint);
            $wanted = $i === $a ? $span : $total - $span; // span of $a
            $left = max(1, min($total - 1, $wanted));
            $cols[$a]['props']['span'][$breakpoint] = $left;
            $cols[$b]['props']['span'][$breakpoint] = $total - $left;
        }
        $row['children'] = $cols;

        return $this->set($rowPath, $row);
    }

    /** Inserts a block node into a column. */
    public function insertBlock(string $columnId, array $block, ?int $index = null): self
    {
        $path = $this->requirePath($columnId, 'column');
        $col = $this->get($path);
        $index = $index === null ? count($col['children']) : max(0, min($index, count($col['children'])));
        array_splice($col['children'], $index, 0, [$block]);

        return $this->set($path, $col);
    }

    /** @param array<string, mixed> $props merged over existing props */
    public function updateProps(string $id, array $props): self
    {
        $path = $this->requirePath($id);
        $node = $this->get($path);
        $node['props'] = array_replace($node['props'], $props);

        return $this->set($path, $node);
    }

    public function remove(string $id): self
    {
        $path = $this->requirePath($id);
        $rows = $this->rows;
        $this->unsetAt($rows, $path);

        return new self($rows);
    }

    /** Swaps a node with its previous (-1) or next (+1) sibling. No-op at the edges. */
    public function move(string $id, int $direction): self
    {
        $path = $this->requirePath($id);
        $index = array_pop($path);
        $target = $index + ($direction < 0 ? -1 : 1);
        $rows = $this->rows;
        $siblings = &$this->listAt($rows, $path);
        if (! isset($siblings[$target])) {
            return $this;
        }
        [$siblings[$index], $siblings[$target]] = [$siblings[$target], $siblings[$index]];

        return new self($rows);
    }

    /** Deep copy with fresh ids, inserted right after the original. */
    public function duplicate(string $id): self
    {
        $path = $this->requirePath($id);
        $copy = $this->reId($this->get($path));
        $index = array_pop($path);
        $rows = $this->rows;
        $siblings = &$this->listAt($rows, $path);
        array_splice($siblings, $index + 1, 0, [$copy]);

        return new self($rows);
    }

    // ---- internals ----------------------------------------------------------

    /** @return list<int|string>|null keys from the rows list down to the node */
    private function pathTo(string $id): ?array
    {
        $walk = function (array $nodes, array $prefix) use (&$walk, $id): ?array {
            foreach ($nodes as $i => $node) {
                $here = [...$prefix, $i];
                if (($node['id'] ?? null) === $id) {
                    return $here;
                }
                if (! empty($node['children']) && ($found = $walk($node['children'], [...$here, 'children'])) !== null) {
                    return $found;
                }
            }

            return null;
        };

        return $walk($this->rows, []);
    }

    private function requirePath(string $id, ?string $type = null): array
    {
        $path = $this->pathTo($id);
        if ($path === null) {
            throw new InvalidArgumentException("Node [{$id}] not found.");
        }
        if ($type !== null && $this->get($path)['type'] !== $type) {
            throw new InvalidArgumentException("Node [{$id}] is not a {$type}.");
        }

        return $path;
    }

    private function get(array $path): array
    {
        $node = $this->rows;
        foreach ($path as $key) {
            $node = $node[$key];
        }

        return $node;
    }

    private function set(array $path, array $value): self
    {
        $rows = $this->rows;
        $ref = &$rows;
        foreach ($path as $key) {
            $ref = &$ref[$key];
        }
        $ref = $value;

        return new self($rows);
    }

    private function unsetAt(array &$rows, array $path): void
    {
        $index = array_pop($path);
        $list = &$this->listAt($rows, $path);
        array_splice($list, $index, 1);
    }

    /** Reference to the sibling list that ends the given parent path. */
    private function &listAt(array &$rows, array $parentPath): array
    {
        $ref = &$rows;
        foreach ($parentPath as $key) {
            $ref = &$ref[$key];
        }

        return $ref;
    }

    private function reId(array $node): array
    {
        $node['id'] = (string) Str::ulid();
        if (isset($node['children'])) {
            $node['children'] = array_map(fn ($c) => $this->reId($c), $node['children']);
        }

        return $node;
    }
}
