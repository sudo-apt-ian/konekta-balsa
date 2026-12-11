# WaveReserve — Design System Master Specification ("Lagoon Editorial")

**Project:** WaveReserve — Floating Cottage Reservation, Lifeguard Schooling & Research Management System  
**Venue:** Kuya Jessie's Floating Houses  
**Aesthetic Direction:** Lagoon Editorial — calm, architectural tropical hospitality with editorial serif headlines, crisp tabular numerals, hairline borders, and warm coastal contrast.

---

## 1. Color Palette & Tokens

| Token | Hex | Usage |
|---|---|---|
| `--kb-navy-900` | `#0B2340` | Primary brand dark, navigation, sidebar, footer, primary buttons |
| `--kb-navy-700` | `#16406B` | Button hover states, secondary headings |
| `--kb-ocean-600` | `#1B6B93` | Interactive links, secondary buttons, focus rings |
| `--kb-lagoon-500` | `#2BB3A8` | Accent fills, selected calendar dates, active markers |
| `--kb-lagoon-700` | `#0E7C74` | Accessible turquoise text on light surfaces (≥ 4.5:1 contrast) |
| `--kb-sand-300` | `#E9DCC3` | Warm sand section bands, subtle badges on dark backgrounds |
| `--kb-sand-600` | `#B08A4A` | Editorial eyebrow accents, rule lines, price highlights |
| `--kb-shell-50` | `#FAF7F2` | Primary page background (warm natural white) |
| `--kb-white` | `#FFFFFF` | Cards, tables, modals, form inputs |
| `--kb-ink-600` | `#4A5A6A` | Muted/secondary body copy |
| `--kb-line` | `#E4DED3` | Hairline structural borders |
| `--kb-success` | `#2F7D5B` | Verified / Confirmed / Completed status |
| `--kb-warning` | `#B7791F` | Pending verification / Hold active |
| `--kb-danger` | `#B4372F` | Cancelled / Rejected / Destructive action |

---

## 2. Typography

- **Headings (`--font-heading`):** `'Fraunces', Georgia, serif` (weights 500–600)
- **Body & UI (`--font-body`):** `'Manrope', -apple-system, BlinkMacSystemFont, sans-serif` (weights 400–700, `font-variant-numeric: tabular-nums` on prices, dates, and tables)
- **Eyebrow Labels:** `0.75rem`, uppercase, `letter-spacing: 0.12em`, `font-weight: 700`, color `--kb-ocean-600` (on light) or `--kb-sand-300` (on dark).

---

## 3. Shape, Borders & Elevation

- **Buttons & Inputs:** `border-radius: 4px`
- **Content Cards & Panels:** `border-radius: 6px`, `border: 1px solid var(--kb-line)`, `background: #FFFFFF`
- **Shadows:** Reserved for floating elements (dropdowns, modals, sticky availability bar). Content cards rely on crisp hairline borders rather than heavy drop shadows.

### 3.1 Controls (inputs, selects, textareas)

Inputs are **inset**, so they sit one step *below* the card surface, not above it:

| Token | Value | Usage |
|---|---|---|
| `--kb-control-bg` | `#FBF8F2` | Input fill (sunken relative to white cards) |
| `--kb-control-border` | `#D6CDBE` | Warm hairline — never a cool gray |
| `--kb-control-border-hover` | `#BFB3A0` | Hover edge |
| `--kb-focus-ring` | `0 0 0 3px rgba(27,107,147,.18)` | Focus halo with the ocean border |

### 3.2 Type scale (1.25 ratio)

`--text-2xs 11 · --text-xs 12 · --text-sm 13 · --text-md 14 · --text-base 15 · --text-lg 18 · --text-xl 22 · --text-2xl 28 · --text-3xl 36`

Fraunces is for headings only. All figures (prices, counters, dates, table numbers) use Manrope with
`font-variant-numeric: tabular-nums` — Fraunces has no tabular figures and reflows on live updates.

### 3.3 Status tints

Badges, occupancy cells, alerts and toasts share one warm, low-chroma set:

| State | Fill | Text | Border |
|---|---|---|---|
| success | `#E7F0EA` | `#1E5B3F` | `#C6DCCD` |
| warning | `#FBF0DC` | `#7A4E12` | `#EBD5AF` |
| danger | `#FAE9E6` | `#8C2F26` | `#EED3CE` |
| info | `#E6EFF4` | `#14516F` | `#C6DAE6` |
| neutral | `#EFEBE2` | `#3E4A57` | `#DAD3C5` |

Craft rules, component specs and the decision log live in **`.interface-design/system.md`**.


---

## 4. Accessibility & Interaction Rules

1. Every interactive element (`a`, `button`, `[role="button"]`, `.selectable`) uses `cursor: pointer`.
2. Visible `:focus-visible` ring (`2px solid var(--kb-ocean-600)`, `outline-offset: 2px`).
3. Minimum `4.5:1` contrast ratio for body text.
4. Respect `@media (prefers-reduced-motion: reduce)` by disabling scroll/hover transforms.
5. Every button, form, filter, and navigation link must perform a real database or navigation action.
