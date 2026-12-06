import { test, Page, Browser } from '@playwright/test';
import { audit, axeRun, log, scrollAll, shot } from './moc-layout-lib';

// Vòng 2: kiểm tiêu chí "Xong khi" của CR-01.2/3/4/5/6/7/8 bằng toạ độ và số đếm.
const BASE = 'http://localhost:8881';
const L = (k: string, d: unknown) => log('F', { k, ...(d as object) });
const mk = async (b: Browser, w: number, h = 800) => { const ctx = await b.newContext({ viewport: { width: w, height: h }, reducedMotion: 'reduce', baseURL: BASE }); return { ctx, page: await ctx.newPage() }; };
const rect = (page: Page, s: string) => page.evaluate((s) => {
  const e = document.querySelector(s); if (!e) return null; const r = e.getBoundingClientRect();
  return { t: Math.round(r.top + scrollY), l: Math.round(r.left), r: Math.round(r.right), b: Math.round(r.bottom + scrollY), w: Math.round(r.width), h: Math.round(r.height) };
}, s);
const prices = (page: Page) => page.locator('ul.products li.product .price').allInnerTexts().then((a) => a.map((s) => s.replace(/\s+/g, ' ')));
const cards = (page: Page) => page.locator('ul.products li.product').count();

test('F select2 sort + keyboard + AJAX', async ({ browser }) => {
  for (const w of [375, 1280]) {
    const { ctx, page } = await mk(browser, w);
    await page.goto('/shop/?nocache=1'); await scrollAll(page);
    const d: any = { w };
    d.select2 = await page.locator('.select2-container').count();
    d.nativeHidden = await page.evaluate(() => { const s = document.querySelector('#moc-orderby') as HTMLElement; const cs = getComputedStyle(s); const r = s.getBoundingClientRect(); return { disp: cs.display, vis: cs.visibility, w: Math.round(r.width), h: Math.round(r.height), aria: s.getAttribute('aria-hidden'), cls: s.className }; });
    d.sel = await rect(page, '.moc-toolbar .select2-selection, .select2-selection');
    d.selCss = await page.evaluate(() => { const e = document.querySelector('.select2-selection') as HTMLElement | null; if (!e) return null; const cs = getComputedStyle(e); return { bg: cs.backgroundColor, bd: cs.border, br: cs.borderRadius, h: Math.round(e.getBoundingClientRect().height), ff: cs.fontFamily.slice(0, 20), fs: cs.fontSize }; });
    d.toolbar = await rect(page, '.moc-toolbar, .shop__toolbar');
    // mở bằng chuột
    await page.locator('.select2-selection').first().scrollIntoViewIfNeeded();
    await page.locator('.select2-selection').first().click();
    await page.waitForSelector('.select2-dropdown', { timeout: 3000 });
    d.dropdown = await rect(page, '.select2-dropdown'); d.selOpen = await rect(page, '.select2-selection');
    d.options = await page.locator('.select2-results__option').allInnerTexts();
    d.dropCss = await page.evaluate(() => { const e = document.querySelector('.select2-dropdown') as HTMLElement; const cs = getComputedStyle(e); const o = document.querySelector('.select2-results__option') as HTMLElement; const oh = o.getBoundingClientRect(); return { bg: cs.backgroundColor, bd: cs.border, br: cs.borderRadius, z: cs.zIndex, optH: Math.round(oh.height), optFs: getComputedStyle(o).fontSize, hl: getComputedStyle(document.querySelector('.select2-results__option--highlighted') || o).backgroundColor }; });
    await shot(page, `select-open-${w}`, false);
    // Esc đóng
    await page.keyboard.press('Escape'); await page.waitForTimeout(200);
    d.closedByEsc = (await page.locator('.select2-dropdown').count()) === 0;
    // bàn phím: focus -> ArrowDown mở -> chọn bằng Enter
    await page.focus('.select2-selection');
    await page.keyboard.press('Alt+ArrowDown'); await page.waitForTimeout(200);
    d.openedByKey = (await page.locator('.select2-dropdown').count()) > 0;
    await page.keyboard.press('Escape'); await page.waitForTimeout(150);
    await page.focus('.select2-selection'); await page.keyboard.press('Enter'); await page.waitForTimeout(150);
    const openEnter = (await page.locator('.select2-dropdown').count()) > 0;
    await page.keyboard.press('ArrowDown'); await page.keyboard.press('Enter'); await page.waitForTimeout(1500);
    d.keyboard = { openEnter, urlAfter: page.url().replace(BASE, '') };
    d.focusRing = await page.evaluate(() => { const e = document.querySelector('.select2-selection:focus, .select2-container--focus .select2-selection') as HTMLElement | null; if (!e) return null; const cs = getComputedStyle(e); return cs.outlineStyle + ' ' + cs.outlineWidth + ' ' + cs.outlineColor + ' | ' + cs.boxShadow.slice(0, 60); });
    await page.goto('/shop/?nocache=1'); await scrollAll(page);
    // chọn "Price: high to low"
    await page.evaluate(() => { (window as any).__marker = 1; });
    await page.locator('.select2-selection').first().click();
    await page.locator('.select2-results__option', { hasText: /high to low/i }).click();
    await page.waitForFunction(() => /orderby=price-desc/.test(location.href), null, { timeout: 8000 }).catch(() => {});
    await page.waitForTimeout(1200);
    d.afterSort = { url: page.url().replace(BASE, ''), noReload: await page.evaluate(() => (window as any).__marker === 1), prices: await prices(page) };
    const nums = d.afterSort.prices.map((s: string) => parseFloat((s.match(/\$([\d.]+)/g) || ['$0']).pop()!.replace('$', '')));
    d.afterSort.firstNums = nums;
    await shot(page, `shop-sorted-r2-${w}`, false);
    // select hiển thị giá trị đã chọn
    d.selText = await page.locator('.select2-selection__rendered').first().innerText();
    L('select', d);
    await ctx.close();
  }
});

test('F no-JS: select native + lọc không JS', async ({ browser }) => {
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 800 }, javaScriptEnabled: false, baseURL: BASE });
  const page = await ctx.newPage();
  const d: any = {};
  await page.goto('/shop/?nocache=1');
  d.selVisible = await page.locator('#moc-orderby').isVisible();
  d.select2 = await page.locator('.select2-container').count();
  await page.selectOption('#moc-orderby', 'price-desc');
  await page.locator('.moc-sort-go').click(); await page.waitForLoadState('load');
  d.url = page.url().replace(BASE, ''); d.prices = await prices(page);
  await shot(page, 'shop-nojs-1280', false);
  // lọc giá + còn hàng + type + roast bằng form không JS
  await page.goto('/shop/?nocache=1');
  await page.fill('#moc-f-min', '15'); await page.fill('#moc-f-max', '20');
  await page.locator('.filters__actions .btn--primary').click(); await page.waitForLoadState('load');
  d.priceUrl = page.url().replace(BASE, ''); d.priceCards = await cards(page);
  d.combined = {};
  await page.goto('/shop/?nocache=1'); await page.check('#moc-f-cat-coffee-beans'); await page.check('#moc-f-roast-light'); await page.check('#moc-f-stock');
  await page.locator('.filters__actions .btn--primary').click(); await page.waitForLoadState('load');
  d.combined = { url: page.url().replace(BASE, ''), cards: await cards(page) };
  L('nojs', d);
  await ctx.close();
});

test('F shop filters: giá/tồn kho/loại/chips/AJAX/phân trang', async ({ browser }) => {
  for (const w of [375, 1280]) {
    const { ctx, page } = await mk(browser, w);
    const d: any = { w };
    await page.goto('/shop/?nocache=1'); await scrollAll(page);
    d.p1 = { cards: await cards(page), pag: await page.locator('.woocommerce-pagination a, .woocommerce-pagination span').allInnerTexts(), current: await page.locator('.woocommerce-pagination [aria-current]').allInnerTexts(), resultCount: (await page.locator('.moc-filter-status, .woocommerce-result-count').first().innerText().catch(() => '')).replace(/\s+/g, ' ') };
    d.canon1 = await page.locator('link[rel=canonical]').getAttribute('href'); d.next1 = await page.locator('link[rel=next]').getAttribute('href').catch(() => null);
    await shot(page, `shop-p1-${w}`, true);
    await page.goto('/shop/page/2/?nocache=1'); await scrollAll(page);
    d.p2 = { cards: await cards(page), current: await page.locator('.woocommerce-pagination [aria-current]').allInnerTexts(), pag: await page.locator('.woocommerce-pagination a, .woocommerce-pagination span').allInnerTexts() };
    d.canon2 = await page.locator('link[rel=canonical]').getAttribute('href'); d.prev2 = await page.locator('link[rel=prev]').getAttribute('href').catch(() => null); d.title2 = await page.title();
    d.pagBtn = await page.evaluate(() => Array.from(document.querySelectorAll('.woocommerce-pagination a, .woocommerce-pagination span.current')).map((e) => { const r = e.getBoundingClientRect(); return Math.round(r.width) + 'x' + Math.round(r.height); }));
    await shot(page, `shop-p2-${w}`, true);
    // AJAX: từ trang 1, chuyển trang 2 bằng click, giữ view
    await page.goto('/shop/?nocache=1'); await scrollAll(page);
    await page.evaluate(() => { (window as any).__marker = 1; });
    await page.locator('.woocommerce-pagination a', { hasText: '2' }).first().click();
    await page.waitForFunction(() => /page\/2/.test(location.href), null, { timeout: 8000 }).catch(() => {});
    await page.waitForTimeout(1200);
    d.ajaxPage2 = { url: page.url().replace(BASE, ''), cards: await cards(page), noReload: await page.evaluate(() => (window as any).__marker === 1) };
    // từ trang 2 đổi bộ lọc -> về trang 1
    if (w < 1024) await page.click('#moc-filters summary');
    await page.check('#moc-f-stock');
    await page.locator('.filters__actions .btn--primary').click();
    await page.waitForTimeout(2000);
    d.page2ThenFilter = { url: page.url().replace(BASE, ''), cards: await cards(page), chips: (await page.locator('#moc-chips').innerText().catch(() => '')).replace(/\s+/g, ' ') };
    await ctx.close();
    // lọc giá 15-20 qua AJAX
    const c2 = await mk(browser, w); const p = c2.page;
    await p.goto('/shop/?nocache=1'); await scrollAll(p);
    if (w < 1024) await p.click('#moc-filters summary');
    await p.fill('#moc-f-min', '15'); await p.fill('#moc-f-max', '20');
    await p.locator('.filters__actions .btn--primary').click(); await p.waitForTimeout(2000);
    d.price1520 = { url: p.url().replace(BASE, ''), cards: await cards(p), prices: await prices(p), chips: (await p.locator('#moc-chips').innerText().catch(() => '')).replace(/\s+/g, ' '), chipBtns: await p.locator('#moc-chips button, #moc-chips a').count(), status: (await p.locator('.moc-filter-status').innerText().catch(() => '')).replace(/\s+/g, ' ') };
    await shot(p, `shop-price-${w}`, false);
    // kết hợp thêm roast + xoá từng chip
    if (w < 1024) await p.click('#moc-filters summary');
    await p.check('#moc-f-roast-light'); await p.locator('.filters__actions .btn--primary').click(); await p.waitForTimeout(2000);
    d.priceRoast = { url: p.url().replace(BASE, ''), cards: await cards(p), chips: (await p.locator('#moc-chips').innerText().catch(() => '')).replace(/\s+/g, ' ') };
    const chip = p.locator('#moc-chips button, #moc-chips a').first();
    if (await chip.count()) { d.chipSize = await chip.boundingBox(); await chip.click(); await p.waitForTimeout(2000); }
    d.afterChipRemove = { url: p.url().replace(BASE, ''), cards: await cards(p), chips: (await p.locator('#moc-chips').innerText().catch(() => '')).replace(/\s+/g, ' ') };
    await shot(p, `shop-chip-removed-${w}`, false);
    // lọc 0 kết quả
    await p.goto('/shop/?min_price=900&max_price=999&nocache=1'); await scrollAll(p);
    d.zero = { cards: await cards(p), text: (await p.locator('main').innerText()).replace(/\s+/g, ' ').slice(0, 200) };
    await shot(p, `shop-zero-r2-${w}`, true);
    // trang danh mục
    for (const c of ['coffee-beans', 'drip-bags', 'gear', 'gift-combos']) { await p.goto(`/product-category/${c}/?nocache=1`); await scrollAll(p); const a = await audit(p); d['cat-' + c] = { cards: await cards(p), scrollW: a.scrollW, vw: a.vw, filtersCounts: (await p.locator('#moc-filters label').allInnerTexts().catch(() => [])).slice(0, 6).join('|').replace(/\s+/g, ' ') }; await shot(p, `cat-${c}-${w}`, true); }
    L('filters', d);
    await c2.ctx.close();
  }
});

test('F Grid/List', async ({ browser }) => {
  for (const w of [360, 375, 768, 1024, 1280, 1440]) {
    const { ctx, page } = await mk(browser, w);
    await page.goto('/shop/?nocache=1'); await scrollAll(page);
    const d: any = { w };
    d.btns = await page.evaluate(() => Array.from(document.querySelectorAll('.view-btn')).map((b) => { const r = b.getBoundingClientRect(); return { al: b.getAttribute('aria-label'), ap: b.getAttribute('aria-pressed'), w: Math.round(r.width), h: Math.round(r.height), top: Math.round(r.top + scrollY) }; }));
    d.sortTop = await rect(page, '.select2-selection, #moc-orderby');
    await page.evaluate(() => { (window as any).__marker = 1; });
    await page.click('.view-btn[data-view=list]'); await page.waitForTimeout(500);
    d.list = await page.evaluate(() => { const lis = Array.from(document.querySelectorAll('ul.products li.product')); const f = lis[0].getBoundingClientRect(); const img = lis[0].querySelector('img')!.getBoundingClientRect(); const body = lis[0].querySelector('.woocommerce-loop-product__title, h2')!.getBoundingClientRect(); const price = lis[0].querySelector('.price')!.getBoundingClientRect(); const btn = lis[0].querySelector('.button, a.add_to_cart_button')!.getBoundingClientRect(); const tops = lis.slice(0, 3).map((e) => Math.round(e.getBoundingClientRect().top + scrollY)); return { n: lis.length, card: [Math.round(f.left), Math.round(f.right), Math.round(f.height)], img: [Math.round(img.left), Math.round(img.width), Math.round(img.height)], title: [Math.round(body.left), Math.round(body.right)], price: [Math.round(price.left)], btn: [Math.round(btn.left), Math.round(btn.right), Math.round(btn.width), Math.round(btn.height)], tops, text: (lis[0] as HTMLElement).innerText.replace(/\s+/g, ' ').slice(0, 160), pressed: document.querySelector('.view-btn[data-view=list]')!.getAttribute('aria-pressed') }; });
    d.noReload = await page.evaluate(() => (window as any).__marker === 1);
    d.listAudit = await audit(page).then((a) => ({ scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls, clipped: a.clipped, overlaps: a.overlaps.filter((x: string) => !/x a 8x|x a 4x/.test(x)).slice(0, 4) }));
    await shot(page, `shop-list-${w}`, true);
    await page.reload(); await page.waitForLoadState('networkidle'); await scrollAll(page);
    d.afterF5 = await page.evaluate(() => ({ pressed: document.querySelector('.view-btn[data-view=list]')!.getAttribute('aria-pressed'), url: location.search, cls: document.querySelector('ul.products')!.className, bodyCls: document.body.className.match(/view[^ ]*/g) }));
    d.cardsAfterF5 = await cards(page);
    // list trên trang 2 + lọc
    await page.goto('/shop/page/2/?nocache=1'); await scrollAll(page);
    d.p2Pressed = await page.evaluate(() => document.querySelector('.view-btn[data-view=list]')!.getAttribute('aria-pressed'));
    // grid trở lại
    await page.click('.view-btn[data-view=grid]'); await page.waitForTimeout(400);
    d.gridAudit = await audit(page).then((a) => ({ scrollW: a.scrollW, vw: a.vw, ovf: a.overflowEls }));
    d.gridCols = await page.evaluate(() => { const lis = Array.from(document.querySelectorAll('ul.products li.product')); return Array.from(new Set(lis.map((e) => Math.round(e.getBoundingClientRect().left)))).length; });
    await page.reload(); await page.waitForLoadState('networkidle');
    d.gridAfterF5 = await page.evaluate(() => document.querySelector('.view-btn[data-view=grid]')!.getAttribute('aria-pressed'));
    await shot(page, `shop-grid-after-${w}`, false);
    L('view', d);
    await ctx.close();
  }
});

test('F sidebar thẳng hàng + sticky', async ({ browser }) => {
  for (const w of [1024, 1280, 1440, 1920]) {
    const { ctx, page } = await mk(browser, w, w === 1024 ? 768 : 800);
    await page.goto('/shop/?nocache=1'); await scrollAll(page);
    const d: any = { w };
    d.sidebar = await rect(page, '#moc-filters'); d.firstCard = await rect(page, 'ul.products li.product');
    d.toolbar = await rect(page, '.moc-toolbar, .shop__toolbar'); d.header = await page.evaluate(() => { const h = document.querySelector('header') as HTMLElement; return { pos: getComputedStyle(h).position, h: Math.round(h.getBoundingClientRect().height) }; });
    d.stickyCss = await page.evaluate(() => { const f = document.querySelector('#moc-filters') as HTMLElement; const par = f.parentElement as HTMLElement; const cs = getComputedStyle(f); const pcs = getComputedStyle(par); return { pos: cs.position, top: cs.top, maxH: cs.maxHeight, ovY: cs.overflowY, parPos: pcs.position, h: Math.round(f.getBoundingClientRect().height), vh: innerHeight }; });
    const pts: any[] = [];
    const H = await page.evaluate(() => document.documentElement.scrollHeight);
    for (const frac of [0.15, 0.35, 0.55, 0.75, 1]) {
      await page.evaluate((y) => window.scrollTo(0, y), Math.round((H - 800) * frac)); await page.waitForTimeout(150);
      pts.push(await page.evaluate(() => { const e = document.querySelector('#moc-filters')!.getBoundingClientRect(); const f = document.querySelector('footer')!.getBoundingClientRect(); const hd = (document.querySelector('header') as HTMLElement).getBoundingClientRect(); const g = document.querySelector('.shop__grid, #moc-results')!.getBoundingClientRect(); return { y: Math.round(scrollY), top: Math.round(e.top), bottom: Math.round(e.bottom), footerTop: Math.round(f.top), hdrBottom: Math.round(hd.bottom), vh: innerHeight, gridBottom: Math.round(g.bottom) }; }));
    }
    d.pts = pts;
    await page.evaluate(() => { const g = document.querySelector('.shop__grid, #moc-results')!; window.scrollTo(0, g.getBoundingClientRect().bottom + scrollY - innerHeight + 40); });
    await page.waitForTimeout(200);
    await shot(page, `shop-sticky-end-${w}`, false);
    // mở chip/tất cả bộ lọc đo chiều cao nội bộ cuộn được
    d.inner = await page.evaluate(() => { const f = document.querySelector('#moc-filters') as HTMLElement; return { sh: f.scrollHeight, ch: f.clientHeight }; });
    L('sticky', d);
    await ctx.close();
  }
  for (const w of [1024, 1280]) { const { ctx, page } = await mk(browser, w); await page.goto('/shop/?nocache=1'); L('top', { w, top: await rect(page, '#moc-filters'), card: await rect(page, 'ul.products li.product') }); await ctx.close(); }
});

test('F PDP: 1 ô số lượng + select + thêm giỏ', async ({ browser }) => {
  const { ctx, page } = await mk(browser, 1280);
  const urls = new Set<string>();
  for (const u of ['/shop/?nocache=1', '/shop/page/2/?nocache=1']) { await page.goto(u); for (const h of await page.locator('ul.products li.product a.woocommerce-LoopProduct-link').evaluateAll((a) => a.map((x) => (x as HTMLAnchorElement).getAttribute('href')))) if (h) urls.add(h.replace(BASE, '')); }
  await ctx.close();
  const res: any[] = [];
  for (const w of [375, 1280]) {
    const c = await mk(browser, w);
    for (const u of urls) {
      await c.page.goto(u + '?nocache=1');
      res.push({ w, u, qty: await c.page.locator('input.qty').count(), selects: await c.page.locator('form.cart select').count(), select2: await c.page.locator('form.cart .select2-container').count(), h1: await c.page.locator('h1').first().innerText(), stock: await c.page.locator('.stock').allInnerTexts() });
    }
    await c.ctx.close();
  }
  L('pdp-qty', { n: urls.size, res });
  // thêm giỏ biến thể đúng giá
  for (const w of [375, 1280]) {
    const { ctx, page } = await mk(browser, w);
    const d: any = { w };
    await page.goto('/product/da-lat-honey-arabica/?nocache=1'); await scrollAll(page);
    d.selects = await page.locator('form.cart select').count(); d.select2 = await page.locator('form.cart .select2-container').count();
    d.selRects = await page.evaluate(() => Array.from(document.querySelectorAll('form.cart .select2-selection')).map((e) => { const r = e.getBoundingClientRect(); return Math.round(r.left) + '-' + Math.round(r.right) + ' h' + Math.round(r.height); }));
    d.cartRow = await page.evaluate(() => Array.from(document.querySelectorAll('form.cart .quantity, form.cart .single_add_to_cart_button')).map((e) => { const r = e.getBoundingClientRect(); return Math.round(r.left) + '-' + Math.round(r.right) + ' t' + Math.round(r.top + scrollY) + ' h' + Math.round(r.height); }));
    // mở select Weight
    await page.locator('form.cart .select2-selection').first().click(); await page.waitForSelector('.select2-dropdown');
    d.dd = { drop: await rect(page, '.select2-dropdown'), sel: await rect(page, 'form.cart .select2-selection') };
    await shot(page, `pdp-select-open-${w}`, false);
    await page.locator('.select2-results__option', { hasText: '500 g' }).click();
    await page.locator('form.cart .select2-selection').nth(1).click();
    await page.locator('.select2-results__option', { hasText: 'Whole bean' }).click();
    await page.waitForTimeout(900);
    d.price = (await page.locator('.woocommerce-variation-price').innerText().catch(() => '')).replace(/\s+/g, ' ');
    d.qtyCount = await page.locator('input.qty').count();
    await shot(page, `pdp-var-selected-r2-${w}`, false);
    await Promise.all([page.waitForNavigation().catch(() => {}), page.locator('.single_add_to_cart_button').click()]);
    await page.waitForLoadState('networkidle');
    d.notice = (await page.locator('.woocommerce-message').first().innerText().catch(() => '')).replace(/\s+/g, ' ');
    d.noticeBox = await rect(page, '.woocommerce-message'); d.noticeBtn = await rect(page, '.woocommerce-message .button');
    await shot(page, `pdp-added-notice-r2-${w}`, false);
    await page.goto('/cart/?nocache=1'); await scrollAll(page);
    d.cartRows = await page.locator('tr.cart_item').allInnerTexts().then((a) => a.map((s) => s.replace(/\s+/g, ' ')));
    // combo
    await page.goto('/product/pour-over-gift-combo/?nocache=1'); await scrollAll(page);
    d.comboQty = await page.locator('input.qty').count(); d.comboPrice = (await page.locator('.summary .price').first().innerText()).replace(/\s+/g, ' ');
    await shot(page, `pdp-combo-${w}`, true);
    await Promise.all([page.waitForNavigation().catch(() => {}), page.locator('.single_add_to_cart_button').click()]);
    await page.goto('/cart/?nocache=1'); await scrollAll(page);
    d.cartRows2 = await page.locator('tr.cart_item').allInnerTexts().then((a) => a.map((s) => s.replace(/\s+/g, ' ')));
    await shot(page, `cart-two-rows-${w}`, true);
    L('pdp-add', d);
    await ctx.close();
  }
});

test('F PDP trạng thái: chưa chọn / hết hàng biến thể / lỗi qty / sticky', async ({ browser }) => {
  for (const w of [375, 1280]) {
    const { ctx, page } = await mk(browser, w);
    const d: any = { w };
    await page.goto('/product/da-lat-honey-arabica/?nocache=1'); await scrollAll(page);
    d.addDisabled = await page.evaluate(() => { const b = document.querySelector('.single_add_to_cart_button') as HTMLButtonElement; const cs = getComputedStyle(b); return { dis: b.className.includes('disabled'), color: cs.color, bg: cs.backgroundColor, op: cs.opacity }; });
    await shot(page, `pdp-noselect-${w}`, false);
    // biến thể hết hàng: 1 kg + Whole bean
    await page.locator('form.cart .select2-selection').first().click(); await page.locator('.select2-results__option', { hasText: '1 kg' }).click();
    await page.locator('form.cart .select2-selection').nth(1).click(); await page.locator('.select2-results__option', { hasText: 'Whole bean' }).click();
    await page.waitForTimeout(900);
    d.oos = { text: (await page.locator('.woocommerce-variation, .stock').allInnerTexts()).map((s) => s.replace(/\s+/g, ' ')), btn: await rect(page, '.single_add_to_cart_button'), btnDisabled: await page.locator('.single_add_to_cart_button').evaluate((b) => b.className) };
    await shot(page, `pdp-variant-oos-${w}`, false);
    // chọn tổ hợp không tồn tại? đặt lại hợp lệ rồi qty lỗi
    await page.locator('form.cart .select2-selection').first().click(); await page.locator('.select2-results__option', { hasText: '250 g' }).click(); await page.waitForTimeout(700);
    await page.fill('input.qty', '0');
    await page.locator('.single_add_to_cart_button').click({ force: true }).catch(() => {}); await page.waitForTimeout(500);
    d.qty0 = await page.evaluate(() => (document.querySelector('input.qty') as HTMLInputElement).validationMessage);
    await shot(page, `pdp-qty-error-${w}`, false);
    // qty vượt kho trên sản phẩm đơn (+ notice lỗi Woo)
    await page.goto('/?add-to-cart=999999&nocache=1'); await shot(page, `notice-error-addtocart-${w}`, false);
    d.badAdd = (await page.locator('.woocommerce-error').allInnerTexts()).map((s) => s.replace(/\s+/g, ' '));
    d.badAddBox = await rect(page, '.woocommerce-error');
    // sản phẩm hết hàng
    await page.goto('/product/drip-bags-son-la-natural/?nocache=1'); await scrollAll(page); await shot(page, `pdp-oos-r2-${w}`, true);
    d.oosPdp = { stock: await page.locator('.stock').allInnerTexts(), qty: await page.locator('input.qty').count(), sticky: await page.locator('[data-watch]').count() };
    L('pdp-state', d);
    await ctx.close();
  }
});
