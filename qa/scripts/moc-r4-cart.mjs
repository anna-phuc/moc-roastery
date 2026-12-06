// moc-roastery QC r4: thêm giỏ từ trang cache + mini-cart; gallery PDP ở lần tải đầu (độ mờ, dịch chuyển). OUT=<thư mục ảnh>
import { chromium } from '@playwright/test';
import path from 'node:path';
const OUT = process.env.OUT;
const browser = await chromium.launch({ channel: 'chrome' });
const J = (k, d) => console.log(k, JSON.stringify(d));
{
  const ctx = await browser.newContext({ baseURL: 'http://localhost:8881', viewport: { width: 1280, height: 800 }, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  const errs = [];
  page.on('pageerror', (e) => errs.push(String(e).slice(0, 100)));
  page.on('console', (m) => { if (m.type() === 'error') errs.push(m.text().slice(0, 100)); });
  const resp = await page.goto('/shop/');
  const cache = (await resp.headerValue('x-wp-super-cache')) || '';
  const btn = page.locator('a.product_type_simple.add_to_cart_button').first();
  await btn.scrollIntoViewIfNeeded();
  await btn.click();
  await page.waitForSelector('a.added_to_cart', { timeout: 10000 });
  await page.waitForTimeout(800);
  const count = await page.evaluate(() => (document.querySelector('a.cart-contents, a[href*="/cart/"]')?.textContent || '').replace(/\s+/g, ' ').trim());
  await page.evaluate(() => scrollTo(0, 0));
  const hdr = page.locator('a.cart-contents, a[href*="/cart/"]').first();
  await hdr.hover();
  await page.waitForTimeout(800);
  const mini = await page.evaluate(() => { const m = document.querySelector('.widget_shopping_cart_content'); if (!m) return null; const r = m.getBoundingClientRect(); return { vis: r.width > 0 && r.height > 0, rect: [Math.round(r.left), Math.round(r.top), Math.round(r.width), Math.round(r.height)], text: m.innerText.replace(/\s+/g, ' ').slice(0, 140) }; });
  await page.screenshot({ path: path.join(OUT, 'minicart-1280.png') });
  await page.goto('/cart/?nocache=1');
  J('addtocart-from-cache', { cacheHeader: cache, headerCount: count, mini, cartRows: await page.locator('tr.cart_item').count(), cartName: await page.locator('tr.cart_item .product-name').first().innerText(), errs });
  await ctx.close();
}
for (const w of [375, 1280]) {
  const ctx = await browser.newContext({ baseURL: 'http://localhost:8881', viewport: { width: w, height: 800 }, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  await page.goto('/product/da-lat-honey-arabica/', { waitUntil: 'commit' });
  const samples = [];
  for (let i = 0; i < 14; i++) {
    samples.push(await page.evaluate(() => { const g = document.querySelector('.woocommerce-product-gallery'); const i = document.querySelector('.woocommerce-product-gallery__image img'); const t = document.querySelector('h1'); return { rs: document.readyState, gOp: g ? getComputedStyle(g).opacity : null, gH: g ? Math.round(g.getBoundingClientRect().height) : null, imgW: i ? Math.round(i.getBoundingClientRect().width) : null, h1Top: t ? Math.round(t.getBoundingClientRect().top) : null }; }).catch(() => null));
    await page.waitForTimeout(120);
  }
  J('pdp-load-samples', { w, samples: samples.filter(Boolean).map((s) => `${s.rs[0]} op${s.gOp} gH${s.gH} img${s.imgW} h1@${s.h1Top}`) });
  await page.waitForLoadState('networkidle').catch(() => {});
  await ctx.close();
}
await browser.close();
