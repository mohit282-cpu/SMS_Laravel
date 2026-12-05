# Design & QA Skills Used

This project uses canonical agent skills installed into `.agents/skills/` plus existing Antigravity/user skills as documented in `DESIGN.md`.

## Project-Level Installed Skills (`.agents/skills/`)

| Skill | Source Repository | Commit / Revision | Local Path | License / Scope |
|---|---|---|---|---|
| `frontend-design` | `https://github.com/anthropics/skills/tree/main/skills/frontend-design` | `e4bb5d960d87126ff3b3a8af1a104b7db67560ba` | `.agents/skills/frontend-design/SKILL.md` | See `.agents/skills/frontend-design/LICENSE.txt` |
| `webapp-testing` | `https://github.com/anthropics/skills/tree/main/skills/webapp-testing` | `e4bb5d960d87126ff3b3a8af1a104b7db67560ba` | `.agents/skills/webapp-testing/SKILL.md` | See `.agents/skills/webapp-testing/LICENSE.txt` |
| `web-design-guidelines` | `https://github.com/vercel-labs/agent-skills/tree/main/skills/web-design-guidelines` | `5a37a6329fbad3666c3207392a6a7c0110e92efb` | `.agents/skills/web-design-guidelines/SKILL.md` | Rules pinned in `references/command.md` (`434b7f91364665f2f733b310ec54809bf8f37937`) |

> **Stack note (`react-best-practices` excluded):** Inspection of `package.json` and `resources/views/` confirmed this application uses Laravel 8 Blade templates, Bootstrap 4, jQuery, and plain JavaScript (no React or Next.js). Per `DESIGN.md` Section 2 rule 8, React-only skills were intentionally omitted.

## Global Referenced Skills & Static Assets

- **`gravitas`** (`C:\Users\mohit\.gemini\config\skills\gravitas\SKILL.md`): Scoped reconnaissance, planning, evidence-backed verification, and strict reporting invariants.
- **`ui-ux-designer`** (`C:\Users\mohit\.gemini\config\skills\ui-ux-designer\SKILL.md`): Accessibility-first UI architecture, design tokens, and workflow clarity.
- **`liquid-glass-design-system-ios` & `swiftui-liquid-glass`**: Reference optical material principles (container grouping, specular edge highlights, selective interactive controls only, reduced-motion & fallback discipline) adapted for mobile web CSS/SVG without applying glass to desktop content cards/tables/forms.
- **Bundled Icon Font Package — `lucide-static` v1.84.0**: Official distribution font files (`lucide.woff2`, `lucide.woff`, `lucide.ttf`, `lucide.eot`, `lucide.css`, `codepoints.json`, `LICENSE`, `package.json`) from `https://www.npmjs.com/package/lucide-static` (ISC license), installed locally under `public/assets/vendor/lucide/` to avoid external CDNs and custom hand-authored SVG files.
