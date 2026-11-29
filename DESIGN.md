---
name: 4-DEAL
description: Calm, trustworthy classifieds UI in Arabic RTL, with an orange call to action.
colors:
  ink: "#142d4e"
  ink-deep: "#0b1f38"
  accent: "#ff8a27"
  accent-strong: "#e9720e"
  surface: "#f7f5f2"
  card: "#ffffff"
  line: "#e7e2da"
  body: "#424145"
  muted: "#959799"
typography:
  body:
    fontFamily: "IBM Plex Sans Arabic, Archivo, system-ui, sans-serif"
  display:
    fontFamily: "Archivo, IBM Plex Sans Arabic, system-ui, sans-serif"
---

## Overview
Mode: operate. People complete a task (find, publish, pay, review), so the UI stays plain and scannable. Navy ink carries structure, orange marks the one main action on a screen.

## Colors
Navy `ink` for headings and chrome, `body` for text, `muted` for secondary text. Warm `surface` page background with white `card` panels and `line` borders. `accent` is only for the primary action and key highlights.

## Typography
IBM Plex Sans Arabic for Arabic text, Archivo for Latin and numbers in display. Page title is an h1 (`SectionTitle`), panel titles are h2.

## Layout
Mobile first, single column, cards stacked with consistent gaps. Admin uses a side menu with the area list filtered by permission. Direction comes from `dir` on the html element, so use logical properties (start/end), not left/right.

## Elevation & Depth
Soft layered depth. Cards use `--shadow-soft`, hover and sticky panels use `--shadow-lift`, the main orange button uses `--shadow-cta`. Borders (`line`) stay light. Content fades up on load (`rise`), switched off for reduced motion.

## Shapes
Large rounded cards (3xl), pill buttons, search and badges. Navy header and footer, orange accent for the one main action. Reference is OLX for familiarity (category strip, big search, photo-first cards, list/grid toggle, mobile tab bar) with 4-DEAL creative touches (picture category tiles, price on the photo, trust strip, highlighted Pro package).

## Components
`Button` (primary, secondary, danger), `Field` with label and hint, `Card`, `Badge`/`StatusBadge` (status label comes from i18n), `Alert` (info, success, error), `EmptyState`, `Spinner`. Shared shell parts: `Header`, `Footer`, `MobileTabBar`, `AdCardTile` (grid and row layouts), `CategoryTile`, `Icon`. All live in `web/components/ui.tsx`.

## Do's and Don'ts
- Do put every visible string in `web/lib/i18n.ts` for both languages. Never show raw API keys or enum values.
- Do give actions a visible confirmation (success `Alert`) or error.
- Don't use a second primary-colored button on one screen.
- Don't type with `left`/`right` classes; the layout must mirror in RTL.
