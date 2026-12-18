# ADR-027 — Silk hover physics, aquarium bubbles, travelling line glow

- **Date:** 2026-12-15
- **Status:** Accepted (implemented) — owner feedback: hover felt "snappy/hard", spotlight should trail the cursor smoothly, glow should live behind boxes even idle (aquarium), and the green progress lines should carry a moving glow
- **Related:** ADR-022 (rich motion), ADR-023 (smoothness), ADR-025 (dashboard)

## Root cause of the snappy feel

Pointer-driven values (spotlight position, tilt, magnetic offset) were
copied from the cursor almost 1:1 per frame (lerp 0.16–0.2 at 60fps ≈
settled in ~100ms), and CSS hovers used a 240ms snap ease — the UI
mirrored the hand instead of gliding after it.

## Decision

1. **Exponential trailing (JS):** every pointer-driven value now chases
   its target with `1 - exp(-dt/tau)` damping — spotlight tau 180ms
   (starts from card centre on entry and trails the cursor without ever
   snapping to it), tilt tau 130ms (max 5°, lift lerped from 0 instead
   of jumping), magnetic tau 170ms, orb parallax tau 600ms. Verified:
   after a jump to a card corner the spotlight converges
   107px → 67px → 31px → 19px toward its ~12px target.
2. **Silk CSS hovers:** hover transitions move from 240ms snap to 420ms
   `cubic-bezier(0.25, 1, 0.35, 1)` (transform) / 340ms (color), with
   smaller travels (nav/quick-link −2px, icon scale 1.06, icon-button
   −1px/1.04) so movement reads as glide, not snap.
3. **Aquarium bubbles:** five always-on radial glow motes
   (`.ambient__bubble--1..5`, 90–210px, 26–46s durations, negative
   delays so they're mid-flight on load) rise and sway slowly behind
   the glass via transform/opacity keyframes — present even with no
   cursor anywhere, tinting through the translucent cards.
4. **Travelling line glow:** `.progress__bar` (dashboard readiness,
   «پیشرفت پایهٔ داده») and `.pp-bar__fill` (progress board) now layer
   a radial highlight at an animated `@property --glow-x` (0%→100%,
   3.8s ease-in-out alternate) over their green gradient, with inset
   highlights and a soft outer glow. The existing shine sweep and the
   board's `pp-grow` entrance are preserved (second animation slot).
   Verified live: `--glow-x` sampled at 94% then 10% 1.6s later.

Reduced-motion behaviour: the global kill-switch now disables animations
outright (`animation: none !important`) and sets transition delays to 0,
so content is never held at an entrance keyframe's `opacity: 0` (verified:
metric/page-header opacity 1 and transform none at 100 ms); bubbles/orbs
have no animation and the JS layer never instantiates.

## Follow-up fixes (2026-12-15, owner asked whether motion was broken)

Code/files were served correctly (Apache logs showed the Windows Chrome
client loading the latest versioned `app.css`/`motion.js`; Chromium
confirmed `js-motion`, running bubble/orb/glow animations, and working
trailing spotlight/tilt/magnetic physics with 0 errors). Four real defects
found during the audit were fixed:

1. Reduced-motion entrance content could stay invisible: the duration
   collapse left `animation-delay` and `backwards` fill active. Fixed by
   replacing animations with `animation: none !important` and zeroing
   transition delays.
2. RTL spotlight offset was mirrored in JS while the layer is anchored
   left:0; switched CSS to physical `left: 0` and JS to physical offsets
   (`mx` over the card matches cursor X in RTL).
3. Dark-mode card hover inherited the near-white light wash
   (`rgba(255,255,255,.94)`) under light ink → unreadable card. Added a
   dark hover frost (`rgba(24,51,57,.94)` / teal border).
4. `prefers-reduced-transparency` fallback hardcoded white surfaces,
   which broke dark mode the same way; now uses `var(--surface)`.

Verified in Chromium: normal mode effects active; reduced-motion content
opacity 1 immediately; dark hover background `rgb(24,51,57)` with light
ink; dark + reduced-transparency cards `rgb(18,39,44)` with ambient
hidden; 0 console/page/network errors. Targeted feature tests: 15
passed / 114 assertions.

## Evidence

- Chromium on the local stack: bubble computed animations running with
  mid-cycle opacities (0.33–0.55); spotlight trail samples converging
  smoothly; tilt settled at `rotateX(1.63deg) rotateY(2.2deg)
  translateY(-3.95px)`; `--glow-x` travelling both directions;
  screenshot shows the glow segment inside the readiness progress bar.
  0 console errors.
- Targeted feature tests (RtlShell, DashboardAndAudit,
  DashboardProgress) pass.
