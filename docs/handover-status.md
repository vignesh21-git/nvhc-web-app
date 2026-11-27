# NVHC Demo: Handover Status

**As of:** 26 Nov 2026, about 03:30 UTC · **Branch:** `feature/phase3-build` @ `1def6dc` (16 commits ahead of `main`; `main` = `522dcab`, untouched) · **Not merged · No production deployment.**
Full details: `docs/handover.md`. Tomorrow's procedure: `docs/deployment-checklist.md`. Decisions: `docs/open-decisions.md`.

## 1. Ready
| Area | Status |
|---|---|
| Build (M1–M9, Design System V2 and final refinements) | Complete and committed: child theme `nvhc`, plugin `nvhc-core`, 36 public demo URLs, finders, search, editorial pages, hardening, demo-data tooling |
| Tests (last full run 26 Nov) | `tests/a11y.mjs` **119/119** · `tests/finder-workflows.mjs` **26/26** · `tests/demo-review.mjs` 36 URLs × 2 sizes **no problems** · `tests/security.sh` **23/23** · `tests/relationships.php` **29/29** (SQLite; also MariaDB 11.4.5 on 25 Nov) · PHP log clean |
| Restart and persistence | Tested 26 Nov: stop/start keeps all data and settings identical; pages, fonts and Elementor CSS 200; DB integrity ok |
| Backups | Latest verified: `backups/nvhc-pre-restart-test-*.sqlite` (single-file copies; `scripts/db-backup.php`). Originals: 4,465 files unchanged (`originals.sha256`); installed Astra/Elementor identical; WP core and plugin checksums pass |
| Git protection | Ignored and never committed: `data/` (DB, WAL, SHM), `backups/`, `.admin-credentials`, `logs/`, `wordpress/wp-config.php`, uploads, the Astra/Elementor copies and originals, `tests/artifacts/` (screenshots, video, results), `tools/` (WP-CLI, browsers, MariaDB, font archives), `node_modules/` |
| Docs | Updated: `CLAUDE.md`, `handover.md`, `open-decisions.md` (deployment items), new `deployment-checklist.md` and this file. **Uncommitted** (awaiting approval) |

## 2. Found during today's checks (26 Nov)
| ID | Finding | Impact | Plan |
|---|---|---|---|
| B-5 | **`https://nvhc.zeal.ninja` is already publicly live.** The edge proxy routes it to the PHP dev server on :8080 | Anyone with the URL can view the demo (noindex is on; hardening verified publicly) | Decide audience and access (DEP-2, DEP-6) |
| B-6 | **Mixed content over HTTPS:** pages emit `http://nvhc.zeal.ninja/...` asset URLs (61 on Home) | Browsers likely block CSS/JS, so the public site looks unstyled | Checklist §3.2: trust `X-Forwarded-Proto` from the edge in `wp-config.php` (needs approval) |
| B-7 | **Admin login loop** on `https://nvhc.zeal.ninja/wp-login.php` (302 → itself) | Admin can't log in via the domain (local login works) | Same fix as B-6 |
| B-8 | **No auto-start** after a container restart (cron available, not configured) | Site down until someone runs `scripts/serve.sh start` | DEP-3 (`@reboot` cron, needs approval) |
| B-9 | **`logs/server.log` about 11 MB and growing** (dev-server "Failed to poll event" noise) | Disk use over days | DEP-4 log rotation |
| B-10 | **Requirements PDF untracked but not git-ignored** | `git add -A` would commit a client-internal document | D-T9 (your decision) |

## 3. Pending: approvals and decisions (nothing invented)
- **Your approval:**
  - commit today's doc updates
  - DEP-1 to DEP-6 (serving option, public access restriction, auto-start, log rotation, keep demo data/noindex, audience)
  - the `wp-config.php` HTTPS change
  - D-T9 (PDF)
  - merging into `main` (not requested yet)
- **Team decisions:** D-T1 (demo date and audience), D-T2 (translation tool), D-T7 (location selection and human verification).
- **NVHC:**
  - V2 brand and fonts approval (DS-3)
  - logo (DS-1), photography (DS-4)
  - MyChart, Careers and donation URLs (D-N8, D-N16, D-N14)
  - appointment and privacy rules for any form (D-N2)
  - service list (D-N3), legal notices (D-N12)
  - 18 Nov Q&A (D-N15)
  - provider data (D-N10)
- **Testing still to do:** manual screen-reader pass, Safari/iOS, MySQL 8 staging.

## 4. Tomorrow (27 Nov), in order
1. Get decisions on **DEP-1 to DEP-6** and approval for the `wp-config.php` HTTPS change and today's doc commit.
2. Pre-deployment: `git status`, `php scripts/db-backup.php pre-deploy`, the originals and checksum checks, the local test baseline (checklist §2).
3. Confirm the edge headers and IPs (§3.1), apply the HTTPS block (§3.2), flush Elementor CSS, `scripts/serve.sh restart`.
4. Verify: `curl -s https://nvhc.zeal.ninja/ | grep -c 'http://nvhc.zeal.ninja'` gives `0`; login returns 200; admin and Elementor open.
5. Rotate the admin password; optionally enable auto-start and log rotation (DEP-3, DEP-4).
6. Run all suites against `BASE=https://nvhc.zeal.ninja`, then the manual browser and phone checks (§7).
7. `php scripts/db-backup.php post-deploy`, update this file, and only then share the URL (D-T1).
