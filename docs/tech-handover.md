# NVHC Website: Tech Team Handover (27 Nov 2026)

This guide is for engineers taking over the NVHC WordPress demo. It covers getting a working copy running, where things live, how to test, and what is still open.

- **Repository:** `git@git.selfmade.ninja:ks.ganesh97/nvhc-website.git`
- **Branch:** `main`. It holds all the work: the former `feature/phase3-build` branch was fast-forwarded into `main` on 29 Nov 2026 and removed, so there is one branch. For new work, branch from `main` and review through a merge request.
- **Read first:**
  - `CLAUDE.md`: repo rules and environment notes
  - `docs/handover-status.md`: current status and pending items
  - `docs/technical-architecture.md`
  - `docs/design-system.md`: the V3 "Sierra Editorial" design system, current
- **Scope source:** `NVHC_Website_Requirements_FatElephant.pdf`. It is client-internal, deliberately **not in git** (D-T9), and shared separately.

## 1. What is in git and what is not

Git tracks only Fat Elephant's own work.

| In git | Not in git: where to get it |
|---|---|
| `wordpress/wp-content/themes/nvhc/`: Astra child theme (templates, V3 CSS, fonts, SVG art) | **WordPress 7.1.5** core: wordpress.org |
| `wordpress/wp-content/plugins/nvhc-core/`: CPTs, relationships, finders, search, settings, WP-CLI `nvhc` commands | **Astra 4.14.3** theme (free): wordpress.org |
| `docs/`: plans, architecture, design system, checklists | **Elementor 4.4.2** (free): wordpress.org |
| `scripts/`: dev server, DB backup, seeding, log rotation, password rotation | **SQLite Database Integration 3.1.3**: wordpress.org. Its `db.php` drop-in is copied to `wp-content/db.php` |
| `tests/`: Playwright + axe, workflows, security, relationship tests | **WP-CLI 2.12.0** phar: kept at `tools/wp` |
| `data-seed/`: CSV seed data (fictional providers, public location info) | **Database snapshot** `nvhc-handover-*.sqlite.gz`: shared privately, see §2 |
| `php-dev.ini`, `package.json`, `originals.sha256` | `wp-config.php` and `.admin-credentials`: secrets, **never shared or committed**. Create your own (§3) |

`originals.sha256` holds checksums of the untouched Astra and Elementor copies, so you can prove they haven't been modified. **Never edit Astra or Elementor.** All NVHC work goes in the child theme or `nvhc-core` (RFP disclosure and portability).

## 2. The database snapshot

The Elementor page layouts, menus, settings, demo providers and locations, and site options live in the database, not in git. A consistent, integrity-checked snapshot is provided separately as `nvhc-handover-20261127-114416.sqlite.gz` (190 KB; SHA-256 `dd289dc0c85686098cbb8814e736cb064fdedace07d9b6470a99702ef872820d`; check with `sha256sum`).

- Treat it as **confidential**. It contains the WordPress user table (password hashes and email addresses). Share it only through a private channel; **never commit it**.
- After importing it, **set your own admin password** (§3, step 6).
- There is no PHI in the database. All provider data is fictional and labelled as demonstration data.

## 3. Set up a working copy

Requirements:
- PHP 8.3 with `sqlite3` and `pdo_sqlite`
- Node 20+ (tests only)
- No MySQL needed: the demo runs on SQLite
- No GD/Imagick in the original environment, so images are uploaded pre-sized (WebP)

```bash
# 1. Code
git clone git@git.selfmade.ninja:ks.ganesh97/nvhc-website.git
cd nvhc-website
mkdir -p tools data logs backups

# 2. WP-CLI
curl -Lo tools/wp https://github.com/wp-cli/wp-cli/releases/download/v2.12.0/wp-cli-2.12.0.phar
chmod +x tools/wp

# 3. WordPress core and third-party code (exact versions)
tools/wp core download --version=7.1.5 --path=wordpress --skip-content --force
#    (git already created wordpress/wp-content/themes/nvhc and plugins/nvhc-core)
cd wordpress/wp-content
curl -LO https://downloads.wordpress.org/theme/astra.4.14.3.zip && unzip -q astra.4.14.3.zip -d themes/ && rm astra.4.14.3.zip
curl -LO https://downloads.wordpress.org/plugin/elementor.4.4.2.zip && unzip -q elementor.4.4.2.zip -d plugins/ && rm elementor.4.4.2.zip
curl -LO https://downloads.wordpress.org/plugin/sqlite-database-integration.3.1.3.zip \
  && unzip -q sqlite-database-integration.3.1.3.zip -d plugins/ && rm sqlite-database-integration.3.1.3.zip
#    SQLite drop-in (same as the original environment: only {SQLITE_PLUGIN} is filled in)
sed 's#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#g' plugins/sqlite-database-integration/db.copy > db.php
cd ../..

# 4. Database: place the snapshot OUTSIDE the web root
gunzip -c /path/to/nvhc-handover-*.sqlite.gz > data/nvhc.sqlite
chmod 600 data/nvhc.sqlite
```

**5. `wp-config.php`.** Copy `wordpress/wp-config-sample.php` to `wordpress/wp-config.php` and `chmod 600` it. Generate fresh salts (`tools/wp config shuffle-salts --path=wordpress`). Then add the dev block below above the `/* That's all, stop editing! */` line. It matches the original environment, minus the edge-proxy address, which only applies to the SNA Labs container.

```php
/* NVHC dev environment (PHP built-in server + SQLite). Dev only. */
// The SQLite DB lives OUTSIDE the web root: the PHP dev server ignores .htaccess.
define( 'DB_DIR', dirname( __DIR__ ) . '/data/' );
define( 'DB_FILE', 'nvhc.sqlite' );

// Follow the request's Host header (works behind port forwarding); reject malformed hosts.
if ( isset( $_SERVER['HTTP_HOST'] ) && ! preg_match( '/^[A-Za-z0-9.\-]+(:\d{1,5})?$/', $_SERVER['HTTP_HOST'] ) ) {
	http_response_code( 400 );
	exit( 'Bad Host header' );
}
// If you run behind a TLS-terminating proxy, trust X-Forwarded-Proto ONLY from its verified IP.
$nvhc_trusted_proxies = array( /* '10.x.x.x' */ );
if ( in_array( $_SERVER['REMOTE_ADDR'] ?? '', $nvhc_trusted_proxies, true )
	&& 'https' === strtolower( (string) ( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' ) ) ) {
	$_SERVER['HTTPS'] = 'on';
	$_SERVER['SERVER_PORT'] = 443;
}
if ( isset( $_SERVER['HTTP_HOST'] ) ) {
	$nvhc_scheme = ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] ) ? 'https' : 'http';
	define( 'WP_HOME', $nvhc_scheme . '://' . $_SERVER['HTTP_HOST'] );
	define( 'WP_SITEURL', WP_HOME );
}

define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_DEBUG_LOG', dirname( __DIR__ ) . '/logs/wp-debug.log' );
define( 'DISALLOW_FILE_EDIT', true );
define( 'AUTOMATIC_UPDATER_DISABLED', true ); // keep versions frozen for the demo
```

```bash
# 6. Your own admin password: the snapshot's admin password is NOT shared
tools/wp --path=wordpress user list --fields=ID,user_login,roles
tools/wp --path=wordpress user update <ID> --user_pass='<your password>' --skip-email

# 7. Run it
scripts/serve.sh start                          # wp server on 0.0.0.0:8080, 4 workers, php-dev.ini
tools/wp --path=wordpress elementor flush-css   # regenerate Elementor CSS (uploads/elementor is not shipped)
curl -s -o /dev/null -w '%{http_code}\n' -H 'Host: localhost:8080' http://127.0.0.1:8080/   # expect 200
# open http://localhost:8080 (admin at /wp-admin/)
```

If pages render unstyled, with sections running edge to edge, run `elementor flush-css` again and reload. To rebuild the demo pages and menus from code instead of the snapshot, run `tools/wp --path=wordpress eval-file scripts/seed-pages.php`. To reload the CSV data, run `tools/wp --path=wordpress nvhc import ...` (see `tools/wp --path=wordpress help nvhc` and `docs/implementation-plan.md` §6).

## 4. Tests (all passing on 27 Nov 2026)

```bash
npm ci && PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright npx playwright install chromium
npm run test:a11y                                    # axe WCAG 2.1/2.2 AA, responsive, Spanish-length stress
PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/finder-workflows.mjs
npm run test:motion                                  # scroll reveal, sticky header, focus, reduced motion, no-JS, CLS (motion ON)
scripts/list-demo-urls.sh && PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/demo-review.mjs
tests/security.sh                                    # user enumeration, XML-RPC, version disclosure, DB exposure
tools/wp --path=wordpress eval-file tests/relationships.php
sha256sum --quiet -c originals.sha256                # checks pristine copies at ./astra and ./wp-content/plugins/elementor
                                                     # (to use it: unzip the same vendor zips there too)
```

Back up the database with `php scripts/db-backup.php <label>` (WAL-safe; output goes to `backups/`). **Never `cp` the live SQLite file:** recent writes sit in the WAL and a plain copy can miss them.

## 5. Where things are in the code

- **Child theme `nvhc`:**
  - `functions.php`: enqueue and Astra filters
  - templates: `page.php`, `single-nvhc_*.php`, `search.php`, `404.php`
  - `assets/css/tokens.css`: design tokens
  - `assets/css/components.css`
  - `assets/css/v3.css`: V3 layer, alignment pass at the end
- **Plugin `nvhc-core`:**
  - CPTs: `nvhc_provider`, `nvhc_location`, `nvhc_service`, site alerts
  - relationships stored once, with cleanup on delete
  - provider and location finders: URL-driven filters, no-JS fallback
  - search with health-term synonyms
  - NVHC settings page: phone and the outbound MyChart, scheduling, careers and donation links
  - WP-CLI `nvhc import|export|demo`
- **Spanish (demo, D-T2 open):** `nvhc-core/includes/i18n.php`. `?lang=es|en` sets a cookie, and the WordPress locale switches to `es_ES`, which loads `themes/nvhc/languages/es_ES.*` and `plugins/nvhc-core/languages/nvhc-core-es_ES.*`. Content in Spanish lives beside the English record and falls back to English when empty: `_nvhc_es_title|excerpt|content` (the "Español" box in the editor), `<field>_es` meta (read through `nvhc_core_get()`), term meta `_nvhc_es_name`, menu item meta `_nvhc_es_title`, and `_nvhc_es_elementor_data` (same element IDs, so the CSS is shared; Elementor's element cache is bypassed for Spanish). After adding strings: run `wp i18n make-pot`, update the `.po` files (for example in Poedit), then run `wp i18n make-mo` and `wp i18n make-php` on each `languages/` folder.
- **Motion** (`assets/js/motion.js`, styles at the end of `v3.css`): scroll reveal, hero depth layers, smart sticky header (desktop), map pins, count-up, anchor smooth scroll. Only applies with JS and no reduced-motion preference (`.nvhc-motion` on `<html>`); content on screen at load is never hidden; focus reveals instantly. `a11y.mjs` and `finder-workflows.mjs` run in reduced-motion mode (resting state); `motion.mjs` tests the motion itself.
- **Elementor:** used for editorial pages only (Home, About, Donate, Insurance and Payment), with free widgets. Finders and detail pages are PHP templates.

## 6. Open items (details in `docs/handover-status.md`, `docs/open-decisions.md`, `docs/deployment-checklist.md`)

- **Not done on purpose. Each needs approval:**
  - the admin password change on the SNA Labs instance (`scripts/rotate-admin-password.sh --apply`)
  - restricting `/wp-admin` at the proxy (DEP-2)
  - any hosting, DNS, SSL or proxy change
- **B-11:** an unexplained `wp-config.php` edit on the SNA Labs container on 25 Nov 2026. It is likely platform-side. The platform owner's deploy log for 20:00–20:05 UTC is still needed.
- **Waiting on NVHC:**
  - logo, brand palette and photography (line-art hero for now)
  - MyChart, careers and donation URLs
  - the final service list
  - legal notices
  - translation tool (D-T2)
- **Production scope, not demo:**
  - typo-tolerant search
  - staging and production on InMotion
  - MySQL/MariaDB (compatibility checked with `tests/mariadb-compat.sh`)
  - GA4/GTM without PHI
  - 301 redirect map to `nvhealthcenters.org`
- **Needs human checks:**
  - Safari, iOS and Firefox, especially the native select styling
  - a screen-reader pass
  - the header at 125% browser zoom
  - the menu wrap with real Spanish labels

## 7. Rules that still apply

- No PHI anywhere: no forms collecting PHI, no PHI in analytics.
- Fictional providers stay labelled as demonstration data. Don't invent real NVHC information.
- Keep the demo banner and `noindex` until launch.
- Make changes on a feature branch from `main` and merge only after review.
