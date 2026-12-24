<div align="center">

<img src="public/assets/logo.svg" width="76" height="76" alt="Dosemark logo">

# Dosemark

**[Open the live demo](https://chaudharijeet.github.io/Dosemark/)** · [Contributors](CONTRIBUTORS.md)

Use fictional data only. The linked demo stores practice records in each browser and runs without Docker or a login. Use [the private PHP and MySQL installation](#local-setup) for batch corrections, updated matching, paged history and the test suite. The two versions have separate records.

**Which strip was recalled?**

*Mark each medicine packet with a simple hand-drawn symbol so you can match recalls to the exact purchase and printed batch.*

<p>
  <img src="https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/MySQL-8.4-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL 8.4">
  <img src="https://img.shields.io/badge/Vanilla-ES_Modules-F7DF1E?style=for-the-badge&logo=javascript&logoColor=1B1D33" alt="Vanilla ES Modules">
  <img src="https://img.shields.io/badge/Installable-PWA-6046E9?style=for-the-badge" alt="Installable PWA">
  <img src="https://img.shields.io/badge/Trackers-Zero-202237?style=for-the-badge" alt="Zero Runtime Trackers">
</p>

<p>
  <a href="docs/SRS.md">SRS Report</a> ·
  <a href="public/assets/classroom-kit.pdf">Printable Paper Kit</a> ·
  <a href="docs/demo.md">Classroom Scenarios</a> ·
  <a href="docs/how-it-works.md">Architecture &amp; WT Syllabus</a> ·
  <a href="#quick-start">Quick Start</a> ·
  <a href="#maintainers">Maintainers</a>
</p>

</div>

---

> [!IMPORTANT]
> **Classroom Prototype — Fictional Data Only.** All medicines, pharmacies, receipts, and recall notices in Dosemark are fictional. Never enter real health, prescription, or contact details. This project has no live regulator feed, sends no external messages, and provides no medical advice.

<div align="center">
  <img src="docs/dashboard.webp" width="900" alt="Dosemark desktop dashboard highlighting a recall for the triangle-and-dot marked Novacil 500 mg packet (batch NV-2841) alongside six current medicines">
  <br>
  <sub>Desktop dashboard showing the active <b>NV-2841</b> recall hero linked to its triangle-and-dot envelope mark, plus six current medicine cards.</sub>
</div>

---

## Why Dosemark?

Two purchases can share the same medicine name, strength, and manufacturer while belonging to completely different manufacturing batches. Dosemark bridges printed batch labels and everyday home storage without needing specialized hardware or cloud uploads.

| Real-World Problem | How Dosemark Helps |
| --- | --- |
| **Same medicine, different batches** | Assigns each purchase a distinct hand-drawn mark for its outer envelope or box so you inspect the right packet first. |
| **Cut blister strips with missing batches** | Lets you save a packet without a batch number, flags it as a **Possible match** if that product is recalled, and reconciles when the batch is added later. |
| **Recalls published after a pack is finished** | Retains `Finished`, `Returned`, and `Disposed` packets in history so late notices still generate alerts with the original envelope mark. |
| **Privacy concerns when scanning labels** | Runs OCR locally inside your browser using self-hosted Tesseract.js WASM — photos never leave your device, and every scan requires human verification. |

---

## Key Capabilities

| Area | Highlights |
| --- | --- |
| **Packet marks** | The chooser offers 16 drawings, then 36 numbered shapes, then codes such as `M1`. Existing marks stay attached to the original purchase. |
| **Recall matching** | `10mg` and `10 mg` resolve to one medicine when the name, manufacturer and form agree. Batch comparison preserves case, punctuation, leading zeros and the difference between `O` and `0`. |
| **Photo reading** | The self-hosted Tesseract.js reader works on a cropped printed English label. Review the extracted text, check each field and confirm before saving. Type unclear codes by hand or choose batch unknown. |
| **Correction history** | Verify a typo against the label, record the reason and recheck the notices. Older alerts keep the earlier batch and link to the latest update. |
| **Older purchases** | Search across pages by medicine, batch, maker, shop or mark. Current and finished packets of the same medicine appear on the relevant tabs. Marking a page of messages as read leaves later arrivals unread. |
| **Phone PWA &amp; Easy Reading Mode** | Installable web app manifest, standalone shortcuts, service worker shell caching, static offline fallback page, `Larger text` mode across screens, accessibility checks and larger touch targets. |
| **Role Separation &amp; Checkout Guard** | Switch between **Customer**, **Cedar Pharmacy**, **Riverbend Chemists**, **Notice editor**, and **Reviewer** inside an isolated workspace. Published recalls block checkout; store-scoped consent codes link future sales automatically. |
| **Defense-in-Depth Backend** | `public/router.php` enforces MIME/cache headers and returns `404` without creating throwaway workspaces; strict CSP, rotating CSRF tokens, row-locked `FOR UPDATE` rate limiting, idempotent retries, and isolated per-visitor workspaces. |

---

## System Architecture

```mermaid
flowchart LR
    subgraph Client["Browser / Installable PWA"]
        UI["HTML5 + CSS3 + ES Modules"]
        SW["Service Worker (offline.html + static shell)"]
        OCR["Tesseract.js WASM (on-device OCR)"]
    end

    subgraph Server["PHP 8.4 Web Container"]
        Router["public/router.php (headers + static guard)"]
        Entry["public/index.php + updates.php + health.php"]
        HTTP["app/http.php (CSRF, RBAC, throttle)"]
        Domain["app/domain.php (reconcile, checkout, marks)"]
        Views["app/ui.php + views/*.php"]
    end

    subgraph DB["MySQL 8.4 Container"]
        Core["workspaces, products, purchases"]
        Recall["notices, alerts, activity"]
        Shop["receipts, pharmacy_links, synced_sales"]
    end

    UI --> Router
    SW --> Router
    UI --> OCR
    Router --> Entry
    Entry --> HTTP
    HTTP --> Domain
    HTTP --> Views
    Domain --> Core
    Domain --> Recall
    Domain --> Shop
```

> **Note:** Each visitor gets an isolated practice workspace seeded with 11 fictional packets and 1 active recall (`DEMO-041`). Visible customer tabs poll `/updates.php` every 15 seconds without putting medicine names or receipt codes into URLs.

---

## Quick Start

Use the [browser demo](https://chaudharijeet.github.io/Dosemark/) for a quick introduction. The [classroom walkthrough](docs/demo.md) describes this repository’s PHP version, including features that require [local setup](#local-setup).

### Guided 2-Minute Tour

1. **Review alert** — Inspect the recall notice for **Novacil 500 mg**, batch `NV-2841`, marked with a triangle and dot.
2. **Compare batches** — Test `NV-3012` inside the comparator. It belongs to a different packet of the same medicine (note: a different batch does not guarantee safety in real life).
3. **Find &amp; scan** — Try **Purchases → Find by mark** or **Scan packet → Try sample**, then confirm the suggested fields before saving.
4. **Switch roles** — Open **Demo mode** to act as a pharmacy, notice editor, or reviewer, or download the two-page printable paper kit. All roles share your workspace's fictional records.

## Local setup

Install [Docker Desktop](https://www.docker.com/products/docker-desktop/) (with Docker Compose v2 supporting health check start intervals) and start it. No separate PHP, MySQL, or Node installation is required to run the app.

```sh
git clone https://github.com/chaudharijeet/medicine-recall-repo.git
cd medicine-recall-repo
./bin/start
```

On **Windows** (PowerShell):

```powershell
git clone https://github.com/chaudharijeet/medicine-recall-repo.git
cd medicine-recall-repo
.\bin\start.ps1
```

Or double-click `bin\start.cmd`. On PowerShell, if port 3000 is occupied, use `$env:PORT=3010; .\bin\start.ps1` and open [http://localhost:3010](http://localhost:3010). To connect an Android phone on the same Wi-Fi, run `$env:BIND_ADDRESS="0.0.0.0"; .\bin\start.ps1` and allow TCP port `3000` in Windows Defender Firewall.

Open **[http://localhost:3000](http://localhost:3000)**. The first build downloads Docker images and requires internet access.

Each guest visit starts with 11 packet records. To keep your practice list across browser restarts, open the avatar menu → **Account &amp; preferences** and save a made-up username with a practice-only password. Use a private window for a fresh guest workspace.

### Updating an existing installation

Save a practice account before rebuilding because the PHP session will be replaced. Keep the existing `.env` and Docker volume. To back up a running installation, use a private directory outside the repository and keep the dump out of Git.

```sh
umask 077
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --single-transaction --no-tablespaces -u "$MYSQL_USER" "$MYSQL_DATABASE"' > "../dosemark-backup-$(date +%Y%m%d-%H%M%S).sql"
```

Check that the dump succeeded and contains the expected tables. With local work saved, run `git pull --ff-only` on `main`, then `./bin/start`. Migration 004 preserves legacy product IDs as aliases, reconnects purchases, receipts and notices, and checks for missed matches. This can create newly visible alerts on old purchases. Older events with no provable batch show that information as unavailable. Keep the backup until you have checked your saved list.

<details>
<summary><b>Daily Docker Commands</b></summary>

<br>

| Goal | Command |
| --- | --- |
| First run or rebuild after editing files | `./bin/start` |
| Restart the existing build | `docker compose up --wait` |
| Check whether both services are healthy | `docker compose ps` |
| Stop both services and keep saved data | `docker compose down` |
| View recent PHP logs | `docker compose logs --tail 40 web` |
| Use another port if `3000` is busy | `PORT=3010 ./bin/start` |

</details>

<details>
<summary><b>Storage, <code>.env</code> &amp; Troubleshooting</b></summary>

<br>

- `bin/setup` generates a random database password once into an ignored `.env` file and builds the `web` image.
- `./bin/start` waits for MySQL, applies sorted SQL migrations under a database lock (`GET_LOCK`), and confirms `/health.php` reports `{"ready":true}`.
- MySQL data persists in the named `mysql` volume. Keep `.env` private; deleting the volume erases saved practice accounts.
- Rebuilding the `web` container clears active PHP sessions — sign back in to reopen a saved practice account.
- If the site does not load, confirm Docker Desktop is running and inspect `docker compose ps`. For database credential errors, restore the original local `.env` created for that volume. Never post credentials, private data, or unredacted logs in GitHub issues.

</details>

---

## Verification &amp; CI

With the containers running, lint all PHP files, apply migrations, and execute the domain rule suite:

```sh
docker compose exec -T web sh bin/check
```

For the optional label-parser and browser/accessibility suite, install [Node.js LTS](https://nodejs.org/) and run:

```sh
npm ci --ignore-scripts
npx playwright install chromium
npm test
```

- Set `TEST_URL=http://127.0.0.1:3010/` (including the trailing slash) to target a custom port.
- Set `CHROME` to an existing Chrome/Chromium binary to skip downloading Playwright's Chromium.
- [`checks.yml`](.github/workflows/checks.yml) runs on pull requests and pushes to `main`. It builds the containers and checks PHP syntax, migrations and domain behaviour on MySQL. Node tests cover label parsing. Playwright runs the browser scenarios in Chrome and `axe-core` checks key screens for accessibility issues.

---

## Project Structure

```text
.
├── app/                   # Core PHP backend modules
│   ├── database.php       # PDO MySQL helper & nest-safe atomic() transactions
│   ├── demo.php           # Guest workspace seeding & opportunistic cleanup
│   ├── domain.php         # Batch matching, reconciliation, receipts, consent
│   ├── history.php        # Scoped purchases, alert history and pagination
│   ├── http.php           # Sessions, CSP, CSRF, RBAC, throttling, POST router
│   └── ui.php             # Escaping, SVG icons/marks, badges, card grouping
├── bin/                   # Setup, start, check, and locked SQL migration CLI
├── database/              # Ordered SQL migrations (001–004)
├── docs/                  # SRS, classroom scenarios, WT walkthrough, screenshot, licenses
├── public/                # Web root (router.php, index.php, health.php, updates.php)
│   ├── manifest.webmanifest
│   ├── sw.js
│   ├── offline.html
│   └── assets/            # CSS, ES modules, fonts, PWA icons, OCR WASM, PDF kit
├── tests/                 # Migration, domain, label and browser checks
├── views/                 # Server-rendered PHP templates (13 screens & dialogs)
├── Dockerfile             # PHP 8.4 CLI image running as non-root www-data
└── compose.yaml           # PHP 8.4 (4 workers) + MySQL 8.4 stack
```

---

## Maintainers

[Jeet Chaudhari](https://github.com/chaudharijeet) is the [code owner](.github/CODEOWNERS). See [Contributors](CONTRIBUTORS.md) for project credits.

---

## Boundaries &amp; Credits

Use Dosemark locally or in an owner-only classroom preview. Anyone inside a practice workspace can switch roles to explore the workflow; PHP's built-in server, simulated consent, and role switcher are designed strictly for educational demonstration.

- See [safeguards and limitations](docs/how-it-works.md#safeguards-and-limitations) for what a real health service would additionally require.
- See [asset credits and licenses](docs/licenses/README.md) for fonts, icons, and Tesseract.js licensing.
