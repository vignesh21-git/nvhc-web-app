# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this repo is

Working folder for Fat Elephant's proposal and build for the **Nevada Health Centers (NVHC) website redesign** on WordPress. `NVHC_Website_Requirements_FatElephant.pdf` is the requirements brief, compiled from the client's RFP and vendor Q&A. Treat it as the source of truth for scope. It cites `[RFP x]` and `[Q&A]` references; keep those citations when writing proposal or design material.

The **proposal** is due 30 Nov 2026, 5 pm PT. The **demo date is TBD**: it is not confirmed, so don't treat 30 Nov as the demo deadline. Development happens only in this SNA Labs environment; there is no sync with LocalWP. The approved planning documents are in `docs/`: IA, technical architecture, roadmap and open decisions. Read them before building anything. **No sudo** is available, so don't run `apt` or `sudo` commands.

## Layout

| Path | What it is |
|---|---|
| `astra/`, `wp-content/plugins/elementor/` | **Pristine backups** of Astra 4.14.3 and Elementor 4.4.2 (free). **Never modify them.** `sha256sum --quiet -c originals.sha256` verifies them. They are not tracked by git. |
| `wordpress/` | WordPress 7.1.5. Its Astra and Elementor are *copies* of the backups. Git tracks only `wp-content/themes/nvhc/` (child theme) and `wp-content/plugins/nvhc-core/`. |
| `data/nvhc.sqlite` | The database, through the SQLite Database Integration plugin (`wordpress/wp-content/db.php` drop-in). It is **deliberately kept outside the web root**: the PHP dev server ignores `.htaccess` and would serve it. |
| `tools/wp` | WP-CLI 2.12.0. It is not on PATH. |
| `logs/` | `server.log` and `wp-debug.log` (`WP_DEBUG_LOG`, display off). |
| `.admin-credentials` | Admin login (mode 600, ignored by git). |

Put NVHC-specific work only in the child theme (`Template: astra`) and the `nvhc-core` plugin. The RFP requires disclosing every theme and plugin, and the site must be portable.

## Commands

```bash
scripts/serve.sh start|stop|restart|status|log   # runs `wp server` on 0.0.0.0:8080, 4 workers, php-dev.ini
tools/wp --path=wordpress <command>              # WP-CLI
php -l path/to/file.php                          # lint
php scripts/db-backup.php <label>                # WAL-safe DB backup (SQLite online backup API) + integrity check; never `cp` the live DB
npm run test:a11y                                # Playwright + axe browser suite (project-local; browsers in tools/ms-playwright)
PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/finder-workflows.mjs   # end-to-end patient workflows (JS on)
scripts/list-demo-urls.sh && PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/demo-review.mjs   # every public URL x 2 viewports
tests/security.sh                                # HTTP-level security checks
tools/wp --path=wordpress eval-file tests/relationships.php   # relationship/sanitising/permission tests
tools/wp --path=wordpress nvhc import|export|demo ...         # CSV data tools (see plugin README / implementation-plan §6)
tools/wp --path=wordpress eval-file scripts/seed-pages.php    # (re)seed demo pages, menus, main phone setting
tests/mariadb-compat.sh [stop]                   # MariaDB 11.4 compat run (user-space, 127.0.0.1:3307, throwaway WP in tools/mariadb/)
```

**Public routing (found 26 Nov 2026):** the shared edge proxy already serves `https://nvhc.zeal.ninja` from this dev server (:8080), terminating TLS at the edge. Until the `wp-config.php` HTTPS fix in `docs/deployment-checklist.md` §3.2 is approved and applied, HTTPS pages contain `http://` asset URLs and `/wp-login.php` loops. Don't change hosting, DNS, SSL or proxy settings without approval. After a **container** restart the server must be started manually (`scripts/serve.sh start`).

To preview, VS Code forwards port 8080 (configured in `.vscode/settings.json`), so the site opens at `http://localhost:8080` in the Windows browser. **URLs follow the request's Host header:** `wp-config.php` sets `WP_HOME` dynamically and rejects malformed hosts with a 400. When testing with curl, send `-H 'Host: localhost:8080'`.

## Environment constraints

- **No GD/Imagick.** Uploads through the media library work but produce no thumbnail sizes. `wp media import` fails, so upload images already sized (WebP).
- WP-CLI runs without `php-dev.ini`, so it reports a 2M upload limit. The web server runs with 64M.
- SQLite reports *matched* rows as affected (for example in `wp elementor replace-urls`), so don't read row counts as changes.
- Elementor editor load and save, front-end rendering, CSS generation and revisions were verified on SQLite on 25 Nov 2026.
- SQLite runs in **WAL mode**: copying `data/nvhc.sqlite` alone can miss recent writes. Use `scripts/db-backup.php`.
- `wp db export` / `wp db query` don't work on SQLite.
- After changing Elementor data or kit settings from code/CLI, run `tools/wp --path=wordpress elementor flush-css` and load the affected pages (or use `scripts/seed-pages.php`, which regenerates CSS). Otherwise pages can link to a missing `uploads/elementor/css/post-N.css` and containers render unstyled.

## Astra architecture (for child-theme work)

- `astra/functions.php` defines the `ASTRA_THEME_*` constants and `require_once`s everything under `inc/`. The main subsystems are:
  - `inc/core/`: options, enqueueing and hooks
  - `inc/customizer/`: Customizer settings, stored in the single `astra-settings` option
  - `inc/builder/` with `template-parts/header|footer/builder/`: header/footer builder
  - `inc/dynamic-css/`: CSS generated from settings
  - `inc/compatibility/`: Elementor, Gutenberg, Yoast, Gravity Forms and others
- Templates are thin. `page.php`, `single.php` and the others call action hooks defined in `inc/core/theme-hooks.php`, such as `astra_header`, `astra_content_before`, `astra_content_loop`, `astra_entry_content_before` and `astra_footer`. Hook into these from the child theme instead of copying templates.
- To read a theme option, use `astra_get_option( $key )` from `inc/core/common-functions.php`.
- Elementor integration lives in `inc/compatibility/class-astra-elementor.php` (and `-pro`). Per-page layout overrides are in `inc/metabox/`.

## Requirements that drive implementation decisions

These come from the PDF. Read the relevant section before designing a feature.

- **Content model:** custom post types for Providers (~100), Locations (32: 20 health centers, 5 mobile programs, 7 WIC offices), Services, and News (184). Provider, service and location relationships must be entered once, with no duplicate data entry. Marketing staff must be able to edit, bulk import and bulk export them without a developer.
- **Finders and search:**
  - Provider finder: filter by specialty, location, language, age group, accepting-new-patients and telehealth.
  - Location finder: filter by geography/geolocation, service, type, hours and appointment.
  - Site-wide search: must tolerate misspellings and health terms, and show guidance when there are no results.
- **Forms:** staff must be able to build forms. Assume no PHI in base scope, and add controls that prevent PHI from being collected.
- **Language:** English plus Spanish. Automated translation is acceptable. Disclose anything that can't be translated.
- **Accessibility:** WCAG 2.1 AA (2.2 AA where feasible), tested both automatically and manually. An overlay widget alone does not satisfy this.
- **Integrations:** link out (not integrate) for MyChart, scheduling and recruiting, and make those links staff-configurable. Raiser's Edge donations: link or embed. Also GA4, GTM and Search Console, with no PHI in analytics.
- **SEO:** preserve URLs and set up 301 redirects. The canonical domain is `nvhealthcenters.org`.
- **Environments:** separate dev, staging and production. InMotion Hosting is preferred.
- **Key dates:** proposal due 30 Nov 2026, 5 pm PT. Launch 3 May 2027. Final acceptance 21 May 2027.
