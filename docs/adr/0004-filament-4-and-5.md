# ADR-0004: Support Filament ^4.0 and ^5.0

**Status:** accepted · 2026-11-26

## Decision
One constraint (`^4.0|^5.0`), no Livewire-4-only features. v5 = v4 + Livewire 4 + Tailwind 4, and the namespaces used here (`Filament\Resources`, `Filament\Schemas`, `Filament\Actions`, `Filament\Forms`) are identical in both.

## Notes
- Verified on 2026-11-26: the full suite passes on Filament 4.17 (Livewire 3.8) and 5.12 (Livewire 4.4).
- `pestphp/pest-plugin-livewire` is not used: v3 pins Livewire ^3 and would block v5. Tests call `Livewire::test()` directly.
- Filament's providers are not auto-discovered by Testbench; `tests/TestCase.php` lists them with `class_exists` guards.
- Do not name a Livewire property `$content` on a Filament page (collides with the page schema). The editor uses `$tree`.
