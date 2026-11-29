# ADR-0002: Iframe canvas with a Shadow-DOM overlay

**Status:** accepted · 2026-11-26

## Context
Editors must see the real page, but Filament's admin CSS differs from the site's. Rendering blocks inline in the panel would let each side's CSS bleed into the other and would defeat theme inheritance.

## Decision
The canvas is an `<iframe>` served by a panel-authenticated route. It uses the site's layout and assets and the same Blade views as the public page; the renderer's Canvas mode only adds `data-pb-*` attributes. The editing UI (selection boxes, toolbars, resize handles, placeholders) is injected into the iframe as an overlay inside a **Shadow DOM**. Panel and iframe talk through a versioned same-origin `postMessage` protocol (`{pb: 1, type, …}`); the panel applies changes with Livewire and sends back rendered HTML to patch in place. The overlay script is inlined by the controller, so no asset build step is required.

## Consequences
+ Pixel-identical canvas; zero style leakage in either direction.
+ Device preview is just the iframe width, so CSS media queries behave truthfully.
− Cross-frame messaging to maintain; a draft cache keeps canvas reloads from losing work.
− Overlay JS is plain ES5-style code with no bundler (fine at this size; revisit at v0.2 with drag & drop).
