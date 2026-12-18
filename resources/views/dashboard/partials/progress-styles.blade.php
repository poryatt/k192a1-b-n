<style>
    /* /dashboard/progress — page-scoped styles on top of the «دقتِ آرام» tokens. */
    .pp-board {
        display: grid;
        gap: var(--space-6);
    }

    .pp-hero {
        display: grid;
        grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
        gap: var(--space-5);
        align-items: stretch;
    }

    .pp-panel {
        position: relative;
        overflow: hidden;
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: var(--radius-xl);
        padding: var(--space-6);
        box-shadow: 0 1px 0 rgba(12, 47, 52, 0.03), 0 22px 50px -42px rgba(12, 47, 52, 0.45);
    }

    .pp-panel--hero {
        background: linear-gradient(150deg, #ffffff 0%, #f4faf9 55%, #e9f4f3 100%);
    }

    .pp-panel--guide {
        background: linear-gradient(160deg, #ffffff 0%, #f8fbfa 100%);
    }

    .pp-donut-layout {
        display: flex;
        align-items: center;
        gap: var(--space-6);
        flex-wrap: wrap;
    }

    .pp-donut {
        position: relative;
        inline-size: 176px;
        block-size: 176px;
        flex: none;
    }

    .pp-donut svg {
        inline-size: 100%;
        block-size: 100%;
        display: block;
        transform: rotate(-90deg);
    }

    .pp-donut__track {
        stroke: #dbe8e6;
    }

    .pp-donut__value {
        stroke: var(--action);
        stroke-linecap: round;
        stroke-dasharray: 439.82;
        stroke-dashoffset: calc(439.82 - (439.82 * var(--pct) / 100));
        animation: pp-ring 1.25s cubic-bezier(0.22, 0.8, 0.25, 1) both;
    }

    .pp-donut__center {
        position: absolute;
        inset: 0;
        display: grid;
        place-content: center;
        text-align: center;
        gap: 2px;
    }

    .pp-donut__num {
        font-size: 2.25rem;
        font-weight: 800;
        line-height: 1;
        color: var(--ink);
        font-variant-numeric: tabular-nums;
    }

    .pp-donut__num small {
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--ink-muted);
    }

    .pp-donut__label {
        font-size: var(--text-xs);
        color: var(--ink-muted);
    }

    .pp-stats {
        flex: 1;
        min-inline-size: 220px;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: var(--space-3);
    }

    .pp-stat {
        --tone: var(--action);
        --tone-soft: var(--action-soft);
        position: relative;
        overflow: hidden;
        display: grid;
        gap: 2px;
        padding: var(--space-4);
        padding-inline-start: calc(var(--space-4) + 6px);
        border: 1px solid var(--line);
        border-radius: var(--radius-lg);
        background: linear-gradient(to left, var(--tone-soft), var(--surface) 78%);
    }

    .pp-stat::before {
        content: "";
        position: absolute;
        inset-block: 0;
        inset-inline-start: 0;
        inline-size: 4px;
        background: var(--tone);
    }

    .pp-stat--done {
        --tone: var(--success);
        --tone-soft: var(--success-soft);
    }

    .pp-stat--active {
        --tone: var(--action);
        --tone-soft: var(--action-soft);
    }

    .pp-stat--todo {
        --tone: #5b6f73;
        --tone-soft: var(--neutral-soft);
    }

    .pp-stat--blocked {
        --tone: var(--danger);
        --tone-soft: var(--danger-soft);
    }

    .pp-stat__num {
        font-size: var(--text-2xl);
        font-weight: 800;
        line-height: 1.1;
        color: var(--ink);
        font-variant-numeric: tabular-nums;
    }

    .pp-stat__label {
        font-size: var(--text-sm);
        font-weight: 700;
        color: var(--ink);
    }

    .pp-stat__hint {
        font-size: var(--text-xs);
        color: var(--ink-muted);
        line-height: 1.5;
    }

    .pp-guide-title {
        display: flex;
        align-items: center;
        gap: var(--space-2);
        margin: 0 0 var(--space-2);
        font-size: var(--text-lg);
        font-weight: 700;
        color: var(--ink);
    }

    .pp-guide-lead {
        margin: 0 0 var(--space-4);
        color: var(--ink-soft);
        font-size: var(--text-sm);
        line-height: var(--leading-body);
    }

    .pp-guide-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        gap: var(--space-2);
    }

    .pp-guide-row {
        --tone: var(--action);
        --tone-soft: var(--action-soft);
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        gap: var(--space-3);
        align-items: start;
        padding: var(--space-3);
        border: 1px solid var(--line);
        border-radius: var(--radius-md);
        background: var(--surface-sunken);
    }

    .pp-guide-row--done {
        --tone: var(--success);
        --tone-soft: var(--success-soft);
    }

    .pp-guide-row--active {
        --tone: var(--action);
        --tone-soft: var(--action-soft);
    }

    .pp-guide-row--todo {
        --tone: #5b6f73;
        --tone-soft: var(--neutral-soft);
    }

    .pp-guide-row--blocked {
        --tone: var(--danger);
        --tone-soft: var(--danger-soft);
    }

    .pp-dot {
        inline-size: 10px;
        block-size: 10px;
        margin-block-start: 7px;
        border-radius: 50%;
        background: var(--tone);
        box-shadow: 0 0 0 4px var(--tone-soft);
    }

    .pp-guide-row strong {
        display: block;
        font-size: var(--text-sm);
        color: var(--ink);
        margin-bottom: 1px;
    }

    .pp-guide-row span {
        display: block;
        font-size: var(--text-xs);
        color: var(--ink-muted);
        line-height: 1.6;
    }

    .pp-toolbar {
        position: sticky;
        top: calc(var(--topbar-height) + 8px);
        z-index: 8;
        display: grid;
        gap: var(--space-3);
        padding: var(--space-4);
        border: 1px solid var(--line);
        border-radius: var(--radius-xl);
        background: var(--surface);
        background: color-mix(in srgb, var(--surface) 92%, transparent);
        box-shadow: 0 18px 44px -34px rgba(12, 47, 52, 0.5);
        backdrop-filter: blur(10px);
    }

    .pp-toolbar__row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: var(--space-3);
    }

    .pp-search {
        position: relative;
        flex: 1 1 260px;
        min-inline-size: 220px;
    }

    .pp-search .icon {
        position: absolute;
        inset-inline-start: 12px;
        inset-block-start: 50%;
        transform: translateY(-50%);
        color: var(--ink-muted);
        pointer-events: none;
    }

    .pp-search input {
        inline-size: 100%;
        min-block-size: 44px;
        padding-inline-start: 40px;
        padding-inline-end: var(--space-3);
        border: 1px solid var(--control-border);
        border-radius: var(--radius-pill);
        background: var(--surface);
        color: var(--ink);
        font: inherit;
        font-size: var(--text-label);
        transition: border-color var(--motion-base, 200ms) var(--ease-standard, ease),
            box-shadow var(--motion-base, 200ms) var(--ease-standard, ease);
    }

    .pp-search input:focus-visible {
        outline: 3px solid var(--focus-ring);
        outline-offset: 1px;
        border-color: var(--action);
        box-shadow: 0 0 0 4px var(--action-soft);
    }

    .pp-chips {
        display: flex;
        flex-wrap: wrap;
        gap: var(--space-2);
    }

    .pp-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-block-size: 38px;
        padding: 0 14px;
        border: 1px solid var(--control-border);
        border-radius: var(--radius-pill);
        background: var(--surface);
        color: var(--ink-soft);
        font: inherit;
        font-size: var(--text-sm);
        font-weight: 600;
        cursor: pointer;
        transition: background var(--motion-fast) var(--ease-standard),
            color var(--motion-fast) var(--ease-standard),
            border-color var(--motion-fast) var(--ease-standard),
            transform var(--motion-fast) var(--ease-standard);
    }

    .pp-chip:hover {
        border-color: var(--control-border-hover);
        background: var(--surface-sunken);
    }

    .pp-chip:active {
        transform: translateY(1px) scale(0.96);
        transition-duration: var(--motion-press, 120ms);
    }

    .pp-chip:focus-visible {
        outline: 3px solid var(--focus-ring);
        outline-offset: 2px;
    }

    .pp-chip[aria-pressed="true"] {
        background: var(--action);
        border-color: var(--action);
        color: #ffffff;
    }

    .pp-chip__count {
        display: inline-grid;
        place-items: center;
        min-inline-size: 22px;
        block-size: 22px;
        padding: 0 6px;
        border-radius: var(--radius-pill);
        background: var(--neutral-soft);
        color: var(--ink-soft);
        font-size: 11px;
        font-variant-numeric: tabular-nums;
    }

    .pp-chip[aria-pressed="true"] .pp-chip__count {
        background: rgba(255, 255, 255, 0.2);
        color: #ffffff;
    }

    .pp-toolbar__actions {
        display: flex;
        flex-wrap: wrap;
        gap: var(--space-2);
        margin-inline-start: auto;
    }

    .pp-toolbar__status {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: var(--space-2);
        font-size: var(--text-xs);
        color: var(--ink-muted);
    }

    .pp-sections-nav {
        position: relative;
        isolation: isolate;
        display: flex;
        flex-wrap: wrap;
        gap: var(--space-2);
    }

    .pp-sections-indicator {
        position: absolute;
        left: 0;
        top: 0;
        z-index: -1;
        border: 1px solid rgba(13, 111, 120, 0.25);
        border-radius: var(--radius-pill);
        background: var(--action-soft);
        opacity: 0;
        pointer-events: none;
        transition: transform 360ms cubic-bezier(0.16, 1, 0.3, 1),
            width 360ms cubic-bezier(0.16, 1, 0.3, 1),
            height 360ms cubic-bezier(0.16, 1, 0.3, 1),
            opacity 160ms linear;
    }

    .pp-sections-indicator.is-ready {
        opacity: 1;
    }

    .pp-sections-indicator.is-instant {
        transition: none;
    }

    .pp-section-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: var(--radius-pill);
        border: 1px solid transparent;
        color: var(--ink-soft);
        font-size: var(--text-sm);
        font-weight: 600;
        text-decoration: none;
        transition: background var(--motion-fast), color var(--motion-fast), border-color var(--motion-fast);
    }

    .pp-section-link:hover {
        background: var(--action-soft);
        color: var(--action-hover);
    }

    .pp-section-link.is-active {
        background: transparent;
        border-color: transparent;
        color: var(--action-hover);
    }

    .pp-section-link.is-active:hover {
        background: transparent;
    }

    .pp-section-link:focus-visible {
        outline: 3px solid var(--focus-ring);
        outline-offset: 2px;
    }

    .pp-section {
        display: grid;
        gap: var(--space-4);
        scroll-margin-top: calc(var(--topbar-height) + 150px);
    }

    .pp-section-head {
        display: grid;
        gap: var(--space-2);
        padding: var(--space-5);
        border: 1px solid var(--line);
        border-radius: var(--radius-xl);
        background: linear-gradient(150deg, #ffffff, #f7fbfa);
    }

    .pp-section-head__eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: var(--text-xs);
        font-weight: 700;
        color: var(--action);
    }

    .pp-section-head h2 {
        margin: 0;
        font-size: var(--text-xl);
        line-height: var(--leading-heading);
        color: var(--ink);
    }

    .pp-section-head p {
        margin: 0;
        max-inline-size: var(--measure);
        color: var(--ink-soft);
        font-size: var(--text-table);
        line-height: var(--leading-body);
    }

    .pp-timeline {
        display: grid;
        gap: var(--space-5);
    }

    .pp-phase {
        border: 1px solid var(--line);
        border-radius: var(--radius-xl);
        background: var(--surface);
        overflow: hidden;
        box-shadow: 0 1px 0 rgba(12, 47, 52, 0.03), 0 22px 46px -42px rgba(12, 47, 52, 0.38);
        animation: pp-rise 0.32s cubic-bezier(0.16, 1, 0.3, 1) both;
        animation-delay: calc(min(var(--i, 0), 6) * 35ms);
    }

    .pp-phase__summary {
        list-style: none;
        cursor: pointer;
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) minmax(150px, 218px);
        gap: var(--space-4);
        align-items: center;
        padding: var(--space-5);
        transition: background var(--motion-fast) var(--ease-standard);
    }

    .pp-phase__summary::-webkit-details-marker {
        display: none;
    }

    .pp-phase__summary:hover {
        background: var(--surface-sunken);
    }

    .pp-phase__summary:focus-visible {
        outline: 3px solid var(--focus-ring);
        outline-offset: -3px;
        border-radius: var(--radius-xl);
    }

    .pp-phase__badge {
        inline-size: 58px;
        block-size: 58px;
        border-radius: 18px;
        display: grid;
        place-items: center;
        background: linear-gradient(145deg, #0d6f78, #0a4f56);
        color: #ffffff;
        font-family: var(--font-mono);
        font-weight: 800;
        font-size: var(--text-md);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.25), 0 10px 20px -12px rgba(13, 111, 120, 0.7);
        direction: ltr;
    }

    .pp-phase[data-status="blocked"] .pp-phase__badge {
        background: linear-gradient(145deg, #b23a2c, #8f2418);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.22), 0 10px 20px -12px rgba(165, 42, 30, 0.6);
    }

    .pp-phase[data-status="todo"] .pp-phase__badge {
        background: linear-gradient(145deg, #52686c, #3d5256);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.2), 0 10px 20px -12px rgba(64, 87, 91, 0.55);
    }

    .pp-phase__main {
        display: grid;
        gap: 6px;
        min-inline-size: 0;
    }

    .pp-phase__title {
        display: block;
        font-size: var(--text-lg);
        font-weight: 700;
        line-height: var(--leading-heading);
        color: var(--ink);
    }

    .pp-phase__tagline {
        font-size: var(--text-sm);
        color: var(--ink-muted);
    }

    .pp-phase__summary-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: var(--space-2);
        margin-block-start: 2px;
    }

    .pp-phase__side {
        display: grid;
        gap: var(--space-2);
        justify-items: end;
    }

    .pp-phase__head-right {
        display: flex;
        align-items: center;
        gap: var(--space-2);
    }

    .pp-phase__chevron {
        color: var(--ink-muted);
        transition: transform var(--motion-base, 220ms) var(--ease-standard, ease);
    }

    .pp-phase[open] .pp-phase__summary .pp-phase__chevron {
        transform: rotate(180deg);
    }

    .pp-phase__body {
        padding: 0 var(--space-5) var(--space-5);
        display: grid;
        gap: var(--space-4);
    }

    .pp-phase[open] .pp-phase__body {
        animation: pp-slide 0.22s cubic-bezier(0.16, 1, 0.3, 1) both;
    }

    .pp-phase__summary-text {
        margin: 0;
        padding: var(--space-4);
        border: 1px dashed var(--line-strong);
        border-radius: var(--radius-lg);
        background: var(--surface-sunken);
        color: var(--ink-soft);
        font-size: var(--text-sm);
        line-height: var(--leading-body);
    }

    .pp-phase__tasks {
        display: grid;
        gap: var(--space-3);
    }

    .pp-bar {
        inline-size: 100%;
        block-size: 8px;
        border-radius: var(--radius-pill);
        background: #e4edec;
        overflow: hidden;
    }

    .pp-bar__fill {
        block-size: 100%;
        inline-size: var(--w, 0%);
        border-radius: inherit;
        background: linear-gradient(90deg, #0d6f78, #2a9d8f);
        transform-origin: right;
        animation: pp-grow 0.9s cubic-bezier(0.22, 0.8, 0.25, 1) both;
    }

    .pp-bar--sm {
        block-size: 6px;
    }

    .pp-chip-status {
        --tone: #40575b;
        --tone-soft: var(--neutral-soft);
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: var(--radius-pill);
        border: 1px solid color-mix(in srgb, var(--tone) 24%, transparent);
        background: var(--tone-soft);
        color: var(--tone);
        font-size: var(--text-xs);
        font-weight: 700;
        white-space: nowrap;
        line-height: 1.7;
    }

    .pp-chip-status--done {
        --tone: var(--success);
        --tone-soft: var(--success-soft);
    }

    .pp-chip-status--active {
        --tone: var(--action);
        --tone-soft: var(--action-soft);
    }

    .pp-chip-status--todo {
        --tone: #40575b;
        --tone-soft: var(--neutral-soft);
    }

    .pp-chip-status--blocked {
        --tone: var(--danger);
        --tone-soft: var(--danger-soft);
    }

    .pp-task {
        border: 1px solid var(--line);
        border-radius: var(--radius-lg);
        background: var(--surface);
        transition: border-color var(--motion-fast) var(--ease-standard),
            box-shadow var(--motion-fast) var(--ease-standard);
    }

    .pp-task[open] {
        border-color: var(--control-border);
        box-shadow: 0 16px 34px -28px rgba(12, 47, 52, 0.55);
    }

    .pp-task__toggle {
        list-style: none;
        cursor: pointer;
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) auto auto;
        gap: var(--space-3);
        align-items: center;
        padding: var(--space-4);
        border-radius: var(--radius-lg);
        transition: background var(--motion-fast) var(--ease-standard);
    }

    .pp-task__toggle::-webkit-details-marker {
        display: none;
    }

    .pp-task__toggle:hover {
        background: var(--surface-sunken);
    }

    .pp-task__toggle:focus-visible {
        outline: 3px solid var(--focus-ring);
        outline-offset: 2px;
    }

    .pp-task__id {
        font-family: var(--font-mono);
        font-size: var(--text-xs);
        font-weight: 700;
        color: var(--action);
        background: var(--action-soft);
        border: 1px solid rgba(13, 111, 120, 0.2);
        padding: 3px 9px;
        border-radius: var(--radius-pill);
        direction: ltr;
        white-space: nowrap;
    }

    .pp-task__title {
        font-weight: 600;
        color: var(--ink);
        line-height: 1.55;
        font-size: var(--text-table);
    }

    .pp-task__chevron {
        color: var(--ink-muted);
        transition: transform var(--motion-fast) var(--ease-standard);
    }

    .pp-task[open] .pp-task__chevron {
        transform: rotate(180deg);
    }

    .pp-task__body {
        padding: 0 var(--space-4) var(--space-4);
        display: grid;
        gap: var(--space-4);
        animation: pp-slide 0.22s cubic-bezier(0.16, 1, 0.3, 1) both;
    }

    .pp-explain-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: var(--space-3);
    }

    .pp-explain {
        padding: var(--space-3) var(--space-4);
        border: 1px solid var(--line);
        border-radius: var(--radius-md);
        background: var(--surface-sunken);
    }

    .pp-explain__label {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-block-end: 4px;
        font-size: var(--text-xs);
        font-weight: 700;
        color: var(--action);
    }

    .pp-explain p {
        margin: 0;
        color: var(--ink-soft);
        font-size: var(--text-sm);
        line-height: var(--leading-body);
    }

    .pp-task-meta {
        display: flex;
        flex-wrap: wrap;
        gap: var(--space-2);
        font-size: var(--text-xs);
        color: var(--ink-muted);
    }

    .pp-meta-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border: 1px solid var(--line);
        border-radius: var(--radius-pill);
        background: var(--surface);
    }

    .pp-subgroup {
        padding: var(--space-4);
        border: 1px dashed var(--line-strong);
        border-radius: var(--radius-md);
        background: #fcfdfd;
    }

    .pp-subgroup__head {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 4px 12px;
        margin-block-end: var(--space-3);
    }

    .pp-subgroup__title {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: var(--text-label);
        font-weight: 700;
        color: var(--ink);
    }

    .pp-subgroup__hint {
        font-size: var(--text-xs);
        color: var(--ink-muted);
    }

    .pp-subitems {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: var(--space-2);
    }

    .pp-subitem {
        display: flex;
        align-items: flex-start;
        gap: var(--space-2);
        padding: var(--space-2) var(--space-3);
        border: 1px solid var(--line);
        border-radius: var(--radius-sm);
        background: var(--surface);
        font-size: var(--text-sm);
        line-height: 1.55;
        color: var(--ink-soft);
    }

    .pp-subitem__dot {
        flex: none;
        inline-size: 8px;
        block-size: 8px;
        margin-block-start: 7px;
        border-radius: 50%;
        background: #7b8c8f;
    }

    .pp-subitem--done .pp-subitem__dot {
        background: var(--success);
    }

    .pp-subitem--active .pp-subitem__dot {
        background: var(--action);
    }

    .pp-subitem--blocked .pp-subitem__dot {
        background: var(--danger);
    }

    .pp-subitem__text {
        flex: 1;
        min-inline-size: 0;
    }

    .pp-subitem__state {
        display: block;
        margin-block-start: 2px;
        font-size: 11px;
        color: var(--ink-muted);
    }

    .pp-features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: var(--space-4);
    }

    .pp-feature {
        --tone: var(--action);
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        gap: var(--space-3);
        padding: var(--space-5);
        border: 1px solid var(--line);
        border-radius: var(--radius-lg);
        background: var(--surface);
        animation: pp-rise 0.32s cubic-bezier(0.16, 1, 0.3, 1) both;
        animation-delay: calc(min(var(--i, 0), 6) * 35ms);
        transition: transform var(--motion-fast) var(--ease-standard),
            box-shadow var(--motion-fast) var(--ease-standard),
            border-color var(--motion-fast) var(--ease-standard);
    }

    .pp-feature::before {
        content: "";
        position: absolute;
        inset-block-start: 0;
        inset-inline: 0;
        block-size: 3px;
        background: var(--tone);
    }

    .pp-feature--done {
        --tone: var(--success);
    }

    .pp-feature--active {
        --tone: var(--action);
    }

    .pp-feature--todo {
        --tone: #8fa1a3;
    }

    .pp-feature--blocked {
        --tone: var(--danger);
    }

    .pp-feature:hover {
        transform: translateY(-2px);
        border-color: var(--line-strong);
        box-shadow: 0 20px 38px -30px rgba(12, 47, 52, 0.5);
    }

    .pp-feature__watermark {
        position: absolute;
        inset-block-start: 6px;
        inset-inline-end: 10px;
        font-family: var(--font-mono);
        font-size: 64px;
        font-weight: 800;
        line-height: 1;
        color: rgba(13, 111, 120, 0.07);
        pointer-events: none;
        direction: ltr;
        user-select: none;
    }

    .pp-feature__head {
        position: relative;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: var(--space-2);
    }

    .pp-feature__id {
        font-family: var(--font-mono);
        font-size: var(--text-xs);
        font-weight: 700;
        color: var(--action);
        background: var(--action-soft);
        border-radius: var(--radius-pill);
        padding: 3px 9px;
        direction: ltr;
    }

    .pp-feature__title {
        margin: 0;
        font-size: var(--text-md);
        font-weight: 700;
        line-height: var(--leading-heading);
        color: var(--ink);
    }

    .pp-feature__summary {
        margin: 0;
        color: var(--ink-soft);
        font-size: var(--text-sm);
        line-height: var(--leading-body);
        position: relative;
    }

    .pp-feature .pp-subgroup {
        padding: var(--space-3);
        background: var(--surface-sunken);
    }

    .pp-feature .pp-subitems {
        grid-template-columns: 1fr;
    }

    .pp-feature__evidence {
        margin-block-start: auto;
        display: flex;
        align-items: center;
        gap: 6px;
        padding-block-start: var(--space-2);
        border-block-start: 1px solid var(--line);
        font-size: var(--text-xs);
        color: var(--ink-muted);
    }

    .pp-gates-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: var(--space-4);
    }

    .pp-gate {
        --tone: var(--danger);
        position: relative;
        display: grid;
        gap: var(--space-2);
        padding: var(--space-5);
        border: 1px solid var(--line);
        border-radius: var(--radius-lg);
        background: var(--surface);
        border-block-start: 4px solid var(--tone);
        animation: pp-rise 0.32s cubic-bezier(0.16, 1, 0.3, 1) both;
        animation-delay: calc(min(var(--i, 0), 6) * 35ms);
    }

    .pp-gate[data-status="open"] {
        --tone: var(--warning);
    }

    .pp-gate__head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: var(--space-2);
    }

    .pp-gate__id {
        font-family: var(--font-mono);
        font-size: var(--text-md);
        font-weight: 800;
        color: var(--ink);
        direction: ltr;
    }

    .pp-gate__title {
        margin: 0;
        font-size: var(--text-base);
        font-weight: 700;
        color: var(--ink);
    }

    .pp-gate__row {
        margin: 0;
        font-size: var(--text-sm);
        line-height: var(--leading-body);
        color: var(--ink-soft);
    }

    .pp-gate__row strong {
        color: var(--ink);
        font-weight: 700;
    }

    .pp-gate__evidence {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        align-self: start;
        padding: 4px 10px;
        border-radius: var(--radius-pill);
        background: var(--danger-soft);
        color: var(--danger);
        font-size: var(--text-xs);
        font-weight: 700;
    }

    .pp-notes {
        display: grid;
        gap: var(--space-3);
    }

    .pp-notes ul {
        margin: 0;
        padding: 0;
        list-style: none;
        display: grid;
        gap: var(--space-2);
    }

    .pp-notes li {
        display: flex;
        align-items: flex-start;
        gap: var(--space-2);
        padding: var(--space-3);
        border: 1px solid var(--line);
        border-radius: var(--radius-md);
        background: var(--surface-sunken);
        color: var(--ink-soft);
        font-size: var(--text-sm);
        line-height: var(--leading-body);
    }

    .pp-notes li .icon {
        flex: none;
        margin-block-start: 4px;
        color: var(--action);
    }

    .pp-empty {
        padding: var(--space-6);
        text-align: center;
        border: 1px dashed var(--line-strong);
        border-radius: var(--radius-lg);
        background: var(--surface-sunken);
        color: var(--ink-muted);
        font-size: var(--text-sm);
    }

    .pp-ltr {
        direction: ltr;
        unicode-bidi: isolate;
    }

    @keyframes pp-rise {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: none;
        }
    }

    @keyframes pp-slide {
        from {
            opacity: 0;
            transform: translateY(-5px);
        }
        to {
            opacity: 1;
            transform: none;
        }
    }

    @keyframes pp-ring {
        from {
            stroke-dashoffset: 439.82;
        }
    }

    @keyframes pp-grow {
        from {
            transform: scaleX(0);
        }
        to {
            transform: scaleX(1);
        }
    }

    @media (max-width: 1000px) {
        .pp-hero {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 760px) {
        .pp-toolbar {
            position: static;
        }

        .pp-phase__summary {
            grid-template-columns: auto minmax(0, 1fr);
        }

        .pp-phase__side {
            grid-column: 1 / -1;
            justify-items: stretch;
            padding-inline-start: calc(58px + var(--space-4));
        }

        .pp-phase__head-right {
            justify-content: space-between;
        }

        .pp-explain-grid,
        .pp-subitems {
            grid-template-columns: 1fr;
        }

        .pp-task__toggle {
            grid-template-columns: auto minmax(0, 1fr) auto;
            row-gap: var(--space-2);
        }

        .pp-task__toggle .pp-task__id {
            grid-column: 1;
        }

        .pp-task__toggle .pp-task__title {
            grid-column: 2;
        }

        .pp-task__toggle .pp-chip-status {
            grid-column: 2;
            justify-self: start;
        }

        .pp-task__toggle .pp-task__chevron {
            grid-column: 3;
            grid-row: 1;
        }
    }

    @media (max-width: 480px) {
        .pp-panel {
            padding: var(--space-4);
        }

        .pp-stats {
            grid-template-columns: 1fr;
        }

        .pp-donut {
            inline-size: 150px;
            block-size: 150px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .pp-board *,
        .pp-board *::before,
        .pp-board *::after {
            animation-duration: 0.001ms !important;
            animation-delay: 0ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.001ms !important;
            scroll-behavior: auto !important;
        }
    }
</style>
