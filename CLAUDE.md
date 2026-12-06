# Conventions for working in this repo

Filament plugin `qowwa-apps/page-builder`, namespace `Qowwa\PageBuilder`. Read `.internal/architecture.md` first.

- **Run everything in Docker**: `make test`, `make lint`, `make analyse`, `make serve`. PHP is not installed on the host.
- **Support Filament ^4 and ^5.** Use only APIs present in both; no Livewire-4-only features.
- **Content changes go through `Content\Document`'s pure operations.** Never mutate the tree arrays elsewhere.
- **Blocks never style themselves.** Structure only in `resources/css/page-builder.css` (inside `@layer page-builder`), appearance via `--pb-*` tokens that fall back to `inherit`. See `docs/theming.md`.
- Canvas and public render must stay identical apart from `data-pb-*` attributes (guarded by a test).
- Do not name a Livewire property on a Filament page `$content` (collides with Filament's page schema); the editor uses `$tree`.
- **Record history:** every working session adds/updates a date-named file in `.internal/devlog/`. Architectural decisions get an ADR in `.internal/adr/`. Update `CHANGELOG.md` and `.internal/roadmap.md` when scope changes. `.internal/` is gitignored and never published: **never link to it, or copy its contents, from `README.md` or `docs/`.** `docs/` is public user documentation only.
- **Editors are non-technical** (`.internal/adr/0006-editors-are-non-technical.md`): no CSS/HTML/ratio/code inputs in the editor; plain words, icons, drag. Avoid numeric-looking option keys (PHP casts `'12'` to int).
- Filament colour CSS variables are full colours (`oklch`): use `var(--primary-600)`, never `rgb(var(...))`. Package views can't use Tailwind utilities (Filament CSS is prebuilt).
- Browser smoke test: `make serve`, then the Playwright script approach in `.internal/devlog/2026-11-26-editor-fixes-undo.md`.
- Don't commit unless asked.
