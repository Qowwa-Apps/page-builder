<?php

use Illuminate\Support\Facades\Storage;
use Qowwa\PageBuilder\Blocks\Button;
use Qowwa\PageBuilder\Blocks\Carousel;
use Qowwa\PageBuilder\Blocks\Image;
use Qowwa\PageBuilder\Blocks\Video;
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Rendering\Renderer;
use Qowwa\PageBuilder\Rendering\RenderMode;
use Qowwa\PageBuilder\Support\BlockRegistry;
use Qowwa\PageBuilder\Support\Css;
use Qowwa\PageBuilder\Support\Media;
use Qowwa\PageBuilder\Support\Palette;
use Qowwa\PageBuilder\Themes\ConfigTheme;
use Qowwa\PageBuilder\Themes\ThemeResolver;

function renderBlock(string $type, array $props = []): string
{
    $class = app(BlockRegistry::class)->resolve($type);
    $d = Document::empty()->addRow(Document::newRow([12]));
    $d = $d->insertBlock($d->rows[0]['children'][0]['id'], Document::newBlock($type, $props + $class::defaults()));

    return app(Renderer::class)->render($d);
}

it('registers every shipped block', function () {
    expect(array_keys(app(BlockRegistry::class)->all()))->toEqualCanonicalizing([
        'heading', 'text', 'quote', 'list', 'image', 'gallery', 'carousel', 'video', 'button', 'card', 'accordion', 'spacer', 'divider', 'tabs', 'map',
    ]);
});

it('renders every block with defaults, identical in public and canvas modes', function (string $type) {
    $class = app(BlockRegistry::class)->resolve($type);
    $d = Document::empty()->addRow(Document::newRow([12]));
    $d = $d->insertBlock($d->rows[0]['children'][0]['id'], Document::newBlock($type, $class::defaults()));

    $public = app(Renderer::class)->render($d);
    $canvas = app(Renderer::class)->render($d, RenderMode::Canvas);

    expect(preg_replace('/ data-pb-[a-z]+(="[^"]*")?/', '', $canvas))->toBe($public);
})->with(['heading', 'text', 'quote', 'list', 'image', 'gallery', 'carousel', 'video', 'button', 'card', 'accordion', 'spacer', 'divider', 'tabs', 'map']);

it('escapes editor text everywhere', function (string $type, array $props) {
    expect(renderBlock($type, $props))->not->toContain('<script>');
})->with([
    'quote' => ['quote', ['text' => '<script>x</script>', 'author' => '<script>']],
    'list' => ['list', ['items' => ['<script>x</script>']]],
    'card' => ['card', ['title' => '<script>', 'text' => '<script>']],
    'accordion' => ['accordion', ['items' => [['question' => '<script>', 'answer' => '<script>']]]],
    'text' => ['text', ['content' => '<p>ok</p><script>alert(1)</script>']],
]);

it('only embeds allow-listed video providers', function (string $url, ?string $embed) {
    expect(Video::embedUrl($url))->toBe($embed);
})->with([
    ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    ['https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    ['https://vimeo.com/76979871', 'https://player.vimeo.com/video/76979871'],
    ['https://www.dailymotion.com/video/x8abcd1', 'https://www.dailymotion.com/embed/video/x8abcd1'],
    ['https://dai.ly/x8abcd1', 'https://www.dailymotion.com/embed/video/x8abcd1'],
    ['https://www.loom.com/share/0123456789abcdef0123456789abcdef', 'https://www.loom.com/embed/0123456789abcdef0123456789abcdef'],
    ['https://acme.wistia.com/medias/abcde12345', 'https://fast.wistia.net/embed/iframe/abcde12345'],
    ['https://wi.st/medias/abcde12345', 'https://fast.wistia.net/embed/iframe/abcde12345'],
    ['https://evil.example/watch?v=dQw4w9WgXcQ', null],
    ['https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ', null],
    ['javascript:alert(1)', null],
]);

it('never embeds an unknown video host', function () {
    expect(renderBlock('video', ['url' => 'https://evil.example/x']))->not->toContain('<iframe');
});

it('drops the old video shape when upgrading and always renders wide', function () {
    expect(Video::upgrade(['url' => 'x', 'ratio' => '1/1'], 1))->toBe(['url' => 'x']);
    expect(renderBlock('video', ['url' => 'https://vimeo.com/76979871', 'size' => 'small', 'align' => 'end']))
        ->toContain('pb-size-small pb-self-end')->not->toContain('aspect-ratio');
});

it('caps images at their real width and ignores unknown sizes', function () {
    $html = renderBlock('image', ['src' => 'https://x.test/a.jpg', 'size' => 'medium', 'align' => 'center', 'w' => 800, 'h' => 600]);
    expect($html)->toContain('pb-size-medium pb-self-center')->toContain('--pb-media-max: 800px')
        ->toContain('width="800" height="600"');
    expect(renderBlock('image', ['src' => 'https://x.test/a.jpg', 'size' => '"><script>']))->toContain('pb-size-full')->not->toContain('<script>');
});

it('measures an uploaded image when its settings are applied', function () {
    Storage::fake('public');
    Storage::disk('public')->put('page-builder/a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAIAAAADCAYAAAC56t6BAAAAEUlEQVR4nGP4z8DwHwwZGAAmAAj/HuZnAAAAAElFTkSuQmCC'));

    expect(Image::prepareSettings(['src' => ['k' => 'page-builder/a.png']]))->toMatchArray(['w' => 2, 'h' => 3])
        ->and(Image::prepareSettings(['src' => null]))->toMatchArray(['w' => null, 'h' => null]);
});

it('neutralises unsafe links in buttons and cards', function () {
    expect(renderBlock('button', ['url' => 'javascript:alert(1)']))->toContain('href="#"')
        ->and(renderBlock('card', ['button_label' => 'Go', 'button_url' => 'javascript:alert(1)']))->toContain('href="#"');
});

it('renders list styles and gallery columns from plain-language choices', function () {
    expect(renderBlock('list', ['style' => 'numbers']))->toContain('<ol class="pb-list pb-list--numbers"')
        ->and(renderBlock('gallery', ['images' => ['https://x.test/a.jpg'], 'columns' => 'c4']))->toContain('--pb-gallery-cols: 4')
        ->toContain('src="https://x.test/a.jpg"');
});

it('colours headings from the theme palette and ignores unknown colours', function () {
    expect(renderBlock('heading', ['color' => 'primary']))->toContain('pb-color-primary')
        ->and(renderBlock('heading', ['color' => 'default']))->not->toContain('pb-color-')
        ->and(renderBlock('heading', ['color' => '"><script>']))->not->toContain('<script>');
});

it('emits palette tokens and rules, including custom colours', function () {
    config(['page-builder.themes.editorial.palette' => ['brand' => ['label' => 'Brand red', 'color' => '#b4231a']]]);
    $css = Css::palette(app(ThemeResolver::class)->resolve());

    expect($css)->toContain('--pb-color-primary:')->toContain('--pb-color-brand:#b4231a')
        ->toContain('.pb-page .pb-color-brand{color:var(--pb-color-brand)}')
        ->toContain('span.color[data-color="brand"]');
    expect(Palette::options())->toBe(['primary' => 'Primary', 'secondary' => 'Secondary', 'brand' => 'Brand red']);
});

it('keeps palette colour spans in text after sanitising', function () {
    $html = renderBlock('text', ['content' => '<p>Hi <span class="color" data-color="primary" style="--color: #123456">there</span></p>']);

    expect($html)->toContain('data-color="primary"')->toContain('class="color"');
});

it('renders a carousel with arrows and dots only when there is something to move through', function () {
    $one = renderBlock('carousel', ['images' => ['https://x.test/a.jpg']]);
    $two = renderBlock('carousel', ['images' => ['k1' => 'https://x.test/a.jpg', 'k2' => 'https://x.test/b.jpg'], 'autoplay' => true]);

    expect($one)->toContain('pb-carousel__slide')->not->toContain('pb-carousel__next')
        ->and($two)->toContain('pb-carousel__next')->toContain('pb-carousel__dot')->toContain('data-autoplay')
        ->and(substr_count($two, '<figure'))->toBe(2)
        ->and(renderBlock('carousel'))->toContain('pb-carousel--empty');
});

it('upgrades carousels saved as slides to a plain list of pictures', function () {
    $props = Carousel::upgrade(['slides' => [
        ['image' => 'page-builder/a.png', 'alt' => 'A', 'caption' => 'x'],
        ['image' => ['u1' => 'page-builder/b.png']],
        ['image' => null],
    ], 'dots' => false], 1);

    expect($props)->toBe(['dots' => false, 'images' => ['page-builder/a.png', 'page-builder/b.png']]);
});

it('renders a button from a palette colour and a style', function () {
    expect(renderBlock('button', ['color' => 'secondary', 'style' => 'subtle']))->toContain('class="pb-button pb-button--subtle pb-accent-secondary"')
        ->and(renderBlock('button', []))->toContain('pb-button--solid pb-accent-primary')
        ->and(renderBlock('button', ['style' => 'bogus', 'color' => '"><b>']))->toContain('pb-button--solid')->not->toContain('<b>');
});

it('upgrades the old button variant into a colour and a style', function () {
    expect(Button::upgrade(['variant' => 'secondary'], 1))->toBe(['style' => 'solid', 'color' => 'secondary'])
        ->and(Button::upgrade(['variant' => 'outline'], 1))->toBe(['style' => 'outline', 'color' => 'primary'])
        ->and(Button::upgrade(['variant' => 'primary'], 1))->toBe(['style' => 'solid', 'color' => 'primary']);
});

it('lets a site map one button style and colour, and add shape classes to every button', function () {
    config(['page-builder.themes.editorial.classes' => ['button.outline.brand' => 'btn btn-brand-outline', 'button' => 'btn']]);

    expect(renderBlock('button', ['style' => 'outline', 'color' => 'brand']))->toContain('class="btn btn-brand-outline btn"')
        ->and(renderBlock('button', ['style' => 'solid', 'color' => 'primary']))->toContain('class="pb-button pb-button--solid pb-accent-primary btn"');
});

it('colours quotes, check lists, tabs and carousels from the palette', function () {
    expect(renderBlock('quote', ['color' => 'secondary']))->toContain('pb-quote pb-accent-secondary')
        ->and(renderBlock('list', ['style' => 'checks', 'color' => 'secondary']))->toContain('pb-list--checks pb-accent-secondary')
        ->and(renderBlock('tabs', ['color' => 'secondary']))->toContain('pb-accent-secondary')
        ->and(renderBlock('carousel', ['images' => ['https://x.test/a.jpg'], 'color' => 'secondary']))->toContain('pb-accent-secondary')
        ->and(renderBlock('quote', ['color' => null]))->toContain('pb-accent-primary');
});

it('emits accent rules and on-colours for every palette colour', function () {
    config(['page-builder.themes.editorial.tokens' => ['primary' => 'var(--brand)', 'on-primary' => '#000'],
        'page-builder.themes.editorial.palette' => ['primary' => ['swatch' => '#168a00'], 'brand' => ['label' => 'Brand', 'color' => '#b4231a']]]);
    $theme = app(ThemeResolver::class)->resolve();

    expect(Css::palette($theme))->toContain('--pb-color-primary:var(--brand);--pb-on-color-primary:#000;')
        ->toContain('.pb-page .pb-accent-brand{--pb-accent:var(--pb-color-brand);--pb-on-accent:var(--pb-on-color-brand)}')
        ->and($theme->palette()['primary'])->toBe(['label' => 'Primary', 'color' => 'var(--brand)', 'on' => '#000', 'swatch' => '#168a00'])
        ->and($theme->palette()['brand']['swatch'])->toBe('#b4231a');
});

it('treats www. addresses as web links', function () {
    expect(Media::safeLink('www.example.com/a'))->toBe('https://www.example.com/a')
        ->and(Media::safeLink('contact'))->toBe('#')
        ->and(Media::safeLink('javascript:alert(1)'))->toBe('#');
});

it('maps the card button through the theme like the button block does', function () {
    config(['page-builder.themes.default' => ['classes' => ['button.solid.primary' => 'btn btn-primary']]]);

    $html = view('page-builder::blocks.card', [
        'props' => ['title' => 'T', 'button_label' => 'Go', 'button_url' => '/x'],
        'cls' => fn (string $key, string $own = '') => trim(($key === 'button.solid.primary' ? 'btn btn-primary' : '').' '.$own),
        'pb' => '',
    ])->render();

    expect($html)->toContain('btn btn-primary')->not->toContain('pb-button--primary');
});

it('lets --pb-primary set in CSS reach the palette, and keeps the Tailwind adapter on the page wrapper', function () {
    $css = Css::palette(new ConfigTheme([]));
    $adapter = file_get_contents(__DIR__.'/../../resources/css/adapters/tailwind.css');

    expect($css)->toContain('--pb-color-primary:var(--pb-primary, #1f2937)')
        ->and(preg_match('/^:root\s*\{/m', $adapter))->toBe(0)
        ->and($adapter)->toContain('.pb-page {');
});
