// moc-roastery – QC-BACKEND vòng 4, phần 3: xóa token bằng Backspace/Delete; sidebar hero-fact có token; (tùy) đọc editor/front. KHÔNG lưu.
import { createRequire } from 'node:module';
import path from 'node:path';
import fs from 'node:fs';
import { fileURLToPath } from 'node:url';
import { cookieLogin } from '../helpers/wp-cookie-login.mjs';

const require = createRequire(import.meta.url);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const { chromium } = require(path.join(__dirname, '..', 'node_modules', 'playwright-core'));
const BASE = 'http://localhost:8881';
const OUT = path.join(__dirname, '..', 'artifacts', 'moc-roastery', 'be-r4');
const MODE = process.argv[2] || 'remove';
let browser;
try { browser = await chromium.launch({ channel: 'chrome' }); } catch { browser = await chromium.launch(); }
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
await cookieLogin(ctx, 'moc-roastery');
const page = await ctx.newPage();
const errors = [];
page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text().slice(0, 200)); });
page.on('dialog', (d) => d.accept());
const out = {};
await page.goto(`${BASE}/wp-admin/post.php?post=133&action=edit`, { waitUntil: 'load' });
await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks().length > 0 && document.querySelector('iframe[name="editor-canvas"]'), null, { timeout: 60000 });
await page.evaluate(() => { try { wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); } catch (e) {} });
await page.waitForTimeout(2500);
const root = page.frameLocator('iframe[name="editor-canvas"]');
const fr = () => page.frame({ name: 'editor-canvas' });
const tok = () => fr().evaluate(() => [...document.querySelectorAll('.moc-token')].map((t) => t.getAttribute('data-moc-token') + '=' + t.textContent.trim()));
out.valuesEditor = await tok();
if (MODE === 'remove') {
  const el = root.locator('[data-type="moc/hero-fact"]').nth(2).locator('[contenteditable="true"]').first();
  await el.scrollIntoViewIfNeeded(); await el.click(); await page.keyboard.press('End');
  await page.getByRole('button', { name: 'Insert value from Site settings' }).first().click();
  await page.getByRole('menuitem', { name: /Handling time/ }).first().click();
  await page.waitForTimeout(800);
  out.afterInsert = await tok();
  // Backspace: thử vài lần, ghi lại
  const log = [];
  out.activeAfterInsert = await page.evaluate(() => document.activeElement?.tagName + '|' + (document.activeElement?.getAttribute('aria-label') || document.activeElement?.className || '').slice(0, 60));
  await fr().evaluate(() => { const rt = document.querySelectorAll('[data-type="moc/hero-fact"]')[2].querySelector('[contenteditable="true"]'); rt.focus(); const r = document.createRange(); r.selectNodeContents(rt); r.collapse(false); const s = getSelection(); s.removeAllRanges(); s.addRange(r); });
  out.activeAfterFocus = await fr().evaluate(() => document.activeElement?.className.slice(0, 60));
  const txt = () => page.evaluate(() => wp.data.select('core/block-editor').getBlocks().find((b) => b.name === 'moc/hero')?.innerBlocks.filter((x) => x.name === 'moc/hero-fact')[2]?.attributes.text ?? 'NONE');
  await page.keyboard.type('Q'); await page.waitForTimeout(300);
  log.push({ step: 'typed Q', text: await txt() });
  await page.keyboard.press('Backspace'); await page.waitForTimeout(300);
  log.push({ step: 'bs1 (removes Q)', text: await txt() });
  for (let i = 0; i < 2; i++) {
    await page.keyboard.press('Backspace'); await page.waitForTimeout(400);
    log.push({ step: 'bs' + (i + 2), tokens: await tok(), text: await txt() });
    if ((await tok()).length < out.afterInsert.length) break;
  }
  out.tokenDom = await fr().evaluate(() => [...document.querySelectorAll('[data-type="moc/hero-fact"]')[2].querySelectorAll('.moc-token')].map((t) => t.outerHTML.slice(0, 200)));
  // chuột thật: bấm cuối dòng (vùng trống bên phải chữ) rồi Backspace
  const el3 = root.locator('[data-type="moc/hero-fact"]').nth(2).locator('[contenteditable="true"]').first();
  const bb = await el3.boundingBox();
  await page.mouse.click(bb.x + bb.width - 4, bb.y + bb.height / 2); await page.waitForTimeout(300);
  log.push({ step: 'after real click at right end', sel: await fr().evaluate(() => { const s = getSelection(); return s.anchorNode?.nodeName + '|' + (s.anchorNode?.parentElement?.className || '') + '|' + s.anchorOffset; }) });
  await page.keyboard.press('Backspace'); await page.waitForTimeout(400);
  log.push({ step: 'real-click Backspace', tokens: (await tok()).length, text: (await txt()).slice(-90) });
  // triple-click chọn cả dòng rồi Backspace
  await el3.click({ clickCount: 3 }).catch(() => {}); await page.waitForTimeout(300);
  log.push({ step: 'triple-click sel', sel: await fr().evaluate(() => getSelection().toString().slice(0, 100)) });
  await page.keyboard.press('Backspace'); await page.waitForTimeout(400);
  log.push({ step: 'triple-click Backspace', tokens: await tok(), text: (await txt()).slice(-90) });
  out.backspaceLog = log;
  await page.screenshot({ path: path.join(OUT, 'token-after-backspace.png') });
  // Delete: chèn lại rồi đặt con trỏ trước token
  await page.getByRole('button', { name: 'Insert value from Site settings' }).first().click().catch(() => {});
  out.afterReinsert = await tok();
}
// hero-fact có token: sidebar
const id = await page.evaluate(() => { const all = []; const walk = (l) => l.forEach((b) => { all.push(b); walk(b.innerBlocks); }); walk(wp.data.select('core/block-editor').getBlocks()); const f = all.filter((b) => b.name === 'moc/hero-fact').find((b) => /moc-token/.test(b.attributes.text || '')); return f?.clientId; });
out.factWithTokenFound = !!id;
if (id) {
  await page.evaluate((i) => { wp.data.dispatch('core/block-editor').selectBlock(i); wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/block'); }, id);
  await page.waitForTimeout(700);
  out.factSidebar = await page.evaluate(() => [...document.querySelectorAll('.block-editor-block-inspector a')].map((a) => a.textContent.trim() + ' -> ' + a.getAttribute('href')));
}
out.console = errors;
console.log(JSON.stringify(out, null, 1));
await browser.close();
