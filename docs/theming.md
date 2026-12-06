# Theming: blocks that look like your website

The Filament admin theme is irrelevant to the page. The editor canvas is an iframe that loads only **your site's** assets, so what editors see is what visitors get.

Blocks are styled in three cooperating ways, from least to most effort:

1. [Inheritance](#1-inheritance): free.
2. [Tokens and the palette](#2-tokens): a few lines of config.
3. [Your own component classes](#3-your-component-classes): map blocks to Bootstrap, DaisyUI or hand-written classes.

## Point the theme at your site

```php
// config/page-builder.php
'themes' => [
    'default' => [
        'stylesheets' => ['/css/site.css'],       // any public CSS URLs
        'scripts'     => [],                      // loaded deferred
        'layout'      => 'layouts.page',          // your Blade layout
        'tokens'      => ['primary' => '#b4231a', 'font-heading' => 'Georgia, serif'],
        'palette'     => ['brand' => ['label' => 'Brand red', 'color' => '#b4231a']],
        'classes'     => ['button.solid.primary' => 'btn btn-primary'],
        'body_class'  => '',
        'container_class' => 'container',
    ],
],
```

With Vite, a config file cannot safely call `Vite::asset()` when the config is cached. Use a [theme class](#theme-classes-and-per-page-themes) instead.

## 1. Inheritance

Blocks emit native elements (`h1` to `h4`, `p`, `a`, `img`). Package layout CSS sits in `@layer page-builder`, so any unlayered site CSS wins. Only structure (grid, spacing) is opinionated. Typography and colour inherit from your site, so a site with decent base styles for headings and links already looks right.

Button rules are deliberately unlayered so that a global `a {}` rule does not override them.

## 2. Tokens

Keys in `tokens` become `--pb-*` properties on the page wrapper (`.pb-page`). A value may reference a variable of your own, such as `var(--brand)`.

| Token | Used for | Default |
|---|---|---|
| `primary`, `on-primary` | primary colour and the text on it | `#1f2937`, `#fff` |
| `secondary`, `on-secondary` | secondary colour and the text on it | `#6b7280`, `#fff` |
| `font-heading`, `font-body` | heading and card title; text block | inherit |
| `heading-color`, `text-color` | heading and text colour | inherit |
| `radius` | buttons, images, cards, embeds | `.375rem` buttons, `.5rem` cards, `0` elsewhere |
| `surface`, `border` | card background, divider line | transparent, current text colour |
| `gap-sm`, `gap-md`, `gap-lg` | column spacing | `.5rem`, `1.5rem`, `3rem` |
| `row-gap`, `block-gap` | space below rows and blocks | `1.5rem`, `1rem` |

Characters `<>{};` are stripped from token values.

> **Set colours in config.** Blocks with a Colour setting take their colour from the palette, which is built from the config tokens. Defining `--pb-primary` only in your CSS does not recolour them.

### Palette: colours editors can pick

Editors choose colours by name, never with a colour picker. Every coloured setting offers the theme's palette: Heading colour, the Text block's colour button, and the **Colour** of Button, Quote (line), List (check marks), Tabs (active tab) and Image carousel (arrows, dots).

**Primary** and **Secondary** come from the `primary` and `secondary` tokens, with their text colour from `on-primary` and `on-secondary`. Add more under `palette`:

| Entry key | Meaning |
|---|---|
| `label` | Name shown to editors |
| `color` | Colour on the site, may be `var(...)` |
| `on` | Text colour on top of it, for solid buttons and carousel arrows (default `#fff`) |
| `swatch` | A literal colour shown in the admin, where your site's CSS variables do not exist. Set it when `color` is a `var(...)`. Defaults to `color` |

```php
'tokens'  => ['primary' => 'var(--brand)'],
'palette' => [
    'primary' => ['swatch' => '#168a00'],   // refines the built-in Primary entry
    'muted'   => '#9ca3af',                 // shorthand: key => colour
],
```

A page stores only the colour's name (`primary`), so changing the palette later recolours existing pages. Coloured blocks get a `pb-accent-{name}` class that sets `--pb-accent` and `--pb-on-accent`. Custom blocks can do the same, see [Writing your own blocks](custom-blocks.md).

### Tailwind CSS 4

An adapter maps fonts and radius to your Tailwind theme:

```css
@import "tailwindcss";
@import "../../vendor/qowwa-apps/page-builder/resources/css/adapters/tailwind.css";
@source "../../vendor/qowwa-apps/page-builder/resources/views";
```

Import it after your `@theme`. It maps tokens to `--color-primary`, `--font-sans`, `--radius-md` and `--spacing`. Its colour and gap variables are currently overridden by the package defaults, so also set `'tokens' => ['primary' => 'var(--color-primary)']` (and any gaps you need) in the config.

## 3. Your component classes

`classes` maps an element key to classes you already have:

```php
'classes' => [
    'button.solid.primary'   => 'btn btn-primary',
    'button.outline.primary' => 'btn btn-outline-primary',
    'button.primary'         => 'btn btn-primary',   // used by the Card button
    'button'                 => 'btn-lg',
    'heading'                => 'display-6',
],
```

Keys: `heading`, `text`, `quote`, `list`, `image`, `gallery`, `carousel`, `video`, `map`, `tabs`, `card`, `accordion`, `divider`, `button` and `button.{style}.{colour}`.

Buttons have a **Colour** (from the palette) and a **Style** (`solid`, `subtle` or `outline`):

- `button.{style}.{colour}` **replaces** the package button for that one combination.
- Every combination you do not map uses the package button, coloured from the palette.
- `button` is **added** to every button. Use it for shape and typography only, so colour still comes from the palette.
- The older keys `button.primary`, `button.secondary` and `button.outline` still work, as `button.solid.primary`, `button.solid.secondary` and `button.outline.primary`.
- For other blocks, the mapped classes are added to the block's own classes.

## Layout

`layout` points at a Blade view that wraps every page, public and in the editor. Use your site layout so header, footer, fonts and scripts match. It receives `$title`, `$content` and `$theme`:

```blade
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>{{ $title }}</title>
    @include('page-builder::partials.head', ['theme' => $theme])
</head>
<body class="{{ $theme->bodyClass() }}">
    <x-site-header />
    {!! $content !!}
    <x-site-footer />
    @foreach ($theme->scripts() as $src)
        <script src="{{ $src }}" defer></script>
    @endforeach
</body>
</html>
```

The head partial loads your stylesheets, then the package CSS, your tokens and the small script behind tabs and carousels. The layout must have a closing `</body>`, because the editor overlay is injected before it.

## Theme classes and per-page themes

A page's `theme` selects an entry from `config('page-builder.themes')`. A page with no theme uses `config('page-builder.theme')`. Editors can choose a theme per page when more than one exists.

An entry may be a class implementing `Qowwa\PageBuilder\Contracts\Theme`, for values that must be computed:

```php
use Illuminate\Support\Facades\Vite;
use Qowwa\PageBuilder\Contracts\Theme;

class SiteTheme implements Theme
{
    public function stylesheets(): array { return [Vite::asset('resources/css/app.css')]; }
    public function scripts(): array { return []; }
    public function layout(): string { return 'layouts.page'; }
    public function tokens(): array { return ['primary' => 'var(--brand)']; }
    public function classes(): array { return []; }
    public function palette(): array
    {
        return ['primary' => ['label' => 'Primary', 'color' => 'var(--brand)', 'on' => '#fff', 'swatch' => '#168a00']];
    }
    public function bodyClass(): string { return ''; }
    public function containerClass(): string { return 'container'; }
}

// config/page-builder.php
'themes' => ['default' => App\PageBuilder\SiteTheme::class],
```

If you remove a theme from the config, every page that names it fails to render. Move those pages to another theme first.

## Escape hatches

- Publish the views with `php artisan vendor:publish --tag=page-builder-views` to override a block's markup. See [Upgrading](upgrading.md).
- A legacy `css_class` setting still renders if it is present in stored content, but editors are not offered it.
