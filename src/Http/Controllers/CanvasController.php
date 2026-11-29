<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Http\Controllers;

use Filament\Facades\Filament;
use Illuminate\Http\Response;
use Qowwa\PageBuilder\Editor\Draft;
use Qowwa\PageBuilder\Filament\Resources\PageResource;
use Qowwa\PageBuilder\Rendering\Renderer;
use Qowwa\PageBuilder\Rendering\RenderMode;
use Qowwa\PageBuilder\Themes\ThemeResolver;

/**
 * Renders the page for the editor iframe. Registered inside the Filament panel's authenticated
 * routes, so only signed-in panel users reach it. Same layout + views as the public page; the only
 * additions are data-pb-* attributes and the overlay script injected before </body>.
 */
final class CanvasController
{
    public function __invoke(string|int $record, Renderer $renderer, ThemeResolver $themes): Response
    {
        $page = config('page-builder.model')::query()->findOrFail($record);
        $user = Filament::auth()->user();
        abort_unless($user !== null && PageResource::canEdit($page), 403);

        $document = Draft::get($user->getAuthIdentifier(), $page->getKey()) ?? $page->content;
        $html = $renderer->page($document, $page->title, RenderMode::Canvas, $themes->resolve($page->theme));

        $script = '<script>'.file_get_contents(__DIR__.'/../../../resources/js/canvas.js').'</script>';
        $html = str_contains($html, '</body>')
            ? preg_replace('~</body>~i', addcslashes($script, '\\$').'</body>', $html, 1)
            : $html.$script;

        return response($html)->header('X-Frame-Options', 'SAMEORIGIN')->header('Cache-Control', 'no-store');
    }
}
