# NVHC Website: Open Decisions

**Last updated:** 25 Nov 2026. This file lists every question still open with NVHC or within the Fat Elephant team. Once a question is resolved, move it to the *Resolved* table at the end with the date and outcome.

- **D-N#** = needs NVHC (client) confirmation. Ask through the project lead [R 29].
- **D-T#** = needs a Fat Elephant team decision.
- **Blocks** = the work that can't be finished until the question is answered.

---

## 1. NVHC (client) questions

| ID | Question | Why it matters | Ref | Blocks |
|---|---|---|---|---|
| D-N1 | Can NVHC provide the **current URL inventory and analytics (top pages, top searches)**? | Final URL patterns, 301 redirect map, IA validation | [R 7.2, 18] | Production URLs |
| D-N2 | **How do appointments work today?** One call center or each center's own line? Would NVHC accept any web form (for example a callback request), and if so, which fields pass its privacy review? Expected callback time? | No form until confirmed; forms must not collect patient health information without NVHC approval | [R 14.1, 15, 21; Q&A] | Any appointment or contact form |
| D-N3 | What is the **official service list**? The brief names only family medicine, dentistry, behavioral health and pharmacy. Are pediatrics, women's health/mammography, WIC nutrition, telehealth and others offered as distinct services? | Service pages, provider filters | [R 2] | Services beyond the demo four |
| D-N4 | How are **mobile program schedules and stops** published, and how often do they change? | Mobile program location pages | [R 12] | Mobile program content model |
| D-N5 | Is **WIC** a location type within Find a Location, or a separate program section with its own rules or branding? | IA placement | [R 2, 12] | WIC section design |
| D-N6 | Which locations have a **pharmacy**, and how do refills work? | Pharmacy page, location fields | [R 7.2] | Pharmacy content |
| D-N7 | Is there **online bill pay**? (The brief doesn't mention it.) | Patients menu, utility row | — | Patients menu |
| D-N8 | **MyChart:** one URL or several? Is a Spanish version available? | Staff-configurable portal links | [R 14.1] | Production portal links |
| D-N9 | **Brand standards**, logo files, colours, fonts, photography | Design tokens | [R 7.3, 10] | Phase 2 (or D-T8 placeholder) |
| D-N10 | **Provider data:** where does it come from (no structured export exists), is there photo consent, and who keeps "accepting new patients" up to date? | Provider model, migration | [R 11; Q&A] | Production provider migration |
| D-N11 | **Spanish:** is machine translation acceptable for provider biographies and health content? Which pages need human review? | Translation approach | [R 16; Q&A] | Production translation |
| D-N12 | Which **notices must the site publish** (Notice of Privacy Practices, nondiscrimination and language-assistance statements, FTCA disclosure, patient rights)? Common for health centers but **not in the brief** | Footer, Patients section | — | Footer legal row |
| D-N13 | **Health information:** RFP 1 mentions "organisational and health information". Is a health library expected, or only news? | IA scope | [R 1] | Production IA |
| D-N14 | **Donations:** link to Raiser's Edge or embed the form? What's the URL? | Donate page | [R 14.2] | Donate button target |
| D-N15 | **What changed in the 18 Nov Q&A update?** It wasn't retrieved for the brief | Could change any requirement | Brief note | Proposal accuracy |
| D-N16 | **Careers:** what's the recruiting system URL? | Careers link | [R 7.2, 14.1] | Careers link |
| D-N17 | Can NVHC provide **current-site access or an archive, and a list of plugins and integrations**? (No complete inventory exists) | Discovery, migration | [R 7.1; Q&A] | Production discovery |

## 2. Fat Elephant (internal) decisions

| ID | Decision | Recommendation | Blocks |
|---|---|---|---|
| D-T1 | **Demo date TBD.** Is the demo part of the proposal or for interviews (14–16 Dec)? How will evaluators see it? The dev server is reachable only from the lab network and VS Code | Confirm the date; plan screenshots and a recorded walkthrough; a hosted copy needs sysadmin help | Phase 10 timing |
| D-T2 | Which **translation tool** for the demo? *(Still open. As built: language switcher UI + an honest Spanish information page `/espanol/`; no translation tool installed; site not presented as translated.)* | Evaluate a free Google Translate-based plugin against the RFP criteria (toggle accessibility, coverage of dynamic content, disclosure) | Phase 8 |
| D-T3 | Should a **map or geocoding API** be offered in production, and at what cost? | Evaluate cost and privacy; propose as an optional item; list-first stays the base | Production proposal |
| ~~D-T4~~ | **Field storage:** native WordPress fields or ACF? | Native `register_post_meta()` plus meta boxes: no dependency, portable | **Resolved (R-11):** native fields approved |
| D-T5 | **Production search:** core search with tuning, or a search plugin or service, for misspellings and health terms? | Evaluate free and paid options and their licensing; core search plus synonyms for the demo | Production proposal |
| D-T6 | Should **Contact Us** have a form in the demo? | **No:** show contact details only, consistent with the no-form decision | Phase 7 |
| D-T7 | **Which real locations** for the demo (5 health centers, 1 mobile program, 1 WIC office), and who checks their public sources? | Use NVHC's own public website as the source; record URL and date; leave anything unverifiable blank | Phase 5. **Still open.** A *provisional* seed was used for build/testing on 25 Nov 2026 (`data-seed/locations.csv`): 7 locations whose name, address and listed services appear on nevadahealthcenters.org Northern/Southern Nevada, WIC and Ronald McDonald Care Mobile pages (source URL + date on each record); phones and hours left blank (not on those pages). **Expanded 30 Nov 2026 to 25 records** (14 health centers, 5 mobile programs, 6 WIC offices): every location listed on the Northern Nevada, Southern Nevada and WIC pages, plus the five mobile program pages, with their own source URL and date; program phone numbers only where the program page prints one. Map coordinates are approximate ZIP-code-area centres. Not added: the paginated second page of the Northern/Southern lists (JavaScript-only), so Nellis and Carlin keep their 25 Nov records. Hours and access details are **labelled samples** on 3 locations (seed script, not the CSV). Selection and **human verification** still need team sign-off. |
| D-T8 | If brand assets (D-N9) don't arrive in time, can we use a **neutral placeholder palette** labelled as provisional? | Yes, an accessible neutral palette marked "provisional" | Phase 2 |
| ~~D-T9~~ | Should the requirements PDF be **committed to git** or ignored? | Keep it out of git (client internal document) and add it to `.gitignore` | **Resolved (R-17):** git-ignored 27 Nov 2026, never committed |
| D-T10 | **Production database migration** from SQLite (dev) to MySQL: what route? | Rebuild on MySQL and load content through the `nvhc-core` CSV import and WordPress export; don't convert the database file | Production |
| D-T11 | Is the **Elementor (free) dependency** acceptable in production, given disclosure and portability? | Yes, limited to editorial layouts; no Pro | Production proposal |
| D-T12 | **Accessibility and performance targets** in §7 of `technical-architecture.md`: adopt as the proposal's measurable targets? | Yes | Proposal |

## 3. Design system questions (unresolved)

These come from `design-system-v1.md` §10 (V1, now history); V2 is history in `design-system-v2.md`; current (V3) open items are in `design-system.md` §6. All brand choices stay **provisional** until NVHC approves them.

| ID | Question | Owner | Related | Blocks |
|---|---|---|---|---|
| DS-1 | **Official logo files** (vector SVG or EPS) and usage rules (clear space, minimum size, versions for dark backgrounds). The website PNG is only 256×102 px. Since 30 Nov 2026 the website logo is used unaltered in the header and footer (light panel on dark), replacing the temporary text wordmark (safeguard S-2). Vector files and rules still needed for launch. | NVHC | D-N9 | Final header and footer branding |
| DS-2 | Does the **RFP's logo artwork** match the website logo? It isn't included in our requirements brief. | Team, then NVHC | D-N9 | Final logo choice |
| DS-3 | **Brand colours and fonts:** confirm, replace or adjust the provisional palette and fonts. *(Now V2 palette + Plus Jakarta Sans / Public Sans, R-16; still provisional.)* | NVHC | D-N9 | Final tokens (provisional tokens may be used meanwhile) |
| DS-4 | **Photography:** existing NVHC photo library and licensing, or approval of a stock or illustration approach. *(Interim: original abstract SVG hero art, no third-party assets.)* | NVHC | [R 10] | Hero and section imagery |
| DS-5 | **Icon set:** approve an open-source SVG set; its licence must be disclosed. *(Interim: four original hand-drawn service icons; no licence dependency.)* | Team | [R 8] | Icon implementation |
| DS-6 | **Demo-data label colour** (purple, deliberately off-brand): confirm | Team | — | Demo label styling |
| DS-7 | Is the current site's **orange accent #CF5F2B** part of NVHC's identity? It isn't used in the provisional system. | NVHC | D-N9 | Final palette |
| DS-8 | **Homepage copy** (H1, section headings, donate message) is provisional and needs NVHC's tone and a Spanish review | NVHC | [R 16], D-N11 | Final homepage copy |

## 4. Implementation blockers and notes (25 Nov 2026)

| ID | Item | Status |
|---|---|---|
| B-1 | **MariaDB compatibility test (R-15 safeguard 1).** Ran `tests/mariadb-compat.sh` on 25 Nov 2026 against **MariaDB 11.4.5** (user-space, 127.0.0.1:3307, `utf8mb4_unicode_ci`): `tests/relationships.php` **29/29 pass** (create, update, trash, delete, lookups, sanitising, permissions); seed CSV import OK; **13 finder cases return identical counts and order** to SQLite; export round trip lossless; `demo remove` verified. **Limitations vs production:** MariaDB is not MySQL 8 (production engine at InMotion still unknown, D-T10); MySQL 8 defaults to `utf8mb4_0900_ai_ci` and stricter `sql_mode`, so re-run the harness on the real staging DB; the throwaway site had no Astra/Elementor (Elementor pages not tested on MariaDB); demo-volume data only, no performance test. | **Resolved for MariaDB** (re-run on staging MySQL before launch). |
| B-2 | Main appointments phone **800.787.2568** used in the demo (setting `main_phone`) | Verified from the header of https://www.nevadahealthcenters.org/ on 25 Nov 2026 |
| B-4 | `wp nvhc demo remove` on MySQL/MariaDB | Now **refuses** unless `--skip-db-backup` confirms a database dump exists (it can only dump SQLite itself). Tested both branches on 25 Nov. |
| B-5 | `nvhc.zeal.ninja` already publicly routed to the dev server (:8080) by the edge proxy (found 26 Nov) | Open: see DEP-2, DEP-6 |
| B-6 | Mixed content over HTTPS (`http://` asset URLs) because TLS ends at the edge | **Open: deployment blocker**, fix in `deployment-checklist.md` §3.2 (needs approval) |
| B-7 | Admin login redirect loop over HTTPS (same cause as B-6) | **Open: deployment blocker** |
| B-8 | No auto-start after a container restart | Open: DEP-3 |
| B-9 | `logs/server.log` grows without rotation (about 11 MB on 26 Nov) | Open: DEP-4 |
| B-3 | MyChart, Careers and online-donation URLs | Left empty (links hidden / pending note) until verified URLs are supplied (D-N8, D-N16, D-N14) |

## 4b. Deployment decisions for `nvhc.zeal.ninja` (team, open)

| ID | Decision | Recommendation (see `deployment-checklist.md` §1) |
|---|---|---|
| DEP-1 | Serving option: A = edge → PHP dev server :8080 (current); B = Apache vhost (needs sysadmin) | A for the demo |
| DEP-2 | Restrict `/wp-admin` and login (or the whole site) at the edge? | Restrict admin if the edge supports it; rotate the admin password regardless |
| DEP-3 | Auto-start via cron `@reboot` | Yes, with approval |
| DEP-4 | Log rotation for `logs/` | Yes, with approval |
| DEP-5 | Keep noindex, the demo banner and labelled demo data on the public demo | Yes |
| DEP-6 | Who receives the public URL (links to D-T1) | Decide before sharing |

## 5. Resolved

| ID | Decision | Outcome | Date |
|---|---|---|---|
| R-1 | Development environment | Remote SNA Labs only; no LocalWP sync; SQLite and PHP dev server (no sudo) | 25 Nov 2026 |
| R-2 | Demo date | **TBD.** 30 Nov is the proposal deadline only | 25 Nov 2026 |
| R-3 | Donate placement | Secondary header button, first in the mobile menu, footer donate band | 25 Nov 2026 |
| R-4 | Location finder (demo) | List-first, city/ZIP text filter, directions links; no map API or geolocation | 25 Nov 2026 |
| R-5 | Callback form (demo) | Not included; phone and MyChart only; revisit after privacy is confirmed (D-N2) | 25 Nov 2026 |
| R-6 | Demo locations and providers | Real NVHC locations with publicly verifiable details, never invented; providers fictional and labelled | 25 Nov 2026 |
| R-7 | Demo services | Family Medicine, Dental, Behavioral Health, Pharmacy only | 25 Nov 2026 |
| R-8 | Sitemap | v2 approved as the baseline | 25 Nov 2026 |
| R-9 | Existing PDFs | Not assumed to become online forms; handling decided in discovery | 25 Nov 2026 |
| R-10 | Design system | `design-system.md` (now `design-system-v1.md`, superseded by V2 under R-16) approved as the **provisional baseline and approved for development**. All brand choices (colours, fonts, logo, copy) stay **provisional pending NVHC approval** (DS-1 to DS-8 remain open). Implementation safeguards S-1 to S-3 are recorded in `design-system-v1.md` §0. | 25 Nov 2026 |
| R-11 | D-T4: field storage | **Native WordPress fields** (`register_post_meta()` + meta boxes); **no ACF**. Recommendation adopted unchanged. | 25 Nov 2026 |
| R-12 | Git workflow | Work on a **separate feature branch** created from the baseline (`main` @ `522dcab`); **`main` stays stable**. **Milestone commits only after the user reviews and approves each milestone**; nothing is committed without that approval. | 25 Nov 2026 |
| R-13 | IP-1: automated browser testing (raised in `implementation-plan.md` §0) | **Approved:** install Playwright and axe **locally in the project only, never globally**. Dependency manifests and lockfiles (`package.json`, `package-lock.json`) are **tracked in git**; browser binaries and generated test artefacts (reports, results, screenshots, traces) are **excluded**. Installation happens only after the M0 review. | 25 Nov 2026 |
| R-14 | IP-2: site-settings storage (raised in `implementation-plan.md` §0) | **Approved:** use the **WordPress Settings API** for the configurable main phone number and the MyChart, Careers and Donate URLs, with validation, sanitising and output escaping. Empty values hide the related link; no invented URLs. | 25 Nov 2026 |
| R-15 | Implementation plan | `implementation-plan.md` **approved** subject to R-11 to R-14 and these safeguards: (1) **during M2, test relationship storage on both SQLite and MySQL** (create, update, delete, lookup); (2) **no unverified real location information**; (3) **D-T7, D-T2 and D-T1 stay unresolved**; (4) the 6.5–7.5 working-day estimate is **never a reason to reduce accessibility or QA scope**. Work proceeds one milestone at a time with an approval gate after each. | 25 Nov 2026 |
| R-16 | Design System V2 "High Desert" | Team decision (25 Nov 2026): adopt V2 as the **provisional** design baseline, **pending NVHC approval**. Original palette (pine/ink, Nevada gold, desert terracotta; white, linen and mist sections), welcoming dark-pine hero, pill buttons, soft shadows. **Plus Jakarta Sans** (headings/UI) + **Public Sans** (body), self-hosted after licence and source verification (S-3; both SIL OFL 1.1; see `themes/nvhc/assets/fonts/README.md`). Apollo Hospitals used as an aesthetic reference only; nothing copied. **V1 (R-10) kept as history** in `design-system-v1.md`. Functionality, content model, finders and accessibility unchanged; all suites re-run and passing. |
| R-17 | D-T9: requirements PDF | Added to `.gitignore` (27 Nov 2026); **not committed**, no git history. |
| R-18 | Deployment decisions (27 Nov 2026) | DEP-1: keep the PHP dev server for this temporary demo · DEP-2: site public, **admin/login restricted at the proxy** once the access method is confirmed · DEP-3: safe auto-start · DEP-4: log rotation · DEP-5: keep demo banner, demo data, noindex · DEP-6: URL for the team and approved evaluators only · HTTPS fix approved, trusting **only verified** proxy addresses. Results in `deployment-checklist.md` §10. |
