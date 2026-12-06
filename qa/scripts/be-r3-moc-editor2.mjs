// moc-roastery – QC-BACKEND vòng 3, phần 2: media, testimonial +/-, best sellers, inserter, SEO, shortcode thô. KHÔNG lưu.
import { createRequire } from 'node:module';
import path from 'node:path';
import fs from 'node:fs';
import { fileURLToPath } from 'node:url';
import { cookieLogin } from '../helpers/wp-cookie-login.mjs';

const require = createRequire(import.meta.url);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const { chromium } = require(path.join(__dirname, '..', 'node_modules', 'playwright-core'));
const BASE = 'http://localhost:8881';
const OUT = path.join(__dirname, '..', 'artifacts', 'moc-roastery', 'be-r3');
let browser;
try { browser = await chromium.launch({ channel: 'chrome' }); } catch { browser = await chromium.launch(); }
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
await cookieLogin(ctx, 'moc-roastery');
const page = await ctx.newPage();
const errors = [];
page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text().slice(0, 200)); });
page.on('pageerror', (e) => errors.push('pageerror ' + e.message.slice(0, 200)));
page.on('dialog', (d) => d.dismiss());
const out = {};
const step = async (name, fn) => { try { out[name] = await fn(); } catch (e) { out[name] = 'ERR ' + e.message.split('\n')[0].slice(0, 300); } };
const open = async (id) => {
  await page.goto(`${BASE}/wp-admin/post.php?post=${id}&action=edit`, { waitUntil: 'load' });
  await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks().length >= 0 && document.querySelector('iframe[name="editor-canvas"]'), null, { timeout: 60000 });
  await page.evaluate(() => { try { wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); } catch (e) {} });
  await page.waitForTimeout(2000);
};
const blocks = () => page.evaluate(() => { const all = []; const walk = (l) => l.forEach((b) => { all.push(b); walk(b.innerBlocks); }); walk(wp.data.select('core/block-editor').getBlocks()); return all; });

await open(133);
const root = page.frameLocator('iframe[name="editor-canvas"]');
await page.evaluate(() => { wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/block'); });

// Media replace (hero): Replace trên toolbar -> Media Library -> chọn ảnh khác
await step('mediaReplaceHero', async () => {
  const b = root.locator('[data-type="moc/hero"]').first();
  await b.scrollIntoViewIfNeeded(); await b.click({ position: { x: 5, y: 5 } });
  const before = await b.locator('img').first().getAttribute('src');
  const rep = page.getByRole('button', { name: /Replace photo/ }).first();
  await rep.click();
  const lib = page.getByText('Open Media Library').first();
  if (await lib.count()) await lib.click();
  await page.locator('.media-modal').waitFor({ timeout: 20000 });
  await page.locator('.media-modal .media-menu-item', { hasText: 'Media Library' }).click(); await page.waitForSelector('.media-modal li.attachment');
  const items = page.locator('.media-modal li.attachment');
  const n = await items.count();
  let picked = null;
  for (let i = 0; i < Math.min(n, 12); i++) {
    await items.nth(i).click();
    picked = i; break;
  }
  await page.screenshot({ path: path.join(OUT, 'media-modal.png') });
  await page.locator('.media-modal .media-button-select, .media-modal button.media-button-select').first().click();
  await page.waitForTimeout(1500);
  const after = await b.locator('img').first().getAttribute('src');
  await page.screenshot({ path: path.join(OUT, 'hero-image-replaced.png') });
  return { attachments: n, changed: before !== after, before: before?.split('/').pop(), after: after?.split('/').pop() };
});
await step('mediaReplaceStory', async () => {
  const b = root.locator('[data-type="moc/story"]').first();
  await b.scrollIntoViewIfNeeded(); await b.click({ position: { x: 5, y: 5 } });
  const before = await b.locator('img').first().getAttribute('src');
  await page.getByRole('button', { name: /Replace photo/ }).first().click();
  const lib = page.getByText('Open Media Library').first();
  if (await lib.count()) await lib.click();
  await page.locator('.media-modal').waitFor({ timeout: 20000 });
  await page.locator('.media-modal .media-menu-item', { hasText: 'Media Library' }).click(); await page.waitForSelector('.media-modal li.attachment');
  const items = page.locator('.media-modal li.attachment');
  const n = await items.count();
  await items.nth(Math.min(5, n - 1)).click();
  await page.locator('.media-modal .media-button-select').first().click();
  await page.waitForTimeout(1500);
  const after = await b.locator('img').first().getAttribute('src');
  return { changed: before !== after, before: before?.split('/').pop(), after: after?.split('/').pop() };
});

// Testimonial: thêm bằng "+" (appender trong block cha) và xóa bằng toolbar
await step('testimonials', async () => {
  const count = async () => (await blocks()).filter((b) => b.name === 'moc/testimonial').length;
  const before = await count();
  const parent = root.locator('[data-type="moc/testimonials"]').first();
  await parent.scrollIntoViewIfNeeded();
  const appender = parent.getByRole('button', { name: /Add customer quote/ });
  await appender.click(); await page.waitForTimeout(800);
  const added = await count();
  await page.screenshot({ path: path.join(OUT, 'testimonial-added.png') });
  await page.evaluate(() => { const p = wp.data.select('core/block-editor').getBlocks().find((b) => b.name === 'moc/testimonials'); wp.data.dispatch('core/block-editor').selectBlock(p.innerBlocks[p.innerBlocks.length - 1].clientId); });
  await page.waitForTimeout(500);
  await page.locator('.block-editor-block-toolbar').getByRole('button', { name: 'Options' }).first().click();
  const items = await page.getByRole('menuitem').allInnerTexts();
  await page.screenshot({ path: path.join(OUT, 'testimonial-options-menu.png') });
  await page.locator('.components-menu-group').getByRole('menuitem', { name: /^Delete/ }).first().click();
  await page.waitForTimeout(1000);
  return { before, added, menuItems: items, afterDelete: await count() };
});

// Best sellers: đổi số sản phẩm
await step('bestSellers', async () => {
  const b = root.locator('[data-type="moc/best-sellers"]').first();
  await b.scrollIntoViewIfNeeded(); await b.click({ position: { x: 3, y: 3 } });
  await page.waitForTimeout(1500);
  const cnt = () => b.locator('li.product, .products .product, [class*="product"] img').count();
  const attrs = (await blocks()).find((x) => x.name === 'moc/best-sellers').attributes;
  const gridBefore = (await blocks()).find((x) => x.name === 'moc/best-sellers-grid');
  // đổi trên inspector nếu có control; fallback dispatch
  const range = page.locator('.block-editor-block-inspector input[type="number"], .block-editor-block-inspector input[type="range"]').first();
  const before = await b.locator('li.product').count();
  if (await range.count()) {
    await range.fill('2'); await range.press('Tab');
  }
  await page.waitForTimeout(3500);
  const after2 = await b.locator('li.product').count();
  await page.screenshot({ path: path.join(OUT, 'best-sellers-2.png') });
  if (await range.count()) { await range.fill('6'); await range.press('Tab'); await page.waitForTimeout(3500); }
  const after6 = await b.locator('li.product').count();
  return { attrs, hasControl: await range.count(), before, after2, after6 };
});

// Shortcode thô trên canvas
await step('rawShortcodeOnCanvas', () => page.frame({ name: 'editor-canvas' }).evaluate(() => (document.body.innerText.match(/\[moc_[a-z_]+\]/g) || [])));

await step('inserter', async () => {
  const blockCats = await page.evaluate(() => wp.blocks.getCategories().map((c) => c.slug + ':' + c.title));
  const mocTypes = await page.evaluate(() => wp.blocks.getBlockTypes().filter((b) => b.name.startsWith('moc/')).map((b) => b.name + '|' + b.category + '|' + (b.example ? 'ex' : 'noex') + '|' + (b.parent ? 'child' : 'top')));
  const patterns = await page.evaluate(async () => { const r = await wp.apiFetch({ path: '/wp/v2/block-patterns/patterns' }); return r.map((p) => p.name + '|' + (p.categories || []).join(',')); });
  await page.getByRole('button', { name: /Block Inserter|Toggle block inserter/ }).first().click();
  await page.waitForSelector('.block-editor-inserter__menu');
  await page.waitForTimeout(800);
  const header = await page.locator('.block-editor-inserter__panel-header, .block-editor-inserter__block-list h2').allInnerTexts();
  const first = await page.locator('.block-editor-inserter__block-list .block-editor-block-types-list__item-title').allInnerTexts();
  await page.screenshot({ path: path.join(OUT, 'inserter-blocks.png') });
  return { blockCats, mocTypes, header: header.slice(0, 6), firstItems: first.slice(0, 20), sitePatterns: patterns.filter((x) => /moc/i.test(x)), allPatternCount: patterns.length };
});
console.log(JSON.stringify(out, null, 1));
console.log('console errors', JSON.stringify(errors));
await browser.close();
