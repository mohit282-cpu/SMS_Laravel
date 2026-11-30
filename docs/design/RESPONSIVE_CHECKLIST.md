# Responsive & UI Verification Checklist

Every item below was verified in headless Microsoft Edge via Playwright (`playwright-core`) across the required viewports after final CSS, asset, and Blade edits.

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

### Authenticated ERP Workspaces (Isolated `sms_laravel_test` Server)
Verified on **5** representative breakpoints (`1440 x 900`, `1024 x 768`, `390 x 844`, `360 x 800`, `320 x 568`) across `/dashboard`, `/subjects`, `/timetables`, `/timetables/records/manage/{id}`, `/students/create`, `/payments/manage`, and `/campus-events` (**35 checks total**):
- [x] **Zero horizontal overflow (`scrollWidth <= innerWidth + 1`)** across all 35 ERP viewport-page combinations.
- [x] **Zero console errors & zero failed/4xx/5xx asset/SVG/image requests** across all 35 checks.
- [x] **Zero broken `<img>` elements** (`complete && naturalWidth > 0` across all visible images, including public `/campus-events` fallback handling).
- [x] **Zero raw emoji / decorative symbol characters** rendered in public or authenticated DOM (`hasEmoji: false` on all 80 checks).
- [x] **Unified Lucide SVG Iconography** (`unmaskedIconCount: 0` when verifying computed `::before` masks and SVG elements across all 35 ERP checks; dropdown chevrons and sorting arrows cleanly rendered).

## 2. Mobile-Only Liquid Glass & Desktop Flat Discipline

- [x] **Desktop backdrop blur disabled (`desktopBlur: none`)**: Verified `.navbar`, `.sidebar`, `.site-header`, and `.card` have `backdrop-filter: none` at `1024px+`.
- [x] **Mobile dock Liquid Glass present (`<= 768px` public / `< 992px` ERP)**:
  - Public `.mobile-bottom-dock::before`: verified `backdropFilter: saturate(1.65) blur(16px)` with subtle specular highlight, `46px`–`48px` minimum item tap height, and persistent visible text labels (`labelsVisible: true`).
  - ERP `.sms-mobile-dock::before`: verified SVG lens filter `url("#sms-liquid-glass-lens")`, fallback surface rules (`@supports`), `53px` minimum tap height, and persistent visible labels (`labelsVisible: true`).
  - `@media (prefers-reduced-motion: reduce)` rule present to disable lens distortion filter and collapse transitions/animations to `0.01ms`.

## 3. Touch Targets, Typography & Motion Hygiene

- [x] **Interactive target minimum height >= 44px on mobile**: Confirmed on `.mobile-bottom-dock a` (`46px`–`48px`), `.sms-mobile-dock a` (`53px`), and mobile form controls/buttons (`min-height: 44px` inside `< 576px` media rules).
- [x] **Consistent foundation palette (`#0A1931`, `#1A3D63`, `#4A7FA7`, `#B3CFE5`, `#F6FAFD`)**: Legacy `#FF5700`, bright Limitless `.bg-blue` (`#2196f3`), `.nav-tabs-bottom` pink underline, and amber landing counters eliminated.
- [x] **Zero slow stagger/bounce animations**: Removed `smsGlassRise`, `smsRowReveal`, `smsOriginPop`, `smsRubberBand`, `smsBeaconPulse`, `.scroll-anim` scroll delays, and desktop parallax transforms; clamped transitions cleanly (`<= 90ms`).
- [x] **Accessible font stack**: `IBM Plex Sans`, `IBM Plex Mono`, and `Noto Sans Devanagari` loaded in both `inc_top.blade.php` and `login/inc_top.blade.php`.
