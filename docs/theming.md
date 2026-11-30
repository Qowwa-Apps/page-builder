# Theming: blocks that look like your website

The Filament admin theme is irrelevant to the page: the canvas is an iframe that loads only **your site's** assets. Blocks are styled in three cooperating ways, from least to most effort.

## 1. Free: inheritance
Blocks emit native elements (`h1`–`h4`, `p`, `a`, `img`). All package CSS sits in `@layer page-builder`, which loses to any unlayered site CSS, and only structure is opinionated (grid, spacing). Typography and colour inherit. A site with decent base styles for headings and links already looks right.

## 2. Tokens (`--pb-*`)
Remaining visual decisions read CSS custom properties with safe fallbacks:

| Token | Used for | Fallback |
|---|---|---|
| `--pb-primary`, `--pb-on-primary` | primary button | `CanvasText` / `Canvas` |
| `--pb-secondary`, `--pb-on-secondary` | secondary button | `GrayText` / `Canvas` |
| `--pb-font-heading`, `--pb-font-body` | headings, text blocks | `inherit` |
| `--pb-heading-color`, `--pb-text-color` | colours | `inherit` |
| `--pb-radius` | buttons, images | `.375rem` / `0` |
| `--pb-gap-sm/md/lg`, `--pb-row-gap`, `--pb-block-gap` | spacing | rem scale |

Set them from config (no CSS needed):

```php
'themes' => ['default' => ['tokens' => ['primary' => '#b4231a', 'font-heading' => 'Georgia, serif']]],
```

or in your own CSS (`.pb-page { --pb-primary: var(--brand); }`). Tokens are declared on the page wrapper (`.pb-page`), not `:root`, so a token may reference a host variable that is only defined on your layout's wrapper, e.g. `'primary' => 'var(--brand)'`.

**Tailwind 4**: import the adapter after your `@theme`; it maps tokens to `--color-primary`, `--font-sans`, `--radius-md`, `--spacing`:

```css
@import "tailwindcss";
@import "../../vendor/qowwa-apps/page-builder/resources/css/adapters/tailwind.css";
@source "../../vendor/qowwa-apps/page-builder/resources/views";
```

## Palette: colours editors can pick
Every coloured setting offers the theme's named palette instead of a colour picker: Heading colour, the Text block's colour button, and the **Colour** of Button, Quote (line), List (check marks), Tabs (active tab) and Image carousel (arrows, dots). **Primary** and **Secondary** come from the `primary`/`secondary` tokens (their text colour from `on-primary`/`on-secondary`); add more by name:

```php
'themes' => ['default' => [
    'tokens' => ['primary' => '#b4231a', 'secondary' => '#6b7280'],
    'palette' => ['brand' => ['label' => 'Brand red', 'color' => '#b4231a'], 'muted' => '#9ca3af'],
]],
```

The page stores only the name (`primary`), and CSS maps it to `--pb-color-primary`, so changing the palette later recolours existing pages.

Each entry has:
- `color`: used on the site, may be a `var(...)` of your own CSS.
- `on`: text colour on top of it, for solid buttons and carousel arrows. The default is `#fff`.
- `swatch`: a literal colour shown in the admin, where your site's CSS variables don't exist. It defaults to `color`.

When a token is a `var(...)`, give its palette entry a swatch:

```php
'tokens' => ['primary' => 'var(--brand)'],
'palette' => ['primary' => ['swatch' => '#168a00']],   // refines the built-in Primary entry
```

Coloured blocks get a `pb-accent-{name}` class, which sets `--pb-accent` / `--pb-on-accent`. Custom blocks can do the same with the `Concerns\HasThemeColor` trait (`self::colorField()`) and `Palette::accentClass($props['color'])` in their view.

## 3. Your own component classes
Map an element key to the classes your site already has (Bootstrap, DaisyUI, hand-rolled):

```php
'classes' => ['button.solid.primary' => 'btn btn-primary', 'button.outline.primary' => 'btn btn-outline-primary', 'button' => 'btn-lg', 'heading' => 'display-6'],
```

Keys: `heading`, `text`, `quote`, `list`, `image`, `gallery`, `carousel`, `video`, `map`, `tabs`, `card`, `accordion`, `divider`, `button`, `button.{style}.{colour}`.

Buttons have a **Colour** (palette) and a **Style** (`solid`, `subtle`, `outline`):
- `button.{style}.{colour}` replaces the package button for that one combination.
- Every combination you don't map uses the package button, coloured from the palette.
- `button` is added to every button. Use it for shape and typography only, so the colour still comes from the palette.
- The old keys `button.primary`, `button.secondary` and `button.outline` still work, as `button.solid.primary`, `button.solid.secondary` and `button.outline.primary`. Custom blocks get a `$cls('key', 'own classes')` helper in their view.

## Layout
`layout` points at a Blade view that wraps every page, public and canvas. Use your site layout so header, footer, fonts and scripts match:

```blade
<html><head><title>{{ $title }}</title>
@include('page-builder::partials.head', ['theme' => $theme])   {{-- site CSS, base CSS, tokens --}}
</head><body class="{{ $theme->bodyClass() }}">
  <x-site-header />{!! $content !!}<x-site-footer />
</body></html>
```

## Per-page themes and custom Theme classes
A page's `theme` column selects an entry from `config('page-builder.themes')`; null uses `config('page-builder.theme')`. An entry can also be a class implementing `Contracts\Theme` when values must be computed (e.g. read from a settings table).

## Escape hatches
- A legacy `css_class` prop still renders if present in stored content, but editors are not offered it (ADR-0006).
- `php artisan vendor:publish --tag=page-builder-views` to override a block's markup.

## Rules for block authors
Never hardcode colours/fonts in block CSS/views. Use a token with an inherit-style fallback, or a `$cls()` hook.
