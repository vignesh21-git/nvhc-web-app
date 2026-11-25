# NVHC Website: Technical Architecture (recommended)

**Status:** Recommendation for the demo build and the basis for the production proposal (RFP §33 item 7, "Technical Architecture"). Nothing here has been built yet. The IA it implements is in `information-architecture.md`.

| Label | Meaning |
|---|---|
| **[R x]** | Confirmed requirement (RFP section or Q&A) |
| **[AP]** | Approved proposal (Fat Elephant internal, 25 Nov 2026) |
| **[P]** | Proposed and recommended, **awaiting approval** |
| **[A]** | Unresolved assumption (IDs refer to `open-decisions.md`) |
| **[ENV]** | Verified fact about the current dev environment (25 Nov 2026) |

---

## 1. Design principles

1. **WordPress, minimal dependencies** [R 8]. Every theme, plugin, licence and piece of custom code has to be disclosed [R 8, Q&A].
2. **Portability with no lock-in** [R 5 goal 10, R 22–23]: NVHC owns all code. No proprietary, subscription or vendor-controlled components unless they are disclosed and approved.
3. **Staff can maintain it without a developer** [R 5 goal 8, R 11 Q&A]: structured content, clear admin screens, bulk import and export.
4. **Accessibility is built in**, not added with an overlay [R 17].
5. **Server-rendered first.** Core tasks (finders, navigation, search) work without JavaScript; JavaScript only enhances them [P].
6. **Only free, GPL components in the base build** [P]. No Elementor Pro, ACF Pro or paid search.

## 2. Stack overview

| Layer | Choice | Status |
|---|---|---|
| CMS | WordPress 7.1.5 | [R 8 preferred], [ENV] |
| Parent theme | Astra 4.14.3 (free) | [AP], [ENV] |
| Child theme | `nvhc`: brand, global layout, templates for providers, locations and services | [P] |
| Custom plugin | `nvhc-core`: content model, relationships, finders, demo-data tooling, CSV import/export | [P] |
| Page builder | Elementor 4.4.2 (free), **only for the homepage and landing pages** | [AP], [ENV] |
| Database (dev) | SQLite through the official SQLite Database Integration plugin 3.1.3 | [ENV] (no MySQL or sudo here) |
| Database (production) | MySQL/MariaDB on the host (InMotion preferred) | [R 22], [A: D-T10] |
| Translation | Machine translation (Google Translate or similar); tool to be chosen | [R 16], [A: D-T2] |
| Maps | **None.** Directions are plain links to the visitor's own maps app | [AP]; mapping API is [A: D-T3] |
| Forms | **None in the demo** | [AP]; production form tool [A: D-N2] |
| Search | WordPress core search, extended to custom content types and synonyms | [P]; production tool [A: D-T5] |
| Analytics | GA4 and GTM, production only | [R 19] |

### Why this split
- **Free Elementor** can't build site-wide templates, show custom fields dynamically, build query loops or provide forms. Those are Pro features.
- So the **header, footer and templates for providers, locations and services live in the child theme (PHP)**, and finders and relationships live in `nvhc-core`.
- Elementor is kept for what free Elementor does well: editorial layouts that staff can rearrange (Home, About, Donate, landing pages) [P].
- This avoids an Elementor Pro licence (a recurring cost to disclose [R 8]), and it keeps critical patient tasks independent of the page builder [P].

## 3. Child theme: `nvhc` [P]

```
wordpress/wp-content/themes/nvhc/
├── style.css               Theme header (Template: astra)
├── functions.php           Enqueue, theme supports, Astra hook wiring
├── assets/css/tokens.css   Design tokens (CSS custom properties); set in the next stage
├── assets/css/             Component styles (header, buttons, cards, finder, footer)
├── inc/                    Header/utility bar, donate band, breadcrumbs, alert banner, a11y helpers
└── templates/              single-/archive- templates for providers, locations and services
```

- **Build on Astra's hooks** (`astra_header`, `astra_content_before`, `astra_footer`, …). Don't copy Astra's templates wholesale; this keeps Astra updatable.
- Header and footer follow `information-architecture.md` §1:
  - The Español toggle and the appointment button stay visible on mobile.
  - Donate is a secondary button.
  - The footer has a donate band.
- Accessibility basics:
  - skip link and landmarks
  - visible focus
  - menus that work with the keyboard
  - minimum 44×44 px touch targets
  - contrast ≥ 4.5:1 (target for the tokens)
  - layout that reflows at 320 px
  - no meaning carried by colour alone
- Text domain `nvhc`, with every string wrapped for translation. That keeps human-reviewed Spanish possible later as an alternative to machine translation [R 16].

## 4. Custom plugin: `nvhc-core` [P]

### 4.1 Content model

| Post type | Slug | Public URL | Notes |
|---|---|---|---|
| `nvhc_provider` | `providers` | yes | Demo records flagged `_nvhc_demo_data = 1` |
| `nvhc_location` | `locations` | yes | Has a source-URL and verified-date field (demo rule) |
| `nvhc_service` | `services` | yes | 4 in the demo [AP] |
| `nvhc_alert` | — | no | Site-wide alert banner [AP] |
| News | core `post` | yes | Categories [R 8, 9] |

| Taxonomy | Attached to | Examples |
|---|---|---|
| `nvhc_location_type` | location | Health Center, Mobile Program, WIC Office [R 2] |
| `nvhc_language` | provider | English, Spanish, … [R 11] |
| `nvhc_population` | provider | Children, Adults, Seniors, … [R 11; values A] |
| `nvhc_specialty` | provider | Specialty labels shown on profiles [R 11; values A] |

### 4.2 Fields [P]
- Use **native `register_post_meta()` with custom meta boxes**, **not ACF**:
  - it adds no dependency
  - the fields work through the REST API
  - it's portable [R 5 goal 10]
- Provider fields: credentials, biography, photo (featured image), accepting new patients (yes/no), telehealth (yes/no), demo-data flag.
- Location fields: street, city, ZIP, phone, hours (structured per day), appointment info, pharmacy info, accessibility & transport, closure notice (text plus start/end), source URL, verified date.
- Decision D-T4 confirms native fields vs ACF.

### 4.3 Relationships: entered once [R 11]
- Stored as **one meta row per related ID** (`_nvhc_location_id`, `_nvhc_service_id`, added with `add_post_meta(..., false)`), **not as serialized arrays**.
- This means plain `meta_query` equality queries work the same on SQLite (dev) and MySQL (production). LIKE-matching on serialized arrays is fragile and slow.
- Providers store their location IDs and service IDs. Locations store their service IDs.
- Reverse lists come from queries (providers at a location, locations offering a service, providers offering a service). Nothing is stored twice.
- Provider- or location-specific scheduling links can be added later as an optional field [R 14.1, Q&A].

### 4.4 Finders [R 11, 12]: server-rendered [P]
- A plain `GET` form submits to `/providers/` or `/locations/`. Filters become URL parameters, so results can be bookmarked and shared, and the browser's back button works.
- Results come from `WP_Query` with tax and meta queries, built in `pre_get_posts` on the archive.
- The location city/ZIP filter is a **text match** on the city and ZIP fields. There's **no geocoding and no distance sorting** [AP].
- Accessibility:
  - every control has a real `<label>`
  - a results count is announced through an `aria-live` region
  - empty states suggest the next step (clear filters, call the main number)
  - no JavaScript is required
- Optional JavaScript enhancement: filters apply automatically, debounced, with the same URLs.

### 4.5 Search [R 13]
- **Demo** [P]: core search extended to providers, locations and services, plus a small synonym map (for example "dentist" → Dental, "counseling" → Behavioral Health), helpful no-results guidance, and important tasks promoted to the top.
- **Production** [A: D-T5]: handling misspellings and health terminology probably needs a search plugin or service. Evaluate options, including licensing [R 13].

### 4.6 Data tooling [P]
- **CSV import/export** for providers, locations and services (WP-CLI command, with an admin screen later). This meets the bulk-import requirement [R 8, 11, 12], and it's also the planned **migration path** from SQLite to MySQL.
- **Demo-data command:** a seeder that marks records `_nvhc_demo_data`, plus a single command that removes them all.

## 5. Spanish / translation [R 16]
- The RFP accepts machine translation. A tool is still to be chosen [A: D-T2].
- Whatever the tool, these requirements stay fixed:
  - the toggle is in the header on every page, works with the keyboard, and keeps the choice
  - `lang` attributes are correct
  - finder filters, results and empty states are translated
  - anything that can't be translated is disclosed
- Design so human-reviewed Spanish can be added later: all theme and plugin strings go through translation functions.

## 6. Privacy and forms [R 15, 21]
- **The demo has no forms.** Appointment paths are phone and MyChart only [AP]. Whether Contact Us gets a form is D-T6.
- If forms are added in production (D-N2):
  - no free-text medical fields
  - a "do not include medical information" notice
  - spam protection
  - documented storage, retention and deletion
  - disclose whether a BAA is needed [R 15, 21]
- Nothing that could contain patient health information is sent to analytics [R 19, Q&A].

## 7. Accessibility and performance targets [P]
- **Accessibility:** WCAG 2.1 AA, applying 2.2 AA where feasible [R 17].
  - Automated checks: axe and Lighthouse.
  - Manual checks: keyboard-only, NVDA or VoiceOver, 200% zoom and 320 px reflow, contrast.
  - Elementor output is checked like everything else.
- **Performance:** Lighthouse mobile scores ≥ 90 for Performance and ≥ 95 for Accessibility, LCP < 2.5 s, CLS < 0.1 on Home and the finders.
  - Images go in already optimised as WebP. There's no GD on the dev server [ENV].
  - System font stack, or at most 2 self-hosted font files.
  - No third-party scripts in the demo except the translation tool.
- **Browsers:** current Edge, Chrome, Firefox, Safari, iOS Safari and Android Chrome [R 20].

## 8. Environments

| Environment | Setup | Status |
|---|---|---|
| Dev (now) | SNA Labs: PHP 8.3 built-in server through `scripts/serve.sh` on `0.0.0.0:8080`, 4 workers, SQLite in `data/` (outside the web root); previewed through VS Code port forwarding | [ENV] |
| Demo sharing | The dev server is only reachable from the lab network and VS Code. How evaluators see the demo is undecided (screenshots or video, or a hosted copy) | [A: D-T1] |
| Production | Separate dev, staging and production [R 22]; InMotion preferred if suitable [R 22]; MySQL | [R], [A: D-T10] |

**Dev constraints** [ENV]:
- no sudo, no MySQL, no GD/Imagick
- `wp db export` and `wp media import` don't work
- the PHP dev server ignores `.htaccess`, so the database is kept outside the web root

## 9. Code conventions [P]
- Prefix everything: functions, hooks, options, meta and CSS use `nvhc_` / `nvhc-`.
- Escape all output, sanitise all input, and check nonces and capabilities on every admin action.
- WordPress coding standards; lint with `php -l` (PHPCS is optional).
- Git tracks only `themes/nvhc` and `plugins/nvhc-core`. The originals in `astra/` and `wp-content/` are never modified (`originals.sha256`).

## 10. Third-party components to disclose [R 8]

| Component | Licence | Cost | Notes |
|---|---|---|---|
| WordPress | GPL | none | |
| Astra (free) | GPL | none | Astra Pro not used |
| Elementor (free) | GPL | none | Elementor Pro not used |
| SQLite Database Integration | GPL | none | Dev only |
| Translation tool | TBD | TBD | D-T2 |
| Search tool (production) | TBD | TBD | D-T5 |
| Maps/geocoding (production, optional) | TBD | TBD | D-T3 |
