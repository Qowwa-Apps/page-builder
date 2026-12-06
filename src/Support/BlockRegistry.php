<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Support;

use InvalidArgumentException;
use Qowwa\PageBuilder\Blocks\Block;

final class BlockRegistry
{
    /** @var array<string, class-string<Block>> */
    private array $blocks = [];

    /** @param  string|list<string>  $blocks  class names; anything that does not extend Block is rejected */
    public function register(string|array $blocks): self
    {
        foreach ((array) $blocks as $class) {
            if (! is_subclass_of($class, Block::class)) {
                throw new InvalidArgumentException("[{$class}] must extend ".Block::class);
            }
            $this->blocks[$class::name()] = $class;
        }

        return $this;
    }

    /** @return class-string<Block>|null */
    public function resolve(string $name): ?string
    {
        return $this->blocks[$name] ?? null;
    }

    /** @return array<string, class-string<Block>> */
    public function all(): array
    {
        return $this->blocks;
    }

    /** @return array<string, array<string, class-string<Block>>> grouped by category, for the picker */
    public function grouped(): array
    {
        $groups = [];
        foreach ($this->blocks as $name => $class) {
            $groups[$class::category()][$name] = $class;
        }
        // Most-used first; unknown categories (from custom blocks) go last, alphabetically.
        $order = array_flip(['Text', 'Media', 'Components', 'Layout']);
        uksort($groups, fn ($a, $b) => [$order[$a] ?? 99, $a] <=> [$order[$b] ?? 99, $b]);

        return $groups;
    }
}
