import { test, Page, Browser } from '@playwright/test';
import fs from 'node:fs';
import { audit, axeRun, log, scrollAll, shot, SCR } from './moc-layout-lib';

const BASE = 'http://localhost:8881';
const mk = async (b: Browser, w: number, h = 800) => {
  const ctx = await b.newContext({ viewport: { width: w, height: h }, reducedMotion: 'reduce', baseURL: BASE });
  return { ctx, page: await ctx.newPage() };
};
const rect = (page: Page, s: string) => page.evaluate((s) => {
  const e = document.querySelector(s); if (!e) return null; const r = e.getBoundingClientRect();
  return { t: Math.round(r.top + scrollY), l: Math.round(r.left), r: Math.round(r.right), b: Math.round(r.bottom + scrollY), w: Math.round(r.width), h: Math.round(r.height) };
}, s);
const L = (k: string, d: unknown) => log('B', { k, ...(d as object) });

// ---------- Shop CR-01.x ----------
test('B shop measures', async ({ browser }) => {
  for (const w of [360, 375, 768, 1024, 1280, 1440]) {
    const { ctx, page } = await mk(browser, w);
    await page.goto('/shop/?nocache=1'); await scrollAll(page);
    const d: any = { w };
    if (w < 1024) await page.click('#moc-filters summary');
    d.apply = await rect(page, '.filters__actions .btn--primary'); d.clear = await rect(page, '.filters__actions .btn--secondary');
    d.sidebar = await rect(page, '.shop__filters .filters, .shop__filters'); d.firstCard = await rect(page, 'ul.products li.product');
    d.sort = await rect(page, '#moc-orderby');
    d.select2 = await page.locator('.select2-container, .selectWoo').count();
    d.viewToggle = await page.locator('[aria-pressed]').count();
    d.priceInputs = await page.locator('input[name=min_price], input[name=max_price]').count();
    d.stockFilter = await page.locator('input[name=instock], input[name*=stock]').count();
    d.typeFilter = await page.locator('legend:has-text("type"), legend:has-text("Type")').count();
    d.cards = await page.locator('ul.products li.product').count();
    d.pagination = await page.locator('.woocommerce-pagination').count();
    d.sticky = await page.evaluate(() => getComputedStyle(document.querySelector('.shop__filters')!).position + '/' + getComputedStyle(document.querySelector('#moc-filters')!).position);
    d.noJsSelectOnly = true;
    await shot(page, `shop-filters-open-${w}`, false);
    // cuộn tới cuối lưới
    await page.evaluate(() => { const g = document.querySelector('.shop__grid')!; window.scrollTo(0, g.getBoundingClientRect().bottom + scrollY - innerHeight + 50); });
    d.sidebarAtBottom = await page.evaluate(() => { const e = document.querySelector('.shop__filters')!.getBoundingClientRect(); const f = document.querySelector('footer')!.getBoundingClientRect(); return { top: Math.round(e.top), bottom: Math.round(e.bottom), footerTop: Math.round(f.top), vh: innerHeight }; });
    L('shop', d);
    await ctx.close();
  }
});

test('B shop sort + filter AJAX + CLS', async ({ browser }) => {
  for (const w of [375, 1280]) {
    const { ctx, page } = await mk(browser, w);
    await page.goto('/shop/?nocache=1'); await scrollAll(page);
    // mở select native không chụp được panel -> chụp viewport khi focus
    await page.focus('#moc-orderby');
    await shot(page, `shop-sort-focus-${w}`, false);
    const d: any = { w };
    d.sortOptionsText = await page.locator('#moc-orderby option').allTextContents();
    // CLS khi lọc
    await page.evaluate(() => { (window as any).__cls = 0; new PerformanceObserver((l) => { for (const e of l.getEntries() as any[]) if (!e.hadRecentInput) (window as any).__cls += e.value; }).observe({ type: 'layout-shift', buffered: false }); });
    if (w < 1024) await page.click('#moc-filters summary');
    await page.check('#moc-f-roast-light');
    const u0 = page.url();
    await page.click('.filters__actions .btn--primary');
    await page.waitForTimeout(1500);
    d.afterFilter = { url: page.url().replace(BASE, ''), changed: page.url() !== u0, cards: await page.locator('ul.products li.product').count(), status: await page.locator('.moc-filter-status').innerText().catch(() => '') , chips: await page.locator('#moc-chips').innerText().catch(() => '') };
    d.cls = await page.evaluate(() => (window as any).__cls);
    await shot(page, `shop-filtered-${w}`, true);
    // chọn sort
    await page.selectOption('#moc-orderby', 'price-desc');
    await page.waitForTimeout(1500);
    d.afterSort = { url: page.url().replace(BASE, ''), prices: await page.locator('ul.products li.product .price').allInnerTexts().then((a) => a.map((s) => s.replace(/\s+/g, ' '))) };
    d.cls2 = await page.evaluate(() => (window as any).__cls);
    await shot(page, `shop-sorted-${w}`, false);
    // 2 bộ lọc kết hợp + ra 0 kết quả
    await page.goto('/shop/?filter_origin=khe-sanh&filter_roast=dark&nocache=1'); await scrollAll(page);
    await shot(page, `shop-zero-${w}`, true);
    d.zeroCards = await page.locator('ul.products li.product').count();
    d.zeroMsg = (await page.locator('main').innerText()).slice(0, 400).replace(/\s+/g, ' ');
    // add to cart AJAX từ thẻ
    await page.goto('/shop/?nocache=1'); await scrollAll(page);
    await page.evaluate(() => { (window as any).__cls = 0; });
    await page.click('a.add_to_cart_button[data-product_id="125"]');
    await page.waitForSelector('a.added_to_cart', { timeout: 8000 }).catch(() => {});
    await page.waitForTimeout(600);
    d.addedLinkRect = await rect(page, 'li.post-125 a.added_to_cart');
    d.cardH = await page.evaluate(() => Array.from(document.querySelectorAll('ul.products li.product')).slice(6, 9).map((e) => Math.round(e.getBoundingClientRect().height)));
    d.cls3 = await page.evaluate(() => (window as any).__cls);
    await page.locator('li.post-125').scrollIntoViewIfNeeded();
    await shot(page, `shop-added-card-${w}`, false);
    L('shop2', d);
    await ctx.close();
  }
});

// ---------- header / menu / mini-cart ----------
test('B header menu + minicart', async ({ browser }) => {
  for (const w of [360, 375, 768, 1024, 1280, 1440]) {
    const { ctx, page } = await mk(browser, w);
    await page.goto('/?nocache=1');
    const d: any = { w };
    d.headerH = await rect(page, 'header.site-header, #masthead, header');
    d.hdrItems = await page.evaluate(() => Array.from(document.querySelectorAll('header a, header button')).filter((e) => { const r = e.getBoundingClientRect(); return r.width > 0 && r.height > 0 && r.right <= innerWidth + 1 && r.left >= 0; }).map((e) => { const r = e.getBoundingClientRect(); return (e.getAttribute('aria-label') || e.textContent!.trim().slice(0, 12)) + ':' + Math.round(r.left) + '-' + Math.round(r.right) + ' y' + Math.round(r.top) + ' h' + Math.round(r.height); }));
    await shot(page, `header-${w}`, false);
    const tog = page.locator('button[aria-controls], .menu-toggle, button[aria-label*="enu"]').first();
    if (await tog.isVisible().catch(() => false)) { await tog.click(); await page.waitForTimeout(500); await shot(page, `menu-open-${w}`, false);
      d.menuOverflow = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
      d.menuLinks = await page.evaluate(() => Array.from(document.querySelectorAll('.nav-mobile a, nav a')).filter((e) => e.getBoundingClientRect().width > 20).map((e) => { const r = e.getBoundingClientRect(); return e.textContent!.trim().slice(0, 14) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height); }).slice(0, 14));
      await page.keyboard.press('Escape'); }
    // search toggle
    const s = page.locator('button[aria-label*="earch"]').first();
    if (await s.isVisible().catch(() => false)) { await s.click(); await page.waitForTimeout(500); await shot(page, `search-open-${w}`, false); d.searchInput = await rect(page, '#moc-header-search'); await page.keyboard.press('Escape'); }
    // mini cart
    const c = page.locator('a.cart-contents, a[href*="/cart/"]').first();
    d.cartLink = await c.getAttribute('href').catch(() => null);
    await c.hover().catch(() => {}); await page.waitForTimeout(400);
    await shot(page, `minicart-hover-${w}`, false);
    L('header', d);
    await ctx.close();
  }
});

// ---------- PDP ----------
const PDPS: Record<string, string> = { var: '/product/da-lat-honey-arabica/', simple: '/product/ceramic-v60-dripper-size-02/', oos: '/product/drip-bags-son-la-natural/', grouped: '/product/pour-over-gift-combo/', phin: '/product/moc-phin-blend/', kettle: '/product/gooseneck-pouring-kettle-600-ml/', drip: '/product/drip-bags-da-lat-honey/' };
test('B pdp states', async ({ browser }) => {
  for (const w of [360, 375, 768, 1024, 1280, 1440]) {
    for (const [k, u] of Object.entries(PDPS)) {
      if (w !== 375 && w !== 1280 && !['var', 'grouped'].includes(k)) continue;
      const { ctx, page } = await mk(browser, w);
      await page.goto(u + '?nocache=1'); await scrollAll(page);
      const d: any = { w, pdp: k };
      d.qtyInputs = await page.locator('input.qty').count();
      d.selects = await page.locator('form.cart select').count();
      d.gallery = await rect(page, '.woocommerce-product-gallery'); d.summary = await rect(page, '.summary');
      d.h1 = await rect(page, 'h1');
      d.cartRow = await page.evaluate(() => Array.from(document.querySelectorAll('form.cart .quantity, form.cart .single_add_to_cart_button, form.cart .qty-btn')).map((e) => { const r = e.getBoundingClientRect(); return e.className.toString().slice(0, 22) + ' t' + Math.round(r.top + scrollY) + ' h' + Math.round(r.height) + ' w' + Math.round(r.width); }));
      d.tabs = await page.evaluate(() => { const t = document.querySelector('.woocommerce-tabs ul.tabs, .tabs'); return t ? { sw: t.scrollWidth, cw: t.clientWidth } : null; });
      d.stickyBar = await page.locator('.moc-sticky-atc, [data-watch]').count();
      await shot(page, `pdp-${k}-${w}`, true);
      d.audit = await audit(page).then((a) => ({ scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, bad: a.badImgs, small: a.smallTargets.filter((x: string) => !/^a /.test(x)).slice(0, 6) }));
      // trạng thái chưa chọn biến thể: bấm Add
      if (k === 'var') {
        await page.locator('.single_add_to_cart_button').click({ force: true }).catch(() => {});
        await page.waitForTimeout(600);
        await shot(page, `pdp-var-noselect-click-${w}`, false);
        d.noSelectDialog = await page.locator('.woocommerce-error, [role=alert], .wc-block-components-notice-banner').allInnerTexts();
        // chọn biến thể
        await page.selectOption('select#weight', '500 g').catch(() => {});
        await page.selectOption('select#grind', 'Whole bean').catch(() => {});
        await page.waitForTimeout(700);
        d.price = await page.locator('.woocommerce-variation-price, .price').first().innerText().catch(() => '');
        await shot(page, `pdp-var-selected-${w}`, false);
        // qty lỗi
        await page.fill('input.qty', '0').catch(() => {});
        await page.locator('.single_add_to_cart_button').click({ force: true }).catch(() => {});
        await page.waitForTimeout(600);
        d.qty0 = await page.evaluate(() => (document.querySelector('input.qty') as HTMLInputElement)?.validationMessage);
        await shot(page, `pdp-var-qty0-${w}`, false);
        await page.fill('input.qty', '1');
        await Promise.all([page.waitForNavigation().catch(() => {}), page.locator('.single_add_to_cart_button').click()]);
        await page.waitForTimeout(500);
        d.afterAdd = { url: page.url().replace(BASE, ''), notice: (await page.locator('.woocommerce-message').first().innerText().catch(() => '')).replace(/\s+/g, ' ') };
        d.noticeBox = await rect(page, '.woocommerce-message');
        d.noticeInner = await page.evaluate(() => { const m = document.querySelector('.woocommerce-message'); return m ? Array.from(m.children).map((c) => { const r = c.getBoundingClientRect(); return c.tagName + '.' + c.className.toString().slice(0, 14) + ' ' + Math.round(r.left) + '-' + Math.round(r.right) + ' h' + Math.round(r.height); }) : null; });
        await shot(page, `pdp-var-added-notice-${w}`, false);
      }
      L('pdp', d);
      await ctx.close();
    }
  }
});

// ---------- Cart ----------
test('B cart', async ({ browser }) => {
  for (const w of [360, 375, 768, 1024, 1280, 1440]) {
    const { ctx, page } = await mk(browser, w);
    await page.goto('/?add-to-cart=125&nocache=1'); await page.goto('/cart/?nocache=1'); await scrollAll(page);
    const d: any = { w };
    d.table = await rect(page, 'table.shop_table, .woocommerce-cart-form'); d.coupon = await rect(page, 'td.actions .coupon, .moc-coupon, details.coupon');
    d.update = await rect(page, 'button[name=update_cart]'); d.couponBtn = await rect(page, 'button[name=apply_coupon]'); d.couponInput = await rect(page, '#coupon_code');
    d.actions = await rect(page, 'td.actions');
    d.totals = await rect(page, '.cart_totals'); d.checkoutBtn = await rect(page, '.checkout-button');
    d.free = (await page.locator('[role=progressbar]').first().getAttribute('aria-valuenow').catch(() => null));
    d.freeText = await page.locator('.moc-free-ship, [class*=free-ship]').first().innerText().catch(() => '');
    d.cartAudit = await audit(page).then((a) => ({ scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, small: a.smallTargets.filter((x: string) => !/nav|Home|Shop|Coffee|Drip|Gear|Gift|Brew|Story|Contact|Account|Terms|Privacy|About|Shipping/.test(x)), ov: a.overlaps.filter((x: string) => !/x a 8x|x a 4x/.test(x)) }));
    await shot(page, `cart-1row-${w}`, true);
    // coupon sai
    const cin = page.locator('#coupon_code');
    if (!(await cin.isVisible())) await page.locator('details.coupon summary, .coupon summary').first().click().catch(() => {});
    await cin.fill('BADCODE'); await page.click('button[name=apply_coupon]'); await page.waitForTimeout(1500);
    await shot(page, `cart-coupon-bad-${w}`, false);
    d.badNotice = await rect(page, '.woocommerce-error');
    await page.locator('#coupon_code').fill('MOC10'); await page.click('button[name=apply_coupon]'); await page.waitForTimeout(1500);
    await shot(page, `cart-coupon-ok-${w}`, true);
    d.okNotice = await page.locator('.woocommerce-message').first().innerText().catch(() => '');
    // thêm hàng 2 + vượt ngưỡng
    await page.goto('/?add-to-cart=128&nocache=1'); await page.goto('/cart/?nocache=1'); await scrollAll(page);
    d.freeAfter = await page.locator('[role=progressbar]').first().getAttribute('aria-valuenow').catch(() => null);
    d.freeAfterText = (await page.locator('.moc-free-ship, [class*=free-ship]').first().innerText().catch(() => '')).replace(/\s+/g, ' ');
    await shot(page, `cart-2rows-free-${w}`, true);
    // xoá + undo
    await page.locator('a.remove').first().click(); await page.waitForTimeout(1500);
    await shot(page, `cart-removed-undo-${w}`, false);
    d.undo = (await page.locator('.woocommerce-message').first().innerText().catch(() => '')).replace(/\s+/g, ' ');
    await page.locator('.woocommerce-message a.restore-item').click().catch(() => {}); await page.waitForTimeout(1500);
    // thay số lượng + Update
    await page.locator('input.qty').first().fill('3'); await page.waitForTimeout(300);
    d.updateEnabled = await page.locator('button[name=update_cart]').isEnabled();
    await shot(page, `cart-qty-changed-${w}`, false);
    // xoá hết -> giỏ rỗng
    for (let i = 0; i < 4; i++) { const r = page.locator('a.remove').first(); if (await r.count()) { await r.click(); await page.waitForTimeout(1200); } }
    await shot(page, `cart-empty-after-${w}`, true);
    L('cart', d);
    await ctx.close();
  }
});

// ---------- Checkout khách vãng lai, lỗi validate, đổi phương thức ----------
test('B checkout', async ({ browser }) => {
  for (const w of [360, 375, 768, 1024, 1280, 1440]) {
    const { ctx, page } = await mk(browser, w);
    await page.goto('/?add-to-cart=125&nocache=1'); await page.goto('/?add-to-cart=128&nocache=1');
    await page.goto('/cart/?nocache=1');
    const d: any = { w };
    const pc = page.locator('.checkout-button').first();
    await pc.click(); await page.waitForURL(/checkout/); await page.waitForLoadState('networkidle'); await scrollAll(page);
    d.url = page.url().replace(BASE, '');
    await shot(page, `checkout-guest-${w}`, true);
    d.audit = await audit(page).then((a) => ({ scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, small: a.smallTargets.filter((x: string) => !/Terms|Privacy|Shipping|Cart/.test(x)), fonts: a.smallFont, ov: a.overlaps.filter((x: string) => !/x a 8x|x a 4x/.test(x)) }));
    // checkbox căn giữa
    d.checks = await page.evaluate(() => Array.from(document.querySelectorAll('input[type=checkbox], input[type=radio]')).filter((i) => { const r = i.getBoundingClientRect(); return r.width > 0; }).map((i) => {
      const inp = i as HTMLInputElement; const lab = inp.labels?.[0] || inp.closest('label'); const ir = inp.getBoundingClientRect();
      let off = null, fs = null, lh = null, ff = null;
      if (lab) { const rg = document.createRange(); rg.selectNodeContents(lab); const rs = Array.from(rg.getClientRects()).filter((r) => r.width > 0); const first = rs[0]; if (first) off = Math.round(((ir.top + ir.height / 2) - (first.top + first.height / 2)) * 10) / 10; const cs = getComputedStyle(lab); fs = cs.fontSize; ff = cs.fontFamily.slice(0, 12) + ' ' + cs.fontWeight; }
      return { id: inp.id || inp.name, size: Math.round(ir.width) + 'x' + Math.round(ir.height), off, fs, ff, label: (lab?.textContent || '').trim().slice(0, 30) };
    }));
    // tick create account + ship different
    const ca = page.locator('#createaccount'); if (await ca.count()) await ca.check({ force: true }).catch(() => ca.click());
    const sd = page.locator('#ship-to-different-address-checkbox'); if (await sd.count()) await sd.check({ force: true }).catch(() => sd.click());
    await page.waitForTimeout(800);
    await shot(page, `checkout-ticked-${w}`, true);
    d.passwordField = await rect(page, '#account_password'); d.shipFields = await rect(page, '.shipping_address');
    // coupon toggle
    const ct = page.locator('a.showcoupon'); if (await ct.count()) { await ct.click(); await page.waitForTimeout(400); await shot(page, `checkout-coupon-${w}`, false); d.couponRow = await rect(page, 'form.checkout_coupon');
      d.couponBtn = await rect(page, 'form.checkout_coupon button'); d.couponInput = await rect(page, 'form.checkout_coupon input[name=coupon_code]'); }
    // submit rỗng
    await page.evaluate(() => (window as any).__cls = 0);
    await page.click('#place_order');
    await page.waitForTimeout(2500);
    await shot(page, `checkout-errors-${w}`, true);
    d.errBox = await rect(page, '.woocommerce-NoticeGroup-checkout, .woocommerce-error');
    d.errCount = await page.locator('.woocommerce-error li').count();
    d.errVisibleInView = await page.evaluate(() => { const e = document.querySelector('.woocommerce-error'); if (!e) return null; const r = e.getBoundingClientRect(); return { top: Math.round(r.top), vh: innerHeight }; });
    d.invalidFields = await page.locator('.woocommerce-invalid').count();
    // đổi shipping/payment
    const pm = page.locator('input[name=payment_method]'); d.paymentMethods = await pm.count();
    const sm = page.locator('input[name^="shipping_method"]'); d.shipMethods = await sm.count();
    await page.selectOption('#billing_country', 'VN').catch(() => {}); await page.waitForTimeout(2000);
    await shot(page, `checkout-country-vn-${w}`, true);
    d.audit2 = await audit(page).then((a) => ({ scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls }));
    // overlay khi xử lý: làm chậm request checkout
    await page.route('**/?wc-ajax=checkout', async (r) => { await new Promise((x) => setTimeout(x, 2500)); await r.continue(); });
    await page.click('#place_order');
    await page.waitForTimeout(800);
    await shot(page, `checkout-processing-${w}`, false);
    d.overlay = await page.evaluate(() => Array.from(document.querySelectorAll('.blockUI')).map((e) => { const r = e.getBoundingClientRect(); return e.className + ' ' + Math.round(r.left) + ',' + Math.round(r.top + scrollY) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height); }));
    d.orderReview = await rect(page, '#order_review');
    d.paymentBox = await rect(page, '#payment');
    L('checkout', d);
    await ctx.close();
  }
});

// ---------- My account đăng xuất ----------
test('B account loggedout interactions', async ({ browser }) => {
  for (const w of [375, 1280]) {
    const { ctx, page } = await mk(browser, w);
    await page.goto('/my-account/?nocache=1');
    const d: any = { w };
    await page.click('button[name=login]'); await page.waitForTimeout(800);
    await shot(page, `account-login-error-${w}`, false);
    await shot(page, `account-login-wrong-${w}`, true); // r2: KHÔNG gửi mật khẩu sai (khóa Limit Login Attempts)
    d.errBox = await rect(page, '.woocommerce-error');
    d.cols = await page.evaluate(() => Array.from(document.querySelectorAll('#customer_login > div, .u-column1, .u-column2, form.login, form.register')).map((e) => { const r = e.getBoundingClientRect(); return e.className.toString().slice(0, 18) + ' ' + Math.round(r.left) + '-' + Math.round(r.right) + ' t' + Math.round(r.top + scrollY) + ' h' + Math.round(r.height); }));
    d.rememberAlign = await page.evaluate(() => { const i = document.querySelector('#rememberme') as HTMLInputElement; if (!i) return null; const l = i.closest('label')!; const rg = document.createRange(); rg.selectNodeContents(l); const f = rg.getClientRects()[0]; const ir = i.getBoundingClientRect(); return Math.round(((ir.top + ir.height / 2) - (f.top + f.height / 2)) * 10) / 10; });
    await page.goto('/my-account/lost-password/'); await page.fill('#user_login', 'nobody@example.com'); await page.click('.woocommerce-ResetPassword button[type=submit]'); await page.waitForTimeout(1500);
    await shot(page, `account-lost-submitted-${w}`, false);
    L('acct', d);
    await ctx.close();
  }
});
