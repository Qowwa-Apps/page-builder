<?php

use Qowwa\PageBuilder\Blocks\Video;
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Rendering\Renderer;
use Qowwa\PageBuilder\Rendering\RenderMode;
use Qowwa\PageBuilder\Support\BlockRegistry;

function renderBlock(string $type, array $props = []): string
{
    $class = app(BlockRegistry::class)->resolve($type);
    $d = Document::empty()->addRow(Document::newRow([12]));
    $d = $d->insertBlock($d->rows[0]['children'][0]['id'], Document::newBlock($type, $props + $class::defaults()));

    return app(Renderer::class)->render($d);
}

it('registers every shipped block', function () {
    expect(array_keys(app(BlockRegistry::class)->all()))->toEqualCanonicalizing([
        'heading', 'text', 'quote', 'list', 'image', 'gallery', 'video', 'button', 'card', 'accordion', 'spacer', 'divider',
    ]);
});

it('renders every block with defaults, identical in public and canvas modes', function (string $type) {
    $class = app(BlockRegistry::class)->resolve($type);
    $d = Document::empty()->addRow(Document::newRow([12]));
    $d = $d->insertBlock($d->rows[0]['children'][0]['id'], Document::newBlock($type, $class::defaults()));

    $public = app(Renderer::class)->render($d);
    $canvas = app(Renderer::class)->render($d, RenderMode::Canvas);

    expect(preg_replace('/ data-pb-[a-z]+(="[^"]*")?/', '', $canvas))->toBe($public);
})->with(['heading', 'text', 'quote', 'list', 'image', 'gallery', 'video', 'button', 'card', 'accordion', 'spacer', 'divider']);

it('escapes editor text everywhere', function (string $type, array $props) {
    expect(renderBlock($type, $props))->not->toContain('<script>');
})->with([
    'quote' => ['quote', ['text' => '<script>x</script>', 'author' => '<script>']],
    'list' => ['list', ['items' => ['<script>x</script>']]],
    'card' => ['card', ['title' => '<script>', 'text' => '<script>']],
    'accordion' => ['accordion', ['items' => [['question' => '<script>', 'answer' => '<script>']]]],
    'text' => ['text', ['content' => '<p>ok</p><script>alert(1)</script>']],
]);

it('only embeds YouTube and Vimeo', function () {
    expect(Video::embedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ'))->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and(Video::embedUrl('https://youtu.be/dQw4w9WgXcQ'))->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and(Video::embedUrl('https://vimeo.com/76979871'))->toBe('https://player.vimeo.com/video/76979871')
        ->and(Video::embedUrl('https://evil.example/watch?v=dQw4w9WgXcQ'))->toBeNull()
        ->and(Video::embedUrl('javascript:alert(1)'))->toBeNull();

    expect(renderBlock('video', ['url' => 'https://evil.example/x']))->not->toContain('<iframe');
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
