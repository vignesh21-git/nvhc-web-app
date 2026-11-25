# NVHC Website: Development Roadmap

**Key dates:**
- **The proposal is due 30 Nov 2026, 5 pm PT** (1 Dec, 6:30 am IST) [R 36]. **This is not a demo date.**
- **The demo date is TBD** [A: D-T1]. The phases below are sized in working days, not tied to calendar dates, until it's confirmed.

Labels: **[R x]** confirmed requirement · **[AP]** approved proposal (25 Nov 2026) · **[P]** proposed, awaiting approval · **[A]** unresolved assumption (see `open-decisions.md`).

---

## 1. Demo scope [AP]
The demo is meant to support the three highest-weighted evaluation criteria: solution quality, UX/accessibility and technical architecture, worth 60% combined [R 35]. A "working demo" can help offset a thinner reference list (brief's note on R 35).

### 1.1 In the demo

| Priority | Item | Requirement shown |
|---|---|---|
| Must | Global header (appointment button, **Donate** secondary button, **Español**, search), utility row, footer with donate band, breadcrumbs, site alert banner | [R 7.2, 14.2, 16, 12] |
| Must | **Home**: top-task tiles, search, appointment and donate calls to action | [R 1, 7.2] |
| Must | **Find a Location**: list-first, filtered by city/ZIP text, type, service and hours; **directions links only, no map API or geolocation** | [R 12], [AP] |
| Must | **Location pages**: ~5 health centers, 1 mobile program, 1 WIC office, all **real NVHC locations with publicly verifiable details** and recorded sources | [R 12], [AP] |
| Must | **Find a Provider** and **~10 fictional provider profiles**, each with a visible *"Demonstration data — fictional provider"* label | [R 11], [AP] |
| Must | **Services**: hub plus **Family Medicine, Dental, Behavioral Health, Pharmacy** only, with automatic location and provider lists | [R 2, 7.2], [AP] |
| Must | **Request an Appointment**: **phone and MyChart only, no form** | [R 1, 14.1], [AP] |
| Must | **Insurance & Payment** with the **Sliding-Fee Discount** page | [R 2, 7.2] |
| Must | **Search results** (pages, providers, locations, synonyms, no-results guidance) and a helpful **404** | [R 13], [P] |
| Must | Spanish toggle working on every demo page, including the finders | [R 16] |
| Must | Accessibility and performance pass, with a short findings summary | [R 17, 20] |
| Should | **About**, **Contact Us** (contact details), **Donate** page, **Accessibility Statement** | [R 1, 7.2, 14.2], [AP] |
| Could | News listing and 2–3 sample posts; Pharmacy Information; New Patients | [R 8], [AP] |

### 1.2 Not in the demo
- Callback or appointment form, and any other form (deferred pending privacy, D-N2 and D-T6)
- Maps, geolocation, distance sorting (D-T3)
- Real provider data
- Services beyond the four confirmed ones
- PDFs and documents
- Analytics
- Redirects
- Raiser's Edge embed
- Human-reviewed Spanish
- Staff roles and training

## 2. Production scope (summary of the RFP)

| Area | Scope | Ref |
|---|---|---|
| Discovery | Review of the existing site and analytics, stakeholder workshops, user journeys, content and technology assessment, review of the current site's accessibility; deliverables: sitemap, journeys, migration plan, technical recommendations, risks | [R 7.1, Q&A] |
| IA, UX and design | Approved sitemap **before full development**; wireframes; responsive designs; component library; brand standards | [R 7.2, 7.3, 10] |
| CMS | Pages, services, providers, locations, news, media and documents, reusable components, roles, revisions, scheduled publishing, metadata, redirects, bulk import/export | [R 8] |
| Migration | 72 pages, ~100 providers, 32 locations, 184 posts, 33 PDFs (handling decided in discovery), approved media only | [R 9, Q&A] |
| Directories | Provider and location finders; relationships entered once | [R 11, 12] |
| Search | Site-wide search with filters, misspelling handling, health terms, search analytics | [R 13] |
| Integrations | MyChart, scheduling and careers as links; Raiser's Edge donations; GA4/GTM/Search Console; future email marketing | [R 14] |
| Forms | Staff-built forms; no patient health information without NVHC approval | [R 15, 21] |
| Language | Spanish everywhere; disclose anything not translated | [R 16] |
| Accessibility | WCAG 2.1 AA (2.2 where feasible); automated and manual testing; **written report** | [R 17] |
| SEO, analytics, performance | 301 redirects, Search Console transition, events plan, Core Web Vitals targets | [R 18–20] |
| Security and hosting | Hardening, MFA, backups and DR; dev/staging/production; InMotion preferred; full transfer of ownership | [R 21–23] |
| Training and handover | Admin and content-author training; documentation before acceptance | [R 24] |
| QA and launch | 8-step QA, launch and acceptance sequence; 1-year warranty | [R 25, 26] |
| Schedule | Kickoff Jan 2027 → public launch **3 May 2027** → final acceptance **21 May 2027** | [R 30] |

## 3. Demo development phases
Effort is in working days for one developer with Claude. Each phase ends with a **review and approval gate**; nothing moves to the next phase without approval.

| # | Phase | Output | Effort | Status |
|---|---|---|---|---|
| 0 | Environment | WordPress, SQLite, Astra, Elementor, dev server, git baseline (`522dcab`) | — | ✅ Done |
| 1 | Information architecture | `information-architecture.md` (sitemap v2) | — | ✅ Approved |
| 2 | **Design tokens and components** | Colour, type, spacing and focus tokens (contrast-checked); button, card, finder, alert and badge specs; demo-data label spec | 0.5 | Next; needs D-N9 or a placeholder decision (D-T8) |
| 3 | Child theme `nvhc` | Header, utility row, mobile menu, footer and donate band, breadcrumbs, alert banner, base templates | 1 | Pending |
| 4 | Plugin `nvhc-core`: content model | Post types, taxonomies, fields, relationships, CSV import, demo-data flag and removal command | 1 | Pending; needs D-T4 |
| 5 | Content seeding | Verified real-location CSV (with sources), fictional provider CSV, 4 service pages | 0.5 | Pending; needs D-T7 |
| 6 | Finders and templates | Location and provider finders, location, provider and service pages, search extension, 404 | 1 | Pending |
| 7 | Pages | Home (Elementor), Request an Appointment, Insurance & Payment and Sliding-Fee, About, Contact, Donate, Accessibility Statement | 0.5–1 | Pending |
| 8 | Spanish | Translation toggle, coverage check, list of what isn't translated | 0.5 | Pending; needs D-T2 |
| 9 | QA | Accessibility (axe, keyboard, screen reader, reflow), Lighthouse, browsers, content check; fixes | 1 | Pending |
| 10 | Demo package | Walkthrough script, screenshots and video, cleanup; how evaluators view it (D-T1) | 0.5 | Pending |

**Total: about 6.5–7 working days** after the Phase 2 approval. If the demo date is earlier, cut from the bottom of the priority list: Could items first, then Should items. Never cut accessibility QA (Phase 9).

## 4. Priorities and risks

| Risk | Mitigation |
|---|---|
| Demo date unknown, possibly short notice | Build the Must items first; each phase leaves the site in a demonstrable state |
| Real location details unverifiable or out of date | Record a source URL and date for each one; leave unverified fields blank; never guess (D-T7) |
| Fictional providers mistaken for real people | Label on every card and profile; avatars, not photos; remove in one step |
| Machine translation misses dynamic content | Test the finders and empty states in Spanish in Phase 8; disclose gaps |
| Elementor output accessibility | Use Elementor only for editorial layouts; check them in Phase 9 |
| SQLite (dev) vs MySQL (production) differences | Relationships stored without serialized arrays; migrate through CSV and WordPress export (D-T10) |
| Demo only reachable on the lab network | Decide how it's shared (D-T1) before Phase 10 |
