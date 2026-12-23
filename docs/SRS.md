# Software Requirements Specification (SRS) — Dosemark

**Standard:** Structured after IEEE Std 830-1998 / ISO/IEC/IEEE 29148:2018  
**Project:** Dosemark (`medicine-recall-repo`) — Packet-Level Medicine Recall Tracker  
**Version:** 2.1<br>
**Status:** Classroom Prototype (Hardened + Phone PWA + Accessibility Edition)  
**Technology Stack:** PHP 8.4 · MySQL 8.4 (InnoDB) · HTML5 / CSS3 / Vanilla ES Modules · Self-Hosted Tesseract.js WASM · Docker Compose · Playwright & `axe-core`

> **Safety & Scope Notice:** Dosemark is a college Web Technology prototype using fictional medicines, pharmacies, and recall notices. It does **not** connect to real regulatory feeds (CDSCO/FDA), transmit SMS/WhatsApp/email messages, or provide medical diagnosis or treatment advice. Never enter real patient or contact data.

---

## 1. Introduction

### 1.1 Purpose
This Software Requirements Specification (SRS) defines the functional, non-functional, interface, security, accessibility, Progressive Web App (PWA), and data requirements for **Dosemark**, enabling developers, reviewers, and academic evaluators to verify implementation completeness against requirements.

### 1.2 Scope
Household medicine packets frequently share the same brand name, strength, dosage form, and manufacturer while originating from **different manufacturing batches**. Cut blister strips often lose their printed batch number. Dosemark solves physical-to-digital identification by:

1. Recording **each physical dispensing packet or cut strip** independently.
2. Assigning a unique hand-drawn envelope mark to each purchase within a workspace.
3. Rechecking relevant purchases when the user adds a packet, supplies or corrects its batch, or publishes or withdraws a notice.
4. Providing **on-device, zero-upload OCR** to read one clearly printed label line with mandatory human verification.
5. Delivering an **accessible, senior-friendly, installable Phone PWA** with Easy Reading (larger text) mode, gentle reduced-motion-safe animations, and a static offline fallback.

### 1.3 Definitions, Acronyms, and Abbreviations
| Term | Definition |
| --- | --- |
| **Workspace** | An isolated practice tenant (`workspace_id`) containing its own products, purchases, notices, alerts, receipts, and store links. |
| **Packet / Purchase** | A single physical medicine box, bottle, tube, or cut strip stored as one row in `purchases`. |
| **Envelope mark** | A drawing or short code identifying one saved packet. It helps locate the packet. The printed label and batch still need checking. |
| **Batch / Lot** | Case-sensitive manufacturing identifier (`1–32` chars, binary collation `utf8mb4_bin`). `NULL` on a purchase means unknown; `NULL` on a notice means all batches. |
| **PRG** | Post/Redirect/Get HTTP pattern returning `303 See Other` after every `POST` mutation. |
| **OCR** | Optical Character Recognition executed locally inside a browser Web Worker using bundled Tesseract.js 6.0.1 WASM. |
| **PWA** | Progressive Web App supporting home-screen installation via `manifest.webmanifest` and shell caching via `sw.js`. |
| **CSRF** | Cross-Site Request Forgery mitigated using per-session 256-bit tokens verified with `hash_equals()`. |
| **RBAC** | Role-Based Access Control enforced server-side via `actionsFor($role)`. |
| **WCAG 2.1 AA** | Web Content Accessibility Guidelines version 2.1 Level AA is the target. Automated checks cover only part of the standard and require manual follow-up. |

### 1.4 References
- [README.md](../README.md) — Setup, daily commands, testing instructions, and project boundaries.
- [docs/how-it-works.md](how-it-works.md) — Architecture trace, WT syllabus mapping, and viva rules.
- [docs/demo.md](demo.md) — Classroom demonstration scenarios (packets A–D, late recall, pharmacy paths).
- [docs/licenses/README.md](licenses/README.md) — Third-party asset credits and licenses.

---

## 2. Overall Description

### 2.1 Product Perspective
Dosemark operates as a self-contained two-container web application orchestrated via Docker Compose:
- **Web container (`web`)**: `php:8.4-cli-alpine` running as non-root `www-data` with `PHP_CLI_SERVER_WORKERS=4`, routing requests through `public/router.php` so `app/`, `views/`, `database/`, and `bin/` remain unexposed.
- **Database container (`db`)**: `mysql:8.4` (InnoDB, `utf8mb4`, UTC session timezone) persisted in a named Docker volume (`mysql`).
- **Browser client**: Zero external CDN dependencies. All fonts, SVG sprites, illustrations, PWA icons, service worker, and Tesseract.js LSTM OCR binaries load strictly from `'self'`.

```mermaid
flowchart LR
    Customer["Customer (Web / Phone PWA)"]
    Pharmacy["Demo Pharmacy Counter (Cedar / Riverbend)"]
    Editor["Notice Editor"]
    Reviewer["Recall Reviewer"]
    App["Dosemark Web Service (PHP 8.4 + router.php)"]
    OCR["On-Device OCR (Tesseract.js WASM in Browser)"]
    DB[("MySQL 8.4 InnoDB")]

    Customer -->|"HTTPS / HTTP + CSRF"| App
    Customer -->|"Local image (never uploaded)"| OCR
    Pharmacy -->|"POS Sale & Receipt Code"| App
    Editor -->|"Draft Recall Notice"| App
    Reviewer -->|"Publish / Withdraw Notice"| App
    App -->|"Native Prepared SQL + FOR UPDATE"| DB
```

### 2.2 User Classes and Characteristics
| Role Key | Display Name | Primary Goals | Key Design Needs |
| --- | --- | --- | --- |
| `customer` | Customer (including older adults / low-vision users) | Save packets, draw envelope marks, scan labels, link receipts, connect pharmacies, review recalls, compare batches. | Plain warm English (minimal jargon), large readable text toggle, generous touch targets (`36–46 px`, `>= 44 px` for primary buttons/nav/close/tabs/links), high WCAG 2.1 AA contrast, phone home-screen installability. |
| `cedar` / `river` | Cedar Pharmacy / Riverbend Chemists | Record medicine sales, block recalled batches, issue 12-char receipt codes, or auto-sync using a store-specific `DM-` code. | Immediate sale-block feedback, copyable one-time receipt codes, visible assigned envelope mark at checkout. |
| `editor` | Notice editor | Draft simulated batch-specific or all-batch recall notices. | Safe staging (`Draft` does not trigger alerts or block sales). |
| `reviewer` | Reviewer | Verify and publish draft notices or withdraw active notices; inspect audit history. | Explicit confirmation checkbox, immutable audit log of notice references. |

### 2.3 Operating Environment
- **Server / Host:** Docker Engine with Compose v2 (`start_interval` healthcheck support), macOS / Linux / Windows (WSL2).
- **Client Browsers:** Current Chromium, Firefox, Safari (iOS/macOS). Responsive from **320 px** narrow phones to **1360 px+** desktops.
- **Test Environment:** PHP 8.4 CLI, MySQL 8.4, Node.js 22+, Playwright 1.62.1, `axe-core` 4.14.1.

### 2.4 Design and Implementation Constraints
1. **Fixed Stack:** Must remain PHP 8.4, MySQL 8.4, vanilla HTML5/CSS3/ES Modules, self-hosted Tesseract.js, and Docker Compose (no runtime npm/Composer frameworks).
2. **Zero External Runtime Calls:** CSP (`default-src 'self'`) and Playwright network assertions prohibit external CDNs, analytics, or third-party fonts.
3. **No Real Medical / Messaging Claims:** All external messaging channels (`SMS`, `WhatsApp`, `Email`) are simulated plain-text previews.
4. **Role Switcher Boundary:** All 5 roles share one isolated practice workspace inside the demo so a single student or evaluator can demonstrate the end-to-end flow.

### 2.5 Assumptions and Dependencies
- Sample records are dated relative to workspace creation time (`-$daysAgo days`).
- All database timestamps are stored in UTC (`SET time_zone = '+00:00'`) and formatted for display in `Asia/Kolkata` (`IST`).
- Browser `localStorage` and Service Workers may be unavailable in restricted contexts; the app degrades gracefully.

---

## 3. Functional Requirements

### 3.1 Workspace Isolation & Account Management
- **FR-01 (Auto-Provisioned Guest Workspace):** On a first cookieless `GET /`, the system shall create an isolated workspace seeded with 9 fictional products, 11 packet records (7 current, 4 finished, 1 unknown batch), and 1 published recall (`DEMO-041` for `NV-2841`). `HEAD` requests and unknown routes (`404`) shall not create database workspaces (`HEAD /` exits before provisioning).
- **FR-02 (Save Practice Account):** A guest customer may convert their workspace into a saved account using a unique username (`[a-z0-9_-]{3,30}`) and password (`12–72` UTF-8 bytes matching bcrypt's 72-byte limit, no NUL bytes), hashed with `PASSWORD_DEFAULT`. Duplicate concurrent signups shall fail cleanly with a validation error (never HTTP 500).
- **FR-03 (Sign In / Sign Out):** Saved accounts shall support login with timing-safe verification (dummy bcrypt fallback) and logout that deletes anonymous guest workspaces and provisions a fresh guest workspace with a regenerated session ID.
- **FR-04 (Guest expiry)** Opening a customer workspace refreshes its guest activity time at most once per hour. Creating a workspace can remove up to five anonymous workspaces inactive for over 30 days.
- **FR-05 (Role switching)** Users can switch among `customer`, `cedar`, `river`, `editor` and `reviewer`. A switch rotates the CSRF token and clears receipt pointers. A direct pharmacy-to-customer switch carries a one-time confirmation for a newly synced purchase.

### 3.2 Packet Registration & Envelope Marks
- **FR-06 (Manual Registration):** Customers may register a packet using an existing or newly created product (`name`, `maker`, `form`), quantity (`1–999`), purchase date (`1900-01-01` to today), optional expiry month (`>= purchase month`), optional pharmacy, optional batch (`1–32` safe chars) or explicit `"unknown"`, and an unused envelope mark. The server standardises whitespace and recognises numeric strengths ending in `mg`, `mcg`, `g`, `ml`, `iu` and `%`. `10mg` and `10 mg` resolve to one product with the same maker and form. No unit conversion or fuzzy batch matching takes place.
- **FR-07 (Strict Payload Idempotency):** Submitting the same 32-hex `request_key` with identical packet fields shall return the existing record without duplication; reusing the same `request_key` with *different* fields shall be rejected with a `DomainException` before inserting new products. Client forms shall generate a fresh `request_key` on reset and browser bfcache restore.
- **FR-08 (Envelope marks)** The chooser offers six unused marks. It uses the original 16 drawings, then four shapes numbered 1–9, then short codes starting at `M1`. IDs 17 through 4294967295 keep their earlier meanings. Numbered shapes use IDs 4294967296 through 4294967331. Each mark is unique within a workspace even after a purchase leaves the current list.
- **FR-09 (Packet Lifecycle Status):** Customers may update a packet's status between `Current`, `Finished`, `Returned`, and `Disposed`. Non-current packets shall remain eligible for future recall matching.
- **FR-10 (Batch corrections)** A missing batch can be filled once. A separate correction requires the previously saved value, a different printed batch, a reason and explicit confirmation. Reject a stale value or a packet from another workspace. Record the original and corrected values, reason and time. Recheck notices in the same transaction.
- **FR-11 (History and search)** A medicine with both current and past packets appears on both tabs. The past tab shows past marks. The mark finder shows the newest 25 purchases. Purchases search covers the whole history by name, form, manufacturer, pharmacy, mark name or batch. Larger histories use a POST search and server-side pagination. The purchase, medicine and alert lists show up to 25 entries per page.

### 3.3 On-Device Photo Reading (OCR)
- **FR-12 (Local OCR Execution):** Uploading a JPEG/PNG/WebP photo (`<= 10 MB`) or clicking **Try sample** shall decode, resize (`<= 1900 px`), and run Tesseract.js LSTM locally inside a Web Worker with a visible progress indicator. No image bytes shall leave the device.
- **FR-13 (OCR ambiguity)** Reject several detected batch labels, independent product names, incomplete tokens, unsupported characters, ambiguous suffixes and date headings in the batch field. Prefer a longer product name only when it contains every mention of the shorter one. Show the recognised text for visual review. An ambiguous reader result requires manual entry or a clearer photo.
- **FR-14 (Human-in-the-Loop Verification):** OCR suggestions shall prefill `#packet-form` with `scanned=1` and require ticking the mandatory verification checkbox (enforced via HTML5 `required` and server-side validation) before saving.

### 3.4 Recall Notices, Matching & Reconciliation
- **FR-15 (Draft Staging):** The `editor` may draft notices with a workspace-unique reference, product, reason, and either a specific batch or explicit all-batches (`NULL`). Drafts shall generate zero alerts and shall not block pharmacy sales.
- **FR-16 (Publish & Withdraw Transitions):** The `reviewer` may transition `Draft → Published` or `Published → Withdrawn` after ticking confirmation. Invalid or repeated transitions shall be rejected.
- **FR-17 (Exact Batch Matching Rules):** Matching requires identical `(workspace_id, product_id)` and enforces binary equality (`utf8mb4_bin` + PHP `===`), keeping case (`A1 ≠ a1`), leading zeros (`00001 ≠ 1`), and `0` vs `O` strictly distinct.
- **FR-18 (Reconciliation)** Run `reconcile` when adding a packet, recording or correcting a batch, publishing or withdrawing a notice, or consolidating older products. For a given packet and notice, append an event only if the result changes. Prioritise current exact matches, past exact matches, current possible matches, then past possible matches. Newest alert wins a tie.
- **FR-19 (Alert history)** Each event retains the batch known at that time and the preview channels. Show the newest event for each packet and notice as authoritative. Older messages link to that update and cannot be used to compare a batch. Read state is separate from match status. Bulk marking is bounded by the oldest and newest IDs on the rendered page and by workspace.
- **FR-20 (Batch Comparison Tool):** On an active batch-specific alert detail view, customers may compare a printed or OCR-scanned batch directly against the notice target, receiving color + text semantic feedback without claiming safety on mismatch.

### 3.5 Pharmacy Checkout, Receipts & Consent
- **FR-21 (Recall Sale Blocking):** Issuing a receipt at `Cedar Pharmacy` or `Riverbend Chemists` shall fail with `"Sale blocked"` if a `Published` notice matches the `(product_id, batch)` (or all batches).
- **FR-22 (Invoice retries)** Replaying the same invoice cannot duplicate a receipt, sale, purchase or confirmation. Reject changed details, a changed linking mode and any attempt to reissue a currently recalled batch. A receipt issued earlier can still be claimed once and checked against later notices.
- **FR-23 (One-Time Receipt Claim via POST/Session):** Customers submit receipt codes via `POST` (`action=lookup`); codes stay inside `$_SESSION['pending_receipt']` (never in URLs). Claiming re-checks active recalls at claim time, requires consent, and stamps `claimed_at`.
- **FR-24 (Store-Scoped Auto-Registration Consent):** Customers may independently connect/disconnect `Cedar Pharmacy` and `Riverbend Chemists`, generating a store-specific `DM-XXXXXXXX` code verified with `hash_equals()`. Disconnecting requires matching the exact code (protecting newer reconnections) and retains all historical purchases. Auto-sync snapshots `workspaces.channels` into `synced_sales`.

### 3.6 Live Updates, Previews & Audit Trail
- **FR-25 (Channel Preview Snapshots):** Users may toggle `SMS`, `WhatsApp`, and `Email` previews. Each alert and auto-synced purchase snapshots preferences at creation time so later changes never rewrite history.
- **FR-26 (Non-Destructive Cross-Session Polling):** Visible customer tabs shall poll `GET /updates.php` every 15 seconds (and on `visibilitychange`, `online`, and bfcache `pageshow`) with header `X-Dosemark-View`. New alerts or purchases trigger a sticky banner (`#updates`) without resetting open forms. Unauthenticated polls without a cookie shall return `{"changedSession":true}` without creating session files.
- **FR-27 (Audit Activity Log):** State-changing actions (`add`, `batch`, `correct_batch`, `state`, `connect`, `disconnect`, `sale`, `draft`, `publish`, `withdraw`) shall append bounded (`<= 30` actor, `<= 160` description chars) entries to `activity`, logging notice references (`DEMO-...`) instead of raw notice IDs.

### 3.7 Phone PWA & Senior-Friendly UX
- **FR-28 (Installable Phone PWA):** The application shall expose `/manifest.webmanifest` (`application/manifest+json`, `orientation: "any"`), PNG icons (`192×192`, `512×512`, maskable `512×512`, `180×180` Apple touch icon), shortcuts (`My medicines`, `Purchases`, `Alerts`), and `beforeinstallprompt` install buttons hidden until supported, plus iPhone Safari instructions.
- **FR-29 (Safe Service Worker & Offline Fallback):** `/sw.js` (`Service-Worker-Allowed: /`) shall delete only obsolete Dosemark shell caches during activation, precache only small static shell assets (excluding `/assets/reader/` multi-MB OCR files), use stale-while-revalidate for mutable CSS/JS/manifest files, pass `/updates.php`, `/health.php`, and non-`GET` requests untouched, never cache dynamic PHP HTML, and serve `/offline.html` strictly on navigation network failure.
- **FR-30 (Easy Reading Mode & Copy Preservation):** Users shall be able to toggle **Larger text** mode (`18 px` body with explicit overrides across nav, cards, forms, dialogs, hero, and mobile pairs; `>= 50 px` controls; relaxed tracking) persisted in `localStorage` (`dosemark-text-size`), with `aria-live="polite"` announcements and clipboard copy buttons that preserve their SVG icon.

---

## 4. External Interface Requirements

### 4.1 User Interface Requirements
- Server-rendered HTML5 using native `<dialog>`, `<details>`, `<dl>`, `<progress>`, skip-to-content link, and semantic landmarks.
- Responsive across **320 px, 360 px, 375 px, 390 px, 440 px, 640 px, 768 px, 970 px, 1100 px, and 1360 px** with zero horizontal overflow and zero `.toolbar`/`.page-title`/`.card-status` crowding.
- Gentle entry animations (`fade-in`, `fade-up`, `dialog-in`, `pop-in`, chevron rotation, card hover lift) disabled completely under `@media (prefers-reduced-motion: reduce)`.
- Generous touch targets (`>= 44 px` on primary/small buttons, nav links, tabs, modal close/dismiss, checkboxes' `.tick` rows, footer actions, and links; `36 px` symbol links on desktop / `34 px` at `<= 780 px`; 3×2 grid for `.choices` below `420 px`).

### 4.2 HTTP / Server Endpoints
| Route | Method(s) | Response / Purpose |
| --- | --- | --- |
| `/` (`/?page=...`) | `GET`, `HEAD`, `POST` | Front controller for customer & role pages; `POST` returns `303 See Other` (PRG). `PUT`/others return `405`. |
| `/health.php` | `GET` | JSON `{"ready":true}` (200) if migrations applied and DB reachable, else `503 {"ready":false}`. |
| `/updates.php` | `GET` | JSON `{latestAlert, unread, latestPurchase}` or `{"changedSession":true}` (no session created without cookie). |
| `/manifest.webmanifest` | `GET`, `HEAD` | Web App Manifest (`application/manifest+json`, `Cache-Control: no-cache`). `405` on others. |
| `/sw.js` | `GET`, `HEAD` | Service worker (`application/javascript`, `Service-Worker-Allowed: /`, `Cache-Control: no-cache`). `405` on others. |
| `/offline.html` | `GET`, `HEAD` | CSP-safe offline fallback page (`text/html`, zero inline scripts/styles). `405` on others. |
| `/assets/*` | `GET` | Realpath-guarded static assets (CSS, JS, fonts, SVG sprite, images, PDF kit, PNG icons, local Tesseract OCR). |
| Any unknown path | Any | HTTP `404` plain text via `public/router.php` without touching MySQL. |

### 4.3 Security Header Interface
Every HTML response from `index.php` emits (and `/offline.html` emits the static subset without `script-src`/`worker-src`/`connect-src`/`form-action` since it contains no scripts or forms):
- `Content-Security-Policy: default-src 'self'; script-src 'self' 'wasm-unsafe-eval'; style-src 'self'; font-src 'self'; manifest-src 'self'; img-src 'self' data: blob:; worker-src 'self' blob:; connect-src 'self' blob:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'`
- `Cache-Control: private, no-store` (`no-cache` on static `/offline.html`)
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: no-referrer`
- `X-Frame-Options: DENY`
- `Permissions-Policy: camera=(self), microphone=(), geolocation=()`

---

## 5. Non-Functional Requirements

| ID | Category | Requirement |
| --- | --- | --- |
| **NFR-01** | Security — SQLi | All SQL uses native PDO prepared statements (`ATTR_EMULATE_PREPARES=false`, `MYSQL_ATTR_MULTI_STATEMENTS=false`). |
| **NFR-02** | Security — XSS | All dynamic output escaped with `htmlspecialchars(..., ENT_QUOTES \| ENT_SUBSTITUTE, 'UTF-8')` plus strict CSP. |
| **NFR-03** | Security — CSRF & RBAC | 256-bit CSRF token verified via `hash_equals()`; role actions enforced via `actionsFor($role)`. |
| **NFR-04** | Security — Sessions | `use_strict_mode=1`, `use_only_cookies=1`, `httponly`, `samesite=Lax`, accurate HTTPS detection (`!== 'off'`), `session_regenerate_id(true)` on workspace/auth transitions. |
| **NFR-05** | Security — Abuse Control | Atomic `FOR UPDATE` fixed-window throttling checked *before* secret comparisons across separate scopes (`login`, `signup`, `lookup`, `store_code`) with expired-row pruning; dummy bcrypt timing mitigation. |
| **NFR-06** | Security — Secrets & Containers | Random 192-bit `DB_PASSWORD` generated once with `umask 077`; web container runs as non-root `www-data` with root-owned app files (`COPY . .`). |
| **NFR-07** | Multi-Tenancy | Every child table enforces composite foreign keys `(workspace_id, <fk_id>)` inside InnoDB. |
| **NFR-08** | Concurrency and atomicity | Packet, notice, checkout and consent changes lock the workspace inside `atomic()`. Migrations take an advisory lock. The index upgrade checks for completed steps on retry. Catalogue consolidation and the migration ledger entry commit together. |
| **NFR-09** | Performance | `PHP_CLI_SERVER_WORKERS=4`; `session_write_close()` before polling SQL; secondary indexes on `alerts(workspace_id, purchase_id, notice_id, id)`, `alerts(workspace_id, id)`, `login_attempts(started)`, and `workspaces(username, touched_at)`; `O(1)` ID-set stale checks in `alerts.php`. |
| **NFR-10** | Accessibility | Run `axe-core` on key views including Easy Reading mode and manually check keyboard and screen reader use. Target text contrast `>= 4.5:1`, interactive border contrast `>= 3:1` (SC 1.4.11), and unrestricted orientation (SC 1.3.4). |
| **NFR-11** | Privacy | Zero external network requests; OCR images never uploaded; receipt/customer codes omitted from URLs; opaque server error logging. |
| **NFR-12** | Readability | Forms explain the 12–72 UTF-8 byte password limit. The browser counts encoded bytes and PHP checks again. |
| **NFR-13** | Reliability | PDO `ATTR_TIMEOUT=5`; healthcheck verifies JSON `{"ready":true}` with 3 s timeout; SQL migration splitter handles single/double quotes, backticks, `#`/`--`/`/* */` comments, and safe `RELEASE_LOCK`. |
| **NFR-14** | Offline Resilience | PWA installs on supported phones, revalidates mutable shell files, and serves `/offline.html` when unreachable without swallowing HTTP errors. |
| **NFR-15** | Testability | Automated 3-layer CI pipeline (`bin/check` → `tests/label.mjs` → `tests/browser.cjs`) run via GitHub Actions with `npm ci --ignore-scripts`. |
| **NFR-16** | Portability | Single-command startup (`./bin/start`) with LF-enforced shell scripts and zero BuildKit-only Docker syntax. |
| **NFR-17** | Compatibility | Existing packet marks and history links retain their meaning. Catalogue aliases preserve earlier product IDs. Existing installations must apply the database migrations before serving the new code. |
| **NFR-18** | Licensing | All self-hosted fonts, icons, and OCR libraries include license texts under `docs/licenses/`. |

---

## 6. Data Architecture & State Model

### 6.1 Database tables through migration `004`
| Table | Primary Key | Key Constraints / Indexes | Purpose |
| --- | --- | --- | --- |
| `workspaces` | `id` | `UNIQUE(username)`, `INDEX guest_cleanup(username, touched_at)` | Isolated tenant root + preview channel `SET` |
| `products` | `id` | `UNIQUE(workspace_id, id)`, `UNIQUE(workspace_id, name, maker, form)` | Per-workspace medicine catalog |
| `purchases` | `id` | `mark BIGINT UNSIGNED`, `batch utf8mb4_bin`, `CHECK qty 1..999`, `UNIQUE(workspace_id, mark)`, `UNIQUE(workspace_id, request_key)`, `INDEX packet_lookup` | Physical packet / cut strip ledger |
| `receipts` | `id` | `batch utf8mb4_bin`, `CHECK qty 1..999`, `UNIQUE(workspace_id, store, invoice)`, `UNIQUE(workspace_id, code)` | Pharmacy sales & one-time claim codes |
| `notices` | `id` | `batch utf8mb4_bin`, `UNIQUE(workspace_id, reference)`, `INDEX notice_lookup` | Draft / Published / Withdrawn recalls |
| `alerts` | `id` | `batch_at_event`, `INDEX unread`, `INDEX alert_pair_latest`, `INDEX alert_workspace_latest` | One row per change in outcome |
| `catalogue_aliases` | `old_id` | Both product IDs reference the same workspace | Links legacy spellings to the product used for matching |
| `batch_changes` | `id` | Composite purchase key and timestamp | Previous and corrected batch plus reason |
| `activity` | `id` | `INDEX(workspace_id, id)` | Bounded audit trail |
| `login_attempts` | `bucket` | `INDEX started_at(started)` | Scoped fixed-window rate limiter |
| `pharmacy_links` | `id` | `UNIQUE(workspace_id, store)`, `UNIQUE(workspace_id, customer_code)` | Per-store customer auto-sync consent |
| `synced_sales` | `(workspace_id, receipt_code)` | `UNIQUE(workspace_id, purchase_id)` | Auto-synced receipt ↔ purchase link + channel snapshot |
| `migrations` | `file` | Created by `bin/migrate.php` | Applied SQL migration tracker |

### 6.2 Alert transitions for one packet and notice
```mermaid
stateDiagram-v2
    [*] --> Exact : "Published notice matches batch or NULL (all batches)"
    [*] --> Possible : "Published specific notice + purchase batch IS NULL"
    Possible --> Exact : "addBatch() supplies matching batch"
    Possible --> Different : "addBatch() supplies non-matching batch"
    Possible --> Withdrawn : "Reviewer withdraws notice"
    Exact --> Withdrawn : "Reviewer withdraws notice"
    Exact --> Different : Corrected batch differs
    Different --> Exact : Corrected batch matches
    Different --> [*]
    Withdrawn --> [*]
```

---

## 7. Requirements Traceability Matrix

| Req ID(s) | Primary Implementation Files | Verification |
| --- | --- | --- |
| FR-01–FR-05 | `app/demo.php`, `app/http.php`, `public/index.php`, `public/router.php` | `tests/domain.php`, `tests/browser.cjs` |
| FR-06–FR-11 | `app/domain.php`, `app/history.php`, `app/ui.php`, `views/home.php`, `views/purchases.php`, `views/packet.php`, `views/dialogs.php`, `public/assets/app.js` | `tests/domain.php`, `tests/browser.cjs` |
| FR-12–FR-14 | `public/assets/label.js`, `public/assets/app.js`, `views/dialogs.php`, `app/http.php` | `tests/label.mjs`, `tests/browser.cjs` |
| FR-15–FR-20 | `app/domain.php`, `app/history.php`, `views/review.php`, `views/alerts.php`, `views/alert.php`, `public/assets/app.js` | `tests/domain.php`, `tests/browser.cjs` |
| FR-21–FR-24 | `app/domain.php`, `views/pharmacy.php`, `views/claim.php`, `views/account.php`, `database/002_pharmacy_consent.sql` | `tests/domain.php`, `tests/browser.cjs` |
| FR-25–FR-27 | `app/domain.php`, `app/http.php`, `public/updates.php`, `public/assets/app.js` | `tests/domain.php`, `tests/browser.cjs` |
| FR-28–FR-30 | `public/manifest.webmanifest`, `public/sw.js`, `public/offline.html`, `public/assets/icons/*`, `public/router.php`, `views/layout.php`, `views/account.php`, `public/assets/style.css`, `public/assets/app.js` | `tests/browser.cjs` (manifest/SW/icons/Easy Reading/copy icon); manual phone test for `beforeinstallprompt` & offline banner |
| NFR-01–NFR-09 | `app/database.php`, `app/http.php`, `bin/migrate.php`, `database/003_hardening_indexes.sql`, `database/004_recall_history.sql`, `Dockerfile`, `compose.yaml` | `bin/check`, `tests/migrations.php`, `tests/domain.php`, `tests/browser.cjs` |
| NFR-10–NFR-18 | `public/assets/style.css`, `views/*.php`, `.github/workflows/checks.yml`, `docs/licenses/` | `tests/browser.cjs` (`axe-core` + widths) + static contrast/license/CI review |
