# 2026-11-26: Editor fixes, non-technical UX, undo/redo, more blocks (v0.1.1)

**Trigger:** owner tested v0.1 and reported: selected device tab not visible, "Add row" throws an exception, column sizing should be drag-to-resize not ratios. Clarified the audience: developers install, **non-technical editors** use (ADR-0006).

## Root causes
| Report | Cause | Fix |
|---|---|---|
| Active device tab invisible | Filament 4/5 colour variables are full `oklch()` values; `rgb(var(--primary-600))` is invalid CSS, so the background was dropped. Then hover styles (higher specificity) also overrode the active state. | Use `var(--primary-600)` directly; hover excludes `[aria-pressed=true]`. |
| "Add row" exception | `TypeError: addRow(): Argument #1 ($layout) must be of type string, int given`. ToggleButtons option key `'12'` became PHP int `12`. | Layout presets removed entirely; `addRow(?int $index)` adds one full-width column. Regression test added. Gallery uses `c2/c3/c4` keys for the same reason. |
| Sizing by ratios | Ratio modal on "Add row"; drag handles existed but were invisible until hovered. | Visible grips on the hovered/selected row, "Drag to resize" tooltip, live `n / m` badge. |

## Built
- **Undo/redo** (`src/Editor/History.php`): per user+page snapshot stacks in the cache, 50 steps, one entry per user action, cleared on save/discard. Toolbar buttons and keyboard (Ctrl/Cmd+Z, Ctrl/Cmd+Shift+Z, Ctrl+Y) in both the panel and the canvas.
- **Keyboard in canvas:** Delete/Backspace → delete confirmation, Escape → deselect.
- **Non-technical pass:** removed "Extra CSS classes"; friendly labels and `ToggleButtons` everywhere. Settings title is "Quote settings" etc. Delete is a Filament confirmation ("Delete this quote? You can bring it back with Undo."). After adding a block its settings open automatically (`replaceMountedAction`). Toolbar uses icons with tooltips. The overlay shows block labels (`data-pb-label`, canvas only). "+ Add row" also appears between rows. An empty column's "+ Add block" is a button, so the rest of the column stays selectable.
- **Blocks:** Quote, List, Video (YouTube privacy mode/Vimeo only), Card, FAQ/Accordion (`<details>`, no JS), Gallery, Divider. Existing blocks got categories (Text, Media, Components, Layout) and friendlier fields. The picker is ordered by category.
- `Support\Media` (upload URL + safe link) shared by Image, Card, Gallery, Button.

## Verification
- 46 tests / 119 assertions green on **Filament 5.12** and **Filament 4.17**. Pint and Larastan clean.
- Browser walkthrough (Playwright, headless Chromium, Workbench), all passing with no console errors:
  - device tab active colour
  - "+ Add row" → `12`
  - "+ Column" → `6+6`
  - drag grip → `9+3`
  - Ctrl+Z inside the iframe → `6+6`, then Ctrl+Shift+Z → `9+3`
  - Add block → Quote → "Quote settings" opens → Apply → renders
  - Delete key → "Delete this quote?" → gone

  Screenshots were reviewed by eye.

## Open questions / limitations
- Picker has no category headings (ToggleButtons can't group). Consider a custom picker view.
- Undo history lives in the cache; with the `array` driver it doesn't survive requests.
- Deleting a column still leaves the row total under 12.
- Still no drag & drop for moving blocks between columns.
