// moc-roastery QC r3: probe phần cần đăng nhập. Dùng: CRED=<file ngoài repo> OUT=<thư mục ảnh> node scripts/moc-r3-probe.mjs
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const BASE = 'http://localhost:8881';
const cred = JSON.parse(fs.readFileSync(process.env.CRED, 'utf8'));
const OUT = process.env.OUT;
fs.mkdirSync(OUT, { recursive: true });
const browser = await chromium.launch({ channel: 'chrome' });
const ctx = await browser.newContext({ baseURL: BASE, viewport: { width: 360, height: 800 }, reducedMotion: 'reduce' });
const page = await ctx.newPage();
const errs = [];
page.on('pageerror', (e) => errs.push('pageerror ' + String(e).slice(0, 120)));
page.on('console', (m) => { if (m.type() === 'error') errs.push('console ' + m.text().slice(0, 140)); });
const J = (k, d) => console.log(k, JSON.stringify(d));
const txt = async (sel) => (await page.locator(sel).first().innerText().catch(() => '')).replace(/\s+/g, ' ').slice(0, 220);
const ovf = () => page.evaluate(() => {
  const vw = document.documentElement.clientWidth;
  const bad = Array.from(document.body.querySelectorAll('*')).filter((e) => { const r = e.getBoundingClientRect(); const cs = getComputedStyle(e); return r.width > 0 && cs.position !== 'fixed' && cs.visibility !== 'hidden' && (r.right > vw + 1 || r.left < -1); }).slice(0, 5).map((e) => e.tagName + '.' + (e.className || '').toString().slice(0, 30) + ' R' + Math.round(e.getBoundingClientRect().right));
  return { vw, scrollW: document.documentElement.scrollWidth, bad };
});
const tbl = () => page.evaluate(() => { const t = document.querySelector('table.woocommerce-table--order-details, table.shop_table'); if (!t) return null; const r = t.getBoundingClientRect(); const c = document.querySelector('.woocommerce-order, .woocommerce-MyAccount-content, main'); const cr = c.getBoundingClientRect(); return { tbl: [Math.round(r.left), Math.round(r.right)], box: [Math.round(cr.left), Math.round(cr.right)] }; });
const shot = (n, full = true) => page.screenshot({ path: path.join(OUT, n + '.png'), fullPage: full });

await page.goto('/my-account/?nocache=1');
await page.fill('#username', cred.email);
await page.fill('#password', cred.pw);
await page.click('button[name=login]');
await page.waitForLoadState('networkidle');
const loggedIn = (await page.locator('.woocommerce-MyAccount-navigation').count()) > 0;
J('login', { loggedIn, err: await txt('.woocommerce-error') });
if (!loggedIn) process.exit(1);
J('menu', { items: await page.locator('.woocommerce-MyAccount-navigation a').allInnerTexts(), hasDownloads: await page.locator('.woocommerce-MyAccount-navigation-link--downloads').count() });
await shot('probe-dash-360');
// downloads trực tiếp
const rd = await page.goto('/my-account/downloads/');
J('downloads-direct', { status: rd.status(), text: await txt('.woocommerce-MyAccount-content, main') });

for (const w of [360, 375, 768, 1280]) {
  await page.setViewportSize({ width: w, height: 800 });
  for (const id of [172, 173]) {
    const r = await page.goto(`/my-account/view-order/${id}/?nocache=1`);
    await page.waitForLoadState('networkidle');
    J('view-order', { id, w, status: r.status(), ...(await ovf()), ...(await tbl()), title: await txt('.woocommerce-MyAccount-content > p'), foot: await page.locator('table tfoot tr').allInnerTexts().then((a) => a.map((s) => s.replace(/\s+/g, ' '))) });
    await shot(`probe-view-order-${id}-${w}`);
  }
  for (const [id, key] of [[172, 'wc_order_sOHA9R0wqyZ8u'], [173, 'wc_order_nQpPKwKW9ewZc']]) {
    const r = await page.goto(`/checkout/order-received/${id}/?key=${key}&nocache=1`);
    await page.waitForLoadState('networkidle');
    J('thank-you-in', { id, w, status: r.status(), ...(await ovf()), ...(await tbl()), loginForm: await page.locator('form.woocommerce-form-login').count(), h1: await txt('h1') });
    await shot(`probe-thankyou-${id}-${w}`);
  }
}
// sau khi đăng nhập: giỏ có tên sản phẩm; checkout đã đăng nhập tải được
await page.setViewportSize({ width: 360, height: 800 });
const r1 = await page.goto('/my-account/orders/');
J('orders', { status: r1.status(), rows: await page.locator('table.woocommerce-orders-table tbody tr').count(), ...(await ovf()) });
await shot('probe-orders-360');
J('errs-before-logout', errs);
// logout đúng cách (link có nonce)
const href = await page.locator('.woocommerce-MyAccount-navigation-link--customer-logout a').getAttribute('href');
J('logout-link-has-nonce', { nonce: /_wpnonce=/.test(href) });
await page.goto(href);
await page.waitForLoadState('networkidle');
J('after-logout', { loginForm: await page.locator('form.woocommerce-form-login').count(), nav: await page.locator('.woocommerce-MyAccount-navigation').count() });
await shot('probe-after-logout-360', false);
const r2 = await page.goto('/my-account/view-order/173/');
J('view-order-after-logout', { status: r2.status(), loginForm: await page.locator('form.woocommerce-form-login').count(), leak: /Pour-over|V60|\$42/.test(await page.content()) });

// quên mật khẩu: email có thật vs email không có
const msgs = {};
for (const [k, em] of [['real', cred.email], ['ghost', 'qa+khong-co-r3@example.com']]) {
  await page.goto('/my-account/lost-password/');
  await page.fill('#user_login', em);
  await page.click('.woocommerce-ResetPassword button[type="submit"]');
  await page.waitForLoadState('networkidle');
  msgs[k] = { url: page.url().replace(BASE, ''), text: await txt('.woocommerce-message, .woocommerce-error, .woocommerce-notices-wrapper, main'), kind: await page.locator('.woocommerce-error').count() ? 'error' : 'message' };
  await shot('probe-lostpw-' + k + '-360', false);
}
J('lostpw', msgs);
J('same-message', { same: msgs.real.text === msgs.ghost.text && msgs.real.url === msgs.ghost.url });
J('errs', errs);
await browser.close();
