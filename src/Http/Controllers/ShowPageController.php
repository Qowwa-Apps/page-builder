<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Http\Controllers;

use Illuminate\Http\Response;
use Qowwa\PageBuilder\Rendering\Renderer;
use Qowwa\PageBuilder\Themes\ThemeResolver;

final class ShowPageController
{
    public function __invoke(string $slug, Renderer $renderer, ThemeResolver $themes): Response
    {
        $page = config('page-builder.model')::query()->published()->where('slug', $slug)->firstOrFail();

        return response($renderer->page($page->content, $page->title, theme: $themes->resolve($page->theme)));
    }
}
