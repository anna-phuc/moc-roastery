// moc-roastery QC r4: FOUC/nháy icon-chữ, CLS lần tải đầu (trang cache và nocache), gallery PDP, mini-cart. OUT=<thư mục ảnh>
import { chromium } from '@playwright/test';
import path from 'node:path';
const OUT = process.env.OUT;
const BASE = 'http://localhost:8881';
const browser = await chromium.launch({ channel: 'chrome' });
const J = (k, d) => console.log(k, JSON.stringify(d));

const INIT = () => {
  window.__cls = 0; window.__shifts = [];
  new PerformanceObserver((l) => { for (const e of l.getEntries()) if (!e.hadRecentInput) { window.__cls += e.value; window.__shifts.push(Math.round(e.value * 1000) / 1000); } }).observe({ type: 'layout-shift', buffered: true });
};
const rects = () => page_rects();
function page_rects() {
  const out = {};
  const q = (name, sel) => { const e = document.querySelector(sel); if (!e) { out[name] = null; return; } const r = e.getBoundingClientRect(); out[name] = [Math.round(r.left), Math.round(r.top + scrollY), Math.round(r.width), Math.round(r.height)]; };
  q('logo', '.site-header .custom-logo-link, .site-header a[rel=home]');
  q('search', '.site-header details summary, .site-header .site-search-toggle, .site-header [aria-label*=Search]');
  q('account', '.site-header a[href*=my-account]');
  q('cart', '.site-header a.cart-contents, .site-header a[href*=cart]');
  q('h1', 'h1');
  q('firstCard', 'li.product, .product');
  q('crumb', '.woocommerce-breadcrumb, .moc-breadcrumb, nav[aria-label*=readcrumb]');
  q('gallery', '.woocommerce-product-gallery');
  q('select', '.select2-selection, select');
  return out;
}

const pages = ['/', '/shop/', '/product/da-lat-honey-arabica/', '/contact/', '/my-account/', '/cart/'];
for (const w of [375, 1280]) {
  for (const slow of [false, true]) {
    for (const u of pages) {
      for (const cached of (u === '/' || u === '/shop/' || u.startsWith('/product') || u === '/contact/') ? [true, false] : [false]) {
        const ctx = await browser.newContext({ baseURL: BASE, viewport: { width: w, height: 800 }, reducedMotion: 'reduce' });
        const page = await ctx.newPage();
        await page.addInitScript(INIT);
        const errs = [];
        page.on('pageerror', (e) => errs.push(String(e).slice(0, 100)));
        page.on('console', (m) => { if (m.type() === 'error') errs.push(m.text().slice(0, 100)); });
        if (slow) await page.route(/\/(icons|storefront-icons)[^/]*\.css/, async (r) => { await new Promise((x) => setTimeout(x, 2500)); r.continue(); });
        const url = u + (cached ? '' : '?nocache=1');
        await page.goto(url, { waitUntil: 'domcontentloaded' });
        const early = await page.evaluate(page_rects);
        const lateCss = await page.evaluate(() => document.querySelectorAll('noscript.moc-late-css').length);
        if (!slow && w === 375 && (u === '/' || u === '/shop/')) await page.screenshot({ path: path.join(OUT, `fouc-early-${u.replace(/\W+/g, '') || 'home'}-${cached ? 'c' : 'n'}-${w}.png`) });
        await page.waitForLoadState('load');
        await page.waitForTimeout(slow ? 5000 : 3800);
        await page.waitForLoadState('networkidle').catch(() => {});
        const late = await page.evaluate(page_rects);
        const diff = [];
        for (const k of Object.keys(early)) {
          const a = early[k], b = late[k];
          if (!a || !b) { if (!!a !== !!b) diff.push(k + ' ' + JSON.stringify(a) + '>' + JSON.stringify(b)); continue; }
          if (a.some((v, i) => Math.abs(v - b[i]) > 1)) diff.push(k + ' ' + a.join(',') + '>' + b.join(','));
        }
        const m = await page.evaluate(() => ({ cls: Math.round(window.__cls * 1000) / 1000, shifts: window.__shifts.slice(0, 5), fonts: [...document.fonts].filter((f) => f.status === 'loaded').length, fontFail: [...document.fonts].filter((f) => f.status === 'error').length, sw: document.documentElement.scrollWidth, vw: document.documentElement.clientWidth, lateLinks: [...document.querySelectorAll('link[rel=stylesheet]')].filter((l) => /icons/.test(l.href)).length }));
        J('fouc', { w, slow, u, cached, lateNoscriptAtDCL: lateCss, ...m, moved: diff, errs });
        if (slow && w === 375 && u === '/' && cached) await page.screenshot({ path: path.join(OUT, 'fouc-late-home-375.png') });
        await ctx.close();
      }
    }
  }
}

// Gallery PDP
for (const w of [375, 1280]) {
  const ctx = await browser.newContext({ baseURL: BASE, viewport: { width: w, height: 800 }, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  const errs = [];
  page.on('pageerror', (e) => errs.push(String(e).slice(0, 100)));
  page.on('console', (m) => { if (m.type() === 'error') errs.push(m.text().slice(0, 100)); });
  await page.goto('/product/da-lat-honey-arabica/', { waitUntil: 'domcontentloaded' });
  const main0 = await page.evaluate(() => { const i = document.querySelector('.woocommerce-product-gallery__image img'); if (!i) return null; const r = i.getBoundingClientRect(); return { loading: i.getAttribute('loading'), fp: i.getAttribute('fetchpriority'), w: Math.round(r.width), h: Math.round(r.height), top: Math.round(r.top) }; });
  await page.waitForLoadState('load');
  await page.waitForLoadState('networkidle').catch(() => {});
  const main1 = await page.evaluate(() => { const i = document.querySelector('.woocommerce-product-gallery__image img'); const r = i.getBoundingClientRect(); return { complete: i.complete, nat: i.naturalWidth, w: Math.round(r.width), h: Math.round(r.height), op: getComputedStyle(i).opacity }; });
  const thumbs = await page.locator('.flex-control-thumbs li img').count();
  const src0 = await page.evaluate(() => document.querySelector('.flex-active-slide img, .woocommerce-product-gallery__image img')?.getAttribute('src'));
  if (thumbs > 1) { await page.locator('.flex-control-thumbs li img').nth(1).click(); await page.waitForTimeout(900); }
  const src1 = await page.evaluate(() => (document.querySelector('.flex-active-slide img') || {}).src || '');
  const slide1 = await page.evaluate(() => { const i = document.querySelector('.flex-active-slide img'); if (!i) return null; const r = i.getBoundingClientRect(); return { complete: i.complete, nat: i.naturalWidth, w: Math.round(r.width), h: Math.round(r.height), vis: r.left >= 0 && r.right <= innerWidth }; });
  await page.screenshot({ path: path.join(OUT, `gallery-thumb2-${w}.png`) });
  await page.locator('.flex-control-thumbs li img').first().click().catch(() => {});
  await page.waitForTimeout(700);
  const zoom = page.locator('a.woocommerce-product-gallery__trigger');
  await zoom.click();
  await page.waitForSelector('.pswp--open, .pswp', { timeout: 8000 }).catch(() => {});
  await page.waitForTimeout(900);
  const pswp = await page.evaluate(() => { const p = document.querySelector('.pswp'); const i = document.querySelector('.pswp__img'); return { open: !!p && /pswp--open/.test(p.className), img: i ? [Math.round(i.getBoundingClientRect().width), Math.round(i.getBoundingClientRect().height)] : null, caption: document.querySelectorAll('.pswp__button').length }; });
  await page.screenshot({ path: path.join(OUT, `gallery-lightbox-${w}.png`) });
  await page.keyboard.press('Escape');
  await page.waitForTimeout(700);
  const closed = await page.evaluate(() => !/pswp--open/.test((document.querySelector('.pswp') || { className: '' }).className));
  J('gallery', { w, main0, main1, thumbs, thumbSwitched: src0 !== src1, slide1, pswp, lightboxClosedByEsc: closed, errs });
  await ctx.close();
}

// Mini-cart (>= 1024) + thêm giỏ từ trang cache
{
  const ctx = await browser.newContext({ baseURL: BASE, viewport: { width: 1280, height: 800 }, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  await page.goto('/shop/');
  const cache = await page.evaluate(() => document.documentElement.outerHTML.includes('Cached page generated'));
  await page.locator('a.add_to_cart_button').first().click();
  await page.waitForSelector('.added_to_cart, a.added', { timeout: 8000 });
  await page.waitForTimeout(800);
  const count = await page.evaluate(() => (document.querySelector('.site-header .count, .site-header .cart-contents')?.textContent || '').replace(/\s+/g, ' ').trim());
  const header = page.locator('.site-header a.cart-contents, .site-header a[href*=cart]').first();
  await header.hover();
  await page.waitForTimeout(700);
  const mini = await page.evaluate(() => { const m = document.querySelector('.widget_shopping_cart_content, .mini-cart, .moc-mini-cart'); if (!m) return null; const r = m.getBoundingClientRect(); return { vis: r.width > 0 && r.height > 0, rect: [Math.round(r.left), Math.round(r.top), Math.round(r.width), Math.round(r.height)], items: m.querySelectorAll('.mini_cart_item, li').length, text: m.innerText.replace(/\s+/g, ' ').slice(0, 120) }; });
  await page.screenshot({ path: path.join(OUT, 'minicart-1280.png') });
  await page.goto('/cart/?nocache=1');
  const rows = await page.locator('tr.cart_item').count();
  J('minicart', { fromCachedPage: cache, headerCount: count, mini, cartRows: rows });
  // dọn giỏ phiên thử (chỉ giỏ của phiên Playwright, không phải dữ liệu bền)
  await ctx.close();
}
await browser.close();
