import { test, Page, Browser } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { audit, axeRun, log, scrollAll, shot, SCR } from './moc-layout-lib';

// Vòng 2 (bổ sung): thank-you và order-pay khi đã đăng nhập, form đăng nhập trong checkout, notice error/info/success, email .eml.
const BASE = 'http://localhost:8881';
const VPS = [360, 375, 768, 1024, 1280, 1440];
const L = (k: string, d: unknown) => log('G', { k, ...(d as object) });
const mk = async (b: Browser, w: number) => { const ctx = await b.newContext({ viewport: { width: w, height: 800 }, reducedMotion: 'reduce', baseURL: BASE }); return { ctx, page: await ctx.newPage() }; };

test('G đã đăng nhập: thank-you, order-pay', async ({ browser }) => {
  const cred = JSON.parse(fs.readFileSync(path.join(SCR, 'cred-r3.json'), 'utf8'));
  const { ctx, page } = await mk(browser, 375);
  await page.goto('/my-account/?nocache=1');
  await page.fill('#username', cred.email); await page.fill('#password', cred.pw);
  await page.click('button[name=login]'); await page.waitForLoadState('networkidle');
  if (!(await page.locator('.woocommerce-MyAccount-navigation').count())) { test.skip(true, 'Không đăng nhập được'); return; }
  const urls: Record<string, string> = {
    ty172: '/checkout/order-received/172/?key=wc_order_sOHA9R0wqyZ8u',
    ty173: '/checkout/order-received/173/?key=wc_order_nQpPKwKW9ewZc',
    pay172: '/checkout/order-pay/172/?pay_for_order=true&key=wc_order_sOHA9R0wqyZ8u',
    pay173: '/checkout/order-pay/173/?pay_for_order=true&key=wc_order_nQpPKwKW9ewZc',
  };
  for (const w of VPS) {
    await page.setViewportSize({ width: w, height: 800 });
    for (const [k, u] of Object.entries(urls)) {
      if ((k === 'ty173' || k === 'pay173') && ![375, 1280].includes(w)) continue;
      const resp = await page.goto(u + '&nocache=1'); await scrollAll(page);
      const a = await audit(page);
      const cards = await page.evaluate(() => Array.from(document.querySelectorAll('.woocommerce-order-overview li')).map((e) => { const r = e.getBoundingClientRect(); return Math.round(r.left) + ',' + Math.round(r.top + scrollY) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height); }));
      const addr = await page.evaluate(() => Array.from(document.querySelectorAll('.woocommerce-customer-details address, .woocommerce-column address')).map((e) => Math.round(e.getBoundingClientRect().height)));
      const tbl = await page.evaluate(() => { const t = document.querySelector('table.woocommerce-table--order-details'); if (!t) return null; const r = t.getBoundingClientRect(); return [Math.round(r.left), Math.round(r.right)]; });
      await shot(page, `in-${k}-${w}`, true);
      L('in', { page: k, w, status: resp?.status(), scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, clipped: a.clipped.filter((c: string) => !/screen-reader|cart-total/.test(c)), small: a.smallFont.filter((c: string) => !/screen-reader/.test(c)), cards, addr, tbl, text: (await page.locator('main').innerText()).replace(/\s+/g, ' ').slice(0, 160), ax: w === 375 || w === 1280 ? await axeRun(page).catch(() => null) : undefined });
    }
  }
  await ctx.close();
});

test('G checkout: form đăng nhập, mã giảm giá sai, notice error/info/success', async ({ browser }) => {
  for (const w of [360, 375, 768, 1024, 1280, 1440]) {
    const { ctx, page } = await mk(browser, w);
    await page.goto('/?add-to-cart=125&nocache=1');
    await page.goto('/checkout/?nocache=1'); await page.waitForLoadState('networkidle');
    const d: any = { w };
    await page.locator('a.showlogin').click(); await page.waitForTimeout(400);
    d.login = await page.evaluate(() => { const f = document.querySelector('form.woocommerce-form-login') as HTMLElement | null; if (!f) return null; const r = f.getBoundingClientRect(); const eye = f.querySelector('.show-password-input') as HTMLElement | null; const pw = f.querySelector('#password') as HTMLElement | null; const e = eye?.getBoundingClientRect(); const p = pw?.getBoundingClientRect(); return { form: [Math.round(r.left), Math.round(r.right), Math.round(r.height)], eye: e ? [Math.round(e.left), Math.round(e.top - (p?.top || 0)), Math.round(e.width), Math.round(e.height)] : null, pw: p ? [Math.round(p.left), Math.round(p.right), Math.round(p.height)] : null }; });
    await shot(page, `checkout-login-${w}`, false);
    // mã sai trong checkout
    await page.locator('a.showcoupon').click(); await page.fill('form.checkout_coupon input[name=coupon_code]', 'NOPE999');
    await page.click('form.checkout_coupon button'); await page.waitForTimeout(2000);
    d.badCoupon = { err: (await page.locator('.woocommerce-error').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ')), box: await page.evaluate(() => { const e = document.querySelector('.woocommerce-error'); if (!e) return null; const r = e.getBoundingClientRect(); return [Math.round(r.left), Math.round(r.right), Math.round(r.height)]; }) };
    await shot(page, `checkout-coupon-bad-${w}`, false);
    // mã đúng -> success
    await page.fill('form.checkout_coupon input[name=coupon_code]', 'MOC10'); await page.click('form.checkout_coupon button'); await page.waitForTimeout(2200);
    d.okCoupon = (await page.locator('.woocommerce-message').allInnerTexts()).map((s) => s.replace(/\s+/g, ' '));
    await shot(page, `checkout-coupon-ok-${w}`, false);
    d.audit = await audit(page).then((a) => ({ scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls }));
    L('co', d);
    await ctx.close();
  }
});

test('G notice error/info/success', async ({ browser }) => {
  for (const w of [375, 1280]) {
    const { ctx, page } = await mk(browser, w);
    const d: any = { w };
    await page.goto('/?add-to-cart=126&nocache=1'); await page.waitForLoadState('networkidle');
    d.oosAdd = { err: (await page.locator('.woocommerce-error').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ')), url: page.url().replace(BASE, '') };
    await shot(page, `notice-error-oos-${w}`, false);
    await page.goto('/?add-to-cart=125&nocache=1'); await page.goto('/shop/?add-to-cart=125&nocache=1'); await page.waitForLoadState('networkidle');
    d.addNotice = (await page.locator('.woocommerce-message').allInnerTexts()).map((s) => s.replace(/\s+/g, ' '));
    d.addBox = await page.evaluate(() => { const e = document.querySelector('.woocommerce-message'); if (!e) return null; const r = e.getBoundingClientRect(); const b = e.querySelector('.button')?.getBoundingClientRect(); return { box: [Math.round(r.left), Math.round(r.right), Math.round(r.height)], btn: b ? [Math.round(b.left), Math.round(b.right), Math.round(b.height)] : null }; });
    await shot(page, `notice-success-shop-${w}`, false);
    await page.goto('/cart/?nocache=1'); await page.locator('a.remove').first().click(); await page.waitForTimeout(1500);
    await shot(page, `notice-info-removed-${w}`, false);
    d.removed = { msg: (await page.locator('.woocommerce-message').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ')), box: await page.evaluate(() => { const e = document.querySelector('.woocommerce-message'); if (!e) return null; const r = e.getBoundingClientRect(); return [Math.round(r.left), Math.round(r.right), Math.round(r.height)]; }) };
    await page.goto('/cart/?nocache=1');
    d.emptyCart = (await page.locator('main').innerText()).replace(/\s+/g, ' ').slice(0, 160);
    L('notice', d);
    await ctx.close();
  }
});

test('G email .eml', async ({ browser }) => {
  const dir = path.join(__dirname, '..', '..', 'runtime', 'mail', 'moc-roastery');
  const files = fs.readdirSync(dir).sort();
  const picks: string[] = [];
  for (const f of files.slice().reverse()) {
    const t = fs.readFileSync(path.join(dir, f), 'utf8');
    const subj = (t.match(/^Subject: (.*)$/m) || [])[1] || '';
    L('eml', { f, subj: subj.slice(0, 80) });
  }
  // render 3 email HTML mới nhất có Content-Type html
  let n = 0;
  for (const f of files.slice().reverse()) {
    if (n >= 3) break;
    const t = fs.readFileSync(path.join(dir, f), 'utf8');
    if (!/text\/html/i.test(t)) continue;
    const body = t.split(/\r?\n\r?\n/).slice(1).join('\n\n');
    const html = /quoted-printable/i.test(t) ? body.replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (_m, h) => String.fromCharCode(parseInt(h, 16))) : body;
    for (const w of [375, 700]) {
      const { ctx, page } = await mk(browser, w);
      await page.setContent(html, { waitUntil: 'load' }).catch(() => {});
      await page.waitForTimeout(500);
      await shot(page, `email-${n}-${w}`, true);
      L('emailrender', { n, f, w, scrollW: await page.evaluate(() => document.documentElement.scrollWidth), vw: w });
      await ctx.close();
    }
    n++;
  }
});
