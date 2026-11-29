# ADR-0006: Editors are non-technical; developers are the plugin's audience

**Status:** accepted · 2026-11-26

## Context
Developers install and configure the plugin. The people who build pages on a deployed site are content editors who can't be expected to know CSS, grid ratios or code. v0.1 leaked developer concepts into the editor (an "Extra CSS classes" field, "2/3 + 1/3" row presets).

## Decision
- The editor UI uses plain words, icons and direct manipulation only. No class names, ratios, HTML or code fields.
- Column sizes are set only by **dragging the grips** between columns. New rows start as one full-width column, and "+ Column" splits it evenly.
- Every block's settings are plain-language choices (`ToggleButtons` with words like "Wide", "Subtle", "Show the first answer open") with helper text where needed.
- Destructive actions confirm in friendly terms and point to Undo. Undo/redo cover every change.
- Developer power lives outside the editor: theme tokens, class maps, layouts, publishable views, custom blocks.

## Consequences
+ Safe for non-technical users; fewer ways to break a site's look.
− Developers lose per-block ad-hoc classes in the UI. They still render if present in stored content, and custom blocks or theme class maps cover real needs.
- Test `it never offers technical fields to editors` guards the rule.
