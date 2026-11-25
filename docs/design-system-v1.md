> **SUPERSEDED (25 Nov 2026) by Design System V2 "High Desert"** (`design-system.md`, decision R-16). Kept as documentation history. Component *behaviour* and accessibility specs (§4–§9 here) still apply unless V2 says otherwise; V1 **colours, fonts and visual finishes no longer apply**.

# NVHC Website: Provisional Design System (V1, superseded)

> **PROVISIONAL, PENDING NVHC APPROVAL.**
> NVHC's official brand guidelines and logo files were **not available** when this was written (25 Nov 2026). **None of the colours, fonts or styles here are official NVHC brand standards.** They are Fat Elephant's proposal, based on the NVHC visual references listed in §1. Everything in this document will be replaced or adjusted once NVHC supplies brand standards (D-N9).

**Status:** **Approved for development** by the Fat Elephant team as the provisional design baseline (25 Nov 2026, R-10 in `open-decisions.md`). **All brand choices (colours, fonts, logo treatment, copy) remain provisional, pending NVHC approval.** Open design questions DS-1 to DS-8 are tracked in `open-decisions.md` §3. Nothing has been built yet. This document implements `information-architecture.md` (sitemap v2) and `technical-architecture.md`.

## 0. Implementation safeguards (mandatory) [AP]

| ID | Safeguard | How to apply |
|---|---|---|
| **S-1** | **Verify contrast in actual rendered component states.** The ratios in §3.2 are calculated from token pairs. They don't replace checks on the real output. | During build and QA, measure each component in the browser in every state: default, hover, focus, active, visited, disabled, error, selected/current. Check it on every background it can appear on (white, sand, stone, green-50, brown-50, brown-900, alert colours), including Elementor-rendered sections and translated (Spanish) text. Use automated checks (axe or Lighthouse) plus manual spot-checks with a contrast tool. Record any failure and fix it in the tokens or the component, not with one-off overrides. |
| **S-2** | **Use a temporary text-based wordmark until official logo assets are supplied** (DS-1). | The header and footer show a plain-text wordmark, "Nevada Health Centers", set in the heading font, `brown-700` (or cream on `brown-900`), linking home with the accessible name "Nevada Health Centers — home". **Don't copy, trace or recreate the logo artwork, and don't reuse the website PNG.** Replace the wordmark with the official file when NVHC supplies it. |
| **S-3** | **Verify Mulish licensing and source before downloading or self-hosting it.** | Before any font file is downloaded: confirm the licence (expected to be the SIL Open Font License, **to be verified**), get the files from the official upstream source, record the licence, source URL, version and checksum in the docs, and include the licence file with the font. Until then, use the system font fallback stack (§3.3). Font choice stays provisional (DS-3). |

Labels: **[R x]** confirmed RFP/Q&A requirement · **[AP]** approved proposal · **[P]** proposed here, awaiting approval · **[A]** unresolved assumption (see `open-decisions.md`).

---

## 1. Visual references (observed, not official standards)

| Reference | What we observed | How we use it |
|---|---|---|
| NVHC logo (from nevadahealthcenters.org, `logo.png`, 256×102 px) | Brown ring and wordmark **#6B462E**; figure in a gold gradient **#B78D25–#BE912A**; yellow head **#D6C429**; sage-green leaf **#AAB66B** | Brown becomes the brand and heading colour; gold, yellow and green become accents |
| nevadahealthcenters.org stylesheets | Main green **#98BA57**; darker olives **#899F39, #677748, #597528**; pale green tint **#F2F5EA**; orange accent **#CF5F2B**; font **Muli** (400) | Continuity in the green family and the typeface |
| Pixel values | Taken from the logo file and the site's CSS on 25 Nov 2026. Approximate; logo colours were sampled from a PNG with gradients | — |

The requirements brief doesn't include the RFP's logo artwork, so the website logo was the reference. Its match with the RFP logo still needs checking (§10, item DS-2).

**Accessibility finding on the current colours:**
- The current site green **#98BA57 has only 2.21:1 contrast with white**, so it fails as text and as a background for white text.
- Logo gold **#B78D25** reaches 3.07:1: acceptable for large shapes, not for body text.
- Logo yellow **#D6C429** reaches 1.78:1, which fails even for meaningful graphics.

**This system keeps these exact hues for decoration** and adds **darker shades of the same families** for text, links and buttons [R 17].

## 2. Design direction [P]

**"Warm, grounded, close to home."** Modern and welcoming, rooted in NVHC's existing brown, gold, green and yellow identity:

- **Light and warm:** white and warm sand backgrounds, not clinical blue or grey. No dark-mode-style hero sections.
- **Deep, readable text:** near-black warm brown for body text, logo brown for headings.
- **Restrained accents:** green for patient actions and links; gold and yellow only as small highlights (underlines, icons, dividers). Never large fields of saturated colour.
- **Patient tasks first:** large, plain-language action tiles; no carousels, autoplaying media or decorative sections without a purpose [R 7.2]. The current site's homepage carousel would be replaced.
- **Human, not generic:** real NVHC photography of communities and centers (pending D-N9). No stock "doctor with stethoscope" imagery. **Never photos of fictional providers.**
- **Clarity over decoration:** generous spacing, an 18 px body size, short line lengths, icons always paired with text.

---

## 3. Design tokens [P]

Token names use the `--nvhc-` prefix. They're specified here only; they'll be implemented later as CSS custom properties in the child theme and mirrored in Astra's global palette and Elementor's Global Colors and Fonts. **Nothing is implemented yet.**

### 3.1 Colour palette

**Brand: Brown** (from the logo wordmark)
| Token | HEX | Use |
|---|---|---|
| `brown-900` | `#3A2718` | Footer background |
| `brown-800` | `#4A3020` | Focus ring on light backgrounds; hover for the solid brown button |
| `brown-700` | `#6B462E` | **Logo brown:** headings, Donate button, brand elements |
| `brown-50` | `#F7F0E8` | Donate band and Donate hover background |

**Brand: Green** (from the website and logo leaf; darkened for accessibility)
| Token | HEX | Use |
|---|---|---|
| `green-800` | `#33571A` | Primary button hover, link hover |
| `green-700` | `#3F6B21` | **Primary actions:** Request an Appointment, links, success text |
| `green-500` | `#98BA57` | *Decorative only* (current site green): illustrations, large shapes, dividers. **Never text, never behind text** |
| `green-300` | `#AAB66B` | *Decorative only* (logo leaf) |
| `green-200` | `#C9D99A` | Text and links on the brown-900 footer |
| `green-50` | `#F3F6EA` | Info alert and section tint background |

**Accents: Gold and Yellow** (from the logo figure)
| Token | HEX | Use |
|---|---|---|
| `gold-700` | `#7A5A12` | Gold text (eyebrows, small labels) |
| `gold-500` | `#B78D25` | *Non-text accents only* (3.07:1): nav hover underline, card accent bar, icons next to text |
| `gold-100` | `#F6E7B5` | Badge background (with `text-primary`) |
| `gold-50` | `#FBF4DF` | Subtle highlight background |
| `yellow-300` | `#E8D96A` | Footer links and the focus ring **on dark backgrounds only** |
| `yellow-200` | `#F2E58A` | Rare highlight background (with `text-primary`) |
| `yellow-500` | `#D6C429` | *Decorative only* (logo yellow, 1.78:1): never conveys meaning |

**Neutrals: Warm**
| Token | HEX | Use |
|---|---|---|
| `text-primary` | `#2B2118` | Body text |
| `text-secondary` | `#5C4D40` | Help text, metadata, breadcrumbs |
| `text-placeholder` | `#6E6052` | Placeholder text (never a replacement for a label) |
| `border-strong` | `#8C7B6B` | Form control borders, checkbox and radio outlines |
| `border-subtle` | `#E6DDD0` | Card and divider borders (decorative) |
| `surface-stone` | `#F2ECE3` | Alternating sections, disabled backgrounds |
| `surface-sand` | `#FAF7F2` | Page-section background |
| `surface-white` | `#FFFFFF` | Default page and card background |

**Status colours**
| Token | HEX | Use |
|---|---|---|
| `critical-900` | `#7F1D1D` | Critical alert text on a light background |
| `critical-800` | `#9B1C1C` | Critical banner background (white text) |
| `critical-600` | `#B42318` | Error text, error borders and icons |
| `critical-50` | `#FDECEA` | Light critical background |
| `warning-700` | `#A16207` | Warning border and icon |
| `warning-50` | `#FFF4CC` | Warning background |
| `success` | = `green-700` | Success text |

**Demo-data label**
| Token | HEX | Use |
|---|---|---|
| `demo-800` | `#5B2C83` | Text of the "Demonstration data" label |
| `demo-600` | `#7C4DAA` | Label border |
| `demo-50` | `#F3ECFA` | Label background |

The demo label is **deliberately outside the brand palette**, so it can't be mistaken for an NVHC design element [AP: fictional providers clearly labelled].

### 3.2 Contrast verification (WCAG 2.1 AA)

Thresholds:
- **4.5:1** for normal text (SC 1.4.3)
- **3:1** for large text (≥ 24 px, or ≥ 18.66 px bold) and for meaningful non-text graphics such as form borders, focus indicators and icons (SC 1.4.11)

All ratios were calculated with the WCAG relative-luminance formula.

**Text pairs**
| Foreground | Background | Ratio | AA |
|---|---|---|---|
| `text-primary` #2B2118 | white / sand / stone | 15.75 / 14.74 / 13.41 | ✅ |
| `text-secondary` #5C4D40 | white / sand / stone | 8.11 / 7.59 / 6.90 | ✅ |
| `brown-700` #6B462E (headings) | white / sand / green-50 | 8.27 / 7.73 / 7.55 | ✅ |
| white | `green-700` #3F6B21 (primary button) | 6.29 | ✅ |
| white | `green-800` #33571A (primary hover) | 8.34 | ✅ |
| `green-700` (links) | white / sand / green-50 | 6.29 / 5.89 / 5.75 | ✅ |
| `brown-700` (Donate outline) | white / brown-50 (hover) | 8.27 / 7.31 | ✅ |
| white | `brown-700` (solid Donate) | 8.27 | ✅ |
| `gold-700` #7A5A12 | white / gold-50 | 6.37 / 5.79 | ✅ |
| `text-primary` | gold-100 / yellow-200 | 12.76 / 12.26 | ✅ |
| Footer cream #F7F0E8 / muted #D9CBB8 | `brown-900` #3A2718 | 12.53 / 8.89 | ✅ |
| Footer `yellow-300` / `green-200` | `brown-900` | 9.82 / 9.35 | ✅ |
| `critical-900` text | `critical-50` | 8.76 | ✅ |
| white | `critical-800` (critical banner) | 8.15 | ✅ |
| `critical-600` (error text) | white / sand | 6.57 / 6.15 | ✅ |
| `text-primary` | `warning-50` / `green-50` | 14.30 / 14.38 | ✅ |
| `demo-800` | `demo-50` | 8.53 | ✅ |
| `text-placeholder` #6E6052 | white | 6.07 | ✅ |

**Non-text pairs (≥ 3:1)**
| Element | Against | Ratio | AA |
|---|---|---|---|
| `border-strong` (inputs, checkboxes) | white / sand | 4.07 / 3.81 | ✅ |
| Focus ring `brown-800` | white / sand | 12.11 / 11.33 | ✅ |
| Focus ring `yellow-300` | `brown-900` | 9.82 | ✅ |
| `gold-500` accent bar or underline | white | 3.07 | ✅ (non-text only) |
| `critical-600` icon or border | white | 6.57 | ✅ |
| `warning-700` border | `warning-50` | 4.47 | ✅ |
| `demo-600` border | white | 6.00 | ✅ |

**Fails, so these colours are decorative only**
| Colour | Against | Ratio |
|---|---|---|
| `green-500` #98BA57 (current site green) | white | 2.21 ❌ |
| `gold-500` #B78D25 as text | white | 3.07 ❌ (text) |
| `yellow-500` #D6C429 | white | 1.78 ❌ |

**Further rules:**
- Links in body text are **always underlined**. Link colour alone (2.50:1 against body text) isn't enough to tell them apart (SC 1.4.1).
- Status is never shown by colour alone; there's always an icon and a text label.
- Text over photos is only allowed on a solid surface, never directly on the image.
- Disabled controls are exempt from contrast rules but are still labelled "unavailable" in text where it matters.

### 3.3 Typography [P]

| Token | Value |
|---|---|
| `font-family` | **"Mulish"**, then the system fallback: `system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif` |
| Rationale | Mulish is the current name of **Muli**, the face already on NVHC's site: visual continuity, open letterforms, full Latin-Extended coverage for Spanish (á é í ó ú ñ ü ¿ ¡). **Not confirmed as an NVHC brand font.** |
| Delivery (later) | Self-hosted variable WOFF2 (400–800), `font-display: swap`. **No Google Fonts CDN** (privacy, performance [R 20, 21]). At most 2 files (roman, plus italic if needed). Not installed yet. **Only after safeguard S-3** (licence and source verified); until then, use the fallback stack. |
| Weights | 400 regular (body) · 600 semibold (labels, UI) · 700 bold (h3–h6, buttons) · 800 extrabold (h1–h2) |
| Root size | 16 px; **body text 18 px** (1.125rem), chosen for a broad patient audience including older adults |
| Line length | Body max ~70 characters (`max-width: 70ch`) |

**Heading hierarchy** (fluid sizes use `clamp()`, from 320 px to 1280 px viewports):

| Level | Size (mobile → desktop) | Weight | Line height | Colour | Notes |
|---|---|---|---|---|---|
| H1 | 36 → 48 px `clamp(2.25rem, 1.8rem + 1.9vw, 3rem)` | 800 | 1.15 | `brown-700` | One per page |
| H2 | 28 → 36 px `clamp(1.75rem, 1.5rem + 1vw, 2.25rem)` | 800 | 1.2 | `brown-700` | Section titles |
| H3 | 22 → 26 px `clamp(1.375rem, 1.3rem + .4vw, 1.625rem)` | 700 | 1.25 | `text-primary` | Card titles |
| H4 | 20 px (1.25rem) | 700 | 1.3 | `text-primary` | |
| H5 | 18 px (1.125rem) | 700 | 1.4 | `text-primary` | |
| H6 | 16 px (1rem) | 700 | 1.4 | `text-secondary` | |
| Eyebrow | 15 px (0.9375rem), letter-spacing 0.04em | 700 | 1.4 | `gold-700` | Sentence case, not all caps |
| Body | 18 px | 400 | 1.6 | `text-primary` | Paragraph spacing 1em |
| Lead | 20–22 px | 400 | 1.5 | `text-primary` | Hero and intro paragraphs |
| Small / meta | 16 px (1rem) | 400/600 | 1.5 | `text-secondary` | **Minimum text size is 16 px**; no 12–14 px body text |

Headings follow document order and levels are never skipped for styling. Visual size comes from the class, not from the heading level [R 17].

### 3.4 Spacing scale (4 px base)
| Token | `space-1` | `space-2` | `space-3` | `space-4` | `space-5` | `space-6` | `space-7` | `space-8` | `space-9` | `space-10` |
|---|---|---|---|---|---|---|---|---|---|---|
| px | 4 | 8 | 12 | 16 | 24 | 32 | 48 | 64 | 96 | 128 |

- Section vertical padding: `space-7` (48 px) on mobile, `space-9` (96 px) on desktop.
- Gap between cards: `space-5` (24 px), or `space-4` (16 px) on mobile.
- Body-text and component spacing: `space-3` to `space-5`.

### 3.5 Layout: containers and breakpoints
| Token | Value |
|---|---|
| `container-max` | 1200 px (main content) |
| `container-wide` | 1360 px (header, footer, hero) |
| `container-narrow` | 760 px (articles, policy pages, forms) |
| Gutters | 16 px (< 480), 24 px (≥ 480), 32 px (≥ 1024) |
| Grid | 4 columns on mobile, 8 on tablet, 12 on desktop |

| Breakpoint | Min width | Main changes |
|---|---|---|
| `xs` (base) | 0 | Single column; compact header |
| `sm` | 480 px | Two-column cards where space allows |
| `md` | 768 px | Finder filters still collapsible; 2–3 column grids |
| `lg` | **1024 px** | **Desktop header and primary nav**; finder filter sidebar; 3–4 column grids |
| `xl` | 1280 px | Wider gutters; full hero layout |

- The layout must **reflow at 320 px wide** (SC 1.4.10) and stay usable at **200% text zoom** (SC 1.4.4).
- Breakpoints are written in `em` in CSS, so they respond to the user's font-size settings.

### 3.6 Shape, elevation and motion
| Token | Value | Use |
|---|---|---|
| `radius-sm` | 6 px | Inputs, chips |
| `radius-md` | 10 px | Buttons, alerts |
| `radius-lg` | 16 px | Cards, panels, hero image |
| `radius-pill` | 999 px | Badges, language toggle |
| `shadow-sm` | `0 1px 2px rgba(43,33,24,.06), 0 1px 3px rgba(43,33,24,.08)` | Resting cards |
| `shadow-md` | `0 4px 12px rgba(43,33,24,.10)` | Hovered cards, sticky header |
| `shadow-lg` | `0 12px 32px rgba(43,33,24,.14)` | Dropdowns, mobile menu |
| `focus-ring` | `outline: 3px solid var(--nvhc-brown-800); outline-offset: 2px;` (on dark: `yellow-300`) | All interactive elements; **never removed** |
| `motion` | 150–200 ms `ease-out` | Hovers and disclosures; **disabled under `prefers-reduced-motion`**; no autoplay, carousels or parallax |

Shadows are tinted with the warm brown (`rgba(43,33,24,…)`), not neutral black, so they feel softer and match the palette.

### 3.7 Iconography [P]
- Simple outline icons, 24 px with a 2 px stroke, in `green-700` or `brown-700`. They're **always paired with visible text** and marked `aria-hidden="true"`.
- Proposed source: an open-source SVG set (for example Lucide, ISC licence) as inline SVG. No icon font. The licence must be disclosed [R 8] (DS-5).
- External links show an "opens in a new window/site" icon **and** visually hidden text.

---

## 4. Core controls

### 4.1 Buttons

| Variant | Default | Hover | Active | Focus | Disabled | Use |
|---|---|---|---|---|---|---|
| **Primary** | `green-700` bg, white text | `green-800` bg | `green-800`, 1 px press | focus ring | `surface-stone` bg, `border-strong` text, `aria-disabled` | **Request an Appointment**, main task actions |
| **Donate (outline)** | white bg, 2 px `brown-700` border, `brown-700` text, heart icon | `brown-50` bg | `brown-50` | focus ring | — | **Header Donate** [AP] |
| **Donate (solid)** | `brown-700` bg, white text | `brown-800` bg | — | focus ring | — | Donate band and Donate page |
| **Secondary** | white bg, 2 px `green-700` border, `green-700` text | `green-50` bg | — | focus ring | as above | "Directions", "View profile" |
| **Text / link** | `green-700` underlined text | `green-800`, thicker underline | — | focus ring | — | Low-emphasis actions |
| **On dark** | `brown-50` bg, `brown-900` text | white bg | — | `yellow-300` ring | — | Footer |

- **Size:** minimum height 48 px, minimum width 44 px, padding 12/24 px, `radius-md`, 17 px (1.0625rem) weight 700, icon gap 8 px.
- **Rules:**
  - The labels are verbs ("Find a location", "Call Las Vegas center", "Get directions").
  - Only one primary button per group.
  - **The appointment button always outranks Donate visually** [AP].
  - Links are `<a>` (they navigate); actions are `<button>`.
- **Phone buttons** use `tel:` links with the full number in the visible text.

### 4.2 Form controls (finders, search; future forms)

The demo has **no patient data-entry forms** [AP]. These specs cover the finder filters and search, and any production form after NVHC's privacy review (D-N2).

| Element | Spec |
|---|---|
| Label | Always visible above the field; 16 px, weight 700, `text-primary`. **Never placeholder-only**. |
| Required or optional | Shown in text, "(required)" or "(optional)", not with an asterisk alone |
| Text input or select | Height 48 px; 1 px `border-strong` border (4.07:1); `radius-sm`; 18 px text; padding 12 px. Focus: 2 px `brown-800` border plus the focus ring |
| Help text | 16 px `text-secondary`, linked with `aria-describedby` |
| Checkbox or radio | 24 px box, 2 px `border-strong`; checked state `green-700` fill with a white mark; the whole label row is clickable (≥ 44 px tall) |
| Error | 2 px `critical-600` border, plus an **icon and the text "Error: …"** in `critical-600` below the field (`aria-describedby`, `aria-invalid="true"`). On submit, an error summary box at the top lists the errors as links and receives focus. |
| Success or confirmation | Panel in `green-50` with an icon and a heading; focus moves to its heading |
| Privacy notice (future forms) | Panel in `gold-50`: "Please do not include medical information." [R 15] |
| Disabled | `surface-stone` background and `text-secondary` text, with the reason given in text |

Validation messages are written in plain language, and every message has a Spanish version [R 16].

### 4.3 Badges and chips
- **Badge** (status, read-only): pill shape, 14–16 px weight 600, always with text. Examples:
  - "Accepting new patients" (`green-50` + `green-700` text + icon)
  - "Not accepting new patients" (`surface-stone` + `text-secondary`)
  - "Temporarily closed" (`critical-50` + `critical-900` + icon)
- **Location-type badge:** Health Center / Mobile Program / WIC Office. Each has its own icon plus text; colour is supporting only.
- **Filter chip** (removable): `surface-white` with a `border-strong` border, then the label and a "×" button with accessible name "Remove filter: Spanish".
- **Demo-data label** [AP]: `demo-50` background, `demo-600` border, `demo-800` text, info icon, text **"Demonstration data — fictional provider"**. It appears on every provider card, at the top of every provider profile, and as a notice above provider finder results. It's never hidden behind a tooltip. Spanish: "Datos de demostración — proveedor ficticio".

---

## 5. Component specifications

### 5.1 Alert banner [AP; closure notices are R 12]
- **Position:** the very top of the page, above the header, at full width. Content stays inside `container-wide`.
- **Severities:**
  - **Info:** `green-50` background, 4 px left border in `green-700`, info icon.
  - **Warning:** `warning-50` background, 4 px border in `warning-700`, warning icon.
  - **Critical:** `critical-800` background, white text, alert icon. Used for emergencies and system-wide closures.
- **Content:** a severity word ("Notice:", "Closure:"), a one-line message, and an optional "Details" link. Text is at least 16 px.
- **Semantics:** `role="region"` with `aria-label="Site alert"`. **Not `role="alert"`**, so it doesn't interrupt on every page load.
- **Dismissal:** Info and Warning can be dismissed (remembered for the session; the close button is labelled "Dismiss alert"). **Critical can't be dismissed.**
- **Location-specific** closures also appear as a badge on the matching location cards and pages [R 12].

### 5.2 Header: desktop (≥ 1024 px) [AP]

```
┌─────────────────────────────────────────────────────────────────────────────────────┐
│ Utility row (surface-sand, 40px): Patient Portal ↗ · Pharmacy · Careers ↗ · ☎ Main │
├─────────────────────────────────────────────────────────────────────────────────────┤
│ [LOGO]        English | Español     [🔍 Search]   [♡ Donate]   [Request an Appointment] │
│ Find a Location   Find a Provider   Services ▾   Patients & Visitors ▾   About NVHC ▾   │
└─────────────────────────────────────────────────────────────────────────────────────┘
```

- White background with a 1 px `border-subtle` bottom border. Total height about 136 px, including the utility row.
- **Logo:** at least 48 px tall and links home. Accessible name "Nevada Health Centers — home". **Until official assets arrive (DS-1), this is a temporary text wordmark (safeguard S-2).** The logo artwork is never recreated and the website PNG is never reused.
- **Sticky behaviour:** the main bar becomes sticky (72 px, `shadow-md`) after scrolling past the utility row. The utility row scrolls away. Sticky header height ≤ 20% of the viewport so it doesn't hide content at zoom.
- **Order of controls (and keyboard order):** skip link → logo → language → search → Donate → Request an Appointment → primary nav.
- The skip link "Skip to main content" is visually hidden until it receives focus.

### 5.3 Header: mobile (< 1024 px) [AP]

```
┌───────────────────────────────────────────┐
│ [LOGO]        Español   [🔍]   [☰ Menu]    │  64px, sticky
├───────────────────────────────────────────┤
│ [      Request an Appointment      ]       │  full-width primary button (not sticky)
└───────────────────────────────────────────┘
```

- **Español stays visible** without opening the menu [R 16; AP]. It shows the *other* language's name in that language.
- The **Menu button** has a visible text label, not an icon alone, and uses `aria-expanded` and `aria-controls`.
- **Search** opens a full-width search field under the header and moves focus into it.

### 5.4 Primary navigation and mobile menu [R 7.2]
**Desktop:**
- Five items, 17 px, weight 700, `text-primary`.
- **Hover:** a 3 px `gold-500` underline.
- **Current section:** a 4 px `green-700` underline plus `aria-current="page"` (or `"true"` for the section).
- **Dropdowns** (Services, Patients & Visitors, About NVHC) use the **disclosure button pattern**:
  - They open on click or Enter/Space, **not on hover alone**.
  - Esc closes them and returns focus to the button.
  - The panel is white, `radius-lg`, `shadow-lg`, laid out in 1–2 columns of links with optional one-line descriptions.
- Find a Location and Find a Provider are **direct links** with no dropdown, so the most important tasks take one click.

**Mobile menu:**
- A full-height panel slides from the top (instantly when reduced motion is on). The page behind it doesn't scroll.
- **Order:**
  1. **Donate** (outline button, first item) [AP]
  2. Find a Location
  3. Find a Provider
  4. Services ▸
  5. Patients & Visitors ▸
  6. About NVHC ▸
  7. Utility links (Patient Portal ↗, Pharmacy, Careers ↗)
  8. ☎ Main phone
  9. Language toggle
- Submenus are accordion disclosures. Each row is at least 48 px tall.
- A **Close** button with a text label sits at the top. Focus moves into the menu when it opens and back to the Menu button when it closes; Esc also closes it.

### 5.5 Breadcrumbs [R 7.2]
- `<nav aria-label="Breadcrumb">` containing an ordered list. Separators are a "›" chevron hidden from screen readers. The current page is plain text with `aria-current="page"`.
- 16 px `text-secondary`, with underlined `green-700` links. Placed below the header, above the H1.
- **Mobile:** collapses to a single "‹ Back to {parent}" link if the full trail would wrap to more than two lines.

### 5.6 Provider card [R 11; AP demo labelling]

```
┌──────────────────────────────────────────────┐
│ ⓘ Demonstration data — fictional provider    │ ← demo label (always, in the demo)
│ ( AB )  Dr. Alex Bennett, MD                  │ ← initials avatar 64px, H3 name + credentials
│         Family Medicine                       │ ← specialty (text-secondary)
│ Languages: English, Spanish                   │
│ Locations: Example Health Center              │
│ [✓ Accepting new patients] [◉ Telehealth]     │ ← status badges
│ [View profile]   ☎ Call location              │ ← secondary button + tel link
└──────────────────────────────────────────────┘
```

- White surface, 1 px `border-subtle`, `radius-lg`, `shadow-sm` (`shadow-md` on hover). 24 px padding.
- **Avatar:** an initials circle (`green-50` background, `brown-700` text) or an illustration. **No photographs in the demo** [AP].
- The name is the H3 and links to the profile. Other actions are separate, so there are no nested links or hidden click areas that confuse screen readers.
- "Accepting new patients" is shown as a badge with an icon and text. If the value is unknown, the card says "Call to confirm availability".
- The sample name above is a layout placeholder only.

### 5.7 Location card [R 12; AP list-first]

```
┌──────────────────────────────────────────────┐
│ ▎ [🏥 Health Center]   [⚠ Temporarily closed] │ ← gold-500 4px left accent bar; type + status badges
│ Example Health Center                         │ ← H3 link to the location page
│ 123 Street, City, NV 89xxx                    │ ← verified public address only (AP)
│ ☎ (xxx) xxx-xxxx   ·   Today: 8:00–5:00       │ ← tel link · hours from data
│ Services: Family Medicine · Dental · Pharmacy │
│ [Get directions ↗]  [Details]                 │ ← external maps link + secondary button
└──────────────────────────────────────────────┘
```

- Same card shell as the provider card, plus a 4 px `gold-500` accent bar on the left (decorative).
- **No map or geolocation** [AP]. "Get directions ↗" opens the visitor's own maps app or site in a new tab and says so: "(opens in a new window)".
- **Hours:** shown only from verified data. If they're unknown, the card says "Call for hours". Never guessed [AP].
- **Mobile programs:** the address line is replaced by "Mobile program — see schedule" (format pending D-N4).
- The address and phone shown above are layout placeholders. Real values come only from verified public sources [AP].

### 5.8 Service card [R 7.2]
- 24 px padding, a 40 px line icon in `green-700`, an H3 title (Family Medicine, Dental, Behavioral Health, Pharmacy [AP]), a one-sentence plain-language summary, and a "Find locations offering {service} ›" link.
- **Homepage:** 4 cards in a row (2×2 on tablet, stacked on mobile).
- **Services hub:** the same cards with longer summaries.

### 5.9 Finder filters and search results [R 11, 12, 13; AP]

**Layout:**
- **Desktop (≥ 1024 px):** a 300 px filter panel on the left and results on the right.
- **Mobile:** a "Filters (2 applied)" disclosure button opens the panel inline. Results come first so the page stays short.

**Filters:**
- A real `<form method="get">` with visible labels. A **"Show results"** submit button works without JavaScript, and a "Clear all filters" link resets everything.
- Location finder: "City or ZIP code" text field, location type (checkboxes), service (select), "Open on" day (select).
- Provider finder: name (text), specialty, location, language (checkboxes), age group, "Accepting new patients" and "Telehealth" (checkboxes).
- With JavaScript enabled, filters may apply automatically. The same URLs are used and focus is never moved unexpectedly.

**Results header:**
- An H2 like "12 locations", announced through an `aria-live="polite"` region.
- Removable chips for the active filters.
- A **"Demonstration data"** notice above the provider results [AP].

**Results:**
- A list of cards with numbered pagination of 12 per page. Links have accessible names such as "Page 2". **No infinite scroll.**

**Empty state:**
- An illustration-free panel: "No locations match all your filters."
- Suggestions: remove a filter (links that each remove one filter), "Call our main line ☎", "See all locations".

**Site search results:**
- A query field at the top and a result count.
- A **promoted "Top tasks" box** when the query matches a synonym ("dentist" → Dental service and Find a Location filtered to Dental).
- Each result is labelled by type (Page, Provider, Location, Service, News).
- No-results guidance as above [R 13].

### 5.10 Footer and donate band [AP]

**Donate band** (on all pages except Home, which has its own Donate section):
- `brown-50` background.
- An H2 like "Support care for every Nevadan" (provisional copy), one supporting sentence, and the **Donate (solid)** button.

**Footer:**
- `brown-900` background, cream text (#F7F0E8).
- Four link columns (Find Care, Patients, About, Get Involved), each with an H2 styled at 18 px weight 700 in cream.
- Links in cream, turning `yellow-300` with an underline on hover and focus. The focus ring on this dark background is `yellow-300`.
- The contact block shows the main phone number (tel link) and social links. Icons have accessible names ("NVHC on Facebook").
- **Bottom row** (16 px, muted #D9CBB8): legal links (Accessibility Statement, Privacy Policy, notices [A: D-N12], Site Map), the language toggle again, and ©.
- Ordinary headings and lists; no carousels or embedded social feeds.

### 5.11 Language switcher [R 16]
- **Desktop:** a segmented text control, "English | Español".
- **Mobile header:** only the other language is shown ("Español" / "English").
- Each option is a link with `lang` and `hreflang` set to its language. The active option is bold, has a `green-700` underline and carries `aria-current="true"`.
- **No flags:** a flag stands for a country, not a language.
- The choice persists across pages. It's keyboard and screen-reader accessible and at least 44 px tall.
- The control looks the same whichever translation tool is chosen (D-T2). Its behaviour still needs verifying with that tool.

---

## 6. Responsive behaviour summary

| Area | < 768 px | 768–1023 px | ≥ 1024 px |
|---|---|---|---|
| Header | Compact sticky bar; full-width appointment button below it | Same as mobile | Utility row, main bar and nav; sticky main bar |
| Primary nav | Menu panel (Donate first) | Menu panel | Inline with disclosure dropdowns |
| Hero | Stacked: text → task tiles → image (image optional on small screens) | Stacked, 2×2 task tiles | Split: text and tiles left, image right |
| Card grids | 1 column | 2 columns | 3–4 columns |
| Finder | Filters collapsed above results | Filters collapsed | Sidebar filters |
| Footer | Columns stacked as headed sections | 2 columns | 4 columns |
| Tap targets | ≥ 44×44 px everywhere | | |

---

## 7. Homepage design direction [P]

Section order follows the approved sitemap and the ten most important tasks [R 7.2]. **Patient tasks fill the first screen; secondary audiences come further down.** No carousel, no autoplay, no decorative-only sections. All copy shown is provisional placeholder text.

| # | Section | Content and behaviour | Background | Requirement |
|---|---|---|---|---|
| 0 | **Alert banner** (only when active) | Closure or emergency notice | per severity | [AP], [R 12] |
| 1 | **Header** | As in §5.2 and §5.3 | white | [AP] |
| 2 | **Hero with primary patient actions** | H1 (e.g., "Health care for you and your family, close to home"), one lead sentence, then **4 large task tiles**: **Find a Location · Find a Provider · Request an Appointment · Patient Portal ↗**. Below them a text row: Insurance & Payment · Sliding-Fee Discount · Pharmacy. A real NVHC community photo on the right on desktop (D-N9). No text on the photo. | sand | [R 1, 7.2] |
| 3 | **Find a Location / Find a Provider (quick search)** | Two side-by-side cards with compact versions of the finder forms: "City or ZIP" plus type → results on `/locations/`; "Specialty" plus "Language" → results on `/providers/`. Each also has a "See all" link. | white | [R 11, 12] |
| 4 | **Services** | H2 "Our services", then 4 service cards (Family Medicine, Dental, Behavioral Health, Pharmacy) and "All services ›" | stone | [R 2, 7.2], [AP] |
| 5 | **Appointment call to action** | H2 "Ready to make an appointment?" with two clear paths: **☎ Call your health center** (links to location phone numbers) · **Existing patients: MyChart ↗**. **No form.** | green-50 | [R 1, 14.1], [AP] |
| 6 | **Insurance and sliding-fee information** | Two columns: (a) "We accept": Medicaid, Medicare, Nevada Check Up and most private insurance [R 2] → Insurance & Payment; (b) "Uninsured or underinsured?" Sliding-fee discount explained in one sentence → "See if you qualify ›" | white | [R 2, 7.2] |
| 7 | **Community and trust** | H2 "Caring for Nevada since 1977". A row of confirmed facts: **20 health centers · 5 mobile programs · 7 WIC offices · nonprofit Federally Qualified Health Center** [R 2]. A short mobile-programs highlight linking to Mobile Programs. **No testimonials or statistics unless NVHC supplies and approves them.** | sand | [R 2], [P] |
| 8 | **Donate** | Warm band: H2 "Support care for every Nevadan" (provisional), one sentence, **Donate (solid)** button → `/donate/`. The footer donate band is hidden on Home to avoid repeating it. | brown-50 | [R 14.2], [AP] |
| 9 | **News** | 3 most recent posts (date, title, excerpt) and "All news ›". **Hidden if there are no posts** (the demo's news is optional). | white | [R 8], [AP] |
| 10 | **Footer** | As in §5.10 | brown-900 | [AP] |

**Hero task-tile spec:**
- Each tile is a large link (minimum 120 px tall on desktop, 88 px on mobile), white on sand, with a `radius-lg` border.
- Contents: a 32 px icon in `green-700`, the label at 20 px weight 700, and a one-line hint ("Search by city or ZIP").
- Patient Portal shows the external-link icon and hidden text.
- **Request an Appointment** has a `green-700` fill to mark it as the main action. It's the only filled tile.

**Expected above-the-fold content at 1280×800:** header, H1 and all 4 task tiles. At 390×844 (mobile): header, appointment button, H1 and at least 2 task tiles.

---

## 8. Implementation mapping (for later phases, not done now)

| Token or component | Will map to |
|---|---|
| Colour tokens | `--nvhc-*` CSS custom properties in the child theme; **Astra Global Color Palette** (9 slots: brown-700, green-700, text-primary, text-secondary, white, sand, stone, brown-900, gold-500); **Elementor Default Kit Global Colors** (same names) |
| Typography | Child-theme CSS, Astra typography settings and Elementor Global Fonts (Mulish), once the font is approved |
| Header, footer, alert, breadcrumbs, cards, finders | Child-theme PHP templates and partials (`technical-architecture.md` §3–4) |
| Homepage sections 2–9 | Elementor layout on the Home page using the global tokens; the finder quick-search and news sections are shortcodes from `nvhc-core` |

## 9. Accessibility checklist for this system [R 17]
- [ ] All text pairs ≥ 4.5:1 and all meaningful non-text ≥ 3:1 (§3.2; recheck if the brand changes), **verified on rendered components in every state (safeguard S-1)**
- [ ] Focus indicator visible on every interactive element and never removed (SC 2.4.7; 2.4.11 practice from WCAG 2.2)
- [ ] Targets ≥ 44×44 px (more than WCAG 2.2's 24 px minimum, SC 2.5.8)
- [ ] Reflow at 320 px; 200% text zoom; text-spacing overrides don't break layouts (SC 1.4.10, 1.4.4, 1.4.12)
- [ ] No information shown by colour alone; links underlined in body text (SC 1.4.1)
- [ ] Menus, dropdowns and filters fully usable by keyboard; Esc closes; focus managed (SC 2.1.1, 2.4.3)
- [ ] Reduced-motion respected; no autoplay or carousels (SC 2.2.2, 2.3.3 practice)
- [ ] `lang` attributes correct for English and Spanish content (SC 3.1.1, 3.1.2)
- [ ] Error identification and suggestions in text (SC 3.3.1, 3.3.3)
- [ ] No reliance on an accessibility overlay [R 17]

## 10. Open design questions

These are also tracked, with their status, in `open-decisions.md` §3. That file is the authoritative log.

| ID | Question | Owner |
|---|---|---|
| DS-1 | **Official logo files** (vector SVG or EPS, plus usage rules: clear space, minimum size, versions for dark backgrounds). The website PNG is 256×102 and too small for retina screens. Link: D-N9. | NVHC |
| DS-2 | Does the **RFP's logo artwork** match the website logo? It isn't included in our brief. | Team, then NVHC |
| DS-3 | **Brand colours and fonts:** confirm, replace or adjust this provisional palette and Mulish. Link: D-N9. | NVHC |
| DS-4 | **Photography:** existing NVHC photo library and its licensing, or approval of a stock or illustration approach [R 10] | NVHC |
| DS-5 | **Icon set:** approve an open-source SVG set (licence to be disclosed [R 8]) | Team |
| DS-6 | **Demo-label colour** (purple, deliberately off-brand): confirm | Team |
| DS-7 | The current site's **orange accent #CF5F2B** isn't used here. Is it part of NVHC's identity? | NVHC |
| DS-8 | **Homepage copy:** H1, section headings and donate message are provisional. They need NVHC's tone and Spanish review [R 16] | NVHC |
