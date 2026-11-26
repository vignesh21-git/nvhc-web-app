# NVHC Website: Implementation Plan (Phase 3)

**Status:** Planning document, **awaiting approval**. Nothing described here has been built.
**Design-system section references ("DS §n") in this plan point to V1 (`design-system-v1.md`)**, which still defines component behaviour; V2 (`design-system.md`) replaces colours, fonts and finishes. DS §n references in this plan are kept as written.
**Sources of truth:** `CLAUDE.md`, `information-architecture.md` (IA), `technical-architecture.md` (TA), `development-roadmap.md` (RM), `open-decisions.md` (OD), `design-system.md` (DS). If this plan conflicts with one of them, that document wins, and this plan gets corrected.

Labels: **[R x]** confirmed RFP/Q&A requirement · **[AP]** approved proposal · **[P]** proposed in this plan, awaiting approval · **[A]** unresolved (ID in OD) · **[ENV]** verified fact about the dev environment.

---

## 0. Open decisions that affect implementation

These stay open. The plan **doesn't answer them**; it shows where each one plugs in and what's safe to build in the meantime.

| ID | Open question | Where it lands | Safe default until decided |
|---|---|---|---|
| D-T1 | Demo date and how evaluators view it | Milestone M8 | Build in priority order; each milestone leaves the site demonstrable |
| D-T2 | Translation tool | §5.10 language switcher, M7 | Build the switcher UI and `lang`/i18n plumbing; **don't install any tool** |
| D-T4 | Native fields vs ACF | §3 | Plan is written for **native fields (TA recommendation)**. Needs confirming before M2 |
| D-T6 | Contact Us form | Contact page | No form (TA recommendation); contact details only |
| D-T7 | Which real locations; who verifies sources | §6, M3 | Importer and template can be built; **no location data entered until decided** |
| D-N3 | Full service list | Services | Only the 4 approved services [AP] |
| D-N4 | Mobile program schedule format | Location model | Mobile programs show "see schedule / call"; no schedule fields yet |
| D-N2 | Any web form and its privacy review | Appointment page | **No forms** [AP] |
| D-N12 | Required legal notices | Footer bottom row | Footer slot left empty, with a visible placeholder only in dev |
| D-N14 | Raiser's Edge URL, link or embed | Donate button target | Internal `/donate/` page; external link left as a configurable setting with no value |
| D-N8 / D-N16 | MyChart and Careers URLs | Utility links | Configurable settings, **left empty**; links hidden until a URL is set (no invented URLs) |
| DS-1 / S-2 | Logo | Header and footer | **Text wordmark** only |
| DS-3 / S-3 | Font (Mulish) licence and source | Tokens | **System font stack** until licence and source are verified |
| DS-5 | Icon set | Components | Text labels and minimal inline-SVG shapes drawn by us; no third-party icon set until approved |
| **IP-1** (new) | **Automated browser testing tools**: a Chromium build is cached at `~/.cache/ms-playwright`, but using it needs npm packages (for example `playwright`, `@axe-core/playwright`), installed project-locally | §8 testing, M6–M9 | Manual testing from the Windows browser (DevTools Lighthouse and axe extension) plus curl and WP-CLI checks. **Install only with approval.** |
| **IP-2** (new) | **Site-settings storage** for staff-configurable URLs and phone numbers (MyChart, Careers, Donate, main phone) | §2 settings | A small `nvhc-core` settings screen (Options API) [P] |

IP-1 and IP-2 are new in this plan. They'd be added to `open-decisions.md` only on approval, since existing planning documents aren't being changed in this task.

---

## 1. Child theme: `nvhc` [P]

**Responsibility:** presentation only, meaning layout, styles, templates and global site elements. **No content model or business logic** lives here, so switching themes later never loses data [R 23].

```
wordpress/wp-content/themes/nvhc/
├── style.css                     Theme header: Template: astra; Text Domain: nvhc
├── functions.php                 Bootstrap only: require inc/*.php
├── theme.json                    Optional, minimal: palette and font tokens for the block editor
├── inc/
│   ├── setup.php                 theme supports, nav menu locations, image sizes (no-GD note)
│   ├── enqueue.php               tokens.css → base.css → components/*.css; conditional finder.js
│   ├── astra-integration.php     disable Astra header/footer/mobile popup; Astra palette mapping
│   ├── header.php                nvhc_render_header(): skip link stays Astra's; utility row, main bar
│   ├── navigation.php            menu walker for disclosure-button dropdowns (keyboard/ARIA)
│   ├── footer.php                donate band (suppressed on Home) + 4-column footer + legal row
│   ├── breadcrumbs.php           nvhc_breadcrumbs(): nav > ol, aria-current
│   ├── alert-banner.php          renders active nvhc_alert (data from nvhc-core)
│   ├── language-switcher.php     UI shell; backend depends on D-T2
│   └── template-tags.php         small render helpers: buttons, badges, demo label, phone link
├── template-parts/
│   ├── cards/card-provider.php
│   ├── cards/card-location.php
│   ├── cards/card-service.php
│   ├── finder/filters-provider.php
│   ├── finder/filters-location.php
│   ├── finder/results-header.php    count (aria-live), active filter chips, demo notice
│   ├── finder/empty-state.php
│   └── finder/pagination.php
├── archive-nvhc_provider.php     Provider finder (/providers/)
├── archive-nvhc_location.php     Location finder (/locations/)
├── archive-nvhc_service.php      Services hub (/services/)
├── single-nvhc_provider.php      Provider profile
├── single-nvhc_location.php      Location page
├── single-nvhc_service.php       Service page
├── search.php                    Combined search results + promoted "top tasks"
├── 404.php                       Top tasks + search
├── assets/css/tokens.css         --nvhc-* custom properties (DS §3), the single source
├── assets/css/base.css           Typography, links, focus ring, layout containers
├── assets/css/components/*.css   One file per component (header, nav, buttons, cards, finder, alert, footer…)
├── assets/js/navigation.js       Disclosure dropdowns + mobile menu (progressive enhancement)
├── assets/js/finder.js           Optional auto-apply enhancement (§4.6)
├── languages/nvhc.pot            All strings translatable (__(), esc_html__())
└── README.md                     How to build and maintain the theme
```

### 1.1 Astra integration (verified against Astra 4.14.3 source) [ENV]

| Need | Mechanism | Verified in |
|---|---|---|
| Remove Astra's header | `add_filter( 'astra_header_display', fn() => 'disabled' )`. Astra's own `global_astra_header()` then removes its header markup | `inc/builder/markup/class-astra-builder-header.php:141–150` |
| Remove Astra's footer | `add_filter( 'astra_footer_bar_display', fn() => 'disabled' )` | `inc/builder/markup/class-astra-builder-footer.php:132–143` |
| Remove the mobile popup | `add_filter( 'astra_disable_mobile_popup_markup', '__return_true' )` | `class-astra-builder-header.php:408–412` |
| Insert our header and footer | `add_action( 'astra_header', 'nvhc_render_header' )`, `add_action( 'astra_footer', 'nvhc_render_footer' )`; alert banner on `astra_body_top` | `header.php:36, 61`; `inc/core/theme-hooks.php` |
| Skip link | Keep Astra's existing link (`header.php:40`, "Skip to content"); make sure its target is `main` content | `header.php:40` |
| Breadcrumbs | Astra's are off by default; render ours in templates | `inc/addons/breadcrumbs/` |
| Colours | Map tokens to Astra's `global-color-palette` (9 slots, DS §8) so Astra-rendered elements and Elementor match | `inc/class-astra-global-palette.php` |

**Verify in M1** that each filter actually takes effect at runtime (the header and footer markup are gone, no duplicate mobile menu). If any doesn't, stop and report rather than patching Astra. **The `astra/` folder is never edited.**

### 1.2 Menus [P]
- Registered locations: `nvhc-primary`, `nvhc-utility`, `nvhc-footer-1` to `-4`, `nvhc-legal`. Staff manage them in Appearance → Menus [R 8].
- Header buttons (Request an Appointment, Donate) are template-rendered, **not menu items**, so they can't be accidentally removed or reordered.

---

## 2. Plugin: `nvhc-core` [P]

**Responsibility:** content model, data, queries and tools. Content survives a theme change. The plugin outputs **data and minimal markup hooks**; presentation lives in the theme.

```
wordpress/wp-content/plugins/nvhc-core/
├── nvhc-core.php                 Plugin header, constants, autoload, activation/deactivation hooks
├── includes/
│   ├── class-plugin.php          Wiring (singleton-free: plain functions/classes, prefixed)
│   ├── post-types.php            nvhc_provider, nvhc_location, nvhc_service, nvhc_alert
│   ├── taxonomies.php            nvhc_location_type, nvhc_language, nvhc_population, nvhc_specialty
│   ├── meta.php                  register_post_meta() with schemas + sanitize callbacks (show_in_rest)
│   ├── relationships.php         get/set helpers; reverse lookups; integrity on delete
│   ├── admin/meta-boxes.php      Field UIs (nonce + capability checks), relationship pickers
│   ├── admin/columns.php         Admin list columns + filters (type, demo flag, verified date)
│   ├── admin/settings.php        Site settings: main phone, MyChart URL, Careers URL, Donate URL (IP-2)
│   ├── finder/query-provider.php URL params → validated args → WP_Query (pre_get_posts)
│   ├── finder/query-location.php
│   ├── finder/params.php         Whitelists, sanitising, canonical URL builder, chip removal URLs
│   ├── search.php                Include CPTs in search; synonym map; promoted results
│   ├── alerts.php                Active-alert query (start/end window, severity)
│   ├── hours.php                 Structured hours parse/format; "today" (site timezone)
│   ├── demo-data.php             _nvhc_demo_data flag helpers; admin notice listing demo counts
│   └── cli/
│       ├── class-cli-import.php  wp nvhc import <type> <file.csv> [--dry-run] [--demo]
│       ├── class-cli-export.php  wp nvhc export <type> [--file=]
│       └── class-cli-demo.php    wp nvhc demo status | wp nvhc demo remove [--yes]
├── data/schema/*.csv             Header-only CSV templates (no data) for providers/locations/services
├── languages/nvhc-core.pot
├── uninstall.php                 Removes options only; never deletes content without explicit command
└── README.md                     Content model, CSV formats, CLI usage, cleanup procedure
```

**Capabilities [P]:** the post types use their own capability types (`nvhc_provider`, `nvhc_location`, …) mapped to Editor and Administrator by default. That allows a "Marketing editor" role later [R 8 role-based permissions], without requiring a role plugin now.

---

## 3. Content models [R 11, 12; AP]

Built with native `register_post_meta()` (pending **D-T4**). Every field has a type, a sanitise callback and `show_in_rest: true`. Meta keys use the `_nvhc_` prefix (protected from the default Custom Fields box).

### 3.1 Provider: `nvhc_provider` (URL `/providers/{slug}/`)

| Field | Storage | Type | Notes |
|---|---|---|---|
| Name | `post_title` | text | Display name, e.g., "Alex Bennett" (fictional in the demo) |
| Credentials | `_nvhc_credentials` | text | "MD", "DDS", "LCSW" |
| Biography | `post_content` | rich text | |
| Photo | featured image | attachment | **Not used in the demo**; initials avatar instead [AP] |
| Accepting new patients | `_nvhc_accepting_new` | enum `yes`/`no`/`unknown` | `unknown` → "Call to confirm availability" |
| Telehealth | `_nvhc_telehealth` | enum `yes`/`no`/`unknown` | |
| Locations | `_nvhc_location_id` | int, **one row per ID** | Relationship (§3.4) |
| Services | `_nvhc_service_id` | int, one row per ID | Relationship |
| Specialties | taxonomy `nvhc_specialty` | terms | Display labels (e.g., "Pediatric Dentistry"); values [A] |
| Languages | taxonomy `nvhc_language` | terms | Filterable [R 11] |
| Patient populations | taxonomy `nvhc_population` | terms | Values [A] (e.g., Children, Adults) |
| Scheduling link (future) | `_nvhc_scheduling_url` | URL, empty | Reserved for later [R 14.1 Q&A]; hidden when empty |
| External ID | `_nvhc_external_id` | text, unique | CSV key; stable across environments |
| Demo flag | `_nvhc_demo_data` | bool | **Required `1` for every demo provider** |

### 3.2 Location: `nvhc_location` (URL `/locations/{slug}/`)

| Field | Storage | Type | Notes |
|---|---|---|---|
| Name | `post_title` | text | Real NVHC location name (verified) |
| Type | taxonomy `nvhc_location_type` | single term | Health Center / Mobile Program / WIC Office [R 2] |
| Overview | `post_content` | rich text | Optional |
| Street, City, State, ZIP | `_nvhc_street`, `_nvhc_city`, `_nvhc_state`, `_nvhc_zip` | text | **Only verified public values; blank if unverified** [AP] |
| Phone | `_nvhc_phone` | text (E.164 stored, formatted for display) | Verified only |
| Hours | `_nvhc_hours` | JSON object `{mon:[["08:00","17:00"]], … sun:[]}` | Blank means "Call for hours"; never guessed |
| Hours note | `_nvhc_hours_note` | text | e.g., "Closed for lunch 12–1" |
| Services | `_nvhc_service_id` | int, one row per ID | Relationship |
| Appointment info | `_nvhc_appointment_info` | text | |
| Pharmacy info | `_nvhc_pharmacy_info` | text | Relevant to D-N6 |
| Accessibility & transport | `_nvhc_access_info` | text | [R 12] |
| Closure notice | `_nvhc_closure_text`, `_nvhc_closure_start`, `_nvhc_closure_end` | text, date, date | Active when today is in the window; shows a badge and banner on the page [R 12] |
| Directions URL | derived | — | Built from the verified address as a maps search link (no API) [AP]; not shown if the address is blank |
| Source URL | `_nvhc_source_url` | URL | **Required for every demo location** [AP] |
| Verified date | `_nvhc_verified_on` | date | Required with the source URL |
| External ID, Demo flag | `_nvhc_external_id`, `_nvhc_demo_data` | | Demo locations are flagged too, so cleanup is complete |
| Mobile schedule | — | — | **Deferred: D-N4** |

No coordinates are stored in the demo. A `_nvhc_lat`/`_nvhc_lng` pair can be added later if a geocoding service is approved (D-T3).

### 3.3 Service: `nvhc_service` (URL `/services/{slug}/`)

| Field | Storage | Notes |
|---|---|---|
| Title, body | `post_title`, `post_content` | Family Medicine, Dental, Behavioral Health, Pharmacy only [AP] |
| Summary | `post_excerpt` | One plain-language sentence for cards |
| Who it's for / What to expect | `_nvhc_audience`, `_nvhc_expect` | Optional text |
| Search synonyms | `_nvhc_synonyms` | Comma list, e.g., "dentist, teeth, dental care" (§4.7) |
| Icon key | `_nvhc_icon` | Pending DS-5 |
| External ID, Demo flag | as above | Service pages are demo content, flagged |

### 3.4 Relationships: enter once [R 11]

```
 Provider ──(_nvhc_location_id, n rows)──► Location
    │                                         │
    └──(_nvhc_service_id, n rows)──► Service ◄┘ (_nvhc_service_id, n rows on Location)
```

- **Stored once:** on the provider (locations and services) and on the location (services). **Never duplicated** on the other side [R 11].
- **Reverse lookups** (`relationships.php`):
  - Providers at a location: `meta_query _nvhc_location_id = {id}`.
  - Locations offering a service: `meta_query _nvhc_service_id = {id}` on locations.
  - Providers offering a service: the same query on providers.
  - Comparisons use `'type' => 'NUMERIC'` so SQLite and MySQL behave the same.
- **Why one row per ID:** equality queries work identically on SQLite (dev) and MySQL (production), with no LIKE-matching on serialized arrays (TA §4.3).
- **Integrity:** when a location or service is deleted or trashed, its ID is removed from related records (`before_delete_post`, `wp_trash_post`). An admin notice reports affected records.
- **Admin UI:** a searchable checkbox list of locations and services on the provider edit screen. The location screen shows a **read-only** "Providers at this location" list (with links), so it's clear where to edit.

### 3.5 Taxonomies

| Taxonomy | Object | Hierarchical | Public archive | Seed values |
|---|---|---|---|---|
| `nvhc_location_type` | location | no | no (finder filter only) | Health Center, Mobile Program, WIC Office [R 2] |
| `nvhc_language` | provider | no | no | English, Spanish [R 16]; others only from data |
| `nvhc_population` | provider | no | no | [A]: from data; no invented values |
| `nvhc_specialty` | provider | no | no | [A]: from data |

Services are a **post type**, not a taxonomy, because they need their own pages [R 7.2].

### 3.6 Site alert: `nvhc_alert` (no public URL) [AP]
Fields: message (title), severity (`info`/`warning`/`critical`), optional link, start and end dates, optional location. If several alerts are active, the **highest severity shows first**, and at most one shows site-wide (the rest are listed on `/alerts/`, if needed later [P]).

---

## 4. Finders [R 11, 12, 13; AP]

### 4.1 Approach
- Server-rendered archives: `/providers/` and `/locations/` render the finder.
- `pre_get_posts` (main query, archive only) turns **validated** URL parameters into `tax_query` and `meta_query`.
- A plain `<form method="get" action="/providers/">` works with **no JavaScript**.

### 4.2 URL parameters (allow-listed) [P]

| Finder | Param | Values | Maps to |
|---|---|---|---|
| Provider | `q` | text ≤ 80 chars | title search (`s` scoped to providers) |
| | `specialty` | term slug(s) | `tax_query nvhc_specialty IN` |
| | `service` | service slug | `meta _nvhc_service_id = ID` |
| | `location` | location slug | `meta _nvhc_location_id = ID` |
| | `language[]` | term slugs | `tax_query nvhc_language IN` (any of) |
| | `population` | term slug | `tax_query nvhc_population` |
| | `accepting` | `1` | `meta _nvhc_accepting_new = yes` |
| | `telehealth` | `1` | `meta _nvhc_telehealth = yes` |
| | `pg` | int ≥ 1 | pagination |
| Location | `where` | city or ZIP text ≤ 60 chars | 5 digits → `_nvhc_zip = where`; otherwise case-insensitive match on `_nvhc_city` |
| | `type[]` | term slugs | `tax_query nvhc_location_type IN` |
| | `service` | service slug | `meta _nvhc_service_id = ID` |
| | `open` | `mon`…`sun` | Filtered in PHP after the query (hours JSON); the full result set is small (≤ 32) [R 9] |
| | `pg` | int ≥ 1 | pagination |

**Rules:**
- Unknown params are ignored. Invalid values are dropped and a gentle notice is shown ("We couldn't use one of your filters").
- Slugs resolve to IDs server-side.
- All values are escaped when echoed back into inputs, chips and canonical links.
- `pg` is used rather than WordPress `paged`, so pagination doesn't depend on rewrite rules. **The final choice gets verified in M5** (WordPress-native `/page/2/` is the alternative).
- Filtered result pages get `noindex, follow`; the unfiltered archive stays indexable [R 18].

### 4.3 Results and ordering
- **Providers:** sorted by name (A–Z). **Locations:** by type (Health Center → Mobile → WIC), then name. There's no "nearest" sort (no geolocation [AP]).
- 12 per page, with numbered pagination and accessible names ("Page 2", `aria-current="page"`).

### 4.4 Accessibility
- Every control has a visible `<label>`. Checkbox groups use `<fieldset><legend>`.
- **Submit button**: "Show results". **"Clear all filters"** is a link to the bare archive URL.
- A results heading such as "12 providers" sits inside an `aria-live="polite"` region (it matters for the JS enhancement; without JS the page reload announces naturally).
- After a filtered page loads, focus stays at the top of the page, but a "Skip to results" link is offered.
- Active filters appear as chips. Each chip's remove link is labelled "Remove filter: Spanish", and its URL is the current URL without that value.
- Empty state (DS §5.9): links that remove individual filters, a link to call the main line, and "See all".
- Provider results show the **demo-data notice** above the list, plus the label on every card [AP].
- **Mobile:** the filter panel is a `<details>`/`<summary>` disclosure ("Filters (2 applied)"), so no JavaScript is needed.

### 4.5 No-JavaScript behaviour
- Everything works with JavaScript disabled: filtering, pagination, chips, empty states, the mobile filter disclosure.
- The **header navigation** falls back too. Dropdowns render as plain nested lists that are always reachable: on desktop, parent items link to their section landing pages. The mobile menu without JS is the footer-style link list, reached through an anchor (`#site-menu`).

### 4.6 JavaScript enhancement (optional, after M5)
`finder.js`:
- Applies filters automatically after a change (400 ms debounce).
- Fetches the same URL and swaps only the results region.
- Updates `history.pushState` and the live region.
- **Never moves focus unexpectedly.** The "Show results" button stays visible for people who prefer it.
- If the fetch fails, it falls back to a normal form submit.

### 4.7 Search integration [R 13; P]
- `pre_get_posts` on search adds `nvhc_provider`, `nvhc_location` and `nvhc_service` to the searched post types.
- **Synonym map:** service `_nvhc_synonyms` plus a small plugin-defined list. A match shows a **promoted "Top tasks" box** (for example "dentist" → Dental service and "Find a location offering Dental").
- Misspelling tolerance is **out of the demo** (production D-T5).

---

## 5. Reusable UI components → implementation map

| Component (DS §) | Implementation | Location | Elementor? |
|---|---|---|---|
| Alert banner (5.1) | Theme partial reading `nvhc_alert` via a plugin function | `inc/alert-banner.php` on `astra_body_top` | No |
| Desktop and mobile header (5.2–5.3) | Theme PHP; text wordmark (S-2) | `inc/header.php` on `astra_header` | No |
| Appointment and Donate buttons (4.1) | `nvhc_button()` template tag | `inc/template-tags.php` | Mirrored as Elementor button **global styles** |
| Primary nav and mobile menu (5.4) | `wp_nav_menu` + custom walker + `navigation.js` | `inc/navigation.php` | No |
| Breadcrumbs (5.5) | `nvhc_breadcrumbs()` | `inc/breadcrumbs.php`, called in templates | No |
| Provider card (5.6) | Template part | `template-parts/cards/card-provider.php` | No |
| Location card (5.7) | Template part | `template-parts/cards/card-location.php` | No |
| Service card (5.8) | Template part, plus shortcode `[nvhc_services]` for Home | theme part + plugin shortcode | **Yes**: shortcode widget on Home |
| Finder filters and results (5.9) | Archive templates + finder parts | `archive-nvhc_*.php`, `template-parts/finder/*` | No |
| Quick-search boxes (Home §3) | Shortcodes `[nvhc_quick_find type="location"]` / `"provider"`: compact GET forms posting to the finders | plugin shortcode, markup from a theme part | **Yes**: shortcode widget |
| News (Home §9) | Shortcode `[nvhc_latest_news count="3"]`; outputs nothing when there are no posts | plugin | **Yes** |
| Hero task tiles (Home §2) | Elementor section using global colours and fonts; tile markup is native links | Home page (Elementor) | **Yes** |
| Services, appointment call to action, insurance/sliding-fee, community facts, donate (Home §4–8) | Elementor sections built from the tokens | Home page (Elementor) | **Yes** |
| Donate band (5.10) | Theme partial; suppressed on the front page | `inc/footer.php` | No |
| Footer and legal row (5.10) | Theme PHP + menus | `inc/footer.php` | No |
| Language switcher (5.11) | Theme UI shell; backend per D-T2 | `inc/language-switcher.php` | No |
| Demo-data label (4.3) | `nvhc_demo_label()`: renders only when `_nvhc_demo_data = 1` | template tag | No |
| Badges and chips (4.3) | Template tags | `inc/template-tags.php` | No |
| Form controls (4.2) | CSS for finder and search inputs only; **no data-entry forms** | `components/forms.css` | No |

**Elementor rules [AP]:**
- Use Elementor **only** for editorial pages: Home, About, Donate, Insurance & Payment content areas.
- **Global Colors and Fonts** in the Default Kit mirror the tokens (DS §8).
- Avoid widgets that create inaccessible markup (carousels, hover-only content, icon-only buttons).
- Check every Elementor section under S-1.

---

## 6. Demo data strategy [AP]

### 6.1 Principles
1. **Locations are real and verified, never invented.** Every value comes from a public NVHC source. Each record stores `_nvhc_source_url` and `_nvhc_verified_on`. Unverifiable fields stay **blank**, and templates handle blanks ("Call for hours", no directions link without an address). The selection of locations and the verifier are **D-T7**.
2. **Providers are fictional and always labelled.** Names are clearly fictional, there are no photos, `_nvhc_demo_data = 1` is required, and the "Demonstration data — fictional provider" label appears everywhere (in English and Spanish).
3. **Services:** only the 4 approved [AP]. Copy comes from the RFP facts or is written as clearly generic placeholder, pending NVHC's tone review (DS-8).
4. **Everything seeded is flagged** (`_nvhc_demo_data = 1`): locations, providers, services, any alert, any demo pages. That lets one command remove all of it.

### 6.2 CSV formats (UTF-8, header row, `|` for multi-values) [P]

**`providers.csv`**
```
external_id,name,credentials,specialties,languages,populations,services,locations,accepting_new,telehealth,bio,demo
```
- `services` holds service external IDs and `locations` holds location external IDs.
- `accepting_new` and `telehealth` take `yes`/`no`/`unknown`.
- `demo` **must be 1** when importing with `--demo`.

**`locations.csv`**
```
external_id,name,type,street,city,state,zip,phone,hours_mon,hours_tue,hours_wed,hours_thu,hours_fri,hours_sat,hours_sun,hours_note,services,appointment_info,pharmacy_info,access_info,closure_text,closure_start,closure_end,source_url,verified_on,demo
```
- Hours use `HH:MM-HH:MM`, several ranges are separated with `;`, `closed` means closed, and blank means unknown.
- **`source_url` and `verified_on` are required** for every row.

**`services.csv`**
```
external_id,title,summary,audience,expect,synonyms,demo
```

**Validation:** the importer **refuses a row** if:
- a required column is missing
- `source_url` or `verified_on` is missing (locations)
- `demo` isn't 1 for providers imported with `--demo`
- a referenced external ID isn't found
- a value isn't allowed (type or enum)

### 6.3 Import and export (WP-CLI, admin-only) [P]
- `wp nvhc import services|locations|providers <file> [--dry-run] [--demo]`
  - **Import order:** services → locations → providers (because of references).
  - **Idempotent:** it matches on `external_id`, updates existing records and creates new ones. It never deletes.
  - `--dry-run` validates and prints a per-row report without writing anything.
  - Imports run in batches, with WordPress's term/meta cache invalidation deferred until the end (and checked on SQLite).
- `wp nvhc export <type> [--file=]` writes the **same CSV format**, using external IDs (never database IDs). Its output must import cleanly into another environment. This is the MySQL migration path (§9).
- An admin import screen for staff [R 8 bulk import/export] is **production scope**. The demo uses CLI only.

### 6.4 Complete demo-data cleanup [P]
`wp nvhc demo status` lists the counts of flagged posts by type, plus any related attachments or terms.

`wp nvhc demo remove --yes`:
1. Exports a CSV backup of every flagged record to `backups/demo-export-{timestamp}/` (ignored by git).
2. Permanently deletes every post with `_nvhc_demo_data = 1` (providers, locations, services, alerts, demo pages), including revisions and their meta.
3. Deletes attachments flagged as demo media.
4. Deletes terms in the `nvhc_*` taxonomies that end up with zero use **and** were created by the demo import (tracked with the term meta `_nvhc_demo_data`).
5. Removes relationship meta on non-demo posts that pointed to deleted IDs.
6. Flushes rewrite rules and object caches, and regenerates Elementor CSS.
7. **Verification:** re-runs `status` (must report 0), checks that no `_nvhc_*` meta points at a missing post, and checks that no orphaned postmeta remains (the same SQL check used in the 25 Nov cleanup).

Before running `remove`, also copy the database: `cp data/nvhc.sqlite backups/…` (CLAUDE.md). `remove` refuses to run without `--yes`.

---

## 7. Development sequence

Each milestone ends at an **approval gate**: you review it, then approve. Effort is in working days (RM §3). **No calendar dates: the demo date is TBD (D-T1).**

| # | Milestone | Depends on | Output | Done when | Effort |
|---|---|---|---|---|---|
| **M0** | Pre-build checks | Approval of this plan; **D-T4** | Git branch for the build; DB backup | Clean `git status`; `originals.sha256` verifies | 0.1 |
| **M1** | Child theme skeleton | M0 | `nvhc` activated; tokens.css; base styles; Astra header/footer disabled through filters; text wordmark; skip link target | Astra header/footer gone with no duplicates; **no PHP notices**; contrast of base text and links verified in the rendered page (S-1) | 0.5 |
| **M2** | `nvhc-core` content model | M0, **D-T4** | Post types, taxonomies, meta, relationships, admin meta boxes, settings screen (IP-2) | Records can be created and edited in the admin; relationship and reverse queries verified on SQLite | 1 |
| **M3** | CSV import/export + demo tooling | M2; **D-T7** for real data (tooling can be built before) | `wp nvhc import/export/demo` | Dry-run report; idempotent re-import; export → import round trip identical; `demo remove` leaves 0 orphans | 0.5–0.75 |
| **M4** | Global components | M1 | Header (desktop and mobile), nav with disclosures, breadcrumbs, alert banner, footer and donate band, language switcher **UI shell** | Keyboard-only walkthrough passes; works without JS; 320 px reflow | 1 |
| **M5** | Finders and templates | M2, M3 (seed data), M4 | Provider and location finders, single templates, services hub and pages, search + synonyms, 404 | Acceptance in §8.2 passes; no-JS pass; SQLite query checks | 1–1.25 |
| **M6** | Editorial pages (Elementor) | M4, M5 | Home (DS §7), Request an Appointment (phone and MyChart only), Insurance & Payment + Sliding-Fee, About, Contact (no form, D-T6), Donate, Accessibility Statement | Homepage order matches DS §7; Elementor sections pass S-1; one primary call to action per group | 0.75–1 |
| **M7** | Spanish | M4–M6; **D-T2** | Translation tool configured (after approval) + coverage check + list of what isn't translated | Toggle on every page; finder filters, results and empty states in Spanish; `lang` correct | 0.5 |
| **M8** | QA and hardening | M1–M7; IP-1 for automation | Test results (§8), fixes, accessibility findings summary | All Must criteria pass; no Critical or High issues open | 1 |
| **M9** | Demo package | M8; **D-T1** | Walkthrough script, screenshots and video; demo-data notices checked | Rehearsed run-through; `originals.sha256` verifies; git tagged | 0.5 |

**Critical path:** M0 → M2 → M3 → M5 → M6 → M8 → M9, with M1 and M4 alongside after M0. **Total: about 6.5–7.5 working days** after approval. If time runs short, cut using the RM §1 priority order (Could items, then Should items). **M8 accessibility QA is never cut.**

**Git:** at the start of M0, ask whether to work on a branch (`feature/phase3-build`) and commit per milestone. Nothing gets committed without your instruction.

---

## 8. Testing and acceptance criteria

### 8.1 Methods and tools
| Area | Method | Status |
|---|---|---|
| PHP syntax | `php -l` on every file | Available [ENV] |
| Behaviour (server) | WP-CLI checks + `curl -H 'Host: localhost:8080'` scripts (status codes, markup, params) | Available [ENV] |
| Accessibility, automated | axe-core + Lighthouse | **IP-1**: in-browser on Windows (DevTools and axe extension) now; headless Playwright + axe only after approval |
| Accessibility, manual | Keyboard-only, NVDA (Windows) or VoiceOver, 200% zoom, 320 px reflow, text-spacing bookmarklet, contrast checker on rendered states (S-1) | Manual, from the Windows browser |
| Responsive | Viewports 320, 390, 768, 1024, 1280, 1440 | DevTools device mode (or Playwright with IP-1) |
| Browsers | Current Chrome, Edge, Firefox, Safari/iOS, Android Chrome [R 20] | Chrome, Edge and Firefox on Windows; Safari and iOS **need a device or a service: gap to note** |

### 8.2 Acceptance criteria (Must, for the demo)

**Functional**
- [ ] Every sitemap page in demo scope (IA §2 🅳) exists and is reachable from navigation, with breadcrumbs.
- [ ] The provider finder handles every filter in §4.2, alone and combined. URLs can be shared; back and forward work; pagination works; the empty state works.
- [ ] The location finder handles city text, ZIP, type, service and day filters. Directions links appear only when there's a verified address.
- [ ] Reverse relationships show correctly: providers on location pages, locations and providers on service pages.
- [ ] Search returns pages, providers, locations and services; synonyms promote top tasks; there's no-results guidance.
- [ ] An alert banner shows only during its active window; severity order is right; Critical can't be dismissed.
- [ ] The Request an Appointment page has **no form**; phone and MyChart paths only. MyChart and Careers links are hidden while their settings are empty.
- [ ] **Every fictional provider shows the demo label** on its card, its profile and the finder notice (EN and ES).
- [ ] Every location record has `source_url` and `verified_on`; no unverified address, phone or hours appear.

**Accessibility** (WCAG 2.1 AA; 2.2 practices) [R 17]
- [ ] axe: **0 violations** on Home, both finders (filtered and empty), one profile of each type, a service page, search, 404, and the mobile menu open.
- [ ] Keyboard: every interactive element can be reached and operated in a logical order; visible focus; no traps; Esc closes menus; the skip link works.
- [ ] Screen reader: landmarks, a single H1, heading order, names for icon and external links, live results count, `aria-current` for the current nav item, breadcrumbs and pagination.
- [ ] **S-1:** rendered contrast passes for every component state and background (including Elementor sections and Spanish text).
- [ ] 320 px reflow with no horizontal scrolling; 200% zoom; text-spacing override without clipping.
- [ ] Touch targets ≥ 44×44 px; reduced-motion respected; no autoplay.
- [ ] Forms (finder and search): labels, fieldsets and legends, errors in text.

**Responsive**
- [ ] The header switches at 1024 px; on mobile the appointment button and Español stay visible; Donate is first in the mobile menu.
- [ ] Card grids at 1, 2 and 3–4 columns; finder filters collapse below 1024 px.
- [ ] The homepage above the fold shows the H1 and task tiles as specified (DS §7).

**Security** [R 21]
- [ ] All output escaped (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`); all input sanitised; finder params allow-listed (§4.2).
- [ ] Hostile input reflected nowhere: test `q`, `where` and others with `"><script>`, very long strings, arrays where strings are expected, and SQL-like strings. The result must be a safe 200, never an error or reflected markup.
- [ ] Meta boxes and settings check nonces, `current_user_can()` and sanitising. CLI commands are admin-only by nature.
- [ ] No PHP notices or warnings in `logs/wp-debug.log` during the full test run.
- [ ] No database or data files are reachable over HTTP (repeat the 25 Nov exposure checks); bad Host headers still return 400.
- [ ] No forms collect data. Analytics are absent in the demo.
- [ ] `DISALLOW_FILE_EDIT` stays on; no new third-party scripts beyond the approved translation tool.

**SQLite compatibility** [ENV]
- [ ] Relationship and reverse queries (`meta_query` NUMERIC equality), `tax_query` with multiple terms, title search, city matching, ordering and pagination counts all match the expected results on seeded data.
- [ ] CSV import of all demo files finishes without database errors; re-importing is idempotent; the export → import round trip is identical.
- [ ] Elementor: edit and save the Home page, check revisions, regenerate CSS (already verified once on 25 Nov; re-check after the global kit changes).
- [ ] `wp nvhc demo remove` leaves 0 flagged posts and 0 orphaned meta.
- [ ] Each query used is noted with its expected MySQL behaviour, for §9.

**Performance** (TA §7 targets) [P]
- [ ] Lighthouse mobile: Performance ≥ 90, Accessibility ≥ 95 on Home and the finders (measured on the dev server, so treat as indicative).
- [ ] Images already optimised (WebP; no GD) [ENV]; no web fonts until S-3; JavaScript only for navigation and the optional finder enhancement.

**Integrity**
- [ ] `sha256sum --quiet -c originals.sha256` passes; `astra/` and `wp-content/` are untouched.
- [ ] Git contains only `themes/nvhc` and `plugins/nvhc-core` plus docs; no secrets.

### 8.3 Defect classification [P, aligned with R 25]
- **Critical:** blocks a main patient task, a security or privacy issue, or a WCAG A failure.
- **High:** a WCAG AA failure, or a broken feature with a workaround.
- **Medium:** visual or content issues.
- **Low:** cosmetic.

The demo needs **0 Critical and 0 High**.

---

## 9. Production migration to MySQL [R 22; A: D-T10]

**Recommended route (D-T10, still open): rebuild, don't convert.**

1. On the production stack (InMotion preferred [R 22]): a fresh WordPress install on MySQL/MariaDB with `utf8mb4` and the same versions; deploy `themes/nvhc` and `plugins/nvhc-core` from git; install Astra and Elementor from the verified originals or their official sources.
2. **Don't install** the SQLite plugin or `db.php`.
3. **wp-config:** use a fixed `WP_HOME` and `WP_SITEURL` (the production domain, canonical `nvhealthcenters.org` [R 18]). **Remove the dev-only Host-header logic.** Use real salts, `WP_DEBUG` off, `DISALLOW_FILE_EDIT` on, and environment type `production`.
4. **Structured content:** `wp nvhc export` (dev) → `wp nvhc import` (production), keyed by external ID, so database IDs don't matter.
5. **Pages and Elementor layouts:** export with WordPress's WXR export, or Elementor's template export/import. Then run `wp elementor replace-urls` and flush its CSS. **Verify the Elementor JSON after import** (escaped URLs).
6. **Media:** re-import the original files. Production has GD/Imagick, so `wp media regenerate` builds thumbnails.
7. **Settings:** recreate the `nvhc-core` settings, menus and Astra/Elementor global styles (checklist; or export through WP-CLI `option` commands).

**Differences to test on MySQL** (gathered during M8):

| Topic | SQLite (dev) | MySQL (production) | Mitigation |
|---|---|---|---|
| Case-insensitive matching | `LIKE` is case-insensitive for ASCII only | Depends on the collation; `utf8mb4_unicode_ci` also folds accents | Normalise city and ZIP input in PHP; test accented input |
| Sort order | Binary or NOCASE ordering | Collation ordering | Sort the small result sets in PHP when the order matters |
| Numeric meta comparisons | Type affinity is loose | Strict when `type => NUMERIC` | Always set `type` in `meta_query` |
| "Rows affected" counts | Matched rows | Changed rows | Don't rely on counts (CLAUDE.md) |
| Auto-increment IDs | Differ between environments | — | External IDs in every CSV |
| Elementor database operations | Verified working (25 Nov) | Officially supported | Re-test editing and saving after migration |
| Performance | Single file, fine for demo volume | Indexed tables | Volumes are small (~100 providers, 32 locations) [R 9]; still check query counts |

**Also for production, beyond the demo:**
- Real cron
- SMTP (if any forms are approved later, D-N2)
- Backups and DR [R 21]
- Analytics [R 19]
- Redirect map [R 18]
- Remove all demo data (`wp nvhc demo remove`) **before** loading real provider data (D-N10)

---

## 10. Blockers and approvals needed before implementation

| Needed for | Item |
|---|---|
| **Start (M0)** | Approval of this plan; **D-T4** (native fields, as recommended); git working approach (branch and per-milestone commits) |
| M2 | IP-2 (settings screen approach) |
| M3 real data | **D-T7**: which real locations and who verifies them. Tooling can be built first, but no location data is entered until then |
| M7 | **D-T2**: translation tool (switcher UI and i18n plumbing can be built before) |
| M8 automation | **IP-1**: approval to install project-local Playwright + axe (otherwise manual in-browser testing; Safari/iOS coverage gap noted) |
| M9 | **D-T1**: demo date and viewing method |
| Not blocking the demo (shown as placeholders or hidden) | D-N8 / D-N16 URLs (hidden while empty), D-N14 (Donate goes to the internal page), D-N12 (legal row placeholder), DS-1/S-2 (text wordmark), DS-3/S-3 (system fonts), DS-5 (no icon set) |

---

## 11. As built: implementation notes and deviations (25 Nov 2026)

This records where the build differs from §1–§9, so the plan stays consistent with the code. Branch: `feature/phase3-build`.

| Area | Plan | As built | Why |
|---|---|---|---|
| Component CSS | One file per component | `tokens.css`, `base.css` and a single `components.css` | Fewer requests in the demo; can be split later |
| Finder queries | `pre_get_posts` on the main query | Archives call `nvhc_core_finder()`, which runs its own validated query; the main archive query is reduced to 1 post | Simpler pagination with `?pg`; keeps validation in one place |
| Relationship cleanup | Remove on delete **and trash** | Removed on **permanent delete** only. Trash keeps them (restorable); public lists only show published posts | Restoring a trashed location shouldn't lose its relationships |
| Shortcode markup | Theme template parts | Shortcodes in `nvhc-core` output markup using theme classes | Speed; the presentation classes still live in the theme |
| Alert banner hook | `astra_body_top` | `astra_header_before` | Keeps Astra's "Skip to content" link the first Tab stop |
| Skip to results | Visually hidden skip link | Own `.nvhc-skip` class | Astra's `.screen-reader-text:focus` styles suppressed the focus outline |
| Focus outline | `:where()` rule | Explicit `:focus-visible` rule with `!important` | Astra's `outline` rules otherwise win (found by automated focus test) |
| Elementor colours | Map tokens later | Default Kit global colours set to provisional tokens; text-editor colour/underline enforced in CSS; Google Fonts disabled (`elementor_google_font=0`) | Kit defaults failed contrast (found by axe) |
| Demo label | English text | Bilingual (EN + `lang="es"` ES) block | Spanish entry point; wraps at 320 px |
| Spanish (M7) | Tool per D-T2 | **Not chosen.** Switcher UI + honest `/espanol/` page only | D-T2 unresolved |
| Demo data | — | Pages, providers, locations, services and the demo alert are all flagged `_nvhc_demo_data`; on MySQL/MariaDB `demo remove` requires `--skip-db-backup` (operator confirms a dump); `wp nvhc demo remove --yes` backs up (CSV + WAL-safe SQLite copy), removes, verifies 0 flagged / 0 orphans | Tested end to end, then restored |

**Tests in the repo:**
- `tests/a11y.mjs` (Playwright + axe): **114 checks passing** on 25 Nov, including rendered states and performance.
- `tests/relationships.php`: **29 checks passing** on SQLite **and MariaDB 11.4.5**.
- `tests/security.sh`: **23 checks passing**.
- `tests/mariadb-compat.sh`: MariaDB run.

**Visual QA (manual screenshot review), 25 Nov:** found and fixed four issues the automated suite missed:
- mobile-only header controls showing on desktop (CSS specificity)
- the footer wordmark running together
- Elementor sections rendering unstyled: `clear_cache()` left stale CSS metadata, so the seed script now regenerates Elementor CSS (CLAUDE.md documents the `flush-css` step)
- the demo-label ⓘ glyph rendering as an empty box (now drawn in CSS)

**M7 preparation (no tool chosen, D-T2):**
- `languages/nvhc.pot` (147 strings) and `languages/nvhc-core.pot` (126 strings) generated
- the plugin loads its text domain
- the language switcher and `/espanol/` page are built
- Elementor page copy and seeded content are English-only content that the chosen tool (D-T2) or human translation must cover

**M8 QA and hardening (25 Nov, evening):**
- **Hardening** (`nvhc-core/includes/hardening.php`):
  - REST user endpoints hidden from visitors
  - `?author=` and author archives return 404
  - XML-RPC refused (403)
  - no generator or version meta, no X-Pingback
  - verified that admin `/users/me` and the Elementor editor still work
- **`tests/security.sh`:** 23 HTTP checks (data exposure, enumeration, reflected XSS, malformed parameters), all passing.
- **S-1 rendered-state contrast** added to `tests/a11y.mjs`: 78 states on 26 components, all passing. This found a real issue: focus outlines were *animating* in from `currentColor` (near-invisible for about 200 ms on the green tile). Fixed with `:focus-visible { transition: none }`.
- **Performance budgets** (local dev server, mobile, indicative):
  - LCP 160–210 ms; CLS ≤ 0.055
  - Home 622 KB / 23 requests (Elementor assets); finders about 380 KB / 9 requests
  - 0 web fonts, 0 third-party hosts
- **Production web-server rules still needed:** deny `readme.html`, `license.txt` and `xmlrpc.php`; security headers (CSP, HSTS); real backups and monitoring [R 21].

**M9 demo package (25 Nov):**
- `docs/demo-walkthrough.md`: presenter script, evidence and honest answers to open questions
- `tests/demo-capture.mjs`: 26 screenshots (desktop and mobile) plus a walkthrough video, written to git-ignored `tests/artifacts/demo/`
- Visual review of the pack found and fixed three issues:
  - Astra default blue on menu and close buttons, now prevented by mapping Astra's `--ast-global-color-*` variables to the tokens, plus a new regression check
  - Donate losing its button style in the mobile menu
  - contradictory "0 results" wording when synonyms matched
- How evaluators view the demo is still D-T1.

**Design System V2 (25 Nov, evening; R-16):**
- Presentation-only re-skin: new tokens, a V2 layer in `components.css`, self-hosted OFL fonts with preload, the home hero section class, and the Elementor kit colours.
- Found while testing:
  - The hero needed a **solid fallback colour** under its gradient: without one, contrast tools (and browsers without gradient support) fall through to white.
  - Empty shortcode sections are now hidden.
- All suites pass (a11y 114, review 36×2, security 23, relationships 29).

**Final refinements (26 Nov):**
- Header single row from 1024 px (compact search panel for 1024–1199 px).
- `tests/finder-workflows.mjs`: 26 end-to-end checks with JavaScript on.
- `scripts/list-demo-urls.sh`: makes the review independent of temporary files.
- All suites pass.

**Not yet done:**
- ~~MariaDB run (B-1)~~ **done 25 Nov:** `tests/mariadb-compat.sh` on MariaDB 11.4.5, 29/29 plus finder parity (limitations in `open-decisions.md` B-1)
- manual screen-reader pass
- Safari/iOS testing
- Lighthouse score itself (not installed; equivalent LCP/CLS/weight budgets measured with Playwright instead)
