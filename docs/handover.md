# NVHC Website Demo: Handover (25 Nov 2026)

**Branch:** `feature/phase3-build`, 16 commits ahead of `main`. **Not merged**; `main` stays at `522dcab` until review.
**Demo URL:** http://localhost:8080 (through VS Code port forwarding from the SNA Labs host). **Also already publicly routed** at `https://nvhc.zeal.ninja` (the edge proxy forwards to the dev server on :8080), but over HTTPS it currently has **mixed content and an admin login loop** (B-6, B-7). See `docs/deployment-checklist.md` and `docs/handover-status.md`. Admin: `/wp-admin/`; credentials are in `.admin-credentials` (mode 600, not in git).
**Status:** working demo with **Design System V3 "Sierra Editorial"** (`design-system.md`, 27 Nov 2026; V2 in `design-system-v2.md`, V1 in `design-system-v1.md`). Design, copy and demo data are **provisional, pending NVHC approval**. Current status and pending items: `handover-status.md`; deployment results: `deployment-checklist.md` §10.

## 1. Completed features
| Area | What works (tested) |
|---|---|
| Child theme `nvhc` (Astra 4.14.3) | **Design System V2** tokens (pine/ink, Nevada gold, terracotta; white/linen/mist sections); **self-hosted Plus Jakarta Sans + Public Sans** (OFL, licence and source verified); welcoming dark-pine home hero with an original abstract SVG visual (interim until NVHC photography, DS-4); service cards with original tinted line icons; pill buttons, soft shadows; text wordmark (no logo artwork); Astra header, footer and title banners replaced through Astra's own filters |
| Header and navigation | Desktop and mobile header; utility row; Donate (secondary) and Request an Appointment (primary) buttons; dropdowns open on click/Enter and close with Esc; mobile menu with Donate first and focus kept inside; works without JS |
| Global components | Site alert banner (dismissible unless critical); breadcrumbs; footer with donate band; Español entry point |
| Content model `nvhc-core` | Providers, Locations, Services, Site alerts; native fields with validation; relationships entered once (one row per link) with cleanup on delete; capabilities for admins and editors; NVHC settings page (Settings API) |
| Finders | Provider finder (name, service, specialty, location, language, age group, accepting new patients, telehealth) and list-first location finder (city/ZIP text, type, service, day); URL-based filters, chips, pagination, live result count; no-JS; results first on phones |
| Detail pages | Provider, location and service pages with automatic "providers here" / "where to get it" lists; verified-only location data with source and date; demo label on every fictional provider |
| Search and 404 | Searches pages, providers, locations and services; health-term synonyms promote top tasks; no-results guidance; helpful 404 |
| Editorial pages (Elementor, classic widgets) | Home (approved section order), About, Donate, Insurance & Payment; plus Sliding-Fee, Request an Appointment (phone and MyChart only, **no form**), Contact, Accessibility Statement, Español |
| Data tools (WP-CLI) | `wp nvhc import/export` (validated CSV, dry-run, idempotent, lossless round trip); `wp nvhc demo status/remove` (backs up, removes all flagged demo data, verifies) |
| Hardening | No user enumeration (REST, `?author=`), XML-RPC refused, no version disclosure; DB outside the web root; malformed Host headers rejected |
| Spanish (prep only) | 273 strings translation-ready (`.pot`); `lang` markup on Spanish content. **No translation tool** (D-T2 open) |

## 2. Demo URLs (prefix `http://localhost:8080`)
- **Pages:**
  - `/` (Home)
  - `/about/`
  - `/donate/`
  - `/insurance-payment/`
  - `/insurance-payment/sliding-fee-discount/`
  - `/request-an-appointment/`
  - `/contact-us/`
  - `/accessibility-statement/`
  - `/espanol/`
- **Finders and hubs:**
  - `/providers/`
  - `/locations/`
  - `/services/`
- **Providers (fictional):**
  - `/providers/avery-sample/`
  - `/providers/casey-sample/`
  - `/providers/drew-sample/`
  - `/providers/jordan-sample/`
  - `/providers/morgan-sample/`
  - `/providers/quinn-sample/`
  - `/providers/reese-sample/`
  - `/providers/riley-sample/`
  - `/providers/skyler-sample/`
  - `/providers/taylor-sample/`
- **Locations:**
  - `/locations/carlin-community-health-center/`
  - `/locations/elko-family-medical-dental-center/`
  - `/locations/henderson-family-health-center/`
  - `/locations/nellis-family-medical-center/`
  - `/locations/north-las-vegas-family-health/`
  - `/locations/ronald-mcdonald-care-mobile/`
  - `/locations/wic-cambridge/`
- **Services:**
  - `/services/behavioral-health/`
  - `/services/dental/`
  - `/services/family-medicine/`
  - `/services/pharmacy/`
- **Useful demo states:**
  - `/providers/?language%5B%5D=spanish&accepting=1`
  - `/locations/?where=N.+Las+Vegas`
  - `/locations/?where=zzz` (empty state)
  - `/?s=dentist` (synonyms)
  - `/no-such-page/` (404)

## 3. Test results (26 Nov 2026, all passing)
| Suite | Result |
|---|---|
| `tests/demo-review.mjs` (URL list from `scripts/list-demo-urls.sh` → `tests/demo-urls.txt`): 36 URLs × desktop/mobile | **No problems** (status, JS errors, failed requests, images, overflow, H1, IDs, anchors, unnamed controls, 39 internal links) |
| `npm run test:a11y` (Playwright + axe) | **119/119**: header single row 1024–1440 px + compact search behaviour; responsive checks at 1440/1024/768/390; axe WCAG 2.x A/AA (21 pages × 2 sizes); 78 rendered default/hover/focus states; 320 px reflow; keyboard and Esc; no-JS finders; focus visibility; Spanish-length text; brand-colour regression; performance budgets |
| `tests/finder-workflows.mjs` (JS on, desktop + phone) | **26/26**: home tile → location finder → city/type filters → chip removal → ZIP → location → provider (demo label) → appointment (phone path, no form); provider filters + empty-state recovery; services hub → filtered locations; search synonym → top task |
| `tests/security.sh` | **23/23** |
| `tests/relationships.php` | **29/29 on SQLite and on MariaDB 11.4.5** (`tests/mariadb-compat.sh`); finder results identical on both |
| Performance (local dev server, mobile; indicative) | LCP about 0.1–0.35 s; CLS ≤ 0.029; Home about 730 KB / 26 requests; finders about 490 KB / 12 requests (incl. about 95 KB self-hosted fonts); 0 third-party hosts |
| PHP error log during all runs | Clean (only WP-CLI "broken pipe" notices from piped CLI commands) |

**Known limitations:**
- **Not claimed:** full WCAG 2.1 AA conformance. Still needed: a manual screen-reader pass (NVDA/VoiceOver), Safari/iOS testing, and a formal report.
- **Dev server only:** PHP built-in server reachable from the lab network and VS Code. No HTTPS, CDN or caching. Production needs web-server rules (deny `readme.html`/`license.txt`/`xmlrpc.php`, security headers), backups and monitoring.
- **MariaDB, not MySQL 8:** compatibility tested on MariaDB 11.4.5. Re-run `tests/mariadb-compat.sh`-equivalent checks on the real staging database. Elementor pages weren't tested on MariaDB.
- **No GD/Imagick on this host:** no image thumbnails; the demo uses no photos.
- **Spanish:** an entry page only; the site isn't translated (D-T2).
- **Search:** synonyms only; no misspelling tolerance (production D-T5).
- **Finders:** no map, geolocation or distance sorting (by decision, D-T3).

## 4. Demo data and unverified information
Everything seeded is flagged `_nvhc_demo_data` and can be removed with `tools/wp --path=wordpress nvhc demo remove --yes`.

| Item | Status |
|---|---|
| **10 providers ("… Sample")** | **Fictional**, labelled on every card and profile (EN/ES); initials avatars; generic bios |
| **7 locations** | Real names, addresses and listed services from nevadahealthcenters.org Northern/Southern Nevada, WIC and Ronald McDonald Care Mobile pages (checked 25 Nov 2026; source on each page). **Provisional selection, D-T7 open; needs human verification.** Phones and hours **blank** (not on source pages), shown as "Call our main line" / "Call for hours" |
| Main appointments phone 800.787.2568 | From the nevadahealthcenters.org header, 25 Nov 2026 |
| Facts (since 1977; 20 centers, 5 mobile programs, 7 WIC offices; FQHC; insurance list; sliding fee; mobile programme names) | From the RFP brief |
| 4 service pages | Generic demo copy ("pending NVHC content review") |
| Home/About/Donate/Insurance/Spanish copy | Provisional; needs NVHC tone and Spanish human review (DS-8, D-N11) |
| Demo alert banner | "This is a demonstration website…" (flagged) |
| MyChart, Careers, online-donation URLs | **Empty by design.** Patient Portal and Careers links/cards are hidden (no placeholder wording) until NVHC confirms official URLs; Donate page shows a demo note for the Raiser's Edge link |
| Colours, wordmark, layout | Provisional design system; not NVHC brand standards (DS-1 to DS-8) |

## 4b. Responsive header and final screenshots
- **Header:**
  - **≥ 1200 px:** wordmark, language switcher, inline search, Donate and Request an Appointment on one row.
  - **1024–1199 px:** the same row, with search collapsed into a **Search** button that opens a right-aligned panel. The panel focuses its field, closes with Esc, and moves nothing else; without JS the inline search stays.
  - **< 1024 px:** compact mobile header (Español, Search, Menu) with a full-width Request an Appointment button.
- **Final screenshots** (`tests/artifacts/`, git-ignored, regenerate with the commands in §5):
  - `final/home-{1440,1200,1024,768,390}.png` (full homepage)
  - `final/header-{1440,1200,1024,768,390}.png` and `final/header-1024-search-open.png`
  - `final/{provider-finder,location-elko,services-hub,request-appointment}-1280.png`
  - `demo/`: 26 desktop/mobile page screenshots + walkthrough video
  - `demo-v1/`: the earlier V1 look, for comparison
  - `review/`: full-page screenshot of every URL at both sizes

## 5. Restart steps (if the SSH session disconnects)
The server runs detached (its own session), so **an SSH disconnect does not stop it**. A **container restart does stop it**: there's no auto-start yet (DEP-3), and that happened on 25 Nov at about 20:03 UTC. You only need these steps after a host or container restart, or if the site doesn't load:

1. Reconnect VS Code (Remote-SSH) to the SNA Labs host and open the `~/nvhc-website` folder.
2. In a terminal:
   ```bash
   cd ~/nvhc-website
   scripts/serve.sh status          # "Running (pid …)" means nothing to do
   scripts/serve.sh start           # if "Not running" (a stale PID file is handled)
   curl -s -o /dev/null -w '%{http_code}\n' -H 'Host: localhost:8080' http://127.0.0.1:8080/   # expect 200
   ```
3. In VS Code's **Ports** panel, make sure **8080** is forwarded (add it with "Forward a Port" if missing), then open **http://localhost:8080**.
4. If Elementor pages look unstyled (sections run edge to edge), run this and reload:
   ```bash
   tools/wp --path=wordpress elementor flush-css
   ```
5. To check health:
   ```bash
   scripts/serve.sh log                    # server log
   tail logs/wp-debug.log                  # PHP log
   npm run test:a11y                       # browser + accessibility + responsive checks
   PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/finder-workflows.mjs
   scripts/list-demo-urls.sh && PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/demo-review.mjs
   tests/security.sh
   ```
6. If something broke, restore the last database backup with the server stopped:
   ```bash
   scripts/serve.sh stop
   php -r '$s=new SQLite3($argv[1],SQLITE3_OPEN_READONLY); $d=new SQLite3("data/nvhc.sqlite"); var_dump($s->backup($d), $d->querySingle("PRAGMA integrity_check"));' backups/<file>.sqlite
   scripts/serve.sh start
   tools/wp --path=wordpress elementor flush-css
   ```
   Latest verified backup: `backups/nvhc-pre-final-review-commit-*.sqlite`.

MariaDB isn't needed for the demo. `tests/mariadb-compat.sh stop` stops it if it was started.

## 6. Open decisions (see `open-decisions.md`)
- **D-T1:** demo date and viewing method
- **D-T2:** translation tool
- **D-T7:** location selection and verification
- **D-T9:** whether to commit the requirements PDF (currently untracked)
- **NVHC items:**
  - brand and logo (D-N9, DS-1 to DS-8)
  - appointment and privacy rules for any form (D-N2)
  - MyChart, Careers and donation URLs (D-N8, D-N16, D-N14)
  - service list (D-N3)
  - legal notices (D-N12)
  - 18 Nov Q&A (D-N15)
