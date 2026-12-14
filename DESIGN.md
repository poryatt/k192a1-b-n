# Design System

**Direction:** «دقتِ آرام» — a calm payroll control room. The surface is quiet, dense and precise; trust comes from clarity, not decoration.
**Mode:** Operate (authenticated product), with a small Persuade surface for the public home page.
**Platform:** Web, Persian-first RTL, light theme.

---

## 1. Color

The interface is predominantly neutral with a deep pine rail and one jade action color. Color encodes action, state and wayfinding only.

| Token | Value | Role |
|---|---|---|
| `--canvas` | `#f3f5f4` | App background, warm-cool neutral |
| `--surface` | `#ffffff` | Cards, tables, forms |
| `--surface-sunken` | `#f8faf9` | Table headers, inset panels |
| `--rail` | `#0c2f34` | Sidebar ground |
| `--rail-soft` | `#123c42` | Sidebar hover / active ground |
| `--rail-text` | `#dbe9e7` | Sidebar primary text |
| `--rail-muted` | `#93b0ad` | Sidebar secondary text |
| `--ink` | `#14272b` | Primary text |
| `--ink-soft` | `#40575b` | Secondary text |
| `--ink-muted` | `#657b7e` | Meta, hints |
| `--line` | `#dce5e3` | Default border |
| `--line-strong` | `#c4d2cf` | Input / divider emphasis |
| `--action` | `#0d6f78` | Primary button, links, focus |
| `--action-hover` | `#095a62` | Hover / active |
| `--action-soft` | `#e2f1f0` | Selected nav, soft highlights |
| `--success` | `#0d6b45` | Active / success |
| `--success-soft` | `#e4f4ec` | Success tint |
| `--warning` | `#8a5300` | Warning |
| `--warning-soft` | `#fdf2dc` | Warning tint |
| `--danger` | `#a52a1e` | Error / destructive |
| `--danger-soft` | `#fbe9e7` | Error tint |
| `--info` | `#205f85` | Informational |
| `--info-soft` | `#e6f1f7` | Informational tint |

Rules: body text ≥ 4.5:1, large text ≥ 3:1, controls and focus ≥ 3:1. Never communicate status by color alone: every status includes a text label and a dot or icon. No gradients, glass, neon, violet or decorative color.

## 2. Typography

One family: **Vazirmatn 33.003**, variable `wght` 100–900, self-hosted at
`public/fonts/vazirmatn/Vazirmatn-variable.woff2` (SIL OFL 1.1). It carries headings, body,
labels, forms, tables, navigation and monetary values. No second family; mono is reserved for
technical identifiers such as `code`.

| Role | Token | Size | Weight | Line height |
|---|---|---|---|---|
| Page title `h1` | `--text-xl` | 1.75rem / 28px | 700 | 1.35 |
| Section title `h2` | `--text-lg` | 1.25rem / 20px | 600 | 1.35 |
| Card title `h3` | `--text-md` | 1.0625rem / 17px | 600 | 1.35 |
| Body | `--text-base` | 1rem / 16px | 400 | 1.7 |
| Form label | `--text-label` | 0.875rem / 14px | 600 | 1.6 |
| Input text | `--text-table` | 0.9375rem / 15px | 400 | 1.7 |
| Table header | `--text-sm` | 0.8125rem / 13px | 600 | 1.5 |
| Table content | `--text-table` | 0.9375rem / 15px | 400 | 1.7 |
| Helper / hint | `--text-sm` | 0.8125rem / 13px | 400 | 1.6 |
| Button | `--text-table` | 0.9375rem / 15px | 600 | 1.4 |
| Navigation | `--text-table` | 0.9375rem / 15px | 500 | 1.5 |
| Micro label | `--text-xs` | 0.75rem / 12px | 600 | 1.5 |
| Stat value | `--text-2xl` | 2rem / 32px | 700 | 1.15 |

Weight tokens: `400` regular, `500` medium labels/navigation, `600` semibold buttons and labels,
`700` bold headings, `800` only the brand mark.

- Fixed rem scale, not fluid display type. No negative tracking on Persian script.
- Headings use `text-wrap: balance`; prose measures 60–72ch (`--measure`).
- `@font-face` uses `font-display: swap`, `font-weight: 100 900`, one local WOFF2 file.
- Numbers use tabular figures (`font-variant-numeric: tabular-nums`) in tables, monetary values, dates and stats.
- Body copy never below 16px outside table meta, labels and hints.
- Latin digits remain in inputs, identifiers and codes; do not force Persian digits into technical values.
- Source, hash, licence and update steps: [`docs/TYPOGRAPHY.md`](docs/TYPOGRAPHY.md) and `public/fonts/vazirmatn/SOURCE.md`.

## 3. Spacing and layout

4-based scale: `4, 8, 12, 16, 20, 24, 32, 40, 48, 64`.
- Sidebar width: 268px; topbar height: 64px; content max-width: 1280px.
- Page padding: 32px desktop, 20px tablet, 16px mobile.
- Group related items tightly; separate sections with 32–40px, blocks inside a section with 24px.
- `.topbar__inner`, `.app-footer__inner` and `.app-main` share the same max-width + inline padding, so their text edges align at every width.
- Desktop: fixed sidebar + scrolling content. Under 1024px: sidebar becomes an off-canvas drawer with overlay; topbar keeps a labelled menu button (44px). The closed drawer has no shadow and no pointer events; opening the drawer locks body scroll and makes the content frame `inert`.
- Tables convert to stacked records under 760px, each cell labelled by `data-label`; the first cell becomes the record heading with its label above it.
- Row editors and audit change details are full-width `:target` rows, not in-cell forms. Creation forms sit in a collapsed add panel above the table.
- Vertical rhythm comes from shared modifiers (`.dashboard-section`, `.progress-block--spaced`, `.empty-state--inset`, `.form-actions--flush`, `.form-aside__note`, `.home-status__actions`), never from inline margins.
- One primary action per view; actions stay on one line where possible.

Breakpoint contract: `1399` stats 4→2 · `1280` tighter table padding · `1180` dashboard/profile/form 2→1 column · `1023` drawer navigation · `760` stacked tables and single-column forms · `560` preview stats 2-up · `480` compact stat padding · `420` preview rail hidden, alerts wrap · `360` single-column stats. Layout uses logical properties only and never `100vw`; the page container uses `overflow-x: clip` so the sticky topbar keeps working.

## 4. Shape and depth

- Radius: `6px` controls, `10px` inputs/buttons, `14px` cards, `20px` page panels, `999px` pills.
- Depth: one hairline border for structure; one soft shadow only for overlays and the open drawer. No nested cards, no hard offset shadows, no one-sided accent bars.
- Elevation is declared once: border or shadow, not both.

## 5. Components

- **Buttons:** primary (filled jade), secondary (white + border), ghost (text), danger. Height 40–44px, 16px label, visible hover, active, focus, disabled and busy states. Icon-only controls are 40×40 with an accessible name.
- **Inputs:** 44px, label above, hint below, error beside the field with an icon and Persian recovery text. Focus ring 2px with 2px offset. Invalid state uses border + message, not color alone.
- **Tables:** contained in a bordered surface; 14–16px text; row hover; one obvious row action; status pills; numeric columns tabular and aligned. No sticky table header — it would stack against the sticky topbar; the table header repeats per section instead.
- **Status:** pill with dot + text. Tones: success, warning, danger, neutral, info.
- **Alerts:** full border, tinted ground, icon, title and body. No left-only accent bar.
- **Empty states:** icon tile, plain title, one sentence and the next action. Filtered-empty differs from first-use empty.
- **Navigation:** sidebar sections with icons and labels; `aria-current="page"`; company and user context pinned at the bottom.
- **Row editing:** a full-width `:target` row inside the table, opened by the row action and closed by a «بستن» link to the table title. Routed editing, no modal, no JavaScript.
- **Add panel:** a `<details class="add-panel">` between the card header and the table for creating a record; open state is visible, not hover-only.

## 6. Icons and imagery

- One authored 24px stroke icon set, 1.7px stroke, round caps, inherited color. No emoji, no mixed icon families.
- No stock photography or decorative illustration in the product. The public home page may show a faithful HTML preview of the product UI, labelled as synthetic.
- Avatars use Persian initials on a tinted ground; no fabricated photos.

## 7. Motion

- 150–220ms, standard ease-out. Motion communicates state only: drawer, hover, focus, success.
- No page-load choreography, scroll reveals or decorative loops.
- `prefers-reduced-motion: reduce` removes transforms and transitions.

## 8. Content voice

Plain Persian, sentence case, verbs on buttons («ثبت پرونده»، «ذخیرهٔ تغییرات»). Explain payroll terms in context. Never promise zero errors. Always state when a value is unconfirmed or when a feature is absent.

## 9. Accessibility contract

- WCAG 2.2 AA target; skip link first in tab order; focus visible at all times.
- One `h1` per page, ordered headings, landmarks, labelled controls, `aria-current` on navigation.
- 44px touch targets; no keyboard trap; drawer closes with Escape; overlay click closes; focus moves to the drawer's close button on open and returns to the menu button on close; the content frame is `inert` while the drawer is open.
- Status is never color-only. Errors are announced within a `role="alert"` summary and repeated beside the field.
- Tables keep header associations; responsive stacked rows preserve labels.
