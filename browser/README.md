# Portable Dosemark

The offline edition runs PHP 8.4.29 with SQLite inside a browser worker. Open **How Dosemark works** to see the version supplied by PHP itself. The main Docker project still runs PHP with MySQL.

## Rebuild from source

Use Node.js 24.22 or newer, Python 3.11 or newer and curl. Run from the repository root. The first build downloads npm dependencies and two hash-checked runtime files. Opening the resulting HTML requires no network connection.

```sh
cd browser
npm ci --ignore-scripts
python3 build.py
node --disallow-code-generation-from-strings testengine.mjs
node domaincheck.mjs
node testreader.mjs
node testdom.mjs
python3 package_demo.py
```

The build creates `browser/dist` for static hosting and `browser/Dosemark.html` for standalone use. Packaging writes `Dosemark.zip` at the repository root with one HTML file. Chrome and Safari may store local files differently. Moving or renaming the file can create a separate practice workspace.

For a real browser check, return to the project root. Run `npm ci --ignore-scripts`, `npx playwright install chromium` and `node tests/offline.cjs`. The test extracts the ZIP and opens it with networking disabled. On managed machines where Chromium disallows local file URLs, `OFFLINE_FIXTURE=1 node tests/offline.cjs` supplies the same document from memory. That mode does not check local-file permissions.

## Runtime provenance

The PHP release is [8.4.29](https://www.php.net/ChangeLog-8.php#8.4.29). The **WebAssembly build is pre-release**. It comes from [WordPress Playground pull request 4986](https://github.com/WordPress/wordpress-playground/pull/4986), pinned at [d6770328](https://github.com/WordPress/wordpress-playground/tree/d6770328d49b7d571744e21f163fd05da04f91f3/packages/php-wasm/web-builds/8-4/asyncify). The published npm web build at the time of this update still supplied PHP 8.4.28.

[The runtime manifest](runtime.py) pins the matching JavaScript loader and WebAssembly module by SHA-256. It checks both even on cache hits and refuses to build on mismatch. The browser adapter uses `@php-wasm/universal` 3.1.71. A hash verifies file identity, not the security of the upstream build. Use this edition for demonstrations only.

For a future update, prefer a stable upstream release. Review the upstream changes, update both artifacts together, check the version assertions in the worker and browser tests, rebuild, then run the full suite. Never substitute a version string for an actual runtime update.

## Data flow

- [prepare.py](prepare.py) converts a copy of the schema and queries to SQLite. The PHP and MySQL server files stay intact.
- [virtual.js](virtual.js) runs the PHP files. [worker.js](worker.js) saves a SQLite snapshot to IndexedDB when available.
- [shell.js](shell.js) sends form entries to the local worker. The English label reader and its sample image are included.
- An exported copy is **always a fresh classroom demo**. Existing browser records remain in that browser profile. Keep real data out of this project.

## Third-party software

The bundled WordPress Playground components are GPL-2.0-or-later. See the [pinned source and build instructions](https://github.com/WordPress/wordpress-playground/tree/d6770328d49b7d571744e21f163fd05da04f91f3/packages/php-wasm/compile), the [WordPress Playground repository](https://github.com/WordPress/wordpress-playground) and [PHP source and license](https://github.com/php/php-src/tree/php-8.4.29). Open **How Dosemark works → Credits and licenses** for the notices packaged in the demo. See [asset credits](../docs/licenses/README.md) for the reader, fonts, illustrations and icons.
