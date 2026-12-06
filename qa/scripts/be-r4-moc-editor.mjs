// moc-roastery – QC-BACKEND vòng 4, phần 1: editor Home/Contact/Our Story/Shipping, token. KHÔNG lưu. Cookie tạm.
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
const out = {};
const pages = { 133: 'home', 132: 'contact', 134: 'our-story', 136: 'shipping' };
for (const [id, name] of Object.entries(pages)) {
  const page = await ctx.newPage();
  const errors = [];
  page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text().slice(0, 200)); });
  page.on('pageerror', (e) => errors.push('pageerror ' + e.message.slice(0, 200)));
  page.on('dialog', (d) => d.dismiss());
  const r = {};
  try {
    await page.goto(`${BASE}/wp-admin/post.php?post=${id}&action=edit`, { waitUntil: 'load' });
    await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks().length > 0 && document.querySelector('iframe[name="editor-canvas"]'), null, { timeout: 60000 });
    await page.evaluate(() => { try { wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); } catch (e) {} });
    await page.waitForTimeout(3000);
    r.blocks = await page.evaluate(() => {
      const all = []; const walk = (l) => l.forEach((b) => { all.push(b); walk(b.innerBlocks); }); walk(wp.data.select('core/block-editor').getBlocks());
      return { total: all.length, invalid: all.filter((b) => !b.isValid).map((b) => b.name), names: [...new Set(all.map((b) => b.name))].join(',') };
    });
    r.dirty = await page.evaluate(() => wp.data.select('core/editor').isEditedPostDirty());
    const fr = page.frame({ name: 'editor-canvas' });
    r.raw = await fr.evaluate(() => (document.body.innerText.match(/\[moc_[a-z_]+/g) || []));
    r.rawHtml = await fr.evaluate(() => (document.body.innerHTML.match(/\[moc_[a-z_]+/g) || []).length);
    r.tokens = await fr.evaluate(() => [...document.querySelectorAll('.moc-token')].map((t) => {
      const cs = getComputedStyle(t); const af = getComputedStyle(t, '::after'); const bf = getComputedStyle(t, '::before');
      return { text: t.textContent.trim(), key: t.getAttribute('data-moc-token'), bg: cs.backgroundColor, ce: t.getAttribute('contenteditable'), title: t.getAttribute('title'), after: af.content.slice(0, 80), before: bf.content.slice(0, 80) };
    }));
    r.contactBlock = await fr.evaluate(() => { const b = document.querySelector('[data-type="moc/contact-form"]'); return b ? { text: b.innerText.replace(/\s+/g, ' ').slice(0, 200), inputs: b.querySelectorAll('input,textarea,select').length } : null; });
    await page.screenshot({ path: path.join(OUT, `${name}-editor.png`) });
    // popover khi bấm token đầu tiên
    if (r.tokens.length) {
      const tok = page.frameLocator('iframe[name="editor-canvas"]').locator('.moc-token').first();
      await tok.scrollIntoViewIfNeeded();
      await tok.click();
      await page.waitForTimeout(800);
      r.popover = await page.evaluate(() => {
        const p = document.querySelector('.components-popover__content');
        const pops = [...document.querySelectorAll('.components-popover__content')].map((p) => ({ text: p.innerText.replace(/\s+/g, ' ').slice(0, 200), links: [...p.querySelectorAll('a')].map((a) => a.textContent.trim() + ' -> ' + a.getAttribute('href')) }));
        return pops.filter((x) => /Site settings|shipping|Edit/i.test(x.text + x.links.join()));
      });
      await page.screenshot({ path: path.join(OUT, `${name}-token-popover.png`) });
      // tooltip: hover
      await tok.hover(); await page.waitForTimeout(500);
      await page.screenshot({ path: path.join(OUT, `${name}-token-hover.png`) });
    }
  } catch (e) { r.err = e.message.split('\n')[0].slice(0, 300); }
  r.console = errors;
  out[name] = r;
  await page.close();
}
fs.writeFileSync(path.join(OUT, 'stage1.json'), JSON.stringify(out, null, 1));
console.log(JSON.stringify(out, null, 1));
await browser.close();
