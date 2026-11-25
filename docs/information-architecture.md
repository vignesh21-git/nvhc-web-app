# NVHC Website: Information Architecture (approved baseline)

**Status:** Sitemap v2, approved by the Fat Elephant team on 25 Nov 2026 as the baseline for the next planning stage.
**Source:** *NVHC Website Requirements Brief* (`NVHC_Website_Requirements_FatElephant.pdf`), compiled from the RFP (1 Nov 2026) and the vendor Q&A (12–13 Nov 2026). The 18 Nov Q&A update has not been reviewed (see `open-decisions.md`).

## Status labels

| Label | Meaning |
|---|---|
| **[R x]** | **Confirmed requirement**: stated in the RFP section or Q&A cited |
| **[AP]** | **Approved proposal**: Fat Elephant's recommendation, approved internally on 25 Nov 2026. Not an NVHC requirement and may change after client feedback. |
| **[P]** | **Proposal, not yet approved** |
| **[A]** | **Unresolved assumption**: needs NVHC or internal confirmation (IDs refer to `open-decisions.md`) |
| 🅳 | In the demo scope (demo date **TBD**) |
| ⚙ | Dynamic: generated from structured content |
| ↗ | External link (not a custom integration) |

## Guiding principles

1. **Patients and caregivers come first** when needs compete [R 6].
2. The top-level menu is organised around the **ten most important tasks**, not NVHC's internal structure [R 7.2]:
   - Find a Location
   - Find a Provider
   - Find a Service
   - Request or schedule an appointment
   - Patient Portal
   - Pharmacy
   - Insurance & Payment
   - Sliding-Fee Discount
   - Contact
   - Employment
3. **Spanish is available everywhere**, not only on selected pages [R 16].
4. **Ordinary website forms never collect patient health information (PHI)** [R 15, 21; Q&A].
5. The IA is a practical restructure, **not a lift-and-shift** of the current site [Q&A].

---

## 1. Global navigation

### 1.1 Header (every page)

```
[NVHC logo]                    [English | Español]  [Search]  [Donate]  [Request an Appointment]
Find a Location · Find a Provider · Services · Patients & Visitors · About NVHC
Utility row: Patient Portal ↗ · Pharmacy · Careers ↗ · Main phone
```

| Element | Status | Notes |
|---|---|---|
| Primary menu (5 patient-task items) | [R 7.2] structure, [AP] labels | Unchanged by the Donate decision |
| **Request an Appointment** button (primary, solid) | [R 1, 7.2] task, [AP] treatment | Visible on every page, including mobile |
| **Donate** button (secondary, outlined) | [R 14.2] "prominent donation calls to action", [AP] placement | Visually second to the appointment button |
| **English / Español** toggle | [R 16] | Visible on every page **without opening a menu**, including mobile; the choice persists across pages |
| Search | [R 13] | Searches pages, providers and locations |
| Utility row | [AP] | Patient Portal ↗ [R 14.1], Pharmacy [R 7.2], Careers ↗ [R 7.2, 14.1] |
| Site alert banner | [AP] (closure notices are [R 12]) | Staff-managed; temporary closures and emergencies |
| Breadcrumbs (all pages below home) | [R 7.2] | |

### 1.2 Mobile header [AP]
- Always visible: logo, **Español**, search, menu toggle, **Request an Appointment**.
- **Donate** is the first item inside the mobile menu, above the primary menu items.

### 1.3 Footer
- **"Support NVHC: Donate" band** sits above the footer columns [AP].
- Four columns [R 7.2 footer navigation; groupings AP]:

| Find Care | Patients | About | Get Involved |
|---|---|---|---|
| Find a Location | Request an Appointment | About Us | **Donate** |
| Find a Provider | Patient Portal ↗ | News | Careers ↗ |
| Services | Insurance & Payment | Leadership & Board | Community Partners |
| Mobile Programs | Sliding-Fee Discount | Media | Contact Us |
| WIC Offices | Pharmacy · Forms & Documents | | |

- Bottom row:
  - Accessibility Statement [AP]
  - Privacy Policy [AP]
  - Regulatory notices [A: D-N12]
  - Site Map [AP]
  - **Español** [R 16]
  - Social links [R 14]
  - © NVHC

---

## 2. Sitemap

```
Home 🅳                                  [R 1, 7.2]  top-task tiles, search, alert banner, donate band
│
├── Find a Location 🅳 ⚙                  [R 12]
│   ├── Health Centers ⚙ (20)             [R 2]   🅳 ~5 real locations
│   ├── Mobile Programs ⚙ (5)             [R 2]   🅳 1 real program
│   │     Ronald McDonald Care Mobile · Mammovan · Nevada Children's Health Project
│   │     · Mobile Medical Unit · Mobile Dental Unit
│   └── WIC Offices ⚙ (7)                 [R 2]   🅳 1 real office
│
├── Find a Provider 🅳 ⚙                  [R 11]
│   └── Provider profiles ⚙ (~100)        [R 9]   🅳 ~10 FICTIONAL, labelled demonstration data
│
├── Services 🅳 ⚙                         [R 7.2]
│   ├── Family Medicine 🅳                [R 2]
│   ├── Dental 🅳                         [R 2]
│   ├── Behavioral Health 🅳              [R 2]
│   ├── Pharmacy 🅳                       [R 2]
│   └── Further services                  [A: D-N3]  not in demo
│
├── Patients & Visitors
│   ├── Request an Appointment 🅳         [R 1, 7.2]  phone + MyChart only (see §4.3)
│   ├── Patient Portal (MyChart) ↗        [R 14.1]    staff-configurable link
│   ├── Insurance & Payment 🅳            [R 2, 7.2]
│   │   └── Sliding-Fee Discount Program 🅳 [R 7.2]
│   ├── Pharmacy Information              [R 7.2]
│   ├── New Patients                      [AP]
│   ├── Forms & Documents                 [R 9, 15; Q&A]  contents decided in discovery (§5)
│   └── Patient Rights & Privacy          [A: D-N12]
│
├── About NVHC
│   ├── About Us 🅳                       [R 1]
│   ├── News ⚙ (184 posts)                [R 8, 9]   🅳 optional: 2–3 sample posts
│   ├── Leadership & Board                [AP]
│   ├── Community Partners                [R 6 audience; page AP]
│   ├── Media                             [R 6 audience; page AP]
│   └── Careers ↗                         [R 7.2, 14.1]
│
├── Donate 🅳                             [R 14.2]  link vs embed of Raiser's Edge: [A: D-N14]
├── Contact Us 🅳                         [R 7.2]   contact details; form decision [A: D-T6]
│
└── Utility pages
    ├── Search Results 🅳                 [R 13]
    ├── 404 (top tasks + search) 🅳       [AP]
    ├── Accessibility Statement 🅳        [AP]
    ├── Privacy Policy                    [AP]
    ├── Regulatory notices                [A: D-N12]
    └── Site Map                          [AP]
```

### 2.1 URL patterns [P]

| Content | Pattern |
|---|---|
| Location finder / location | `/locations/`, `/locations/{name}/` |
| Provider finder / provider | `/providers/`, `/providers/{name}/` |
| Services | `/services/`, `/services/{name}/` |
| Patient pages | `/patients/{page}/` |
| News | `/news/`, `/news/{slug}/` |

Final URLs depend on the current-site URL inventory, so that existing search value carries over through 301 redirects [R 18; A: D-N1].

---

## 3. Dynamic content types

| Type | Volume | Key fields | Filters | Relationships | Status |
|---|---|---|---|---|---|
| **Providers** | ~100 | Name & credentials, photo, biography, accepting new patients, telehealth, appointment call to action | Specialty/service, language, patient population/age group, location | Locations (many-to-many), Services | [R 11] |
| **Locations** | 32 | Address, phone, hours, services, providers, appointment info, pharmacy info, accessibility & transport, temporary closure notice; directions link | Location type (Health Center / Mobile Program / WIC Office), service, city/ZIP, hours | Services; providers shown automatically | [R 12] |
| **Services** | 4 in demo | Summary, who it's for, what to expect, call to action | — | Locations and providers shown automatically | [R 7.2] |
| **News / Blog** | 184 | Title, date, image, body, excerpt | Category | — | [R 8, 9] |
| Site alert | — | Message, severity, start/end, link | — | Optional location | [AP] |
| Documents | ≤33 | File, language, category, accessible alternative | Category | Services, locations | [P]: only if discovery keeps PDFs |

**Enter relationships once** [R 11]: a provider's locations and services are entered on the provider record, and a location's services on the location record. The reverse lists ("Providers at this location", "Where to get this service") are generated automatically [AP]. Staff maintain everything without a developer [R 11, Q&A], with bulk import and export [R 8, 11, 12].

### 3.1 Demo data rules [AP]

- **Locations: real NVHC locations only.** Every address, phone number and hours value must be **publicly verifiable**, with its source URL and verification date recorded. **Never invent an address.** If a detail can't be verified, leave it blank or mark it "to be confirmed"; don't guess.
- **Providers: fictional only.** Every provider card, profile and finder result list shows a visible **"Demonstration data — fictional provider"** label. Names are clearly fictional. Photos are illustrated or initials avatars, never stock photos of real-looking people. Each demo record is flagged so all of them can be removed in one step.

---

## 4. Patient journeys

### 4.1 Find a location [R 12]: list-first [AP]

1. Home or the menu: **Find a Location**.
2. Filter by **city or ZIP (text match)**, location type, service and hours.
3. Results show as an accessible **list**: name, type, address, phone (tap to call), today's hours, closure badge.
4. **Location page:** hours, phone, **Directions** (a link that opens the visitor's own maps app, with no API), services, providers, pharmacy, accessibility and transport, closure notice.
5. Next step: **Call**, **Directions**, or **Request an Appointment**.

**Not in the demo:** a map view, "near me" geolocation and distance sorting are **optional, pending an API and cost evaluation** [R 12 asks vendors to describe the mapping service and its costs; A: D-T3].

### 4.2 Find a provider [R 11]
1. **Find a Provider**.
2. Filter by name, specialty, location, language, age group, accepting new patients and telehealth.
3. **Provider profile** (with the demonstration label).
4. Next step: **Call** the provider's location, **Directions**, or the **Request an Appointment** page.

### 4.3 Request an appointment [R 1, 7.2]: phone and MyChart only [AP]
1. Any page: the **Request an Appointment** button.
2. The page shows two paths:
   1. **Call your health center:** choose a location to see its phone number.
   2. **Existing patients:** MyChart ↗ [R 14.1].
3. **There is no callback or appointment form.** It's deferred until NVHC confirms its privacy requirements [R 15, 21; Q&A; D-N2].
4. Provider- and location-specific scheduling links are **not needed now**, but the design must allow them later [R 14.1, Q&A].

### 4.4 Can I afford care? [R 2, 7.2]
**Insurance & Payment** (Medicaid, Medicare, Nevada Check Up, most private insurance) → **Sliding-Fee Discount** (who qualifies, what to bring) → **Find a Location**.

### 4.5 Spanish-speaking caregiver [R 16]
**Español** toggle → Find a Provider, filtered by language "Spanish" → provider profile → call or directions.

### 4.6 Secondary audiences [R 6]
Donate (header button, mobile menu, footer band), Careers ↗, News, Media, Partners, Contact.

---

## 5. Existing documents (33 PDFs/forms)

Discovery decides how each document is handled: **keep as a document, migrate, retire, or convert to an accessible online form** [R 15; Q&A]. **We do not assume they all become online forms.** *Forms & Documents* only reserves a place for whatever is kept. Remediating PDF accessibility is an optional, separately priced item [R 9]. The demo includes no documents.

## 6. Spanish language coverage [R 16]

- The toggle appears in the header on every page, desktop and mobile, is keyboard-accessible, and keeps the choice across pages.
- It covers: navigation, menus, breadcrumbs, the finders (filters, labels, results, empty states), provider and location pages, services, news, the alert banner, search and results, buttons, and accessibility text.
- **Anything that can't be translated is listed and disclosed** [R 16, Q&A], for example external MyChart and donation pages, PDFs, and text inside images.
- Human review is recommended for high-value pages [R 16, Q&A].
- The translation tool is still to be chosen [A: D-T2].

## 7. Out of scope for this document
Visual design and design tokens (next planning stage), the analytics event plan [R 19], and the redirect map [R 18]. See `development-roadmap.md`.
