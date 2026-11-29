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

or in your own CSS (`:root { --pb-primary: var(--brand); }`).

**Tailwind 4**: import the adapter after your `@theme`; it maps tokens to `--color-primary`, `--font-sans`, `--radius-md`, `--spacing`:

```css
@import "tailwindcss";
@import "../../vendor/qowwa-apps/page-builder/resources/css/adapters/tailwind.css";
@source "../../vendor/qowwa-apps/page-builder/resources/views";
```

## 3. Your own component classes
Map an element key to the classes your site already has (Bootstrap, DaisyUI, hand-rolled):

```php
'classes' => ['button.primary' => 'btn btn-primary', 'button.outline' => 'btn btn-outline-primary', 'heading' => 'display-6'],
```

Keys: `heading`, `text`, `quote`, `list`, `image`, `gallery`, `video`, `card`, `accordion`, `divider`, `button`, `button.primary|secondary|outline`. Custom blocks get a `$cls('key', 'own classes')` helper in their view.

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
