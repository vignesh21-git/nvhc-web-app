# NVHC Website Demo: Presenter Walkthrough

**For:** the Fat Elephant team presenting the working demo to NVHC.
**Demo date and viewing method: TBD (D-T1).** The dev server is only reachable from the SNA Labs network and through VS Code port forwarding. If evaluators can't view it live, use the screenshot and video pack (see "Before the demo").
**Status:** provisional design and demo data, pending NVHC approval. Say so up front.

---

## Before the demo (10 minutes)

1. Start the site and check it:
   ```bash
   scripts/serve.sh status        # or: scripts/serve.sh start
   npm run test:a11y              # 118 checks; expect "ALL CHECKS PASSED"
   tests/security.sh              # 23 checks
   ```
2. Open **http://localhost:8080** (VS Code forwards port 8080).
3. Regenerate the offline pack if needed. It produces 26 screenshots and a walkthrough video in `tests/artifacts/demo/` (not in git):
   ```bash
   PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/demo-capture.mjs
   ```
4. If the demo data was changed or removed:
   - restore the latest backup from `backups/` with the SQLite backup API (see CLAUDE.md), or
   - re-import `data-seed/*.csv` with `wp nvhc import … --demo` and re-run `scripts/seed-pages.php`.

## Opening statement (30 seconds)

> "This is a working WordPress build of the approved sitemap, using a provisional design based on NVHC's current colours. Provider profiles are **fictional and labelled as demonstration data**. Location names and addresses come from NVHC's public website. Anything we couldn't verify, such as phone numbers and hours, is deliberately left blank."

## Walkthrough (about 12 minutes)

Each step lists what to click, what to point out, and the evaluation criteria it supports [RFP 35].

| # | Do this | Point out | Evidence for |
|---|---|---|---|
| 1 | Home page | Patient tasks first: four task tiles; Request an Appointment is the one filled tile; Donate is visible but secondary; demo notice banner | Understanding of needs [R 1, 7.2]; UX |
| 2 | Press **Tab** once, then keep tabbing | "Skip to content" is the first stop; every control shows a thick brown focus ring | Accessibility [R 17] |
| 3 | Open **Services ▾** with Enter, then press **Esc** | Menus open on click or Enter, not hover; Escape closes and returns focus | Accessibility |
| 4 | **Find a Location** tile → point at the map, then type `Henderson` → Show results | Numbered map pins match the result cards (hover or Tab to a pin to highlight its card), with a Las Vegas Valley inset; the map follows the filters. Results count announced, removable filter chip, shareable URL. The map is drawn in the page: **no map API, keys, tracking or recurring cost** | Location finder and mapping [R 12]; architecture |
| 5 | Try `N. Las Vegas`, then `north las vegas`, then `zzz` | Both spellings match; the empty state suggests next steps and the main phone number | Search UX [R 13] |
| 6 | Open **Henderson Family Health Center**, then **Elko** | Verified address and source date. Henderson shows the hours table with today highlighted and "Open now / Closed now" (Pacific time), the accessibility and transportation section and a small map, all clearly labelled **sample — demonstration only**; locations without data say "Call for hours" rather than guess. Directions link; providers listed automatically | Location profiles [R 12]; data integrity; "enter once" relationships [R 11] |
| 6a | Point at the **Notice** bar at the top, then dismiss it | A sample site alert: staff set the message, severity and start/end dates in the admin (Site alerts), no developer needed; critical alerts can't be dismissed | Temporary closure notices [R 12] |
| 7 | Click a provider card | **"Demonstration data — fictional provider"** label (EN + ES); initials avatar, no fake photos; accepting new patients and telehealth | Provider profiles [R 11]; honesty |
| 8 | **Find a Provider** → tick Spanish + Accepting new patients | Filters combine; each chip removes one filter | Provider finder [R 11] |
| 9 | Search `dentist` | Synonym "top tasks" point to the Dental service and the locations that offer it | Search with health terms [R 13] |
| 10 | **Request an Appointment** | Three clear options: call, Patient Portal, find your health center; "Before your visit" checklist. No booking form. The Patient Portal link goes to a labelled placeholder page until NVHC confirms the MyChart URL; once staff enter it in *Settings → NVHC settings*, every portal link (and the placeholder page itself) goes straight to MyChart | Privacy [R 15, 21]; integrations [R 14.1] |
| 10a | **Contact Us** → submit the form empty, then type "refill my prescription, DOB 04/12/1980" | Error summary with links to each field, focus moves to it; health and identity details are **blocked before anything is sent**; fix and resend to see the confirmation. In the demo nothing is sent or stored (said on screen) | Forms and privacy controls [R 15, 21]; accessible forms [R 17] |
| 11 | **Insurance & Payment** → Sliding-Fee | Plain language; facts only from the RFP; notes where NVHC-approved policy text is needed | Health communication |
| 12 | Resize to phone width (or use DevTools) | Español and Request an Appointment stay visible; Menu opens with Donate first; Escape closes | Mobile [R 7.3, 20] |
| 13 | On **Find a Provider**, click **Español**, then tick **Español** + **Acepta pacientes nuevos**; open **Servicios → Dental**; search `dentista`; click **English** | The page switches in place and stays in Spanish on every page: menus, finders, filters, cards, forms, service text and the home layout. A banner discloses automated translation and what stays in English (centre, programme and provider names, addresses). Spanish health searches work (`dentista`, `médico`, `receta`). English switches back on the same page | Language access [R 16] |
| 14 | (Optional) Show `/wp-admin` → Providers → edit one | Native fields, relationship checkboxes, "Demo data" column; editors can manage this without a developer; CSV import/export exists | CMS ease of use [R 8, 11] |

## Evidence to quote (25 Nov 2026)

- **Automated accessibility:**
  - axe scans with 0 WCAG violations on 21 pages at desktop and mobile size
  - 78 rendered states with AA contrast
  - 320 px reflow, keyboard operation, no-JavaScript finders, focus visibility
- **We don't claim WCAG conformance from automated tests alone.** A manual screen-reader pass and Safari/iOS testing are still to do.
- **Security:**
  - no user enumeration, XML-RPC off, no version disclosure
  - database not web-accessible
  - reflected-XSS and malformed-input checks
- **Database portability:** the same relationship tests (29) pass on SQLite and MariaDB 11.4. Finder results are identical on both.
- **Performance** (local dev server, so indicative):
  - LCP about 0.2 s on mobile, CLS 0.055 or less
  - no web fonts, no third-party requests
- **Demo data can be removed with one command** (`wp nvhc demo remove`), which backs up first and verifies nothing is left.

## Things to say if asked (open decisions, see `open-decisions.md`)

| Question | Honest answer |
|---|---|
| "Is this our brand?" | Provisional, based on NVHC's current site and logo colours. We need your brand standards and logo files (D-N9, DS-1 to DS-3). |
| "Is that your logo?" | Yes: the logo file from your current website (256×102 px), used unaltered. On the dark footer it sits on a light panel rather than being recoloured. For launch we need your vector logo files and usage rules (DS-1). |
| "Are these your providers?" | No. They're fictional and labelled. Real provider data needs an export or a source from NVHC (D-N10). |
| "Phone numbers and hours?" | Real ones only where NVHC publishes them (the main line, and the mobile programs' own numbers). NVHC's site lists no location hours, so three locations show **labelled sample hours** to demonstrate the feature; real hours come from NVHC (D-T7) and can be bulk-imported by CSV. |
| "Can patients book online?" | Not in the demo. Phone and MyChart only, pending NVHC's privacy review of any form (D-N2). The contact form is for general questions only and screens out health details. |
| "Where do form messages go?" | Nowhere yet: the demo validates but doesn't send or store. Delivery (email or CRM), retention and spam protection are agreed with NVHC before launch. |
| "Spanish?" | Shown working: every interface string (about 250) and the key pages are in Spanish, with the untranslated parts disclosed on screen [R 16]. Staff edit Spanish text in an "Español" box on each page, service, provider and location. It is an automated-quality translation for the demo; high-value content gets human review before launch. The production tool (for example a translation plugin or service) is still open (D-T2). |
| "Maps / near me?" | The map is shown working with no third-party service: pins come from each location's coordinates, which staff edit or bulk-import with the CSV. Exact routes use "Get directions". "Near me" geolocation or an interactive tile map (Google, Mapbox) is an optional, separately costed item (D-T3). |
| "Hosting?" | Built portable. It runs on standard MySQL/MariaDB hosting; InMotion suitability is still to be confirmed (D-T10). |

## Do not

- Don't present fictional providers as real, or call the design "NVHC's brand".
- Don't enter real patient information anywhere. The contact form is a demonstration: it blocks health details and doesn't send or store messages.
- Don't claim full WCAG 2.1 AA conformance yet.
