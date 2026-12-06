// moc-roastery – QC-BACKEND vòng 4, phần 2: chèn/xóa token, media, newsletter, link thanh bên, testimonial, gõ. KHÔNG lưu.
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
fs.mkdirSync(OUT, { recursive: true });
let browser;
try { browser = await chromium.launch({ channel: 'chrome' }); } catch { browser = await chromium.launch(); }
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
await cookieLogin(ctx, 'moc-roastery');
const page = await ctx.newPage();
const errors = [];
page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text().slice(0, 200)); });
page.on('pageerror', (e) => errors.push('pageerror ' + e.message.slice(0, 200)));
page.on('dialog', (d) => d.accept());
const out = {};
const step = async (name, fn) => { try { out[name] = await fn(); } catch (e) { out[name] = 'ERR ' + e.message.split('\n')[0].slice(0, 300); } };
const open = async (id) => {
  await page.goto(`${BASE}/wp-admin/post.php?post=${id}&action=edit`, { waitUntil: 'load' });
  await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks().length > 0 && document.querySelector('iframe[name="editor-canvas"]'), null, { timeout: 60000 });
  await page.evaluate(() => { try { wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); } catch (e) {} });
  await page.waitForTimeout(2500);
};
const blocks = () => page.evaluate(() => { const all = []; const walk = (l) => l.forEach((b) => { all.push(b); walk(b.innerBlocks); }); walk(wp.data.select('core/block-editor').getBlocks()); return all.map((b) => ({ name: b.name, id: b.clientId, valid: b.isValid, attrs: b.attributes })); });
const root = page.frameLocator('iframe[name="editor-canvas"]');
const tokCount = () => page.frame({ name: 'editor-canvas' }).evaluate(() => [...document.querySelectorAll('.moc-token')].map((t) => t.getAttribute('data-moc-token') + '=' + t.textContent.trim()));
const sidebar = async () => {
  await page.evaluate(() => wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/block'));
  await page.waitForTimeout(600);
  return page.evaluate(() => [...document.querySelectorAll('.block-editor-block-inspector a')].map((a) => a.textContent.trim() + ' -> ' + a.getAttribute('href')));
};
const select = async (id) => { await page.evaluate((i) => wp.data.dispatch('core/block-editor').selectBlock(i), id); await page.waitForTimeout(500); };

await open(133);
// 1. Chèn / xóa token bằng toolbar trong hero-fact thứ 3
await step('tokenInsertRemove', async () => {
  const facts = (await blocks()).filter((b) => b.name === 'moc/hero-fact');
  const before = await tokCount();
  const el = root.locator('[data-type="moc/hero-fact"]').nth(2).locator('[contenteditable="true"]').first();
  await el.scrollIntoViewIfNeeded(); await el.click(); await page.keyboard.press('End');
  await page.getByRole('button', { name: 'Insert value from Site settings' }).first().click();
  await page.waitForTimeout(600);
  const items = await page.getByRole('menuitem').allInnerTexts();
  await page.screenshot({ path: path.join(OUT, 'token-insert-menu.png') });
  await page.getByRole('menuitem', { name: /Handling time/ }).first().click();
  await page.waitForTimeout(800);
  const afterInsert = await tokCount();
  await page.screenshot({ path: path.join(OUT, 'token-inserted.png') });
  // xóa bằng Backspace
  await page.keyboard.press('End'); await page.keyboard.press('Backspace'); await page.waitForTimeout(500);
  let afterDel = await tokCount();
  if (afterDel.length === afterInsert.length) { await page.keyboard.press('Backspace'); await page.waitForTimeout(500); afterDel = await tokCount(); }
  const attrs = (await blocks()).filter((b) => b.name === 'moc/hero-fact')[2].attrs;
  return { facts: facts.length, before, menu: items, afterInsert, afterDel, factAttrs: JSON.stringify(attrs).slice(0, 200) };
});
// 3. Ảnh hero / story: bấm thẳng ảnh
for (const n of ['hero', 'story']) {
  await step('clickImage_' + n, async () => {
    const img = root.locator(`[data-type="moc/${n}"] img`).first();
    await img.scrollIntoViewIfNeeded();
    const label = await img.getAttribute('aria-label'); const role = await img.getAttribute('role');
    await img.click();
    await page.locator('.media-modal').waitFor({ timeout: 15000 });
    const vis = await page.locator('.media-modal').isVisible();
    await page.screenshot({ path: path.join(OUT, `click-image-${n}.png`) });
    await page.keyboard.press('Escape');
    await page.locator('.media-modal').waitFor({ state: 'hidden', timeout: 8000 }).catch(() => {});
    return { role, label, modalOpened: vis };
  });
}
await step('newsletterBg', async () => {
  const b = root.locator('[data-type="moc/newsletter"]').first();
  await b.scrollIntoViewIfNeeded();
  const btn = b.getByRole('button', { name: /Change background photo/ });
  const n = await btn.count();
  await btn.first().click();
  await page.locator('.media-modal').waitFor({ timeout: 15000 });
  await page.screenshot({ path: path.join(OUT, 'newsletter-bg-media.png') });
  await page.keyboard.press('Escape');
  await page.locator('.media-modal').waitFor({ state: 'hidden', timeout: 8000 }).catch(() => {});
  return { buttons: n, modalOpened: true };
});
// 4. testimonial + / delete và gõ
await step('testimonials', async () => {
  const count = async () => (await blocks()).filter((b) => b.name === 'moc/testimonial').length;
  const before = await count();
  const parent = root.locator('[data-type="moc/testimonials"]').first();
  await parent.scrollIntoViewIfNeeded();
  await parent.getByRole('button', { name: /Add customer quote/ }).click(); await page.waitForTimeout(800);
  const added = await count();
  await page.evaluate(() => { const p = wp.data.select('core/block-editor').getBlocks().find((b) => b.name === 'moc/testimonials'); wp.data.dispatch('core/block-editor').selectBlock(p.innerBlocks[p.innerBlocks.length - 1].clientId); });
  await page.waitForTimeout(500);
  await page.locator('.block-editor-block-toolbar').getByRole('button', { name: 'Options' }).first().click();
  await page.locator('.components-menu-group').getByRole('menuitem', { name: /^Delete/ }).first().click();
  await page.waitForTimeout(800);
  return { before, added, afterDelete: await count() };
});
await step('typePerBlock', async () => {
  const res = {};
  for (const n of ['hero', 'best-sellers', 'story', 'testimonials', 'newsletter', 'hero-fact']) {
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
// 3b. thanh bên block trên Home
for (const n of ['best-sellers', 'hero-fact', 'newsletter']) {
  await step('sidebar_' + n, async () => { const b = (await blocks()).find((x) => x.name === 'moc/' + n); await select(b.id); return sidebar(); });
}
out.homeConsole = [...errors];

// Contact: chèn thử block để xem thanh bên (không lưu)
await open(132);
await step('contactBlockSidebar', async () => {
  const b = (await blocks()).find((x) => x.name === 'moc/contact-form'); await select(b.id);
  await root.locator('[data-type="moc/contact-form"]').first().scrollIntoViewIfNeeded();
  await page.screenshot({ path: path.join(OUT, 'contact-form-canvas.png') });
  return sidebar();
});
for (const n of ['free-shipping-bar', 'newsletter-form', 'best-sellers-grid']) {
  await step('sidebarInserted_' + n, async () => {
    await page.evaluate((nm) => { const blk = wp.blocks.createBlock('moc/' + nm); wp.data.dispatch('core/block-editor').insertBlocks(blk, undefined, undefined, true); }, n);
    await page.waitForTimeout(1500);
    const sel = await page.evaluate(() => wp.data.select('core/block-editor').getSelectedBlock()?.name);
    const links = await sidebar();
    const valid = (await blocks()).every((x) => x.valid);
    return { selected: sel, links, allValid: valid };
  });
}
out.contactConsole = [...errors];
fs.writeFileSync(path.join(OUT, 'stage2.json'), JSON.stringify(out, null, 1));
console.log(JSON.stringify(out, null, 1));
await browser.close();
