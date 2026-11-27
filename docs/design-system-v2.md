# NVHC Website: Design System V2 "High Desert" (superseded by V3 on 27 Nov 2026; kept as history)

> **PROVISIONAL, PENDING NVHC APPROVAL.** These colours, fonts and finishes are Fat Elephant's proposal. They are **not** NVHC's official brand standards (DS-1 to DS-8 remain open). V1 is kept as history in `design-system-v1.md`.

**Status:** approved by the Fat Elephant team for implementation on 25 Nov 2026 (R-16) and **implemented** on `feature/phase3-build`.
**Reference:** Apollo Hospitals was used **only** as a reference for quality and finish (aesthetic, colour relationships, section treatments, type hierarchy, button and shadow finishes). No layouts, branding, logo, content, images, icons or components were copied. The hues are original and come from NVHC's identity (logo gold and green) and the Nevada landscape (pine, desert terracotta). The primary pine (hue 168°) is clearly distinct from Apollo's blue-teal (193°).

## 0. What changed from V1, and what didn't
| Area | V1 | V2 |
|---|---|---|
| Palette | Logo brown and olive green on sand | **Pine greens + ink, Nevada gold, desert terracotta** on white, linen and mist |
| Typography | System font stack | **Plus Jakarta Sans** (headings, UI) + **Public Sans** (body), self-hosted |
| Hero | Light sand | **Welcoming dark-pine gradient**, white type, white task tiles, gold primary tile |
| Finishes | 10 px buttons, 16 px cards | **Pill buttons**, 20 px cards, soft pine-tinted layered shadows, gentle hover lift |
| Behaviour and accessibility | §4–§9 of V1 | **Unchanged.** Same components, keyboard behaviour, focus rules, demo labels and fallbacks |
| Safeguards | S-1, S-2, S-3 | S-1 enforced by automated rendered-state tests; S-2 unchanged (text wordmark); **S-3 completed** for the two fonts |

Implementation touched presentation only: `tokens.css`, `components.css` (V2 layer), `base.css` (token roles), self-hosted fonts and the font preload, the hero section class in `scripts/seed-pages.php`, and the Elementor kit colours. No PHP logic, content model, finder or template behaviour changed.

## 1. Colour palette (all ratios WCAG 2.1, computed)

**Pine: primary and dark surfaces**
| Token | HEX | Use | Verified pairs |
|---|---|---|---|
| `pine-950` | `#081F1B` | Footer, alert bar | on-dark text #D9E7E1 13.47:1 · gold-400 10.30:1 · muted #A9C2B8 9.08:1 |
| `pine-800` | `#08513F` | Primary hover; hero gradient start | white 9.30:1 · mist-100 7.98:1 |
| `pine-700` | `#0B6B57` | **Primary buttons, links**, current-nav underline | white 6.45:1 · as text on white 6.45:1 / linen 5.93:1 / mist 5.94:1 |
| `pine-600` | `#0F735E` | Hero lightest stop and solid fallback | white 5.78:1 · mist-100 4.96:1 · gold-300 (decorative/focus) 4.04:1 |
| `mint` | `#DDEFE6` | Positive badges, avatars | pine-800 text 7.77:1 |
| `mist-100` | `#E3F1EA` | Text on dark green (hero lead and eyebrow) | ≥ 4.96:1 across the hero gradient |

**Ink and neutrals**
| Token | HEX | Use | Verified pairs |
|---|---|---|---|
| `ink` | `#0E2A25` | Headings, focus ring | white 15.26:1 · linen 14.02:1 · mist 14.05:1 |
| `text` | `#22332F` | Body copy | white 13.27:1 · blush 11.69:1 |
| `slate-600` | `#4A5D57` | Secondary text | white 7.01:1 · linen/mist ≥ 6.3:1 · fog 6.17:1 |
| `slate-500` | `#62736D` | Placeholder | white 5.01:1 |
| `slate-400` | `#7E918A` | Input borders (non-text) | white 3.33:1 · linen ≥ 3.0:1 |
| `line` | `#DCE6E1` | Card borders and dividers (decorative) | — |

**Backgrounds**
| Token | HEX | Use |
|---|---|---|
| `white` | `#FFFFFF` | Base sections, cards |
| `linen` | `#F8F5EF` | Warm neutral sections, filter and visit panels, utility row |
| `mist` | `#F1F7F3` | Very light green sections, page headers (mist → white) |
| `fog` | `#EEF1F0` | Neutral badges, disabled |

**Accents**
| Token | HEX | Use | Rule |
|---|---|---|---|
| `gold-500` | `#E7AE3A` | Featured tile fill, decorative rules (eyebrow bar, location-card top, fact cards, wordmark rule) | Ink text on gold 7.64:1. **Never text or meaning on white (2.0:1).** |
| `gold-400` | `#F0C25E` | Accent text and focus ring on dark | on pine-950 10.30:1 |
| `gold-300` | `#F6D488` | Hero decorative glow and rules; hero focus ring | 4.04:1 on lightest hero stop (non-text ≥ 3:1) |
| `gold-800` | `#855A0B` | Eyebrow text on light | white 6.06:1 · linen 5.57:1 · mist 5.6:1 |
| `gold-100` | `#FCEFD2` | Location-type badges, notes | ink 13.38:1 |
| `terra-700` | `#A9472F` | **Donate** (outline and solid) | white 5.79:1 · as text on white 5.79:1 |
| `terra-800` | `#8B3824` | Donate hover; donate-band heading | white 7.81:1 · on blush 6.88:1 |
| `blush` | `#FBEEE8` | Donate band | text 11.69:1 |

**Status and system (unchanged in role):** red-800 `#A61B1B` (critical banner, white 7.52:1) · red-600 `#B42318` (error text, 6.57:1) · red-50 `#FDECEA` (closed badge, red-900 8.76:1) · warning `#A16207` / `#FFF4CC` · demo label `#5B2C83` on `#F3ECFA` (8.53:1, deliberately off-brand).

**Astra palette mapping:** `--ast-global-color-0…8` are mapped to these tokens (primary, hover, heading, text, white background, white, linen, pine-950, slate-600), so no Astra default colour can appear.

## 2. Typography
| Role | Family | Weights | Notes |
|---|---|---|---|
| Headings, buttons, navigation, labels, badges | **Plus Jakarta Sans** | 600–800 (variable) | H1 800, −0.02em; H2 800, −0.012em; H3 700 |
| Body | **Public Sans** | 400, 700 (also serves 600) | 18 px body, line height 1.6; nothing smaller than 16 px except 13 px uppercase eyebrows and badges (bold, ≥ 4.5:1) |

**Sizes:**
- H1: `clamp(36px → 52px)`
- H2: `clamp(28px → 34px)`
- H3: `clamp(20px → 22px)`
- Lead: about 21 px
- Eyebrow: 13 px, weight 700, letter-spacing 0.12em, uppercase, with a 22×3 px gold bar

**Delivery (S-3 completed):**
- Three self-hosted WOFF2 files (95 KB in total) in `themes/nvhc/assets/fonts/`, with their OFL licence texts and a provenance README (source, version, SHA-256).
- `font-display: swap`; the heading font and regular body face are preloaded.
- **No font CDN at runtime.**

## 3. Components (visual layer; behaviour unchanged from V1 §4–§5)
- **Buttons:**
  - Shape and size: pill (999 px), at least 48 px tall, 26 px side padding, Plus Jakarta Sans 700.
  - **Primary:** pine-700, with a soft tinted shadow `0 6px 16px rgba(11,107,87,.24)`. Hover: pine-800, larger shadow, 1 px lift.
  - **Secondary:** 2 px pine outline on white; hover mist background.
  - **Donate:** terracotta outline in the header and mobile menu; solid terracotta in donate bands.
  - **Disabled:** fog.
- **Focus:** 3 px ink outline with 2 px offset, instant (no transition). On dark backgrounds (alert bar, footer) gold-400; in the hero gold-300.
- **Cards:**
  - 20 px radius, 1 px `line` border, layered shadow `0 1px 2px / 0 6px 18px` (pine-tinted). Hover: larger shadow and a 2 px lift (disabled with reduced motion).
  - Location cards have a 5 px gold top edge.
  - Avatars: mint background with a white inner ring.
- **Panels** (filters, visit details, empty states): linen with a 20 px radius.
- **Header:**
  - White, with a hairline border and soft shadow; linen utility row.
  - Wordmark in ink with a pine subline and a short gold rule (still a text wordmark, S-2).
  - Navigation in Plus Jakarta Sans 700, current item pine-underlined.
- **Alert bar (info):** dark pine-950 strip, gold label, pill dismiss button. Warning and critical keep their status colours.
- **Footer:** pine-950, on-dark text, white headings, gold hover links, gold-400 focus.

### 3.1 Final refinements (25 Nov 2026)
- **Hero visual balance:** an original, hand-coded abstract SVG fills the right column at ≥ 1024 px:
  - layered pine ridges, a soft gold sun with faint "care" rings, a small constellation suggesting connected communities, a winding path
  - **no text, logos or NVHC branding; no third-party or stock assets**; decorative (`aria-hidden`)
  - drifts slowly; static under reduced motion
  - hidden below 1024 px, so the headline and actions lead on tablet and phone
  - the four action tiles sit in one row beneath on desktop
  - **interim until approved NVHC photography exists (DS-4)**
- **Service cards:** a 56 px tinted icon tile per service. Icons are original line drawings in palette tints:
  - Family Medicine: mint/pine
  - Dental: mist/pine-800
  - Behavioral Health: gold-100/gold-800
  - Pharmacy: blush/terracotta

  The icons are decorative and the labels are text. The icon set is still provisional (DS-5).
- **Patient Portal:** no placeholder wording. The portal card, tile and utility link appear **only** when an official MyChart URL is configured (D-N8). Until then the appointment section shows a single "Call" card.
- **Footer bottom row:** a grid, with legal links and language switcher on one row and the copyright on its own wrapping row; everything stacks below 768 px. Verified at 1440, 1024, 768, 390 and 320 px with no horizontal scroll or clipping (automated in `tests/a11y.mjs`).

- **Header, 1024–1199 px:** the inline search collapses into the existing Search button, which opens a right-aligned dropdown panel (white, 20 px radius, large shadow), so the logo, language switcher, Donate and Request an Appointment stay on one row. ≥ 1200 px keeps the inline search. Automated in `tests/a11y.mjs`.

## 4. Section treatments
| Section | Background |
|---|---|
| **Home hero** | `pine-600` fallback under `linear-gradient(125deg, pine-800, pine-700, pine-600)` + soft gold radial glow (top right) + faint mint glow (bottom left). White H1 (max 18ch), mist-100 lead and eyebrow, white task tiles with deep shadow, gold primary tile ("Request an Appointment"), white underlined quick links with gold underline. |
| Interior page headers | `mist → white` vertical gradient, hairline bottom border |
| Body sections | Alternating **white → mist → linen → white → mist** |
| Giving | **Blush** band with terracotta heading and solid Donate (suppressed on Home and Donate, as before) |
| Footer | Pine-950 |

The homepage keeps the approved section order. An Elementor section whose only content is an empty shortcode (News with no posts) is hidden, so there's no blank gap.

## 5. Verification (25 Nov 2026)
- `tests/a11y.mjs`: **119/119** (incl. responsive checks at 1440/1024/768/390 and the single-row header from 1024 px), including axe WCAG A/AA on 21 pages × 2 sizes and **78 rendered default/hover/focus states** (S-1).
- `tests/demo-review.mjs`: 36 URLs × 2 sizes, **no problems**.
- `tests/security.sh`: 23/23.
- `tests/relationships.php`: 29/29.
- Performance (local, mobile, indicative):
  - LCP about 0.1–0.35 s; CLS ≤ 0.029
  - Home about 730 KB / 26 requests, finders about 490 KB / 12 requests, including about 95 KB of fonts
  - **0 third-party hosts**
- Not yet: a manual screen-reader pass and Safari/iOS testing.

## 6. Open items
- **DS-1:** official logo files. The V2 palette is designed to sit with NVHC's brown/gold/green logo.
- **DS-3:** NVHC approval of the V2 colours and fonts.
- **DS-4:** photography (the hero is typographic until approved imagery exists).
- **DS-7:** the current site's orange accent. Superseded in practice by terracotta, still to confirm with NVHC.
- **DS-8:** final copy.

DS-2, DS-5 and DS-6 are unchanged.
