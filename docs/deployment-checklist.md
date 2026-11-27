# Deployment Checklist: `nvhc.zeal.ninja` (NVHC demo)

**For:** the Fat Elephant team deploying the NVHC demo on 27 Nov 2026.
**Scope:** demo/evaluation site only. This is **not** NVHC production (production is a separate project: InMotion preferred [R 22], MySQL, dev/staging/prod).
**Prepared:** 26 Nov 2026, from read-only checks. **Nothing in hosting, DNS, SSL, reverse proxy or deployment configuration was changed.**

---

## 0. Verified current state (26 Nov 2026, ~03:20 UTC)

| Item | Finding |
|---|---|
| DNS | `nvhc.zeal.ninja` → `106.51.76.75` (the shared edge, same as `ksaqua.zeal.ninja`) |
| HTTPS | Edge terminates TLS with a Let's Encrypt certificate (subject `zeal.ninja`, wildcard SANs). `http://` → 301 → `https://`. curl verifies the certificate without errors. |
| Routing | **Already live:** `https://nvhc.zeal.ninja/` returns **200** with our demo. The edge forwards to this container's **PHP dev server on port 8080** (`X-Powered-By: PHP/8.3.6`, no Apache header). Edge source addresses in `logs/server.log`: `10.20.144.3`, `10.20.144.5`. |
| Indexing | `<meta name="robots" content="noindex, nofollow">` (WordPress "discourage search engines" is on) |
| Hardening (public) | `/wp-json/wp/v2/users` 404 · `/xmlrpc.php` 403 · database path 404 |
| **Blocker 1: mixed content** | Pages served over HTTPS contain **`http://nvhc.zeal.ninja/...` URLs** (61 on the homepage, including stylesheets and scripts). Browsers block insecure assets on HTTPS pages, so public visitors probably see an **unstyled site**. Cause: TLS ends at the edge, PHP sees plain HTTP, and `wp-config.php` builds `WP_HOME` from `$_SERVER['HTTPS']`. |
| **Blocker 2: admin login loop** | `https://nvhc.zeal.ninja/wp-login.php` → **302 to itself** (same root cause: WordPress doesn't know the request was HTTPS). Admin can't log in through the domain. Login via VS Code port-forward (`http://localhost:8080`) still works. |
| Restart | Tested: `scripts/serve.sh stop/start` keeps all data and settings identical; pages, fonts and Elementor CSS return 200; DB `integrity_check` = ok. **No auto-start**: after a container restart someone must run `scripts/serve.sh start` (cron is available but unused). |
| Logs | `logs/server.log` is about 11 MB and grows continuously (mostly PHP dev-server "Failed to poll event" noise). No rotation. |
| Disk | 6.7 GB free · backups 16 MB (49 entries) · test artefacts 36 MB |

---

## 1. Decisions needed before starting (team)

| # | Decision | Recommendation |
|---|---|---|
| DEP-1 | **Serving option.** **A:** keep the edge → PHP dev server (`:8080`) and fix HTTPS detection. **B:** move to an Apache vhost on this box (needs a sysadmin: root-owned `/etc/apache2`, edge must target port 80, file permissions for `www-data`). | **A for the demo** (already routed, least change). B only if the demo must run for weeks or under load. |
| DEP-2 | **Public access.** Leave the demo fully public (noindex), or restrict `/wp-admin` / `/wp-login.php` (or the whole site) at the edge, for example with Basic Auth or an IP allow-list | At least restrict wp-admin and login at the edge if the edge supports it; otherwise rotate the admin password and keep the demo banner. **Needs the edge owner.** |
| DEP-3 | **Auto-start after container restart.** Add a cron `@reboot` entry for `scripts/serve.sh start`? | Yes, with approval (cron is running). |
| DEP-4 | **Log rotation** for `logs/server.log` and `logs/wp-debug.log` | Yes: a daily cron job to truncate or rotate, keeping 7 days |
| DEP-5 | Keep **indexing off**, the **demo banner** and **all demo data** on the public demo | Yes (fictional providers and provisional locations are labelled; nothing NVHC-confirmed is implied) |
| DEP-6 | **Who can see the demo** (D-T1): share the public URL with evaluators? | Decide before announcing the URL |

---

## 2. Pre-deployment (do first)

- [ ] `cd ~/nvhc-website && git status`: clean on `feature/phase3-build` (only the untracked PDF, D-T9). **Don't merge to `main`** unless approved.
- [ ] Record the commit to deploy: `git rev-parse --short HEAD` (currently `1def6dc` plus the uncommitted docs from 26 Nov, which need commit approval).
- [ ] Database backup, verified:
  ```bash
  php scripts/db-backup.php pre-deploy
  ```
  Expect `integrity_check: ok` and matching row counts.
- [ ] Original backups: `sha256sum --quiet -c originals.sha256` (4,465 files).
- [ ] Core and plugin integrity:
  ```bash
  tools/wp --path=wordpress core verify-checksums
  tools/wp --path=wordpress plugin verify-checksums elementor sqlite-database-integration
  ```
- [ ] Baseline test run, local (must all pass):
  ```bash
  npm run test:a11y
  PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/finder-workflows.mjs
  scripts/list-demo-urls.sh && PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/demo-review.mjs
  tests/security.sh
  tools/wp --path=wordpress eval-file tests/relationships.php
  ```

---

## 3. Deployment steps: Option A (edge → PHP dev server :8080)

### 3.1 Confirm what the edge sends (before changing code)
- [ ] Confirm with the edge owner, or by a short **temporary** check, that the edge sends `X-Forwarded-Proto: https` (and `X-Forwarded-For`) and which source IPs it uses. Seen so far: `10.20.144.3`, `10.20.144.5`.
- [ ] If a temporary diagnostic is used, keep it **local-only or admin-only** and **delete it immediately**. Never leave a header dump publicly reachable.

### 3.2 HTTPS awareness in `wp-config.php` (code change, needs approval; not applied)
Proposed: insert **before** the existing `WP_HOME` block. Only trust the header from the edge addresses.
```php
// Behind the zeal.ninja edge proxy: TLS ends at the edge. Trust X-Forwarded-Proto ONLY from the edge.
$nvhc_edge = array( '10.20.144.3', '10.20.144.5' ); // confirm on deployment day (3.1)
if ( in_array( $_SERVER['REMOTE_ADDR'] ?? '', $nvhc_edge, true )
	&& 'https' === strtolower( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' ) ) {
	$_SERVER['HTTPS'] = 'on';
}
```
- [ ] If the edge does **not** send `X-Forwarded-Proto`, fallback: treat requests with `Host: nvhc.zeal.ninja` from the edge addresses as HTTPS. The edge already forces HTTPS for this name.
- [ ] Keep the dynamic `WP_HOME` logic, so `http://localhost:8080` (VS Code) keeps working. Optional: also `define( 'FORCE_SSL_ADMIN', true )` **only for** `nvhc.zeal.ninja`.
- [ ] `php -l wordpress/wp-config.php`. Note that `wp-config.php` is **git-ignored**: record the change in `docs/handover.md` instead.

### 3.3 WordPress URLs
- [ ] The stored `home`/`siteurl` (`http://localhost:8080`) are only CLI fallbacks; browser URLs follow the Host header. **Don't search-replace** the database for the demo.
- [ ] Menus and Elementor links are relative (`/donate/` etc.), so nothing to rewrite.
- [ ] After the change:
  ```bash
  tools/wp --path=wordpress elementor flush-css
  ```
  Then load `/`, `/about/`, `/donate/` and `/insurance-payment/` over the domain to regenerate CSS.

### 3.4 Restart and verify (see §6 for the full test list)
- [ ] `scripts/serve.sh restart`, then `curl -sI https://nvhc.zeal.ninja/` → 200.
- [ ] **Mixed content gone:**
  ```bash
  curl -s https://nvhc.zeal.ninja/ | grep -c 'http://nvhc.zeal.ninja'
  ```
  Expect `0`.
- [ ] **Login works:** `https://nvhc.zeal.ninja/wp-login.php` returns 200 (not a 302 loop). Log in, open Providers, and open the Elementor editor for Home.

### 3.5 Operations (if DEP-3/DEP-4 approved)
- [ ] `crontab -e`, then add:
  ```
  @reboot cd /home/ks.ganesh97/nvhc-website && scripts/serve.sh start
  ```
- [ ] Log rotation, for example a daily cron that keeps the last 5,000 lines of `logs/server.log` and copies the previous day to `logs/archive/`. Make sure `logs/` stays git-ignored.

---

## 4. Option B (Apache vhost) differences, only if DEP-1 = B
- [ ] **Sysadmin:** vhost `nvhc.zeal.ninja` → `DocumentRoot /home/ks.ganesh97/nvhc-website/wordpress`, `AllowOverride All`, `mod_rewrite` (enabled), and a WordPress `.htaccess`. The edge must forward to Apache (port 80) instead of 8080.
- [ ] Apache's PHP 8.3 has `pdo_sqlite`/`sqlite3` (verified) but **no GD** (same as now).
- [ ] Set PHP limits for Apache to match `php-dev.ini` (64M upload/post, 512M memory, 5000 input vars).
- [ ] **Permissions** (your account is in the `www-data` group):
  - `chgrp -R www-data data wordpress/wp-content/uploads`, then `chmod 2770 data` and `chmod -R g+rwX data wordpress/wp-content/uploads`.
  - The SQLite directory must be group-writable because of the WAL and SHM files.
  - Everything else should be readable by the group but not writable. `wp-config.php` should be 640 with group `www-data`.
- [ ] Add `RemoteIPHeader`/`X-Forwarded-Proto` handling (3.2 still applies). Deny `readme.html`, `license.txt` and `xmlrpc.php` in the vhost.
- [ ] Stop the dev server once Apache is verified.

---

## 5. Database persistence and backups
- [ ] The live database is `data/nvhc.sqlite` (WAL mode), **outside the web root**. Restarts don't affect it (tested 26 Nov). **Never `cp` the live file**; use `php scripts/db-backup.php <label>`.
- [ ] Backup points:
  - before deployment (`pre-deploy`)
  - after a successful deployment (`post-deploy`)
  - daily, if the demo runs more than a day (cron, with approval)
- [ ] Retention: keep the last 14 plus all `pre-*` milestone backups. Prune older ones manually (backups are git-ignored; 16 MB today).
- [ ] Off-box copy: copy the `post-deploy` backup to team storage (not into git).
- [ ] **Restore** (server stopped):
  ```bash
  scripts/serve.sh stop
  php -r '$s=new SQLite3($argv[1],SQLITE3_OPEN_READONLY); $d=new SQLite3("data/nvhc.sqlite"); var_dump($s->backup($d), $d->querySingle("PRAGMA integrity_check"));' backups/<file>.sqlite
  scripts/serve.sh start
  tools/wp --path=wordpress elementor flush-css
  ```

---

## 6. Security checklist (demo)
- [ ] Rotate the admin password before announcing the URL. **Prepared; not yet run** (it needs your go-ahead):
  ```bash
  scripts/rotate-admin-password.sh            # dry run: shows what it will do
  scripts/rotate-admin-password.sh --apply    # backs up the DB, sets a random 24-char password, ends all sessions
  ```
  - The password never appears on screen, in logs or on a command line (it is passed by environment variable). The script writes it only to `.admin-credentials` (mode 600, git-ignored). Read it there, and never paste it into chat, docs or git.
  - The apply path was tested on 27 Nov against a throwaway user and a scratch credentials file: the new password verified, and the real admin account and `.admin-credentials` were untouched.
- [ ] Keep: `DISALLOW_FILE_EDIT` on, `WP_DEBUG_DISPLAY` off, automatic updates off (frozen demo), noindex, demo banner.
- [ ] Re-run the security suite against the domain:
  ```bash
  BASE=https://nvhc.zeal.ninja HOST=nvhc.zeal.ninja tests/security.sh
  ```
  The malformed-Host check may be answered by the edge rather than WordPress; record the result either way.
- [ ] Confirm over the domain:
  - `/wp-json/wp/v2/users` → 404
  - `/xmlrpc.php` → 403
  - `/?author=1` → 404
  - no `<meta name="generator">`
  - `/../data/nvhc.sqlite` → 404
- [ ] Known exposure on the dev server: `readme.html` and `license.txt` are reachable (version disclosure). Accept for the demo, or block at the edge (DEP-2).
- [ ] **No PHI:** no forms exist. MyChart, Careers and the donation link stay hidden until NVHC confirms the URLs (D-N8, D-N16, D-N14). **Don't add placeholder URLs.**
- [ ] HSTS and security headers (CSP, X-Frame-Options, Referrer-Policy) belong at the edge. Ask the edge owner; don't change them from here.

---

## 7. Post-deployment testing (against `https://nvhc.zeal.ninja`)
- [ ] **Browser suite against the domain:**
  ```bash
  BASE=https://nvhc.zeal.ninja npm run test:a11y
  ```
  The `npm` script sets the browser path. Expect 119/119. If timing differs over the network, re-run once before investigating.
- [ ] **Journeys:**
  ```bash
  BASE=https://nvhc.zeal.ninja PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/finder-workflows.mjs
  ```
  Expect 26/26.
- [ ] **Every page:**
  ```bash
  BASE=https://nvhc.zeal.ninja PLAYWRIGHT_BROWSERS_PATH=tools/ms-playwright node tests/demo-review.mjs
  ```
  Expect no problems. This also catches failed (blocked) sub-requests, so it proves the mixed-content fix.
- [ ] **Manual browser check** (Windows Chrome/Edge, plus a phone over mobile data):
  - Home: hero, tiles, fonts loaded, no console warnings about mixed content
  - Find a Location: Henderson, then type filter, then a chip
  - Elko → provider (demo label) → Request an Appointment (phone only)
  - Español page
  - Keyboard: Tab to the skip link, open a menu with Enter, close with Esc
- [ ] **Admin:** log in over HTTPS; edit and save a provider; open the Elementor editor for Home, **don't save**, close.
- [ ] **Restart drill:** `scripts/serve.sh restart`; site back within 5 s; data unchanged (`tools/wp --path=wordpress nvhc demo status`: 10 / 7 / 4 / 1 / 9).
- [ ] `php scripts/db-backup.php post-deploy`

## 8. Rollback
1. Revert the `wp-config.php` HTTPS block (keep a copy as `wordpress/wp-config.php.pre-deploy`, which is git-ignored).
2. `scripts/serve.sh restart`.
3. If data changed unexpectedly, restore `backups/nvhc-pre-deploy-*.sqlite` (§5).
4. `tools/wp --path=wordpress elementor flush-css` and reload the Elementor pages.
5. Re-run `tests/security.sh` and `tests/demo-review.mjs` locally.

## 9. Not part of this deployment (still pending, see `open-decisions.md`)
- **NVHC:**
  - brand and fonts approval (DS-3)
  - logo (DS-1), photography (DS-4)
  - MyChart, Careers and donation URLs (D-N8, D-N16, D-N14)
  - appointment and privacy rules (D-N2)
  - service list (D-N3), legal notices (D-N12)
  - the 18 Nov Q&A (D-N15)
- **Team:**
  - D-T1: demo date and audience
  - D-T2: translation tool
  - D-T7: location sign-off
  - D-T9: resolved 27 Nov (the PDF is git-ignored and never committed)
  - DEP-1 to DEP-6 above
- **Testing:** manual screen reader, Safari/iOS, MySQL 8 staging.

---

## 10. Results: 27 Nov 2026 (actions taken under R-18)

**Summary:**
- HTTPS works end to end.
- Auto-start and log rotation are installed and tested.
- **Deployment is not complete:** DEP-2 (an admin/login restriction at the proxy) is still pending, because we have no access to the edge configuration.

### 10.1 Backups (taken first)
- **Database:** `backups/nvhc-pre-deploy-20261127-064845.sqlite`, made with the SQLite online backup API through `scripts/db-backup.php`. `integrity_check` = ok and row counts match the live database.
- **Configuration:** `backups/config-pre-deploy-20261127-064845/`, which holds `wp-config.php`, the `db.php` drop-in, `php-dev.ini`, `serve.sh`, `.vscode/settings.json`, the crontab state, the git HEAD and status, and `SHA256SUMS`. All checksums were re-verified OK.
- **Later, before the V3 work:** `nvhc-pre-v3-20261127-065934.sqlite` and `nvhc-pre-v3-reseed-20261127-070559.sqlite`.

### 10.2 Proxy verification (before any code change)
- A temporary token-gated mu-plugin logged an allow-list of headers for about 10 minutes. It was **deleted immediately** after use, along with the `mu-plugins` folder.
- **Verified edge source:** `10.20.144.3`. It sends `X-Forwarded-Proto: https`, `X-Forwarded-Host: nvhc.zeal.ninja`, `X-Forwarded-Port: 443` and `X-Real-IP`.
- `10.20.144.5` was seen only between 20:02 and 20:16 on 25 Nov and has not been seen since. It is **not trusted**: it is unverified, possibly a failover node. If it ever serves traffic, pages fall back to `http://` asset URLs (cosmetic) rather than trusting an unverified host.
- **Unexpected finding:**
  - On 25 Nov at 20:03 someone outside this workstream added a block to `wp-config.php`.
  - It trusted `X-Forwarded-Proto` from **any** client and forced `https` for the public host.
  - This caused the `/wp-login.php` redirect loop.
  - The block was replaced (see §10.3), and the original is kept in the configuration backup.

### 10.3 HTTPS fix (approved; `wp-config.php`, which git ignores)
- `HTTPS=on` and port 443 are set **only** when `REMOTE_ADDR` is in `$nvhc_trusted_proxies = array( '10.20.144.3' )` **and** `X-Forwarded-Proto` is `https`.
- `WP_HOME` and `WP_SITEURL` follow the request's Host and scheme. The malformed-Host 400 check is kept.

Verified over HTTPS:

| Check | Result |
|---|---|
| Homepage self-links | 0 `http://`, 64 `https://` |
| Stylesheets and scripts | 18 of 18 return 200 |
| `/wp-login.php` | 200 |
| Login | 302 to `/wp-admin/` with `Secure` cookies; **no loop** |
| Dashboard, provider edit, Settings, Elementor editor and preview | 200 and load in the browser, with 0 insecure (mixed-content) requests |
| Forged `X-Forwarded-Proto` from 127.0.0.1 | ignored |
| `http://localhost:8080` | unchanged |

**Further hardening: `wp-config.php` permissions (approved; applied and verified 27 Nov 2026):**
- **Before:** mode `0664`, readable by every local account, including Apache's `www-data`, which serves the container's other sites. The file's pre-fix original was `0600`; the edit tool had recreated it with the default umask (`0002`).
- **Read-only check first:**
  - NVHC is served by the PHP dev server, WP-CLI and cron, all running as the owner `ks.ganesh97`. Apache (`www-data`) does not serve NVHC.
  - The file holds the auth keys and salts.
  - `/wp-config.php` over HTTP returns 200 with an empty body (PHP runs it rather than showing it). There are no `.bak`, `~` or `.swp` copies in the web root.
- **Applied:** `chmod 600 wordpress/wp-config.php` only. No ownership change, no content change (sha256 identical before and after), no restart.
- **Verified after the change:**
  - mode `0600` (`-rw-------`), owner `ks.ganesh97:ks.ganesh97`
  - `localhost:8080` `/`, `/locations/`, `/providers/` and `/wp-login.php` return 200 from the same server process
  - `https://nvhc.zeal.ninja/` and `/wp-login.php` return 200, with 0 `http://` self-links
  - WP-CLI reads the options, `config get` works, and the salts load
  - no new errors in `wp-debug.log`
- **Note:** if the platform side recreates this file (see §10.8), re-check that the mode is still `0600`.
- No other change to the HTTPS logic is proposed. It is already minimal: one verified proxy IP, plus the `X-Forwarded-Proto` check.

### 10.4 Edge rate limiting (outside our control)
- The edge returns **HTTP 429** to bursts. The Elementor editor makes about 509 requests on load, and about 105 of them got 429 when it was loaded through the public domain.
- Under sustained automated test traffic, the 429s also hit theme CSS, JS and fonts, so pages render unstyled.
- This was reproduced on 27 Nov with response logging: 429 on `navigation.js` and webfonts.
- Normal browsing is unaffected: 0 errors across 177 responses over 10 sequential page loads.
- **Guidance:**
  - Do admin and Elementor editing through `http://localhost:8080` (VS Code port forward).
  - Ask the edge owner to raise the limit only if evaluators report problems.
- No proxy change was made.

### 10.5 Auto-start and log rotation (DEP-3, DEP-4)
- **`scripts/autostart.sh`:**
  - uses `flock`
  - is a no-op while the server is running
  - honours `logs/.maintenance` (when the flag exists the server stays stopped)
  - logs to `logs/cron.log`
- **`scripts/rotate-logs.sh`:** rotates `server.log`, `wp-debug.log` and `cron.log` when one exceeds 5 MB, using copytruncate into `logs/archive/*.gz`, and keeps 7 archives. The first run rotated an 11 MB `server.log`.
- **crontab** (user-level, no sudo): `@reboot sleep 15 && autostart.sh`, `*/5 * * * * autostart.sh`, `17 * * * * rotate-logs.sh`.
- **End-to-end test:** the server was stopped, cron restarted it after 95 s, and the public URL returned 200.
- **Committed** on `feature/phase3-build` (approved 27 Nov 2026) after a review:
  - no credentials or secrets
  - no hardcoded paths: each script resolves the project root from its own location. Only the crontab, which is not in git, holds the absolute path.
  - nothing touches the database, uploads, backups or code. The only deletion is archived `logs/archive/<log>-*.gz` files beyond the newest 7. A live log is emptied in place only after its gzip copy has succeeded (`set -e`).
  - known limitation: lines written between the gzip copy and the truncate (milliseconds) can be lost. This is acceptable for dev logs.
- **Pause or restore:** `touch logs/.maintenance` keeps the server stopped. To remove the jobs, run `crontab -e` and delete the three NVHC lines.

### 10.6 Test results
| Suite | Local (`http://localhost:8080`) | Public (`https://nvhc.zeal.ninja`) |
|---|---|---|
| `npm run test:a11y` (119) | **119/119 passed** | 99 passed. The failures were caused by edge 429s on assets (§10.4), not by the site. |
| `finder-workflows.mjs` (26) | **26/26** | **26/26** (one earlier run was interrupted by a 429) |
| `demo-review.mjs` (36 URLs × 2) | **no problems** | not run (too heavy for the edge rate limit) |
| `tests/security.sh` | **all passed** | **all passed** |
| `tests/relationships.php` | **all passed** | n/a (CLI) |

Pristine Astra and Elementor copies were re-verified with `sha256sum -c originals.sha256`: intact.

### 10.7 Still open before "deployment complete"
- **DEP-2:** restricting `/wp-admin` and `/wp-login.php` at the proxy needs the edge owner and an agreed access method (IP allow-list, VPN or basic auth). Nothing was applied at app level without approval.
- **Optional:** ask the edge owner to review the 429 threshold.

### 10.8 Investigation: who changed `wp-config.php` on 25 Nov (B-11)
These are the facts that can be established from inside the container (27 Nov 2026):

| Time (UTC, 25 Nov) | Event | Evidence |
|---|---|---|
| 19:53 | Last action of this Claude Code session before the gap. It was idle until about 20:08. | Session transcript |
| 20:01:41–44 | **Container re-provisioned:** `~/.ssh/authorized_keys`, `~/.config/code-server/essentials.yaml` and `~/init.sh` were rewritten | File mtimes |
| 20:01:44 | `~/init.sh`, the platform deploy hook that runs as root, now ends with a new NVHC block: "Start the NVHC WordPress demo after each deploy as its owning user", followed by `runuser -u ks.ganesh97 -- …/scripts/serve.sh start` | Content and mtime |
| 20:01:45 | Dev server started by that hook | `server.log` |
| 20:02–20:16 | Requests arrive from a second edge address, `10.20.144.5`, which has not been seen since | §10.2 header log |
| **20:03:04** | **`wp-config.php` edited**: the any-client `X-Forwarded-Proto` / forced-`https` block | mtime, kept in `backups/config-pre-deploy-*/` |
| 20:03:13 | Dev server restarted (new `wp server` router file in `/tmp`) | File mtime |

**Ruled out:**
- this Claude Code session. Its transcript reads that block for the first time on 27 Nov and never writes it.
- other Claude sessions: none ran on 25 Nov.
- GitHub Copilot CLI: its process logs show start-up messages only.
- VS Code editor saves: there is no local history entry for `wp-config.php`.
- the shell: there is no history entry.

**Conclusion:**
- The edit came from outside our tooling, in the same 80-second window as a platform-side re-provisioning that set up `nvhc.zeal.ninja` (deploy hook, edge route, second edge node).
- The most likely source is the SNA Labs platform operator, or an automated deploy agent that has write access to the home directory. **This is inferred, not proven.**
- The identity cannot be established from inside the container.

**Recommendations:**
1. Ask the SNA Labs platform owner for the deploy or audit log for 25 Nov 2026, 20:00–20:05 UTC, and who has write access to this home directory.
2. Ask them to tell us before changing project files in future.
3. Leave the `init.sh` hook in place. It is consistent with our cron watchdog: `serve.sh start` is a no-op when the server is already running, and `autostart.sh` checks status first.

No platform file was changed.
