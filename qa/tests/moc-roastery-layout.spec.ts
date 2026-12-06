import { test } from '@playwright/test';
import { VPS, audit, axeRun, log, scrollAll, shot } from './moc-layout-lib';

// Pha A: quét toàn bộ trang công khai + Woo (khách vãng lai, giỏ rỗng) ở 6 khung hình.
const PAGES: Record<string, string> = {
  home: '/',
  brewguides: '/brew-guides/',
  brewguide: '/brew-guides/v60-pour-over/',
  story: '/our-story/',
  contact: '/contact/',
  e404: '/khong-co-trang-nay/',
  search: '/?s=coffee',
  searchprod: '/?s=drip&post_type=product',
  search0: '/?s=zzzxqj',
  shop: '/shop/',
  shop2: '/shop/page/2/',
  catbeans: '/product-category/coffee-beans/',
  catdrip: '/product-category/drip-bags/',
  catgear: '/product-category/gear/',
  catgift: '/product-category/gift-combos/',
  shoproast: '/shop/?filter_roast=light',
  shop0: '/shop/?min_price=900&max_price=999',
  pdpvar: '/product/da-lat-honey-arabica/',
  pdpsimple: '/product/ceramic-v60-dripper-size-02/',
  pdpoos: '/product/drip-bags-son-la-natural/',
  pdpgrouped: '/product/pour-over-gift-combo/',
  cartempty: '/cart/',
  checkoutempty: '/checkout/',
  account: '/my-account/',
  lost: '/my-account/lost-password/',
  reset: '/my-account/lost-password/?show-reset-form=true',
  terms: '/terms/',
  shipping: '/shipping-returns/',
};

for (const [key, url] of Object.entries(PAGES)) {
  test(`A ${key}`, async ({ browser }) => {
    for (const w of VPS) {
      const ctx = await browser.newContext({ viewport: { width: w, height: 800 }, reducedMotion: 'reduce', baseURL: 'http://localhost:8881' });
      const page = await ctx.newPage();
      const errs: string[] = [];
      page.on('pageerror', (e) => errs.push(String(e).slice(0, 150)));
      page.on('console', (m) => { if (m.type() === 'error') errs.push('console: ' + m.text().slice(0, 150)); });
      const resp = await page.goto(url, { waitUntil: 'load' });
      await scrollAll(page);
      const a = await audit(page);
      const ax = w === 375 || w === 1280 ? await axeRun(page).catch((e) => [String(e).slice(0, 100)]) : undefined;
      await shot(page, `${key}-${w}`);
      log('A', { key, w, status: resp?.status(), errs, ...a, ax });
      await ctx.close();
    }
  });
}
