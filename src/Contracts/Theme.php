<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Contracts;

/**
 * Describes how the HOST SITE looks. Blocks never carry their own visual design;
 * they pull it from here (assets + design tokens + layout).
 */
interface Theme
{
    /** Site CSS URLs loaded on the public page and inside the editor canvas. @return list<string> */
    public function stylesheets(): array;

    /** Site JS URLs (loaded as deferred scripts). @return list<string> */
    public function scripts(): array;

    /** Blade layout wrapping the rendered page. Receives $title, $content, $theme. */
    public function layout(): string;

    /** Map of --pb-* custom property (without the dashes prefix) => CSS value. @return array<string, string> */
    public function tokens(): array;

    /** Extra classes per element key, e.g. ['button.primary' => 'btn btn-primary']. Lets Bootstrap/Tailwind sites reuse their own component classes. @return array<string, string> */
    public function classes(): array;

    public function bodyClass(): string;

    /** Class applied to the page wrapper that holds rows (e.g. "container mx-auto"). */
    public function containerClass(): string;
}
