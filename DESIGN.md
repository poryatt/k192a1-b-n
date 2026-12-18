# Design System

**Direction:** «دقتِ شناور» — a floating payroll control cabin (ADR-020, owner-directed 2026-12-15): inset glass shell panels over a slow ambient aurora, layered soft shadows and purposeful motion. Trust still comes from clarity and explainability, not decoration for its own sake.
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

Rules: body text ≥ 4.5:1, large text ≥ 3:1, controls and focus ≥ 3:1. Never communicate status by color alone: every status includes a text label and a dot or icon. Gradients and glass are confined to the v4 floaty layer (ADR-020): pine/jade/teal tints only, never neon or violet, and never behind body text at reduced contrast.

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
- Sidebar width: 272px (floating inset panel, ADR-020), collapsible to an 88px icon rail via the sidebar toggle (ADR-024, persisted per device; spring overshoot choreography with asymmetric label enter/exit); topbar height: ~62px floating pill; content max-width: 1360px.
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

- Radius: `14px` controls/inputs, `22px` cards, `28px` page panels (hero headers, preview, auth panes), `999px` pill buttons, `26px` floating sidebar.
- Depth (ADR-020): translucent glass surfaces (`backdrop-filter` blur/saturate) over the ambient aurora canvas, a `--glass-border` hairline **plus** one layered soft shadow (`--shadow-float` / `--shadow-float-lg`). Discrete cards lift on hover; form/table containers only deepen their shadow. No nested cards, no hard offset shadows, no one-sided accent bars.
- The sidebar is an inset floating panel (16px), the topbar/public nav are sticky floating pills, and metric/principle bands render as separate floating cards instead of one divided surface.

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

- Micro-interactions 150–360ms with the spring ease `cubic-bezier(0.22, 1, 0.36, 1)`: drawer, hover lift, button press/shine, focus elevation, nav slide.
- Entrances (ADR-020/021): staggered 340ms snap-ease rise (`cubic-bezier(0.16, 1, 0.3, 1)`, 30ms steps) of the main columns **and** everything nested inside them (table rows, lists, metrics, cards). The auth panel deliberately has no entrance animation — the login form is never gated on motion.
- Page switching (ADR-021): cross-document View Transitions pin the sidebar/topbar chrome (`view-transition-name`) while the main column exits in 160ms and enters in 240ms; the active navigation pill shares `kabin-nav-active` and morphs between items (ADR-028). Reduced motion disables navigation transitions entirely.
- Rich motion (ADR-022): IntersectionObserver scroll reveals, pointer spotlight/tilt/magnetic primary buttons, ambient-orb parallax, animated counters and progress growth, and a topbar that compacts on scroll — all in `public/js/motion.js` (single rAF loop, transform/opacity only). Under `prefers-reduced-motion` none of it instantiates: no `js-motion` class, no parallax/tilt, content fully visible.
- Smoothness budget (ADR-023): `backdrop-filter` lives only on the topbar/public-nav (never on cards over the moving ambient), `box-shadow` never appears in a transition list, pulses are transform-based, the spotlight is a pre-painted layer translated by transform, and pointer reads are batched per frame. Additional composited motion: scroll-progress strip, smooth `<details>` accordions, shared page-header View Transition, link underline sweeps.
- Liveliness pass (ADR-028): shared motion tokens drive Alpine pop/fade/swap transitions for overlays, notifications, alerts, the login eye swap, inline add/edit panels and editor rows, audit details, and progress filter rows/cards/empty states. Layered aurora, breathing-orbs, header glow, and dashboard aura add slow ambient depth (dark mode dims orbs to `--orb-alpha: 0.52`). The progress board's section indicator glides between links and scroll-spy is locked during smooth scrolling so stale observer callbacks cannot revert a clicked section. Reduced motion disables these loops/transitions and makes the progress indicator jump instantly.

## 8. Content voice

Plain Persian, sentence case, verbs on buttons («ثبت پرونده»، «ذخیرهٔ تغییرات»). Explain payroll terms in context. Never promise zero errors. Always state when a value is unconfirmed or when a feature is absent.

## 9. Accessibility contract

- WCAG 2.2 AA target; skip link first in tab order; focus visible at all times.
- One `h1` per page, ordered headings, landmarks, labelled controls, `aria-current` on navigation.
- 44px touch targets; no keyboard trap; drawer closes with Escape; overlay click closes; focus moves to the drawer's close button on open and returns to the menu button on close; the content frame is `inert` while the drawer is open.
- Status is never color-only. Errors are announced within a `role="alert"` summary and repeated beside the field.
- Tables keep header associations; responsive stacked rows preserve labels.
