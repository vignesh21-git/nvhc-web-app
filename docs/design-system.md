# NVHC Website: Design System V3 "Sierra Editorial"

> **PROVISIONAL, PENDING NVHC APPROVAL.** These colours, fonts and finishes are Fat Elephant's proposal. They are **not** NVHC's official brand standards (DS-1, DS-3). Since 30 Nov 2026 the header and footer use NVHC's logo from its current website (`assets/img/nvhc-logo.webp`, 256×102, unaltered); vector files and usage rules are still to come (S-2, DS-1).

**Status:**
- Implemented on `feature/phase3-build` on 27 Nov 2026 (commits `6835c72`, `509efa3`, `c1617f1`).
- It supersedes V2 "High Desert", now kept as history in `design-system-v2.md`. V1 is in `design-system-v1.md`.

**Originality:**
- The direction is original.
- No layout, component, branding, colour, imagery or typography from Apollo Hospitals or any other site is reproduced.
- The decorative art is hand-coded SVG.

## 0. Direction and what changed from V2

**Direction:** a calm, editorial community-health brand.
- Serif display type with generous whitespace.
- Hairline rules instead of boxes and shadows.
- Numbered, list-based layouts instead of repeated card grids.
- A deep forest / ivory / stone palette; champagne appears only as thin rules, small labels and numerals.

| Area | V2 | V3 |
|---|---|---|
| Palette | Pine greens, Nevada gold, terracotta on white/linen/mist | **Forest 950–700, ivory, stone**, champagne for rules and labels only, clay for Donate |
| Typography | Plus Jakarta Sans + Public Sans | **Newsreader** (display serif, variable weight and optical size) + **Public Sans** (UI and body) |
| Corners and depth | Pill buttons, 20 px cards, layered shadows, hover lift | **2 px corners**, no button shadows, hairline separators, background-tint hover |
| Hero | Dark gradient, white task tiles | **Full-bleed forest split**: headline with italic emphasis left, contour-line art panel right, **numbered concierge bar** beneath |
| Services | Card grid with icons | **Numbered editorial list** (roman numerals, icon, serif title, summary, link) |
| Finders | Card grid | **Result rows** (type label, serif name, address, phone/hours/services, actions) |
| Provider profile | Card header | **Ringed monogram** (champagne ring), large serif name, sticky "At a glance" panel |
| Behaviour and accessibility | V1 §4–§9 | **Unchanged.** Same markup hooks, keyboard behaviour, focus rules, demo labels and fallbacks |

Implementation touched presentation only:
- `assets/css/tokens.css` (values remapped, role names kept)
- the new `assets/css/v3.css` layer, loaded after `components.css`
- fonts and preload in `inc/enqueue.php`
- wordmark copy in `inc/header.php`
- hero art in `inc/visuals.php`
- Elementor kit colours and the hero `<em>` in `scripts/seed-pages.php`

No plugin, template logic, data or URL changed.

## 1. Colour palette

All ratios are WCAG 2.1 contrast ratios, computed with the relative-luminance formula. AA requires 4.5:1 for body text and 3:1 for large text and UI boundaries.

**Forest: primary and dark surfaces**
| Token (CSS var) | HEX | Use | Verified pairs |
|---|---|---|---|
| `pine-950` | `#0E1F1A` | Footer, alert bar, hero ground; also `ink` | ivory text #F7F3EA 15.42:1 · on-dark 11.06:1 · champagne-400 11.14:1 · muted 8.07:1 |
| `pine-600` | `#14302A` | Dark appointment band | #F7F3EA 12.76:1 · on-dark 9.15:1 · champagne-400 9.22:1 |
| `pine-800` | `#173E33` | Primary hover | #F7F3EA 10.69:1 |
| `pine-700` | `#1F4F40` | **Primary buttons, links**, primary concierge item | #F7F3EA 8.43:1 · as text on ivory 8.72:1 / white 9.33:1 / stone 7.92:1 · champagne-400 6.09:1 |
| `mint` | `#E5ECE6` | Positive badges, avatar and icon grounds | pine-800 text 9.85:1 |
| `on-dark` | `#C7D3CA` | Body text on dark grounds | see above |
| `muted-on-dark` | `#A7B6AB` | Footer notes | 8.07:1 on forest 950 |

**Ink and neutrals**
| Token | HEX | Use | Verified pairs |
|---|---|---|---|
| `ink` | `#0E1F1A` | Headings, focus ring, secondary-button border | ivory 15.96:1 · white 17.08:1 · stone 14.51:1 · blush 14.62:1 |
| `text` | `#22282A` | Body copy | ivory 13.97:1 · white 14.95:1 · stone 12.70:1 |
| `text-secondary` | `#5F584D` | Secondary text, meta, hints | ivory 6.57:1 · white 7.02:1 · stone 5.97:1 · fog 5.70:1 |
| `text-placeholder` | `#7A7265` | Placeholder text | white 4.75:1 |
| `border-strong` | `#958B7B` | Input borders (non-text, SC 1.4.11) | white 3.36:1 · ivory 3.14:1 |
| `border-subtle` | `#DED6C7` | Hairline separators (decorative) | — |

**Grounds**
| Token | HEX | Use |
|---|---|---|
| `mist` (ivory) | `#FAF7F0` | Site background, header, concierge bar |
| `white` | `#FFFFFF` | Inputs, sticky detail panel, dropdowns |
| `linen` (stone) | `#F1ECE2` | Alternate sections, row hover tint |
| `fog` | `#ECE7DD` | Neutral badges |
| `blush` | `#F4ECE5` | Donate band |

**Accents (used sparingly)**
| Token | HEX | Use | Verified pairs |
|---|---|---|---|
| `gold-800` (champagne 800) | `#6E5A2C` | Eyebrow labels and numerals on light grounds | ivory 6.21:1 · stone 5.64:1 · white 6.64:1 · blush 5.69:1 |
| `gold-500` (champagne 500) | `#B89B5E` | **Decorative only**: eyebrow rule, link hover underline, avatar ring | 2.49:1 on ivory; never text and never the only indicator of state |
| `gold-400` (champagne 400) | `#E3CFA0` | Eyebrows, italic emphasis, footer headings and focus ring on dark grounds | 11.14:1 / 9.22:1 / 6.09:1 on forest 950 / 600 / 700 |
| `terra-700` (clay 700) | `#8E3B2A` | Donate link and button | as text on ivory 6.99:1 · blush 6.40:1 · #F7F3EA on clay 6.75:1 |
| `terra-800` (clay 800) | `#722E20` | Donate hover, donate-band heading | #F7F3EA 8.91:1 · on blush 8.45:1 |

Status colours (critical/warning) and the off-brand purple demo-data label are unchanged from V2.

**Focus:**
- Light grounds: a 2 px `ink` outline, offset 3 px (≥ 14.5:1 against the surrounding ground).
- Dark grounds: champagne 400.
- Concierge items and the primary tile draw their outline outside the item on ivory, so they use `ink`.
- Verified by the rendered-state tests (S-1).

## 2. Typography

| Role | Family | Settings |
|---|---|---|
| Display (h1–h3, lead, numerals, wordmark, phone) | **Newsreader**, Georgia fallback | weight 300–500, optical size 24–72, tracking −0.012 to −0.024 em; italic for emphasis (hero `<em>`) and numbering |
| UI and body (nav, buttons, labels, badges, forms, body copy) | **Public Sans**, system fallback | 400 / 600 / 700; body 17 px / 1.7 |
| Eyebrow labels | Public Sans 700 | 12 px uppercase, 0.2 em tracking, with a 28 px champagne rule |

**Scale (fluid):**
- h1 40 → 68 px
- h2 32 → 46 px
- h3 22 → 26 px
- lead 20 → 24 px (serif)
- fact numerals and the big phone number up to 72 / 64 px at weight 300

**Licensing (S-3):**
- Both families are SIL OFL 1.1, self-hosted, with no CDN.
- Provenance, hashes and loading strategy are in `wordpress/wp-content/themes/nvhc/assets/fonts/README.md`.
- Elementor kit typography is deliberately left unset so that Elementor never requests Google Fonts.

## 3. Shape, space and motion

- **Corners:** 2 px (buttons, inputs, panels); 4 px maximum; pills only for badges and chips.
- **Depth:** none on buttons and rows. A single soft shadow is used only on floating layers (dropdowns, compact search).
- **Separation:** 1 px `border-subtle` hairlines. Filters and detail panels get a 2 px `ink` top rule.
- **One layout boundary (alignment pass, 27 Nov):**
  - header, navigation, page headers, content, Elementor sections, finders, donate band and footer all share one container: 1280 px plus a 16–32 px gutter (`--nvhc-container`; `--nvhc-container-wide` is an alias)
  - at 1440 px every band starts at x = 80 and ends at x = 1360
- **Sections:** the vertical rhythm is `--nvhc-section-y` = 56–96 px. Split sections use a 5 : 7 heading/content grid at ≥ 1024 px.
- **Motion** (all disabled under `prefers-reduced-motion`):
  - the arrow nudges 4 px on button and row hover
  - row background tints over 160 ms
  - the hero headline and lead rise in once (14 px, 0.9 s)

## 4. Components (V3 treatment)

- **Form controls (alignment pass):**
  - every text input and select is 48 px tall (`--nvhc-field-h`), with 16 px side padding, Public Sans 16 px, a 1 px `border-strong` border and 2 px corners
  - placeholder text is vertically centred
  - hover: ink border; focus: one solid ink ring (1 px border plus a 2 px outline at offset 0), not a double outline
  - labels sit 8 px above fields and helper text 7 px below; fields are 20 px apart
  - checkboxes are 20 px, centred on their label, in 40 px rows
  - the large serif search field on the search and 404 pages is a deliberate 56 px variant
- **Select:**
  - the native `<select>` with `appearance: none`, so keyboard use, typeahead, the native option list and screen-reader behaviour stay exactly as the browser provides
  - a 12 × 8 px ink chevron sits 18 px from the right edge, with 48 px of right padding
  - in Windows high-contrast mode the native arrow comes back (`forced-colors`)
  - no custom listbox was built
- **Finder layout:** filters (288 px) and results share one 2 px ink top rule, so "FILTERS" and the results count start on the same line. Below 1024 px the filters become a full-width disclosure with a chevron.

- **Header:** an ivory masthead and one navigation bar.
  - From 1280 px the utility links (Pharmacy, appointment phone) sit at the right end of the navigation bar, so there is no separate band. At 1024–1279 px a slim utility row remains, because the links don't fit beside the menu.
  - Nav text starts on the wordmark's left edge.
  - The header search is one underline shared by the field and the Search button, at the same 44 px height.
  - The serif text wordmark reads "Nevada Health Centers", with the descriptor "Community health · since 1977" (a fact from the RFP).
  - Language switcher; search.
  - Donate is a clay underlined text link; Request an Appointment is the primary button.
  - Nav underlines in champagne on hover and in ink for the current page.
  - The single-row 1024–1199 px compact search is retained.
  - **Below 1024 px:** Search and Menu are borderless text controls with drawn icons. They keep their visible labels, 48 px targets and `aria-expanded`; the open state is an ink underline, and the search panel opens full width below the controls.
- **Interior masthead** (round 3, every page except home):
  - forest 950 ground, with an original contour-line motif as a decorative CSS background that fades in from the left
  - breadcrumbs in ivory with champagne separators, a champagne eyebrow (e.g. location type), an ivory serif H1 and an on-dark lead
  - Elementor pages join their breadcrumbs bar and first section into the same masthead
  - the provider monogram gets a champagne ring offset from the forest ground
  - focus: champagne 400
- **Indexed sections** (round 3, location, provider and service pages):
  - each section opens with a hairline, a small champagne-800 index ("01", "02"…, hidden from assistive technology) and a serif H2; the first hairline is in ink
  - on service pages, "Who it is for" and "What to expect" use the 5/7 heading rail
- **Ruled link lists:** services at a location or for a provider appear as serif rows with an arrow, a hairline between each, and a tint plus nudge on hover. They replace bullet lists.
- **Hero (home):**
  - forest 950 ground; eyebrow, headline with an italic champagne `<em>`, and lead on the left
  - on the right, a contour-line art panel: an art-directed slot for licensed photography (DS-4)
  - beneath, an ivory **concierge bar** of four numbered patient tasks, with the appointment task filled in forest
- **Find care:** the location and provider quick searches sit in two panels split by a hairline.
- **Services:** a numbered list (i.–iv.) on the home page and the hub, with a fixed-width link column so the rows align, with the icon in a mint circle and a "Find locations offering …" link.
- **Editorial split sections** (`nvhc-split` container class, ≥ 1024 px):
  - the heading sits in a 5-column left rail under a 28 px champagne rule
  - every other widget sits in the 7-column content column
  - used for the home appointment band, insurance, facts and donate sections, the About sections, Insurance & Payment and Ways to give
  - below 1024 px it stacks in source order, so reading order and keyboard order are unchanged
- **Facts:** large light serif numerals between hairlines, as a 2 × 2 ledger inside split sections. Only RFP-sourced figures are used (20 / 5 / 7 / 1977).
- **Appointment band:** forest 600, with a large serif phone number underlined by a hairline and the no-PHI reminder.
- **Finder results:** list-first rows (round 3 layout):
  - from 1280 px: three columns — name with address, ruled details column, then stacked actions
  - from 1024 to 1279 px: content stacked on the left, actions on the right
  - the finder container uses the wide measure
  - each row has:
    - type label, serif name and address
    - phone, today's hours and services
    - Get directions / Details actions
  - filters in a ruled sidebar; serif results count; chips; pagination
- **Location and provider detail:**
  - large serif page header; providers get a champagne-ringed monogram and the demo label above
  - a sticky white "At a glance" panel with an ink top rule
- **Footer:** forest 950, serif wordmark, champagne column labels. The wordmark never wraps: between 1024 and 1279 px the brand takes its own row above the four link columns.
- **404 and search:** the numbered hairline task list, the no-results guidance (unchanged copy) and the search form.

## 5. Accessibility and quality gates (unchanged from V1/V2, re-verified 27 Nov 2026)

`npm run test:a11y` reported 119/119 checks passing:
- axe WCAG 2.2 AA on all key pages at both viewports
- rendered-state contrast for hover and focus (S-1)
- reflow at 320 px and at 1440 / 1024 / 768 / 390 px with nothing clipped
- keyboard and menu behaviour
- CLS, LCP and weight budgets

The other suites also passed:

| Suite | Result |
|---|---|
| `finder-workflows` | 26/26 |
| `demo-review` | 36 URLs × 2, no problems |
| `security.sh` | all checks passed |
| `relationships.php` | all tests passed |

**Layout-stability fixes made during V3:**
- The alert dismiss button's space is reserved before JS runs.
- Newsreader uses `font-display: optional` with a preload; the italic is preloaded on the front page only.

## 6. Open items

- **DS-4 photography:** no licensed photography yet. A properly licensed source is needed: NVHC's own photos, a purchased licence, or an approved stock API key. Until then the hero uses original non-photographic art.
- **DS-1 / DS-3:** NVHC must approve the palette and typefaces.
- **S-2:** since 30 Nov 2026 the logo from nevadahealthcenters.org (256×102 WebP) replaces the text wordmark, at the team's request. It is never recoloured; on dark backgrounds it sits on a light panel. Vector artwork and usage rules (clear space, minimum size, dark-background version) are still to be supplied.
- **D-T5:** misspelling tolerance in site search is production scope. The demo handles health-term synonyms only.
