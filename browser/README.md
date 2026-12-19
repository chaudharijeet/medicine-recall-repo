# Portable Dosemark

The PHP/MySQL project in this branch remains runnable with Docker. These files build a separate version for a student who needs to open the working demo in a browser without a server.

## Build and check

With Python 3.11 or newer and Node.js 24.22 or newer, run these commands from the project root.

```sh
cd browser
npm ci --ignore-scripts
python3 build.py
node domaincheck.mjs
node --disallow-code-generation-from-strings testengine.mjs
node testdom.mjs
node testreader.mjs
python3 package_demo.py
```

The build prepares `browser/dist` and a self-contained `browser/Dosemark.html`. Packaging writes `Dosemark.zip` at the project root with just the standalone file. The file contains its own copy of the reader, sample packet, original images, fonts and classroom kit. Open **How Dosemark works** to download the credits and licenses.

## Implementation

- `prepare.py` reads the original PHP templates and adapts the database queries and schema for SQLite in memory. The main application's source files stay unchanged.
- `virtual.js` runs PHP 8.4 through the WordPress Playground runtime. `worker.js` stores practice records in IndexedDB on this browser when available.
- `shell.js` routes the original forms to that PHP process. The label reader uses the included English data. It never sends a picture to a server.
- The PHP domain suite checks recall and pharmacy rules. The worker and DOM tests cover the runtime and navigation. The reader test exercises the packaged model on the sample image. These checks do not measure rendering in every browser.

Browser storage can be cleared by the browser or by the user. Local files and different sites may have their own separate storage. This is a classroom exercise. Do not enter real patient details or use it for treatment decisions.
