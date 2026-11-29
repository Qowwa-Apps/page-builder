<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Themes;

use Qowwa\PageBuilder\Contracts\Theme;

/** Theme described by a plain config array. Enough for most sites. */
final class ConfigTheme implements Theme
{
    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config = []) {}

    public function stylesheets(): array
    {
        return array_values($this->config['stylesheets'] ?? []);
    }

    public function scripts(): array
    {
        return array_values($this->config['scripts'] ?? []);
    }

    public function layout(): string
    {
        return $this->config['layout'] ?? 'page-builder::layouts.default';
    }

    public function tokens(): array
    {
        return $this->config['tokens'] ?? [];
    }

    public function classes(): array
    {
        return $this->config['classes'] ?? [];
    }

    public function bodyClass(): string
    {
        return $this->config['body_class'] ?? '';
    }

    public function containerClass(): string
    {
        return $this->config['container_class'] ?? '';
    }
}
