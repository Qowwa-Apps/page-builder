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

    public function palette(): array
    {
        $tokens = $this->tokens();
        $entries = [
            // Without a config token the colour defers to --pb-primary, so CSS (e.g. the Tailwind adapter) can set it.
            'primary' => ['label' => __('page-builder::blocks.palette.primary'), 'color' => $tokens['primary'] ?? 'var(--pb-primary, #1f2937)', 'on' => $tokens['on-primary'] ?? 'var(--pb-on-primary, #fff)', 'swatch' => isset($tokens['primary']) ? null : '#1f2937'],
            'secondary' => ['label' => __('page-builder::blocks.palette.secondary'), 'color' => $tokens['secondary'] ?? 'var(--pb-secondary, #6b7280)', 'on' => $tokens['on-secondary'] ?? 'var(--pb-on-secondary, #fff)', 'swatch' => isset($tokens['secondary']) ? null : '#6b7280'],
        ];
        // Config entries add colours, or refine primary/secondary (e.g. give a `var()` token a swatch for the admin).
        foreach ((array) ($this->config['palette'] ?? []) as $key => $entry) {
            $entry = is_array($entry) ? $entry : ['color' => (string) $entry];
            $entries[$key] = array_merge($entries[$key] ?? [], array_filter($entry, fn ($value) => $value !== null && $value !== ''));
        }

        $palette = [];
        foreach ($entries as $key => $entry) {
            $color = (string) ($entry['color'] ?? '#000000');
            $palette[$key] = [
                'label' => (string) ($entry['label'] ?? ucfirst((string) $key)),
                'color' => $color,
                'on' => (string) ($entry['on'] ?? '#fff'),
                'swatch' => (string) ($entry['swatch'] ?? $color),
            ];
        }

        return $palette;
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
