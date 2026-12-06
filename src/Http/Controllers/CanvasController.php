<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Http\Controllers;

use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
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
        $resource = Filament::getModelResource($page) ?? PageResource::class;
        abort_unless($user !== null && $resource::canEdit($page), 403);

        $document = Draft::get($user->getAuthIdentifier(), $page->getKey()) ?? $page->getPageBuilderContent();
        $html = $renderer->page($document, $page->getPageBuilderTitle(), RenderMode::Canvas, $themes->resolve($page->getPageBuilderTheme()));

        $script = '<script>window.__pbUi='.json_encode(self::uiColors() + ['t' => trans('page-builder::canvas')], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES).';</script>'
            .'<script>'.file_get_contents(__DIR__.'/../../../resources/js/canvas.js').'</script>';
        $html = str_contains($html, '</body>')
            ? preg_replace('~</body>~i', addcslashes($script, '\\$').'</body>', $html, 1)
            : $html.$script;

        return response($html)->header('X-Frame-Options', 'SAMEORIGIN')->header('Cache-Control', 'no-store');
    }

    /**
     * The panel's primary colour shades for the overlay (outlines, toolbar, add buttons), so the editor UI
     * matches the host panel instead of a fixed colour.
     *
     * @return array{base: string, strong: string, hover: string, soft: string, tint: string}
     */
    private static function uiColors(): array
    {
        $shades = FilamentColor::getColor('primary') ?? Color::Indigo;

        return [
            'base' => (string) ($shades[500] ?? Color::Indigo[500]),
            'strong' => (string) ($shades[600] ?? Color::Indigo[600]),
            'hover' => (string) ($shades[700] ?? Color::Indigo[700]),
            'soft' => (string) ($shades[300] ?? Color::Indigo[300]),
            'tint' => (string) ($shades[50] ?? Color::Indigo[50]),
        ];
    }
}
