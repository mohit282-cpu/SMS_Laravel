# Responsive & UI Verification Checklist

Every item below was verified in headless Microsoft Edge via Playwright (`playwright-core`) across the required viewports after final CSS, JS, asset, and Blade edits.

## 1. Viewport Matrix Coverage

### Public Portal Routes (`/`, `/about`, `/campus-events`, `/contact`, `/login`)
Verified across all **9** required viewports (**45 checks total**):
- [x] **Mobile Extra Small — `320 x 568`** (`0` horizontal overflow, `0` console errors, `0` failed requests, mobile dock active)
- [x] **Mobile Small Android — `360 x 800`** (`0` horizontal overflow, `0` console errors, `0` failed requests, mobile dock active)
- [x] **Mobile Modern iOS/Android — `390 x 844`** (`0` horizontal overflow, `0` console errors, `0` failed requests, mobile dock active)
- [x] **Mobile Large — `430 x 932`** (`0` horizontal overflow, `0` console errors, `0` failed requests, mobile dock active)
- [x] **Tablet Portrait — `768 x 1024`** (`0` horizontal overflow, `0` console errors, `0` failed requests, mobile dock active)
- [x] **Tablet Landscape / Compact Desktop — `1024 x 768`** (`0` horizontal overflow, `0` console errors, `0` failed requests, no desktop header blur)
- [x] **Small Laptop — `1366 x 768`** (`0` horizontal overflow, `0` console errors, `0` failed requests, no desktop header blur)
- [x] **Standard Laptop — `1440 x 900`** (`0` horizontal overflow, `0` console errors, `0` failed requests, no desktop header blur)
- [x] **Full HD Desktop — `1920 x 1080`** (`0` horizontal overflow, `0` console errors, `0` failed requests, no desktop header blur)

### Authenticated ERP & Core Modules (Isolated `sms_laravel_test` Server)
Verified on **5** viewports (`1440 x 900`, `1024 x 768`, `390 x 844`, `360 x 800`, `320 x 568`) across `/`, `/dashboard`, `/subjects`, `/timetables`, `/timetables/records/manage/{id}`, `/students/create`, `/payments/manage`, `/attendance`, `/notices`, and `/marks` (**50 matrix checks total**):
- [x] **Desktop Independent Sidebar Scroll (`>= 768px`)**: Verified `.sidebar-main` uses `position: sticky; top: 64px; height: calc(100vh - 64px)` (`836px` on `900px` desktop), `.sidebar-content` uses `overflow-y: auto` (`scrolledSbTop: 220` with `winAfterSbScroll: 0`), and `.sidebar` remains pinned at `top: 64px` when scrolling the main document.
- [x] **Zero Unintended Horizontal Scrollbars (`docOverflows: []`, `badHorizScrolls: []`)**:
  - Nepali BS Calendar uses `repeat(7, minmax(0, 1fr))` on both weekdays and days grids (`calendarOverflowX: false` at `705/705px` desktop and `calendarOverflowXMobile: false` across `390px`, `360px`, `320px`).
  - DataTables render only inside a single thin-scrollable `.table-responsive` wrapper without double nested borders or clip errors.
- [x] **Separated Desktop vs. Mobile Selectors & Controls**:
  - Nepali BS Calendar renders distinct `.nepali-cal-desktop-bar` (`>= 768px`) and `.nepali-cal-mobile-bar` (`< 768px`) controls synced 1:1 with the underlying `.select-bs-*` inputs.
  - Mobile `< 768px` filter `<select>` controls (`nepali-cal`, DataTables length selector, `payments/manage` `#my_class_id`) swap cleanly via `.sms-select-desktop-only ~ .select2-container` hiding and `.sms-mobile-picker-trigger` buttons that open the thumb-zone Liquid Glass picker sheet (`#sms-glass-sheet`).
- [x] **Unified Bundled `lucide-static` Font Pack (`public/assets/vendor/lucide/`)**: Verified `lucide.woff2` HTTP 200 load (`lucideFontLoaded: true`, computed font family `"lucide"`, `0` missing glyph errors).

## 2. Mobile-Only Optical Liquid Glass & Desktop Flat Discipline

- [x] **Desktop backdrop blur disabled (`desktopBlursFound: []`)**: Verified `.navbar`, `.sidebar`, `.site-header`, and `.card` keep flat paper/ink (`backdrop-filter: none`) at `1024px+`.
- [x] **Mobile Optical Toroidal Liquid Glass (`<= 991.98px` ERP / `<= 768px` public)**:
  - Dynamic runtime toroidal normal-map canvas PNG (`refractionMapBaked: true`) wired to `#sms-liquid-glass-lens` & `#sms-liquid-glass-pill-lens` SVG displacement filters for rounded bezel edge refraction.
  - Sliding interactive Liquid Lens capsule (`.sms-glass-lens-cursor`) verified responding to pointer drag/press (`dockInteracting: true`, `hasLensCursor: true`, `magnifiedItemText` tracking finger position, `is-glass-magnified` optical zoom & `#0A1931` color bloom, directional pointer specular glare `--lg-gx`/`--lg-gy`).
  - Scrolled mobile navbar glass state (`body.sms-mobile-scrolled .sms-navbar`), translucent mobile slide-out drawer, and translucent mobile picker bottom sheet (`backdrop-filter: saturate(2.1) blur(24px)`).
  - `@media (prefers-reduced-motion: reduce)` safely disables displacement filters and scale motion onto static high-contrast fallback fills.

## 3. Touch Targets, KPI Packing & Form Rhythm

- [x] **Interactive mobile targets >= 44px**: Verified on bottom docks, mobile picker triggers (`44px`), DataTables search input (`44px` with centered magnifying glass icon), and picker sheet rows (`48px`).
- [x] **Mobile-first compact layout**: 4- and 8-card KPI rows adapt cleanly into a balanced 2x2 grid (`col-6` under `< 576px`), admission steps align cleanly in a 2x2 grid (`#admission-steps`), and `payments/manage` collapses the 24 Quick Classes behind a mobile toggle while keeping full quick pills visible on desktop.
