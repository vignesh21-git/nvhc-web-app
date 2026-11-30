# NVHC Demo: Handover Status

**Tech team handover (27 Nov 2026):** setup guide in `docs/tech-handover.md`; repository `git@git.selfmade.ninja:ks.ganesh97/nvhc-website.git` (single branch `main`); database snapshot shared privately, not in git.

**As of:** 27 Nov 2026 · **Branch:** `main` (single branch; `feature/phase3-build` was fast-forwarded into it on 29 Nov 2026 at the user's request and removed) · **No production deployment.**

**Related documents:**
- Full details: `docs/handover.md`
- Deployment actions and results: `docs/deployment-checklist.md` §10
- Design: `docs/design-system.md` (V3)
- Decisions: `docs/open-decisions.md`

## 1. Ready
| Area | Status |
|---|---|
| Build | M1–M9 are complete. **Design System V3 "Sierra Editorial"** (provisional) is applied site-wide: header, home, finders, detail pages, services, content pages, search, 404, footer and mobile. Commits `6835c72`, `509efa3`, `c1617f1`; editorial split sections in round 2; round 3 (forest masthead, indexed sections, link lists, finder rows, search/404) in `17c0747`, `1c40a6f`, `7f5a1f9`. |
| Functionality | Unchanged by V3: `nvhc-core`, relationships, finders (URL filters, `?pg` pagination, no-JS), search synonyms, CSV import/export, demo cleanup, admin, SEO/noindex, accessibility behaviour |
| Tests (27 Nov, local) | `a11y` **119/119** · `finder-workflows` **26/26** · `demo-review` 36 URLs × 2 **no problems** · `security.sh` **all passed** · `relationships.php` **all passed** · originals intact |
| Public HTTPS (`https://nvhc.zeal.ninja`) | Fixed and verified: 0 `http://` self-links, assets 200, login works with no loop, Dashboard and Elementor open. Only the verified edge `10.20.144.3` is trusted (§10.3). |
| Operations | Auto-start (`@reboot` plus a 5-minute watchdog) and hourly log rotation are installed in the user crontab, tested end to end and committed (`scripts/autostart.sh`, `scripts/rotate-logs.sh`; §10.5) |
| Backups | `backups/nvhc-pre-deploy-20261127-064845.sqlite`, `config-pre-deploy-20261127-064845/` (checksums OK), `nvhc-pre-v3-*.sqlite`. All are WAL-safe and integrity-checked. |
| Docs | `design-system.md` (V3; V2 moved to `design-system-v2.md`), `deployment-checklist.md` §10, `assets/fonts/README.md` (Newsreader provenance) |

## 2. Findings (27 Nov)
| ID | Finding | Status |
|---|---|---|
| B-6 / B-7 | Mixed content and the login loop over HTTPS | **Fixed** (§10.3) |
| B-8 / B-9 | No auto-start; growing `server.log` | **Fixed** (§10.5) |
| B-10 | Requirements PDF not git-ignored | **Fixed** (D-T9; git-ignored) |
| B-11 | An unknown party edited `wp-config.php` on 25 Nov at 20:03, trusting forwarded headers from anyone. This caused the login loop. | Replaced by the verified-proxy fix; the original is kept in the backup. **Investigated (§10.8):** not made by this session, any Claude session, Copilot, the editor or the shell. The edit was made 80 s after a platform re-provisioning that set up the public route, so the SNA Labs platform side is the likely source (not proven). **Ask the platform owner for the 25 Nov 20:00–20:05 UTC deploy log.** |
| B-12 | The edge proxy rate-limits bursts (HTTP 429): it affects the Elementor editor and automated test runs over the public URL | Not changeable by us. Edit through localhost; the public test failures were caused by 429s only (§10.4). |

## 3. Pending: approvals and decisions (nothing invented)
- **Your approval:**
  - **DEP-2:** the admin/login restriction at the proxy. It needs the edge owner and an access method (IP allow-list, VPN or basic auth).
  - rotate the admin password before sharing the URL. This is **prepared and tested**: run `scripts/rotate-admin-password.sh --apply` (checklist §6).
  - `chmod 600 wordpress/wp-config.php` (proposed hardening, §10.3)
  - merging into `main` (not requested)
- **Photography (DS-4), a genuine blocker for the V3 photo slots.** Unsplash's undocumented search endpoint was refused by the permission system and was not worked around. Choose one of:
  - (a) NVHC's own photos
  - (b) a purchased stock licence
  - (c) an official Unsplash or Pexels API key for licence-tracked downloads
  
  Until then the hero uses original contour-line art.
- **Team:** D-T1 (demo date and audience), D-T2 (translation tool), D-T5 (misspelling-tolerant search, production scope), D-T7 (location sign-off).
- **NVHC:**
  - V3 palette and fonts approval (DS-1, DS-3)
  - vector logo files and usage rules (S-2; the website PNG/WebP is in use since 30 Nov)
  - MyChart, Careers and donation URLs (D-N8, D-N16, D-N14)
  - appointment and privacy rules (D-N2)
  - service list (D-N3), legal notices (D-N12), Q&A (D-N15), provider data (D-N10)
- **Testing still to do:** a manual screen-reader pass, Safari/iOS, MySQL 8 staging.

**Deployment is not complete** until DEP-2 is applied and verified.
