// Export the hand-drawn product SVGs (design/assets/products) to 800×800 WebP files in seed/images/products/
// (WordPress blocks SVG uploads by default – DESIGN-REVIEW DR-11). The SVG text is rendered with the
// self-hosted fonts (design/assets/fonts), so the labels look the same as in the wireframes.
// Two drip-box variants get their own label/colour so the two drip bag products are not identical.
//
// Usage (from the project root): node sites/moc-roastery/seed/tools/export-product-images.mjs
// Needs the Playwright module from qa/node_modules and the system Chrome (channel "chrome"). Local only, no network.
import { createRequire } from 'node:module';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const site = resolve(here, '../..');
const root = resolve(site, '../..');
const require = createRequire(join(root, 'qa', 'package.json'));
const { chromium } = require('playwright');

const srcDir = join(site, 'design', 'assets', 'products');
const fontDir = join(site, 'design', 'assets', 'fonts');
const outDir = join(site, 'seed', 'images', 'products');
const SIZE = 800;

const dripLabel = (title, size) => [
  ['font-size="26" fill="#2B1D14">Drip bags<', `font-size="${size}" fill="#2B1D14">${title}<`],
  ['>10 sachets<', '>10 drip bags<'],
];

/** @type {{src: string, out: string, replace?: string[][]}[]} */
const jobs = [
  ...[
    'bag-da-lat-honey', 'bag-da-lat-honey-250g', 'bag-da-lat-honey-500g', 'bag-da-lat-honey-1kg',
    'bag-cau-dat-washed', 'bag-khe-sanh-bourbon', 'bag-son-la-natural', 'bag-moc-house-blend',
    'bag-bmt-robusta', 'bag-moc-phin-blend', 'bag-espresso-no1',
    'v60-dripper', 'gooseneck-kettle', 'gift-combo',
  ].map((name) => ({ src: name, out: name })),
  { src: 'drip-box', out: 'drip-box-da-lat-honey', replace: dripLabel('Da Lat Honey', 22) },
  {
    src: 'drip-box',
    out: 'drip-box-son-la-natural',
    replace: [
      ...dripLabel('Son La Natural', 20),
      ['fill="#3F5A2E"', 'fill="#A56A3A"'],
      ['fill="#2F4622"', 'fill="#7A3A16"'],
      ['stroke="#2F4622"', 'stroke="#7A3A16"'],
    ],
  },
];

// Fonts are inlined as data: URLs (a page opened with setContent may not load file:// fonts).
const fontCss = readFileSync(join(fontDir, 'fonts.css'), 'utf8').replace(
  /url\(\.\/([^)]+)\)/g,
  (_, file) => `url(data:font/woff2;base64,${readFileSync(join(fontDir, file)).toString('base64')})`,
);

mkdirSync(outDir, { recursive: true });
const browser = await chromium.launch({ channel: 'chrome' });
const page = await browser.newPage({ viewport: { width: SIZE, height: SIZE }, deviceScaleFactor: 1 });

for (const job of jobs) {
  let svg = readFileSync(join(srcDir, `${job.src}.svg`), 'utf8');
  for (const [from, to] of job.replace || []) {
    if (!svg.includes(from)) throw new Error(`${job.out}: "${from}" not found in ${job.src}.svg`);
    svg = svg.replaceAll(from, to);
  }
  svg = svg.replace('<svg ', `<svg width="${SIZE}" height="${SIZE}" `);
  await page.setContent(
    `<!doctype html><html><head><style>${fontCss} html,body{margin:0;padding:0} svg{display:block}</style></head><body>${svg}</body></html>`,
  );
  await page.evaluate(() => document.fonts.ready);
  const png = await page.screenshot({ clip: { x: 0, y: 0, width: SIZE, height: SIZE } });
  const webp = await page.evaluate(async ({ b64, size }) => {
    const img = new Image();
    img.src = `data:image/png;base64,${b64}`;
    await img.decode();
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    canvas.getContext('2d').drawImage(img, 0, 0);
    return canvas.toDataURL('image/webp', 0.9).split(',')[1];
  }, { b64: png.toString('base64'), size: SIZE });
  const file = join(outDir, `${job.out}.webp`);
  writeFileSync(file, Buffer.from(webp, 'base64'));
  console.log(`✓ ${job.out}.webp (${Math.round(Buffer.from(webp, 'base64').length / 1024)} KB)`);
}

await browser.close();
