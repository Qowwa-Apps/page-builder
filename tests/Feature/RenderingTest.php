<?php

use Qowwa\PageBuilder\Blocks\Block;
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Models\Page;
use Qowwa\PageBuilder\Rendering\Renderer;
use Qowwa\PageBuilder\Rendering\RenderMode;
use Qowwa\PageBuilder\Support\BlockRegistry;

function sampleDocument(): Document
{
    $d = Document::empty()->addRow(Document::newRow([6, 6]));
    [$a, $b] = array_column($d->rows[0]['children'], 'id');

    return $d
        ->insertBlock($a, Document::newBlock('heading', ['text' => 'Hello <b>', 'level' => 'h1', 'align' => 'center']))
        ->insertBlock($b, Document::newBlock('button', ['label' => 'Go', 'url' => 'javascript:alert(1)', 'variant' => 'primary', 'align' => 'start']));
}

it('renders rows, columns and escaped blocks', function () {
    $html = app(Renderer::class)->render(sampleDocument());

    expect($html)
        ->toContain('class="pb-row')
        ->toContain('--pb-span:12;--pb-span-md:6')
        ->toContain('<h1 class="pb-heading pb-align-center">Hello &lt;b&gt;</h1>')
        ->toContain('href="#"') // javascript: url neutralised
        ->not->toContain('data-pb-');
});

it('canvas markup equals public markup plus data-pb attributes', function () {
    $renderer = app(Renderer::class);
    $public = $renderer->render(sampleDocument());
    $canvas = $renderer->render(sampleDocument(), RenderMode::Canvas);

    $stripped = preg_replace('/ data-pb-[a-z]+(="[^"]*")?/', '', $canvas);
    expect($stripped)->toBe($public)->and($canvas)->toContain('data-pb-id=');
});

it('applies theme classes and tokens without touching blocks', function () {
    config(['page-builder.theme' => 'default', 'page-builder.themes.default' => [
        'classes' => ['button.primary' => 'btn btn-primary'],
        'tokens' => ['primary' => '#ff0066'],
    ]]);

    $html = app(Renderer::class)->page(sampleDocument(), 'T');

    expect($html)->toContain('btn btn-primary')->toContain('.pb-page{--pb-primary:#ff0066;}');
});

it('upgrades old block props via upgrade()', function () {
    $block = new class extends Block
    {
        public static int $version = 2;

        public static function name(): string
        {
            return 'legacy';
        }

        public static function schema(): array
        {
            return [];
        }

        public static function view(): string
        {
            return 'page-builder::blocks.heading';
        }

        public static function upgrade(array $props, int $from): array
        {
            return $from < 2 ? ['text' => $props['title'], 'level' => 'h3', 'align' => 'start'] : $props;
        }
    };
    app(BlockRegistry::class)->register($block::class);

    $d = Document::empty()->addRow(Document::newRow([12]));
    $d = $d->insertBlock($d->rows[0]['children'][0]['id'], ['id' => 'x1', 'type' => 'legacy', 'v' => 1, 'props' => ['title' => 'Old']]);

    expect(app(Renderer::class)->render($d))->toContain('<h3')->toContain('Old');
});

it('serves published pages and 404s drafts', function () {
    Page::create(['title' => 'About', 'slug' => 'about', 'status' => 'published', 'content' => sampleDocument()]);
    Page::create(['title' => 'Secret', 'slug' => 'secret', 'status' => 'draft', 'content' => sampleDocument()]);

    $this->get('/pages/about')->assertOk()->assertSee('<title>About</title>', false)->assertSee('pb-row', false);
    $this->get('/pages/secret')->assertNotFound();
});
