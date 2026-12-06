// moc-roastery – QC-BACKEND vòng 3: Settings › Mộc Roastery (Forms) lưu hợp lệ/sai rồi khôi phục; Customizer Logo; SEO box.
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { cookieLogin } from '../helpers/wp-cookie-login.mjs';

const require = createRequire(import.meta.url);
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const { chromium } = require(path.join(__dirname, '..', 'node_modules', 'playwright-core'));
const BASE = 'http://localhost:8881';
const OUT = path.join(__dirname, '..', 'artifacts', 'moc-roastery', 'be-r3');
const browser = await chromium.launch({ channel: 'chrome' });
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
await cookieLogin(ctx, 'moc-roastery');
const page = await ctx.newPage();
const errors = [];
page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text().slice(0, 160)); });
page.on('pageerror', (e) => errors.push('pageerror ' + e.message.slice(0, 160)));
page.on('dialog', (d) => d.dismiss());
const out = {};
const sel = '#moc-set-contact_topics';
const submit = async (value) => {
  await page.goto(`${BASE}/wp-admin/options-general.php?page=moc-settings`, { waitUntil: 'load' });
  await page.locator(sel).fill(value);
  await Promise.all([page.waitForNavigation(), page.locator('#submit').click()]);
  return { notices: await page.locator('#setting-error-moc-lines-contact_topics, .notice, .settings-error').allInnerTexts() };
};
await page.goto(`${BASE}/wp-admin/options-general.php?page=moc-settings`, { waitUntil: 'load' });
const orig = await page.locator(sel).inputValue();
out.fields = await page.locator('form input[name^="moc_site_settings"], form textarea[name^="moc_site_settings"], form select[name^="moc_site_settings"]').count();
await page.screenshot({ path: path.join(OUT, 'settings-forms.png'), fullPage: true });
const topicsFront = async () => {
  const r = await ctx.request.get(`${BASE}/contact/?qc=${Date.now()}`);
  const h = await r.text();
  return (h.match(/<option[^>]*>[^<]*<\/option>/g) || []).map((x) => x.replace(/<[^>]+>/g, '')).filter((x) => x.length < 60);
};
out.origTopics = orig.split('\n').length;
const valid = await submit(orig + '\nQC round three topic');
out.validSave = valid.notices.map((t) => t.trim().slice(0, 100));
out.frontAfterValid = (await topicsFront()).includes('QC round three topic');
const bad = await submit('');
out.invalidEmpty = bad.notices.map((t) => t.trim().slice(0, 140));
await page.goto(`${BASE}/wp-admin/options-general.php?page=moc-settings`, { waitUntil: 'load' });
out.afterInvalidHasValid = (await page.locator(sel).inputValue()).includes('QC round three topic');
const bad2 = await submit(Array.from({ length: 13 }, (_, i) => 'T' + i).join('\n'));
out.invalid13 = bad2.notices.map((t) => t.trim().slice(0, 140));
const rest = await submit(orig);
out.restoreNotices = rest.notices.map((t) => t.trim().slice(0, 80));
out.restoredFrontNoQc = !(await topicsFront()).includes('QC round three topic');
await page.goto(`${BASE}/wp-admin/options-general.php?page=moc-settings`, { waitUntil: 'load' });
out.restoredEqual = (await page.locator(sel).inputValue()) === orig;

// Customizer logo
await page.goto(`${BASE}/wp-admin/customize.php`, { waitUntil: 'load' });
await page.waitForFunction(() => window.wp?.customize?.section, null, { timeout: 60000 });
out.customizerLogo = await page.evaluate(async () => {
  await new Promise((r) => setTimeout(r, 2500));
  const s = wp.customize.section('title_tagline');
  const c = wp.customize.control('custom_logo');
  return { identitySection: !!s, logoControl: !!c, logoLabel: c ? c.params.label : null };
});
await page.screenshot({ path: path.join(OUT, 'customizer.png') });
console.log(JSON.stringify(out, null, 1));
console.log('console', JSON.stringify(errors.filter((e) => !/Permissions policy/.test(e))));
await browser.close();
