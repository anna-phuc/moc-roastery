import { test, Page } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { audit, axeRun, log, scrollAll, shot, SCR } from './moc-layout-lib';

// Pha C: header tương tác, đơn test #1 (tạo tài khoản qua checkout), My account đăng nhập, thank-you.
// Mật khẩu test tự sinh, lưu trong scratchpad, KHÔNG in ra.
const BASE = 'http://localhost:8881';
const CRED = path.join(SCR, 'cred.json');
const rect = (page: Page, s: string) => page.evaluate((s) => {
  const e = document.querySelector(s); if (!e) return null; const r = e.getBoundingClientRect();
  return { t: Math.round(r.top + scrollY), l: Math.round(r.left), r: Math.round(r.right), b: Math.round(r.bottom + scrollY), w: Math.round(r.width), h: Math.round(r.height) };
}, s);
const L = (k: string, d: unknown) => log('C', { k, ...(d as object) });

test('C header interactive', async ({ browser }) => {
  for (const w of [360, 375, 768, 1024, 1280, 1440]) {
    const ctx = await browser.newContext({ viewport: { width: w, height: 800 }, reducedMotion: 'reduce', baseURL: BASE });
    const page = await ctx.newPage();
    await page.goto('/?add-to-cart=125&nocache=1'); await page.goto('/?add-to-cart=128&nocache=1'); await page.goto('/shop/?nocache=1');
    const d: any = { w };
    const mtog = page.locator('details.nav-mobile > summary');
    if (await mtog.isVisible()) {
      await mtog.click(); await page.waitForTimeout(500); await shot(page, `menu-open-${w}`, false);
      d.menu = await page.evaluate(() => Array.from(document.querySelectorAll('.nav-mobile__panel a')).map((e) => { const r = e.getBoundingClientRect(); return e.textContent!.trim().slice(0, 12) + ' ' + Math.round(r.left) + '-' + Math.round(r.right) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height); }));
      d.menuPanel = await rect(page, '.nav-mobile__panel'); d.menuOvf = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
      d.menuInView = await page.evaluate(() => { const p = document.querySelector('.nav-mobile__panel')!.getBoundingClientRect(); return { bottom: Math.round(p.bottom), vh: innerHeight }; });
      await mtog.click();
    }
    const stog = page.locator('details.header-search > summary');
    await stog.click(); await page.waitForTimeout(500); await shot(page, `search-open-${w}`, false);
    d.searchPanel = await rect(page, '.header-search__panel'); d.searchInput = await rect(page, '#moc-header-search'); d.searchBtn = await rect(page, '.header-search__panel button');
    await stog.click();
    const cart = page.locator('.moc-cart-link');
    await cart.hover(); await page.waitForTimeout(500); await shot(page, `minicart-hover-${w}`, false);
    d.mini = await rect(page, '.moc-minicart__panel, .moc-minicart > div'); d.miniVisible = await page.evaluate(() => { const e = document.querySelector('.moc-minicart > div') as HTMLElement | null; if (!e) return null; const cs = getComputedStyle(e); const r = e.getBoundingClientRect(); return { vis: cs.visibility, op: cs.opacity, l: Math.round(r.left), r: Math.round(r.right), t: Math.round(r.top), b: Math.round(r.bottom), vw: innerWidth }; });
    await cart.focus(); await page.waitForTimeout(400); await shot(page, `minicart-focus-${w}`, false);
    d.cartBadge = await rect(page, '.moc-cart-link .count, .cart-count, .moc-cart-link span');
    L('header', d);
    await ctx.close();
  }
});

test('C order 1 + account', async ({ browser }) => {
  test.skip(process.env.MOC_PLACE_ORDER !== '1', 'Đặt đơn thật (đơn #172 đã tạo ở lượt trước). Đặt MOC_PLACE_ORDER=1 để chạy lại.');
  const stamp = Date.now();
  const email = `qa+layout${stamp}@example.com`;
  const pw = 'Qa!' + crypto.randomBytes(9).toString('base64url');
  fs.writeFileSync(CRED, JSON.stringify({ email, pw }));
  const ctx = await browser.newContext({ viewport: { width: 375, height: 800 }, reducedMotion: 'reduce', baseURL: BASE });
  const page = await ctx.newPage();
  await page.goto('/?add-to-cart=125&nocache=1'); await page.goto('/?add-to-cart=128&nocache=1'); await page.goto('/checkout/?nocache=1');
  await page.fill('#billing_email', email); await page.fill('#billing_first_name', 'Quinn'); await page.fill('#billing_last_name', 'Layout');
  await page.fill('#billing_address_1', '120 Market Street'); await page.fill('#billing_city', 'San Francisco');
  await page.selectOption('#billing_state', 'CA'); await page.fill('#billing_postcode', '94105'); await page.fill('#billing_phone', '4155550100');
  await page.check('#createaccount', { force: true }).catch(async () => { await page.click('label[for=createaccount]'); });
  await page.waitForTimeout(1500);
  if (await page.locator('#account_password').count()) await page.fill('#account_password', pw);
  await page.waitForTimeout(1500);
  await shot(page, 'checkout-filled-account-375', true);
  const d: any = {};
  d.pwStrength = await rect(page, '.woocommerce-password-strength');
  await page.click('#place_order');
  await page.waitForURL(/order-received/, { timeout: 60000 });
  d.url = page.url().replace(BASE, '').replace(/key=[^&]+/, 'key=…');
  d.orderId = (page.url().match(/order-received\/(\d+)/) || [])[1];
  await scrollAll(page);
  await shot(page, 'thankyou-375', true);
  d.audit = await audit(page).then((a) => ({ scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, small: a.smallTargets.slice(0, 5), ov: a.overlaps, h1: a.h1 }));
  d.axe = await axeRun(page).catch(() => null);
  L('order1', d);
  const orderId = d.orderId;
  const pages: Record<string, string> = { dash: '/my-account/', orders: '/my-account/orders/', view: `/my-account/view-order/${orderId}/`, downloads: '/my-account/downloads/', addr: '/my-account/edit-address/', addrbill: '/my-account/edit-address/billing/', addrship: '/my-account/edit-address/shipping/', details: '/my-account/edit-account/', logoutask: '/my-account/customer-logout/' };
  for (const w of [360, 375, 768, 1024, 1280, 1440]) {
    await page.setViewportSize({ width: w, height: 800 });
    if (w === 1280) { await page.goto('/?add-to-cart=125&nocache=1'); }
    for (const [k, u] of Object.entries(pages)) {
      const resp = await page.goto(u + (u.includes('?') ? '&' : '?') + 'nocache=1');
      await scrollAll(page);
      const a = await audit(page);
      const nav = await page.evaluate(() => { const n = document.querySelector('.woocommerce-MyAccount-navigation'); if (!n) return null; const r = n.getBoundingClientRect(); const c = document.querySelector('.woocommerce-MyAccount-content')!.getBoundingClientRect(); return { nav: [Math.round(r.left), Math.round(r.top + scrollY), Math.round(r.width), Math.round(r.height)], content: [Math.round(c.left), Math.round(c.top + scrollY), Math.round(c.width)], items: Array.from(n.querySelectorAll('a')).map((e) => Math.round(e.getBoundingClientRect().height) + 'x' + Math.round(e.getBoundingClientRect().width)).join(',') }; });
      await shot(page, `acct-${k}-${w}`, true);
      L('acct', { k, w, status: resp?.status(), scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, bad: a.badImgs, small: a.smallTargets.filter((x) => !/^a /.test(x) || /remove|view|button/.test(x)).slice(0, 5), ov: a.overlaps.filter((x) => !/x a 8x|x a 4x/.test(x)), font: a.smallFont, h1: a.h1, nav, ax: (w === 375 || w === 1280) && k !== 'logoutask' ? await axeRun(page).catch(() => null) : undefined });
    }
  }
  // lỗi validate địa chỉ + đổi mật khẩu
  for (const w of [375, 1280]) {
    await page.setViewportSize({ width: w, height: 800 });
    await page.goto('/my-account/edit-address/billing/?nocache=1');
    await page.fill('#billing_address_1', ''); await page.fill('#billing_city', '');
    await page.click('button[name=save_address]'); await page.waitForTimeout(1500);
    await shot(page, `acct-addr-error-${w}`, true);
    await page.goto('/my-account/edit-address/billing/?nocache=1'); await scrollAll(page);
    await page.fill('#billing_address_2', 'Suite 4'); await page.click('button[name=save_address]'); await page.waitForTimeout(1500);
    await shot(page, `acct-addr-saved-${w}`, false);
    await page.goto('/my-account/edit-account/?nocache=1');
    await page.fill('#password_1', 'Short1!'); await page.fill('#password_2', 'Different2!'); await page.click('button[name=save_account_details]'); await page.waitForTimeout(1500);
    await shot(page, `acct-details-error-${w}`, false);
    L('acctform', { w, err: (await page.locator('.woocommerce-error').allInnerTexts().catch(() => [])).map((s) => s.replace(/\s+/g, ' ')).slice(0, 2), errBox: await rect(page, '.woocommerce-error'), msg: await page.locator('.woocommerce-message').allInnerTexts().catch(() => []) });
  }
  // đơn tiếp đã đăng nhập (đơn #2) – 1280, check payment → trang thank-you desktop
  await page.setViewportSize({ width: 1280, height: 800 });
  await page.goto('/?add-to-cart=127&nocache=1'); await page.goto('/checkout/?nocache=1'); await page.waitForLoadState('networkidle');
  await shot(page, 'checkout-loggedin-1280', true);
  const d2: any = {};
  d2.prefilled = await page.inputValue('#billing_first_name').catch(() => '');
  await page.click('label[for=payment_method_cheque], #payment_method_cheque', { force: true }).catch(() => {});
  await page.waitForTimeout(800); await shot(page, 'checkout-cheque-1280', false);
  d2.paymentBox = await rect(page, '#payment');
  d2.methods = await page.evaluate(() => Array.from(document.querySelectorAll('.wc_payment_method')).map((e) => { const r = e.getBoundingClientRect(); const i = e.querySelector('input')!.getBoundingClientRect(); return e.className.slice(0, 40) + ' box ' + Math.round(r.width) + 'x' + Math.round(r.height) + ' radio ' + Math.round(i.left - r.left) + ',' + Math.round(i.top - r.top) + ' ' + Math.round(i.width) + 'x' + Math.round(i.height) + ' radioOpacity ' + getComputedStyle(e.querySelector('input')!).opacity + ' appearance ' + getComputedStyle(e.querySelector('input')!).appearance; }));
  await page.click('#place_order');
  await page.waitForURL(/order-received/, { timeout: 60000 });
  d2.orderId = (page.url().match(/order-received\/(\d+)/) || [])[1];
  await scrollAll(page); await shot(page, 'thankyou-1280', true);
  d2.audit = await audit(page).then((a) => ({ scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, h1: a.h1 }));
  L('order2', d2);
  // logout xác nhận
  await page.goto('/my-account/customer-logout/');
  await shot(page, 'acct-logout-confirm-1280', false);
  await ctx.close();
});

test('C account loggedout + lost pw', async ({ browser }) => {
  for (const w of [375, 1280]) {
    const ctx = await browser.newContext({ viewport: { width: w, height: 800 }, reducedMotion: 'reduce', baseURL: BASE });
    const page = await ctx.newPage();
    const d: any = { w };
    await page.goto('/my-account/?nocache=1');
    await page.click('button[name=login]'); await page.waitForTimeout(800);
    await shot(page, `account-login-empty-${w}`, true);
    await shot(page, `account-login-wrong-${w}`, true); // r2: không gửi mật khẩu sai
    d.errBox = await rect(page, '.woocommerce-error');
    d.cols = await page.evaluate(() => Array.from(document.querySelectorAll('#customer_login > div, form.login, form.register')).map((e) => { const r = e.getBoundingClientRect(); return e.className.toString().slice(0, 18) + ' ' + Math.round(r.left) + '-' + Math.round(r.right) + ' t' + Math.round(r.top + scrollY) + ' h' + Math.round(r.height); }));
    d.remember = await page.evaluate(() => { const i = document.querySelector('#rememberme') as HTMLInputElement; if (!i) return null; const l = i.closest('label')!; const sp = l.querySelector('span') || l; const rg = document.createRange(); rg.selectNodeContents(sp); const f = rg.getClientRects()[0]; const ir = i.getBoundingClientRect(); return { off: Math.round(((ir.top + ir.height / 2) - (f.top + f.height / 2)) * 10) / 10, fs: getComputedStyle(l).fontSize }; });
    await page.goto('/my-account/lost-password/'); await page.fill('#user_login', 'nobody@example.com'); await page.click('.woocommerce-ResetPassword button[type=submit]'); await page.waitForTimeout(1500);
    await shot(page, `account-lost-submitted-${w}`, false);
    d.lostMsg = (await page.locator('.woocommerce-error, .woocommerce-message').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ').slice(0, 120));
    L('acct0', d);
    await ctx.close();
  }
});

// Lượt 2: đăng nhập tài khoản test (đặt mật khẩu qua liên kết trong email bị chặn ở runtime/mail), kiểm form, đặt đơn #2 (COD/cheque).
test('C2 account forms + order 2', async ({ browser }) => {
  const cred = JSON.parse(fs.readFileSync(CRED, 'utf8'));
  const MAIL = path.join(__dirname, '..', '..', 'runtime', 'mail', 'moc-roastery');
  const files = fs.readdirSync(MAIL).sort().reverse();
  let link = '';
  for (const f of files) {
    const t = fs.readFileSync(path.join(MAIL, f), 'utf8').replace(/=\r?\n/g, '').replace(/=3D/g, '=').replace(/&amp;/g, '&');
    if (t.includes(cred.email) && /account has been created|account_has/i.test(t.replace(/=\?UTF-8\?Q\?|_/g, ' ')) || (t.includes('To: ' + cred.email) && /key=/.test(t))) {
      const m = t.match(/https?:\/\/localhost:8881\/my-account\/lost-password\/\?[^"'\s<>]+/); if (m) { link = m[0]; break; }
    }
  }
  if (!link) throw new Error('không tìm thấy liên kết đặt mật khẩu');
  const ctx = await browser.newContext({ viewport: { width: 375, height: 800 }, reducedMotion: 'reduce', baseURL: BASE });
  const page = await ctx.newPage();
  await page.goto(link);
  await shot(page, 'account-setpw-375', false);
  if (await page.locator('#password_1').count()) { await page.fill('#password_1', cred.pw); await page.fill('#password_2', cred.pw);
  await page.click('.woocommerce-ResetPassword button[type=submit]'); await page.waitForTimeout(1500);
  await shot(page, 'account-setpw-done-375', false); }
  await page.goto('/my-account/?nocache=1');
  await page.fill('#username', cred.email); await page.fill('#password', cred.pw); await page.click('button[name=login]'); await page.waitForLoadState('networkidle'); await shot(page, 'account-after-login-375', false);
  L('login', { err: await page.locator('.woocommerce-error').allInnerTexts(), url: page.url().replace(BASE, ''), nav: await page.locator('.woocommerce-MyAccount-navigation').count() });
  for (const w of [375, 1280]) {
    await page.setViewportSize({ width: w, height: 800 });
    await page.goto('/my-account/edit-address/billing/?nocache=1');
    await page.fill('#billing_address_1', ''); await page.fill('#billing_city', '');
    await page.click('button[name=save_address]'); await page.waitForTimeout(1500);
    await shot(page, `acct-addr-error-${w}`, true);
    L('acctform', { w, what: 'addr', err: (await page.locator('.woocommerce-error').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ')).slice(0, 2), errBox: await rect(page, '.woocommerce-error') });
    await page.goto('/my-account/edit-address/billing/?nocache=1');
    await page.click('button[name=save_address]'); await page.waitForTimeout(1500);
    await shot(page, `acct-addr-saved-${w}`, false);
    await page.goto('/my-account/edit-account/?nocache=1');
    await page.fill('#account_first_name', 'Quinn2'); await page.locator('#password_1').pressSequentially('Short1!'); await page.locator('#password_2').pressSequentially('Different2!');
    const dis = await page.locator('button[name=save_account_details]').isDisabled(); L('acctform', { w, what: 'save-disabled-after-edit', dis });
    if (!dis) { await page.click('button[name=save_account_details]'); await page.waitForTimeout(1500); }
    await page.fill('#account_first_name', 'Quinn');
    await shot(page, `acct-details-error-${w}`, true);
    L('acctform', { w, what: 'pw', err: (await page.locator('.woocommerce-error').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ')).slice(0, 2), errBox: await rect(page, '.woocommerce-error') });
  }
  // đơn #2 đã đăng nhập, 1280, check payment
  await page.setViewportSize({ width: 1280, height: 800 });
  await page.goto('/?add-to-cart=127&nocache=1'); await page.goto('/checkout/?nocache=1'); await page.waitForLoadState('networkidle');
  await shot(page, 'checkout-loggedin-1280', true);
  const d2: any = {};
  d2.prefilled = await page.inputValue('#billing_first_name').catch(() => '');
  d2.createAcctVisible = await page.locator('#createaccount').count();
  d2.methods = await page.evaluate(() => Array.from(document.querySelectorAll('.wc_payment_method')).map((e) => { const r = e.getBoundingClientRect(); const inp = e.querySelector('input')!; const i = inp.getBoundingClientRect(); return e.className.slice(0, 40) + ' box ' + Math.round(r.width) + 'x' + Math.round(r.height) + ' radio ' + Math.round(i.left - r.left) + ',' + Math.round(i.top - r.top) + ' ' + Math.round(i.width) + 'x' + Math.round(i.height) + ' op ' + getComputedStyle(inp).opacity; }));
  await page.click('label[for=payment_method_cheque]', { force: true }).catch(() => {});
  await page.waitForTimeout(800); await shot(page, 'checkout-cheque-1280', false);
  d2.paymentBox = await rect(page, '#payment');
  await page.click('#place_order');
  await page.waitForURL(/order-received/, { timeout: 60000 });
  d2.orderId = (page.url().match(/order-received\/(\d+)/) || [])[1];
  await scrollAll(page); await shot(page, 'thankyou-1280', true);
  d2.audit = await audit(page).then((a) => ({ scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, h1: a.h1 }));
  L('order2', d2);
  await page.goto('/my-account/orders/?nocache=1'); await shot(page, 'acct-orders-2-1280', true);
  await page.goto('/my-account/customer-logout/'); await shot(page, 'acct-logout-confirm-1280', false);
  await ctx.close();
});
