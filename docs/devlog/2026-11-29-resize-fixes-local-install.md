# 2026-11-29 — Column resize fixes, easier "+ Column", local install guide

## Reported
- Dragging a column grip "glitches sometimes" and can switch off editing entirely.
- The "+ Column" button was hard to find (it only showed in a selected row's toolbar).
- Need a way to try the plugin inside an existing Sail app.

## Root causes (all in `resources/js/canvas.js`; no server errors in the log)
1. **Grip vanished under the cursor.** `pointerover` on the overlay's own controls is retargeted to the shadow host, which is outside any `[data-pb-id]`, so `hoverEl` became `null` and the redraw removed the grips (unless the row was selected).
2. **Overlay freeze.** `startResize` only ended on `pointerup`. A `pointercancel`/`lostpointercapture` left `dragging = true`, and `schedule()` refuses to draw while dragging, so nothing redrew again.
3. **Jump on release.** `removeProperty('--pb-span-md')` also deleted the server-rendered inline span, so the column flashed full width until the patch arrived.
4. **Starting spans were guessed** from pixel widths (wrong with gaps); now read from the inline `--pb-span-md`/`--pb-span`.
5. A click after a drag could select whatever was under the cursor.

## Changes
- Hover ignores events from the overlay; the drag has one idempotent `finish()` for up/cancel/lost-capture (in `try/finally`), keeps the new span inline until the patch, restores the original on cancel, blocks text selection while dragging, swallows the post-drag click. A `patch` message also resets `dragging` as a safety net.
- Round "+" on the right edge of the hovered/selected row, and "+ Column" in the column toolbar (both send the existing `add-column`). Hidden below 768px like the grips. No PHP changes.
- `docs/installing-locally.md`: Sail path-repository setup (mount, `repositories`, `@dev`, migrate, register, theme, cache driver).

## Verification
- `make test` (46 passed), `make lint`, `make analyse`: clean.
- Playwright (headless Chromium, Workbench): row-edge "+" shows on hover → 6+6; the grip stays when hovered; drag → 9+3; a mid-drag `pointercancel` leaves 9+3 and hover boxes still redraw; column toolbar "+ Column" → 4+4+4; 3-column drag → 6+2+4; no console errors.

## Open
- The column toolbar can overlap the row above on tight layouts.
- Adding a column still spreads the row evenly, so dragged widths are reset.

## Also
- `make serve` was killed after 300s by Composer's default process timeout; the `serve` script now calls `Composer\Config::disableProcessTimeout`.
