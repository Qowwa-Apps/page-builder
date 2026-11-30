<?php

use Qowwa\PageBuilder\Blocks;
use Qowwa\PageBuilder\Models\Page;

return [
    // Eloquent model + table that store pages. Swap in your own model using the HasPageBuilderContent trait.
    'model' => Page::class,
    'table' => 'page_builder_pages',

    // Block classes available in the editor. Add your own here or via PageBuilderPlugin::make()->blocks([...]).
    'blocks' => [
        // Text
        Blocks\Heading::class,
        Blocks\Text::class,
        Blocks\Quote::class,
        Blocks\ListBlock::class,
        // Media
        Blocks\Image::class,
        Blocks\Gallery::class,
        Blocks\Carousel::class,
        Blocks\Video::class,
        // Components
        Blocks\Button::class,
        Blocks\Map::class,
        Blocks\Card::class,
        Blocks\Accordion::class,
        // Layout
        Blocks\Spacer::class,
        Blocks\Divider::class,
        Blocks\Tabs::class,
    ],

    // Which theme from `themes` is used by default. A theme tells blocks how YOUR SITE looks.
    'theme' => 'default',

    'themes' => [
        'default' => [
            // Your site's compiled CSS/JS, e.g. [Vite::asset('resources/css/app.css')] or ['/css/app.css'].
            'stylesheets' => [],
            'scripts' => [],

            // Blade layout wrapping the page. Point this at your own site layout to get header/footer/fonts.
            // It receives $title, $content and $theme. Include @include('page-builder::partials.head', ['theme' => $theme]) in <head>.
            'layout' => 'page-builder::layouts.default',

            // Design tokens (see docs/theming.md). Keys are --pb-* variables without the prefix.
            // e.g. 'primary' => 'var(--color-brand-600)', 'font-heading' => '"Inter", sans-serif'. Declared on .pb-page, so they
            // may reference variables your layout defines on a wrapper element.
            'tokens' => [],

            // Colours editors can pick (text, headings, buttons, quote/list/tabs/carousel accents). Primary and secondary
            // come from the tokens above; add more, e.g. 'brand' => ['label' => 'Brand red', 'color' => '#b4231a'].
            // Entries may set 'on' (text on top, default #fff) and 'swatch' (admin preview, needed when color is a var()).
            'palette' => [],

            // Reuse your site's component classes, e.g. 'button.solid.primary' => 'btn btn-primary', 'button' => 'btn-lg'.
            'classes' => [],

            'body_class' => '',
            'container_class' => '',
        ],
    ],

    'media' => [
        'disk' => 'public',
        'directory' => 'page-builder',
    ],

    // Public page route. Off the catch-all on purpose, so it never hijacks host routes.
    'route' => [
        'enabled' => true,
        'prefix' => 'pages',
        'middleware' => ['web'],
    ],
];
