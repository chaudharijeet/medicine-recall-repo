# Dosemark

## Open the demo without installation

[Open the private online demo](https://dosemark-wt-demo.blondeheart256.chatgpt.site) or [download Dosemark.zip](https://github.com/chaudharijeet/medicine-recall-repo/raw/refs/heads/demo-offline/Dosemark.zip) while signed in to GitHub. On a Mac, double-click the ZIP, then open **Dosemark.html** in Chrome or Safari. If Safari already unpacked the ZIP, open the HTML file in Downloads.

Choose **Review alert** and compare the batch numbers **NV-2841** and **NV-3012**. You can also try **Scan packet → Try sample**.

The portable demo runs PHP and SQLite inside your browser. Practice records are stored locally when browser storage is available. Your online and offline copies start with separate data. Use only fictional details.

The [main branch](https://github.com/chaudharijeet/medicine-recall-repo/tree/main) contains the full PHP and MySQL submission. This branch adds a downloadable classroom copy. See [the build notes](browser/README.md) to recreate it.

## About the project

**Which strip was recalled?** Two purchases can have the same medicine name, strength and manufacturer, yet come from different batches. Dosemark gives each packet a simple mark you can draw on its outer envelope. When a notice arrives, the mark helps you find that specific purchase and check the printed batch.

A dynamic **PHP 8.4 + MySQL 8.4** Web Technology project. The medicines, shops and notices are fictional. Never enter real health or contact information. This classroom prototype has no live regulator feed, external messaging or medical decision-making capability.

![Dosemark on a desktop with a recall for the triangle-marked packet and six current medicines](docs/dashboard.webp)

[Print the two-page demo kit](public/assets/classroom-kit.pdf) · [Run the classroom scenarios](docs/demo.md) · [Understand the PHP and WT syllabus](docs/how-it-works.md)

## Run the PHP and MySQL project on a Mac

Install [Docker Desktop](https://www.docker.com/products/docker-desktop/) and start it. Docker runs both PHP and MySQL for you. Use a current Docker Compose v2 with support for health check start intervals. The first build downloads the images and needs internet access.

If you already have this branch on your computer, open Terminal in its folder and run `./bin/start`. To get a new copy of the private project, sign in to GitHub with an account that has access and run these commands in Terminal.

```sh
git clone --branch main https://github.com/chaudharijeet/medicine-recall-repo.git
cd medicine-recall-repo
./bin/start
```

Open **[http://localhost:3000](http://localhost:3000)**. No sign-up, API key or separate PHP, MySQL or Node installation is needed to try the site.

1. Open **Review alert**. The notice covers Novacil 500 mg, batch `NV-2841`, marked with a triangle and dot.
2. Compare `NV-3012`. It belongs to a different packet of the same medicine. A different batch gives no general guarantee of safety.
3. Try **Purchases → Find by mark** or **Scan packet → Try sample**. Check the suggested details before saving.
4. Use **Demo mode** to change roles or download the paper kit. All roles in your demo share the same fictional records.

Each new guest session starts with 11 packet records. Use the avatar → **Account & preferences** to save a practice account before closing the browser. Use a new made-up username and a practice-only password. A separate private browsing window gives you a fresh example.

### Daily commands

| Goal | Command |
| --- | --- |
| First run or rebuild after editing files | `./bin/start` |
| Restart the existing build | `docker compose up --wait` |
| See whether both services are ready | `docker compose ps` |
| Stop both services and keep saved data | `docker compose down` |
| See recent PHP logs | `docker compose logs --tail 40 web` |
| Use another port if 3000 is busy | `PORT=3010 ./bin/start` |

`bin/setup` generates a random database password once in an ignored `.env` file and builds the web image. The start script waits for MySQL, applies new SQL migrations and checks `/health.php`. MySQL saves records in the named `mysql` volume. Keep the matching `.env` file private. Removing the volume erases saved practice accounts. Rebuilding the web container clears active PHP sessions, so sign back in to recover a saved account.

If the page is unavailable, make sure Docker Desktop is running, then check `docker compose ps`. A first start can take several minutes. For a database password error, restore the original local `.env` for that volume. Never post credentials, private data or unredacted logs in a GitHub issue.

## What works

- Register a whole packet or cut strip manually, by reviewing a photo, by linking a one-use receipt, or through a connected demo pharmacy.
- Find the right packet by its mark. Search purchases by medicine, maker, pharmacy, mark name or batch. View current and past records.
- Block checkout for a published recall. Draft, review, publish and withdraw notices. Check earlier purchases and purchases added after publication.
- Keep uncertain matches separate from confirmed ones. A missing batch can be supplied later. An earlier alert remains visible when a new update replaces it.
- Keep an inbox and preview SMS, WhatsApp and email text. A visible customer tab checks for new purchases and alerts every 15 seconds. Closing the site stops these checks.
- Read one clearly printed English label or invoice line locally using the bundled Tesseract.js reader. The site does not upload your image. Recognition can misread small, reflective or cut labels.

## Run the checks

With the app running, check PHP syntax, migrations and the database rules.

```sh
docker compose exec -T web sh bin/check
```

For optional browser checks, install [Node.js LTS](https://nodejs.org/) on your computer, then run the following commands from this folder.

```sh
npm ci --ignore-scripts
npx playwright install chromium
npm test
```

The browser suite creates fictional accounts on the local server. To use a custom port, set `TEST_URL=http://127.0.0.1:3010/` before `npm test`. The trailing slash matters. Set `CHROME` to an existing Chrome or Chromium executable to use it instead of the Playwright download.

[GitHub Actions](.github/workflows/checks.yml) repeats the build, PHP and MySQL tests, photo reader checks, browser scenarios and automated accessibility checks for pull requests and pushes to `main`. A green check means those checks passed. Deployment and merging remain separate decisions.

## Boundaries

Use this project locally or in an owner-only classroom preview. Anyone can switch roles inside their own practice workspace. The PHP development server, simulated consent and role switcher are designed for this exercise. For the additional work a real health service would require, see [the safeguards and limitations](docs/how-it-works.md#safeguards-and-limitations). [Asset credits and licenses](docs/licenses/README.md) are included.
