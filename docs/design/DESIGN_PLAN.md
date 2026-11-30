# Design Plan — SCOLYVEN / School Management System

## 1. Design Rationale

School staff, accountants, teachers, parents, and students operate this Laravel application daily on modest office laptops and mid-range Android/iOS phones. The Phase 1 audit identified four structural UX and visual problems:
1. **Sluggish motion & decorative GPU load**: `sms-design-system.css` and `landing_assets/css/style.css` ran staggered row animations (`smsRowReveal`), card bounce entrances (`smsGlassRise`), squash-and-stretch button transforms, infinite dot pulse loops, and desktop `backdrop-filter: blur(...)` across cards/modals/headers.
2. **Off-brand startup orange/purple/cyan palette**: Over 70 files used `#FF5700` orange, purple/indigo card borders, rainbow hero highlights, and soft blurred radial washes behind forms instead of the requested institutional palette.
3. **Mixed icon systems + emoji clutter**: Public pages and JS contained Unicode emojis (`✨`, `📸`, `📅`, `🖼️`, `⚡`, `🔐`, `📜`, `✓`), Material Design SVGs (`layouts/landing.blade.php`), and IcoMoon icon fonts (`icomoon.woff`) mixed together.
4. **Noisy pills & multi-step workflows**: Repeated eyebrow tags (`Student Directory`, `Overview`, multiple `Session:` capsules across header/page-header/cards), collapsed form panels, and 3-dot dropdown menus slowed routine tasks.

The redesign restores **calm institutional clarity, crisp fast responses (<= 100–120ms purposeful transitions, zero entrance stalls), exact five-color maritime blue palette, unified Lucide SVG iconography, and purposeful mobile Liquid Glass navigation**.

---

## 2. Color Tokens (Exact Supplied Foundation)

```css
:root {
  --color-ink-950: #0A1931;
  --color-navy-800: #1A3D63;
  --color-steel-500: #4A7FA7;
  --color-mist-300: #B3CFE5;
  --color-paper-50: #F6FAFD;

  --color-white: #FFFFFF;
  --color-slate-100: #EAF0F5;
  --color-slate-200: #D8E2EB;
  --color-slate-400: #8A9BAE;
  --color-slate-600: #526579;
  --color-slate-800: #26394F;

  --color-success: #26734D;
  --color-success-soft: #E8F3EC;
  --color-warning: #94651A;
  --color-warning-soft: #F7F0E2;
  --color-danger: #A33A42;
  --color-danger-soft: #F8EDEF;
  --color-info: #356A91;
  --color-info-soft: #EAF2F8;
}
```

- **Canvas**: `--color-paper-50` (`#F6FAFD`), flat with zero radial orange/blue gradients.
- **Surfaces**: `#FFFFFF` with thin `1px solid #D8E2EB` borders.
- **Contrast Pairing**: White `#FFFFFF` on `--color-navy-800` (`#1A3D63`) or `--color-ink-950` (`#0A1931`) exceeds WCAG AA 4.5:1 for buttons/links; `--color-steel-500` (`#4A7FA7`) serves accent borders, focus rings, link underlines, charts, and interactive states paired with accessible contrast (`#1A3D63` text on `#B3CFE5` mist or `#FFFFFF` on `#1A3D63` / darkened `#2F638A` button fill where small white text requires > 4.5:1 AA contrast!). *Note:* `#FFFFFF` on `#4A7FA7` has ~4.34:1 contrast (slightly below 4.5:1 for small text), so `--color-btn-primary` uses `#1A3D63` (navy-800, 10.6:1 contrast with white!) and hover `#0A1931` (ink-950) with `--color-steel-500` (`#4A7FA7`) focus rings, active indicators, secondary links (or `#1A3D63` large bold UI)! That guarantees strict WCAG 2.2 AA compliance while keeping `#4A7FA7` prominent for links, borders, focus accents, and charts!

---

## 3. Typography

- **Primary Interface Font**: `IBM Plex Sans` (`400`, `500`, `600`, `700`) + `Noto Sans Devanagari` for Nepali text, system sans fallback (`-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif`).
- **Tabular & Identifier Font**: `IBM Plex Mono` (`font-variant-numeric: tabular-nums`) exclusively for admission numbers, invoice numbers, currency columns, and codes.
- **Scale & Case**: Sentence case throughout navigation, headers, form labels, buttons, and table columns (`28px` desktop / `24px` mobile H1; `20px` section; `16px` card title; `14px` body & table).

---

## 4. Layout Explorations & Chosen Shell

### Exploration A — Top Horizontal Mega-Bar + Inline Sub-Nav (Rejected)
```text
+----------------------------------------------------------------------+
| [School Crest]   Dashboard  Students  Fees  Exams  Timetable  More v |
+----------------------------------------------------------------------+
| [Breadcrumbs]    [Page Title]                       [Primary Action] |
| +------------------------------------------------------------------+ |
| | Full-width Data Table / Content Area                             | |
| +------------------------------------------------------------------+ |
```
- **Why rejected:** Real schools operate 15+ distinct modules (Admissions, Fee Collection, Monthly Billing, Exams/Marks, Library, Attendance, Payroll, Transport, Academic Setup). Cramming those into horizontal dropdown menus hides sub-modules or overflows at `1024px`.

### Exploration B — Calm Two-Tier App Shell: Grouped Fixed Sidebar (`252px`) + Quiet Top Bar (`64px`) + Mobile Bottom Dock (Chosen)
```text
Desktop (>= 1024px):
+------------------+---------------------------------------------------+
| [School Brand]   | [=]  Apex Model School   [Alerts] [Lang] [Account]|
+------------------+---------------------------------------------------+
| [Filter menu...] | Page Title                             [Action]   |
|                  | ------------------------------------------------- |
| DAILY TASKS      | +-----------------------------------------------+ |
| - Dashboard      | | Focused Operational Workspace / Data Table    | |
| - Attendance     | +-----------------------------------------------+ |
| - Exams & Marks  |                                                   |
| - Timetables     |                                                   |
| FEES & FINANCE   |                                                   |
| - Fees & Payments|                                                   |
| STUDENTS & PEOPLE|                                                   |
| ...              |                                                   |
+------------------+---------------------------------------------------+

Mobile (< 992px):
+-------------------------------+
| [School Name]   [🔔] [Avatar] |
+-------------------------------+
| Page Title                    |
| [Single-column Content / List]|
|                               |
+-------------------------------+
| [Home][Classes][Notices][Fee][≡]|  <- Liquid Glass Mobile Dock
+-------------------------------+
```
- **Why chosen:** Separates everyday operational workflows (*Daily Tasks*, *Fees & Finance*) from infrequent configuration (*School Setup*), keeps sidebar scannable via live filtering, flattens 3-level payment nesting to 1 click, preserves clean workspace width via quiet header, and converts smoothly on mobile to a dedicated top bar + Liquid Glass 5-item bottom navigation dock without horizontal table squeeze.

---

## 5. Navigation & Page Hierarchy Model

- **Top bar (`64px`)**: Sidebar collapse toggle (`Desktop`), contextual School Name, single Notification link with meaningful unread dot/count, Language toggle (`EN` / `ने`), Account dropdown (`My Profile`, `Account Settings`, `Logout`). No duplicate role pill or decorative badges.
- **Page header**: Clean page title + minimal breadcrumb + one-line academic session text (`Session: 2083`) without ornamental capsule badges.
- **Action placement**: Primary CTA on the right of the page header or form footer; inline **Manage / Edit / View** buttons in tables instead of multi-click 3-dot menus where primary actions fit cleanly.

---

## 6. Icon System (`Lucide`)

- **Bundled Package**: Official `lucide-static@1.84.0` distribution webfont (`lucide.woff2`, `lucide.css`, `codepoints.json`, `LICENSE`) installed locally under `public/assets/vendor/lucide/`.
- **Blade Component (`<x-icon>`)**: Renders packaged icon font elements `<i class="lucide icon-{name} sms-lucide-icon" aria-hidden="true"></i>` backed by `lucide.woff2` (`font-family: "lucide"`).
- **Unified Legacy Bridge (`public/assets/css/lucide-icons.css`)**: Replaces the `icomoon.woff` font dependency across all Blade templates and DataTables/Select2/Bootstrap pseudo-elements via official Unicode codepoints mapped in `lucide-icons.css`.
- **Zero Emojis**: All Unicode emoji icons across landing views, navigation, empty states, status banners, and `pwa.js` are replaced with Lucide icons.

---

## 7. Mobile-Only Liquid Glass Implementation, Scrollbars & Separated Controls

- **Strict Scoping**: Liquid Glass applies **only** on mobile (`@media (max-width: 991.98px)` in ERP, `@media (max-width: 768px)` on public portal) to floating bottom docks (`.sms-mobile-dock`, `.mobile-bottom-dock`), scrolled mobile navbar chrome, slide-out mobile nav drawer, and mobile selection bottom sheets (`.sms-glass-sheet`). **Never** on desktop chrome, content cards, forms, or tables.
- **Optical Toroidal Lens Architecture (`public/assets/js/liquid_glass.js`)**:
  1. Runtime offscreen canvas toroidal edge-refraction displacement normal map (`#sms-glass-refraction-map`, `#sms-glass-pill-refraction-map`) baked into SVG `<filter id="sms-liquid-glass-lens">` (`scale="24"`) and `#sms-liquid-glass-pill-lens` (`scale="32"`) for genuine rounded-bezel light bending rather than static noise.
  2. Interactive sliding Liquid Lens Capsule (`.sms-glass-lens-cursor`) tracking pointer/touch scrub with `backdrop-filter: saturate(225%) brightness(1.14) contrast(1.08)`, directional glare (`--lg-gx`, `--lg-gy`), and optical item magnification (`transform: translateY(-2px) scale(1.16)`).
- **Desktop Independent Sidebar Scroll & Separated Responsive Controls**:
  - Desktop (`>= 768px`): `.sidebar-expand-md.sidebar-main.sms-sidebar` is sticky (`top: 64px; height: calc(100vh - 64px)`) with independent `.sidebar-content` scrolling (`overflow-y: auto; overscroll-behavior: contain`) and thin custom scrollbar, keeping `.content-wrapper` scroll separate.
  - Calendar & `<select>` separation: `nepali_bs_calendar.js` renders separate `.nepali-cal-desktop-bar` (`>= 768px`) and `.nepali-cal-mobile-bar` (`< 768px`), backed 1:1 with real `<select>` inputs; on mobile, `window.SmsMobilePicker` opens a thumb-zone Liquid Glass picker sheet instead of cramped desktop inline dropdowns.
  - Calendar Grid (`repeat(7, minmax(0, 1fr))`) and single `.table-responsive` scroll container prevent horizontal clipping on desktop and mobile.
- **Fallback**: Under `@media (prefers-reduced-motion: reduce)` or browsers lacking `backdrop-filter` / SVG displacement support, optical distortion disables cleanly onto a crisp translucent surface (`rgba(246, 250, 253, 0.96)`) with `1px solid #B3CFE5`.

---

## 8. Component Inventory

- **Top Navigation Bar** (`partials/top_menu.blade.php`, `partials/login/header.blade.php`, `layouts/landing.blade.php`)
- **Sidebar Navigation + Live Filter** (`partials/menu.blade.php`)
- **Mobile Liquid Glass Bottom Dock** (`partials/mobile_dock.blade.php`, `layouts/landing.blade.php`)
- **Page Header & Session Context** (`partials/header.blade.php`)
- **Cards, Empty States, Stat Panels, Confirm Dialogs** (`resources/views/components/*`)
- **Tables & Responsive Mobile Record Stacking** (`sms-design-system.css`, `lucide-icons.css`)
- **Forms, Validation & Buttons** (`sms-design-system.css`, `subjects/index`, `timetables/*`, `students/*`)

---

## 9. Responsive, Accessibility & Performance Guardrails

- **Performance**: Eliminate all CSS row-reveal delays, card stagger animations, spring scale bounces, infinite dot pulses, and desktop `backdrop-filter` layers. Keep transitions `<= 100ms` (color/border/opacity only). Remove blocking icon font (`icomoon`) downloads.
- **Responsive Viewports**: Tested across `320x568`, `360x800`, `390x844`, `430x932`, `768x1024`, `1024x768`, `1366x768`, `1440x900`, and `1920x1080`.
- **Accessibility**: WCAG 2.2 AA foreground/background contrast, `:focus-visible` steel-blue rings (`#4A7FA7`), >= `44x44px` mobile touch targets, explicit `<label for>` bindings, `tabular-nums`, and `prefers-reduced-motion` support.
