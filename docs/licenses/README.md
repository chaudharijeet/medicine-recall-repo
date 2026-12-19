# Asset credits

The Dosemark logo, packet marks, sample label and classroom kit were created for this project. The medicine illustrations are original 3D renders. The screenshot shows a seeded practice workspace.

## Local website assets

| Asset | Source | Terms |
| --- | --- | --- |
| DM Sans variable, Latin subset | [@fontsource-variable/dm-sans 5.3.1](https://www.npmjs.com/package/@fontsource-variable/dm-sans/v/5.3.1) | [SIL Open Font License](DM-Sans.txt) |
| Caveat, Latin subset | [@fontsource/caveat 5.3.1](https://www.npmjs.com/package/@fontsource/caveat/v/5.3.1) | [SIL Open Font License](Caveat.txt) |
| Selected SVG icons combined into `icons.svg` | [lucide-static 1.94.0](https://www.npmjs.com/package/lucide-static/v/1.94.0) | [ISC and included MIT notices](Lucide.txt) |
| OCR client and worker | [Tesseract.js 6.0.1](https://github.com/naptha/tesseract.js) | [Apache 2.0](Tesseract.txt) and accompanying bundle notices under [public/assets/reader](../../public/assets/reader) |
| LSTM WebAssembly build | [tesseract.js-core 6.1.2](https://github.com/naptha/tesseract.js-core) | [Apache 2.0](Tesseract-core.txt) |
| English recognition data | [@tesseract.js-data/eng 1.0.0](https://www.npmjs.com/package/@tesseract.js-data/eng/v/1.0.0), `4.0.0_best_int/eng.traineddata.gz` | [Tesseract language data](https://github.com/tesseract-ocr/tessdata_fast) under [Apache 2.0](Tesseract.txt). The distribution package declares MIT. |

The PDF embeds subsets of DM Sans and [DejaVu Sans Mono](DejaVu.txt). The application serves fonts, icons, worker, model and images from its own origin. Playwright and axe-core are development dependencies used only by the test suite.
