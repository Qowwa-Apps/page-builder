<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Rendering;

use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Contracts\Theme;
use Qowwa\PageBuilder\Support\BlockRegistry;
use Qowwa\PageBuilder\Themes\ThemeResolver;

/**
 * One pipeline for the public page and the editor canvas:
 * upgrade props -> batch prepare per block type -> render nodes bottom-up with Blade.
 */
final class Renderer
{
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly ThemeResolver $themes,
    ) {}

    /** Page markup only (no <html>), wrapped in the theme's container. */
    public function render(Document $document, RenderMode $mode = RenderMode::Public, ?Theme $theme = null): string
    {
        $theme ??= $this->themes->resolve();
        $ctx = $this->context($document, $theme, $mode);
        $rows = implode('', array_map(fn ($row) => $this->node($row, $ctx), $document->rows));

        return $this->wrapper($rows, $theme, $mode);
    }

    /** Markup of a single row (used for live patching in the canvas). */
    public function renderRow(Document $document, string $rowId, RenderMode $mode = RenderMode::Canvas, ?Theme $theme = null): string
    {
        $theme ??= $this->themes->resolve();
        $row = $document->find($rowId);
        abort_if($row === null || $row['type'] !== 'row', 404);

        return $this->node($row, $this->context($document, $theme, $mode));
    }

    /** Full HTML document through the theme's layout. */
    public function page(Document $document, string $title, RenderMode $mode = RenderMode::Public, ?Theme $theme = null): string
    {
        $theme ??= $this->themes->resolve();

        return View::make($theme->layout(), [
            'title' => $title,
            'theme' => $theme,
            'content' => new HtmlString($this->render($document, $mode, $theme)),
        ])->render();
    }

    private function wrapper(string $rows, Theme $theme, RenderMode $mode): string
    {
        $attrs = $mode === RenderMode::Canvas ? ' data-pb-root' : '';

        return '<div class="pb-page '.e($theme->containerClass()).'"'.$attrs.'>'.$rows.'</div>';
    }

    /** @return array{theme: Theme, mode: RenderMode, data: array<string, array<string, mixed>>} */
    private function context(Document $document, Theme $theme, RenderMode $mode): array
    {
        // Group props of every known block by type so each type can batch-load once.
        $byType = [];
        $walk = function (array $nodes) use (&$walk, &$byType) {
            foreach ($nodes as $node) {
                if (($class = $this->registry->resolve($node['type'])) !== null) {
                    $byType[$class][$node['id']] = $this->upgraded($class, $node);
                }
                if (isset($node['children'])) {
                    $walk($node['children']);
                }
            }
        };
        $walk($document->rows);

        $data = [];
        foreach ($byType as $class => $propsById) {
            $data += $class::prepare($propsById);
        }

        return ['theme' => $theme, 'mode' => $mode, 'data' => $data];
    }

    /** Editor hooks for a node: empty on the public page, data-pb-* attributes in the canvas. */
    private function hooks(array $node, array $ctx): HtmlString
    {
        if ($ctx['mode'] !== RenderMode::Canvas) {
            return new HtmlString('');
        }
        $label = ($class = $this->registry->resolve($node['type'])) ? $class::label() : ucfirst($node['type']);

        return new HtmlString(' data-pb-id="'.e($node['id']).'" data-pb-type="'.e($node['type']).'" data-pb-label="'.e($label).'"');
    }

    /** @return array<string, mixed> */
    private function upgraded(string $class, array $node): array
    {
        $from = (int) ($node['v'] ?? 1);

        return $from < $class::$version ? $class::upgrade($node['props'], $from) : $node['props'];
    }

    private function node(array $node, array $ctx): string
    {
        $pb = $this->hooks($node, $ctx);

        if ($node['type'] === 'row' || $node['type'] === 'column') {
            $inner = implode('', array_map(fn ($c) => $this->node($c, $ctx), $node['children'] ?? []));

            /** @var view-string $view */
            $view = $node['type'] === 'row' ? 'page-builder::nodes.row' : 'page-builder::nodes.column';

            return trim(View::make($view, [
                'props' => $node['props'], 'content' => new HtmlString($inner), 'pb' => $pb, 'node' => $node,
            ])->render());
        }

        $class = $this->registry->resolve($node['type']);
        if ($class === null) {
            return $ctx['mode'] === RenderMode::Canvas
                ? '<div class="pb-unknown"'.$pb.'>'.e(__('page-builder::editor.unknown_block', ['type' => $node['type']])).'</div>'
                : '<!-- unknown page-builder block -->';
        }

        $theme = $ctx['theme'];

        // Container blocks (e.g. tabs) get their children pre-rendered, one panel per child node.
        $panels = $class::isContainer()
            ? array_map(fn (array $child) => [
                'id' => $child['id'],
                'title' => (string) ($child['props']['title'] ?? ''),
                'html' => new HtmlString(implode('', array_map(fn ($c) => $this->node($c, $ctx), $child['children'] ?? []))),
                'pb' => $this->hooks($child, $ctx),
            ], $node['children'] ?? [])
            : [];

        /** @var view-string $blockView */
        $blockView = $class::view();

        return trim(View::make($blockView, [
            'props' => $this->upgraded($class, $node) + $class::defaults(),
            'data' => $ctx['data'][$node['id']] ?? [],
            'panels' => $panels,
            'pb' => $pb,
            'node' => $node,
            'cls' => fn (string $key, string $own = ''): string => trim($own.' '.($theme->classes()[$key] ?? '')),
        ])->render());
    }
}
