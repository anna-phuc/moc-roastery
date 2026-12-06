// moc-roastery – QC-BACKEND vòng 3: block editor Home (133). CHỈ MỞ, KHÔNG lưu. Đăng nhập bằng cookie tạm.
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
fs.mkdirSync(OUT, { recursive: true });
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
const step = async (name, fn) => { try { out[name] = await fn(); } catch (e) { out[name] = 'ERR ' + e.message.split('\n')[0].slice(0, 200); } };

await page.goto(`${BASE}/wp-admin/post.php?post=133&action=edit`, { waitUntil: 'load' });
// đóng welcome guide nếu có
await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks().length > 0, null, { timeout: 60000 });
await page.evaluate(() => { try { wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); wp.data.dispatch('core/preferences').set('core/edit-post', 'fullscreenMode', false); } catch (e) {} });
await page.waitForTimeout(2500);
await page.screenshot({ path: path.join(OUT, 'home-editor-top.png') });

await step('blocks', () => page.evaluate(() => {
  const all = []; const walk = (l) => l.forEach((b) => { all.push(b); walk(b.innerBlocks); });
  walk(wp.data.select('core/block-editor').getBlocks());
  const names = {}; all.forEach((b) => { names[b.name] = (names[b.name] || 0) + 1; });
  return { total: all.length, invalid: all.filter((b) => !b.isValid).map((b) => b.name), names };
}));
out.consoleAfterOpen = [...errors];

// canvas iframe?
const frameLoc = page.frameLocator('iframe[name="editor-canvas"]');
const hasIframe = await page.locator('iframe[name="editor-canvas"]').count();
out.iframeCanvas = hasIframe;
const root = hasIframe ? frameLoc : page;

await step('cssLikeFront', () => hasIframe ? page.frame({ name: 'editor-canvas' }).evaluate(() => {
  const h = document.querySelector('.wp-block-moc-hero h1, [data-type="moc/hero"] h1');
  const cs = h ? getComputedStyle(h) : null;
  return { h1: !!h, font: cs?.fontFamily.slice(0, 60), size: cs?.fontSize, themeCssLinks: [...document.querySelectorAll('link[rel=stylesheet],style')].filter((s) => /moc-child|main\.min|editor/.test(s.href || s.textContent.slice(0, 5000))).length };
}) : 'no iframe');

// gõ vào H1 hero
await step('typeHeroH1', async () => {
  const h1 = root.locator('[data-type="moc/hero"] h1 [contenteditable], [data-type="moc/hero"] h1[contenteditable]').first();
  const h = (await h1.count()) ? h1 : root.locator('[data-type="moc/hero"] [contenteditable="true"]').first();
  await h.scrollIntoViewIfNeeded();
  const before = await h.innerText();
  await h.click(); await page.keyboard.press('End'); await page.keyboard.type(' QCX');
  const after = await h.innerText();
  await page.screenshot({ path: path.join(OUT, 'home-hero-typed.png') });
  return { before: before.slice(0, 60), changed: after.includes('QCX') };
});
// gõ vào từng block moc/*
await step('typePerBlock', async () => {
  const res = {};
  for (const n of ['hero', 'best-sellers', 'story', 'testimonials', 'newsletter', 'free-shipping-bar']) {
    const b = root.locator(`[data-type="moc/${n}"]`).first();
    if (!(await b.count())) { res[n] = 'absent'; continue; }
    await b.scrollIntoViewIfNeeded();
    const ce = b.locator('[contenteditable="true"]').first();
    if (!(await ce.count())) { res[n] = 'no-editable'; continue; }
    await ce.click(); await page.keyboard.press('End'); await page.keyboard.type('ZQ');
    res[n] = (await ce.innerText()).includes('ZQ');
  }
  return res;
});
await step('typeStoryTextAndButtons', async () => {
  const b = root.locator('[data-type="moc/story"]').first();
  return await b.locator('[contenteditable="true"]').count();
});
// ảnh hero / story: MediaUpload
await step('mediaReplace', async () => {
  const res = {};
  for (const n of ['hero', 'story']) {
    const b = root.locator(`[data-type="moc/${n}"]`).first();
    await b.scrollIntoViewIfNeeded(); await b.click({ position: { x: 5, y: 5 } });
    const imgBefore = await b.locator('img').first().getAttribute('src');
    // nút thay ảnh trên toolbar hoặc inspector
    const btn = page.locator('button:has-text("Replace"), button:has-text("Change photo"), button:has-text("Replace photo"), button:has-text("Choose photo"), button:has-text("Select")').first();
    res[n] = { img: !!imgBefore, replaceBtns: await page.locator('.block-editor-block-toolbar button, .block-editor-block-inspector button').filter({ hasText: /replace|photo|image|change/i }).count() };
  }
  await page.screenshot({ path: path.join(OUT, 'home-story-selected.png') });
  return res;
});
fs.writeFileSync(path.join(OUT, 'moc-editor-stage1.json'), JSON.stringify(out, null, 1));
console.log(JSON.stringify(out, null, 1));
console.log('console errors', JSON.stringify(errors));
await browser.close();
