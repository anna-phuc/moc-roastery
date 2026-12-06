import { test, Page, Browser } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { audit, axeRun, log, scrollAll, shot, SCR } from './moc-layout-lib';

// Vòng 2: My account đã đăng nhập (tài khoản khách test của QC), thank-you (đơn có sẵn), order-pay,
// checkout đã đăng nhập, overlay "đang xử lý" bằng page.route (KHÔNG tạo đơn mới).
const BASE = 'http://localhost:8881';
const CRED = path.join(SCR, 'cred-r3.json');
const VPS = [360, 375, 768, 1024, 1280, 1440];
const rect = (page: Page, s: string) => page.evaluate((s) => {
  const e = document.querySelector(s); if (!e) return null; const r = e.getBoundingClientRect();
  return { t: Math.round(r.top + scrollY), l: Math.round(r.left), r: Math.round(r.right), b: Math.round(r.bottom + scrollY), w: Math.round(r.width), h: Math.round(r.height) };
}, s);
const L = (k: string, d: unknown) => log('E', { k, ...(d as object) });
const mk = async (b: Browser, w: number) => { const ctx = await b.newContext({ viewport: { width: w, height: 800 }, reducedMotion: 'reduce', baseURL: BASE }); return { ctx, page: await ctx.newPage() }; };

const ORDERS: Record<string, string> = { o172: '/checkout/order-received/172/?key=wc_order_sOHA9R0wqyZ8u', o173: '/checkout/order-received/173/?key=wc_order_nQpPKwKW9ewZc' };

test('E thank-you + order-pay (đơn có sẵn)', async ({ browser }) => {
  for (const w of VPS) {
    for (const [k, u] of Object.entries(ORDERS)) {
      if ((w !== 375 && w !== 1280 && w !== 768) && k === 'o173') continue;
      const { ctx, page } = await mk(browser, w);
      const errs: string[] = []; page.on('pageerror', (e) => errs.push(String(e).slice(0, 120)));
      const resp = await page.goto(u + '&nocache=1'); await scrollAll(page);
      const a = await audit(page);
      const cards = await page.evaluate(() => Array.from(document.querySelectorAll('.woocommerce-order-overview li')).map((e) => { const r = e.getBoundingClientRect(); return Math.round(r.left) + ',' + Math.round(r.top + scrollY) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height); }));
      await shot(page, `thankyou-${k}-${w}`, true);
      L('thankyou', { k, w, status: resp?.status(), errs, scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, bad: a.badImgs, clipped: a.clipped, small: a.smallFont, h1: a.h1, cards, ax: w === 375 || w === 1280 ? await axeRun(page).catch(() => null) : undefined });
      await ctx.close();
    }
    // order-pay (đơn không ở trạng thái pending -> notice của Woo)
    const { ctx, page } = await mk(browser, w);
    const resp = await page.goto('/checkout/order-pay/172/?pay_for_order=true&key=wc_order_sOHA9R0wqyZ8u&nocache=1'); await scrollAll(page);
    const a = await audit(page);
    await shot(page, `orderpay-${w}`, true);
    L('orderpay', { w, status: resp?.status(), scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, text: (await page.locator('main').innerText()).replace(/\s+/g, ' ').slice(0, 200) });
    await ctx.close();
  }
});

test('E account đăng nhập', async ({ browser }) => {
  const cred = JSON.parse(fs.readFileSync(CRED, 'utf8'));
  const { ctx, page } = await mk(browser, 375);
  await page.goto('/my-account/?nocache=1');
  await page.fill('#username', cred.email); await page.fill('#password', cred.pw);
  await page.click('button[name=login]'); await page.waitForLoadState('networkidle');
  const err = await page.locator('.woocommerce-error').allInnerTexts();
  const loggedIn = (await page.locator('.woocommerce-MyAccount-navigation').count()) > 0;
  L('login', { loggedIn, err: err.map((s) => s.replace(/\s+/g, ' ').slice(0, 120)) });
  if (!loggedIn) { await shot(page, 'account-login-blocked-375', false); await ctx.close(); test.skip(true, 'Không đăng nhập được (khóa Limit Login Attempts?) -> MANUAL'); return; }
  const pages: Record<string, string> = { dash: '/my-account/', orders: '/my-account/orders/', view: '/my-account/view-order/173/', downloads: '/my-account/downloads/', addr: '/my-account/edit-address/', addrbill: '/my-account/edit-address/billing/', addrship: '/my-account/edit-address/shipping/', details: '/my-account/edit-account/', logoutask: '/my-account/customer-logout/' };
  for (const w of VPS) {
    await page.setViewportSize({ width: w, height: 800 });
    for (const [k, u] of Object.entries(pages)) {
      const resp = await page.goto(u + (u.includes('?') ? '&' : '?') + 'nocache=1');
      await scrollAll(page);
      const a = await audit(page);
      const nav = await page.evaluate(() => { const n = document.querySelector('.woocommerce-MyAccount-navigation'); if (!n) return null; const r = n.getBoundingClientRect(); const c = document.querySelector('.woocommerce-MyAccount-content')!.getBoundingClientRect(); const links = Array.from(n.querySelectorAll('a')); const t = links[0]; const rg = document.createRange(); rg.selectNodeContents(t); return { nav: [Math.round(r.left), Math.round(r.top + scrollY), Math.round(r.width)], content: [Math.round(c.left), Math.round(c.top + scrollY), Math.round(c.width)], hs: Array.from(new Set(links.map((e) => Math.round(e.getBoundingClientRect().height)))), textPad: Math.round(rg.getBoundingClientRect().left - t.getBoundingClientRect().left) }; });
      await shot(page, `acct-${k}-${w}`, true);
      L('acct', { k, w, status: resp?.status(), scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, bad: a.badImgs, clipped: a.clipped, small: a.smallTargets.filter((x) => !/^a /.test(x) || /remove|view|button|edit/.test(x)).slice(0, 5), ov: a.overlaps.filter((x) => !/x a 8x|x a 4x/.test(x)), font: a.smallFont, h1: a.h1, nav, ax: (w === 375 || w === 1280) && k !== 'logoutask' ? await axeRun(page).catch(() => null) : undefined });
    }
  }
  for (const w of [375, 1280]) {
    await page.setViewportSize({ width: w, height: 800 });
    await page.goto('/my-account/edit-address/billing/?nocache=1');
    await page.fill('#billing_address_1', ''); await page.fill('#billing_city', '');
    await page.click('button[name=save_address]'); await page.waitForLoadState('networkidle');
    await shot(page, `acct-addr-error-${w}`, true);
    L('acctform', { w, what: 'addr-error', err: (await page.locator('.woocommerce-error').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ')).slice(0, 2), errBox: await rect(page, '.woocommerce-error'), content: await rect(page, '.woocommerce-MyAccount-content') });
    // khôi phục địa chỉ hợp lệ
    await page.goto('/my-account/edit-address/billing/?nocache=1');
    await page.fill('#billing_address_1', '120 Market Street'); await page.fill('#billing_city', 'San Francisco');
    await page.click('button[name=save_address]'); await page.waitForLoadState('networkidle');
    await shot(page, `acct-addr-saved-${w}`, false);
    L('acctform', { w, what: 'addr-saved', msg: await page.locator('.woocommerce-message').allInnerTexts(), box: await rect(page, '.woocommerce-message'), content: await rect(page, '.woocommerce-MyAccount-content') });
    await page.goto('/my-account/edit-account/?nocache=1');
    await page.locator('#password_1').pressSequentially('Short1!'); await page.locator('#password_2').pressSequentially('Different2!');
    await shot(page, `acct-details-pw-${w}`, true);
    const dis = await page.locator('button[name=save_account_details]').isDisabled();
    if (!dis) { await page.click('button[name=save_account_details]'); await page.waitForLoadState('networkidle'); }
    await shot(page, `acct-details-error-${w}`, true);
    L('acctform', { w, what: 'pw', dis, err: (await page.locator('.woocommerce-error').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ')).slice(0, 2), errBox: await rect(page, '.woocommerce-error') });
    // thông báo notice info (không đơn / không download)
    await page.goto('/my-account/downloads/?nocache=1');
    L('acctform', { w, what: 'downloads-info', info: (await page.locator('.woocommerce-info').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ')), box: await rect(page, '.woocommerce-info'), btn: await rect(page, '.woocommerce-info .button') });
  }
  // checkout đã đăng nhập (không đặt đơn)
  for (const w of [375, 1280]) {
    await page.setViewportSize({ width: w, height: 800 });
    await page.goto('/?add-to-cart=127&nocache=1'); await page.goto('/checkout/?nocache=1'); await page.waitForLoadState('networkidle'); await scrollAll(page);
    await shot(page, `checkout-loggedin-${w}`, true);
    const d: any = { w };
    d.prefilled = await page.inputValue('#billing_first_name').catch(() => '');
    d.createAcct = await page.locator('#createaccount').count();
    d.methods = await page.evaluate(() => Array.from(document.querySelectorAll('.wc_payment_method')).map((e) => { const r = e.getBoundingClientRect(); const i = e.querySelector('input')!.getBoundingClientRect(); return Math.round(r.width) + 'x' + Math.round(r.height) + ' radio ' + Math.round(i.width) + 'x' + Math.round(i.height); }));
    // Place order bị chặn bằng route -> chụp overlay, không tạo đơn
    await page.route('**/?wc-ajax=checkout', async (r) => {
      await new Promise((x) => setTimeout(x, 4000));
      await r.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ result: 'failure', messages: '<div class="woocommerce-NoticeGroup woocommerce-NoticeGroup-checkout"><ul class="woocommerce-error" role="alert"><li>QC test: giả lập lỗi máy chủ (không tạo đơn).</li></ul></div>', refresh: false, reload: false }) });
    });
    await page.click('#place_order');
    await page.waitForTimeout(1200);
    await shot(page, `checkout-processing-${w}`, false);
    d.overlay = await page.evaluate(() => Array.from(document.querySelectorAll('.blockUI')).map((e) => { const r = e.getBoundingClientRect(); return e.className + ' ' + Math.round(r.left) + ',' + Math.round(r.top + scrollY) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height); }));
    d.form = await rect(page, 'form.checkout'); d.btn = await rect(page, '#place_order');
    await page.waitForSelector('.woocommerce-NoticeGroup-checkout', { timeout: 10000 });
    await page.waitForTimeout(600);
    await shot(page, `checkout-fakeerror-${w}`, false);
    d.afterOverlay = await page.locator('.blockUI').count();
    d.notice = await rect(page, '.woocommerce-NoticeGroup-checkout'); d.formAfter = await rect(page, 'form.checkout');
    d.audit = await audit(page).then((x) => ({ scrollW: x.scrollW, vw: x.vw, ovf: x.overflowEls }));
    L('checkout-in', d);
    await page.unroute('**/?wc-ajax=checkout');
  }
  await page.goto('/my-account/customer-logout/'); await shot(page, 'acct-logout-confirm-r2', false);
  await ctx.close();
});
