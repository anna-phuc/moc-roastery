import { test, expect, Page } from '@playwright/test';
import { execSync } from 'node:child_process';
import path from 'node:path';
import { wp } from '../helpers/wp';

// Mộc Roastery – Builder spec cho T10–T15 (PLAN mục 5). Không tạo đơn hàng: chỉ thêm vào giỏ (giỏ theo phiên của từng context).
// Chạy: cd qa && SITE=moc-roastery npx playwright test -c playwright.chrome.config.ts tests/moc-roastery.spec.ts

const ROOT = path.join(__dirname, '..', '..');
const PDP = '/product/da-lat-honey-arabica/';
const cardSel = '#moc-results > ul.products > li.product'; // best sellers of the empty state are not counted
const mainViewports = (name: string) => test.skip(!['mobile-375', 'desktop-1280'].includes(name), 'chỉ chạy ở 375 và 1280');

/** Số sản phẩm publish có các term thuộc tính (đối chiếu bằng wp-cli, không qua giao diện). */
const expectedCount = (tax: Record<string, string>) =>
  Number(wp(`post list --post_type=product --post_status=publish ${Object.entries(tax).map(([k, v]) => `--pa_${k}=${v}`).join(' ')} --format=count`));

const COMBOS: Array<Record<string, string>> = [
  { roast: 'light' },
  { origin: 'son-la', roast: 'medium' },
  { 'brew-method': 'phin', origin: 'buon-ma-thuot' },
];
const query = (c: Record<string, string>) => Object.entries(c).map(([k, v]) => `filter_${k}=${v}`).join('&');

async function idle(page: Page) {
  await page.waitForFunction(() => !document.getElementById('moc-results')?.hasAttribute('aria-busy'));
}

test.describe('T10 best sellers', () => {
  test('trang chủ có đúng 4 thẻ, thứ tự theo total_sales giảm dần', async ({ page }) => {
    await page.goto('/');
    const names = await page.locator('.home-best ul.products > li.product .woocommerce-loop-product__title').allTextContents();
    expect(names).toHaveLength(4);
    const expected = wp('post list --post_type=product --post_status=publish --meta_key=total_sales --orderby=meta_value_num --order=DESC --posts_per_page=4 --field=post_title').split('\n');
    expect(names.map((n) => n.trim())).toEqual(expected.map((n) => n.trim()));
  });
});

test.describe('T11 thẻ sản phẩm', () => {
  test('nhãn Roast + flavor notes trên thẻ, không phần tử rỗng ở dụng cụ/combo', async ({ page }) => {
    // CR-01.7: 9 cards per page → 13 products on /shop/ (9) and /shop/page/2/ (4).
    let total = 0, labelledTotal = 0;
    const seen: string[] = [];
    for (const [url, n] of [['/shop/', 9], ['/shop/page/2/', 4]] as const) {
      await page.goto(url);
      const cards = page.locator(cardSel);
      expect(await cards.count(), url).toBe(n);
      total += n;
      labelledTotal += await page.locator(`${cardSel}:has(.moc-roast-label):has(.moc-flavor-notes)`).count();
      for (const t of await page.locator(`${cardSel} .moc-roast-label`).allTextContents()) {
        expect(t.trim()).toMatch(/^(Light|Medium|Dark) roast$/i);
      }
      for (const t of await page.locator(`${cardSel} .moc-flavor-notes`).allTextContents()) {
        expect(t.trim().split(' · ').length).toBeLessThanOrEqual(3);
        expect(t.trim().length).toBeGreaterThan(0);
      }
      for (const name of ['Ceramic V60 Dripper', 'Gooseneck Pouring Kettle', 'Pour-over Gift Combo']) {
        const card = page.locator(cardSel, { hasText: name });
        if (!(await card.count())) continue;
        seen.push(name);
        await expect(card.locator('.moc-roast-label, .moc-flavor-notes')).toHaveCount(0);
        if (name === 'Pour-over Gift Combo') await expect(card.locator('.price')).toHaveText('$78.00');
      }
    }
    expect(total).toBe(13);
    expect(labelledTotal).toBeGreaterThanOrEqual(8);
    expect(seen.sort()).toEqual(['Ceramic V60 Dripper', 'Gooseneck Pouring Kettle', 'Pour-over Gift Combo']);
  });
});

test.describe('T12 bộ lọc không JS', () => {
  test.use({ javaScriptEnabled: false });

  for (const c of COMBOS) {
    test(`tổ hợp ${query(c)} khớp wp-cli`, async ({ page }) => {
      await page.goto(`/shop/?${query(c)}`);
      const n = expectedCount(c);
      expect(n).toBeGreaterThan(0);
      await expect(page.locator(cardSel)).toHaveCount(n);
      await expect(page.locator('.moc-filter-status')).toHaveText(`${n} product${n === 1 ? '' : 's'}`);
      for (const [k, v] of Object.entries(c)) await expect(page.locator(`#moc-f-${k}-${v}`)).toBeChecked();
    });
  }

  test('form HTML gửi bằng nút Apply (không JS) ra URL chuẩn', async ({ page }, info) => {
    mainViewports(info.project.name);
    await page.goto('/shop/');
    if (info.project.name === 'mobile-375') await page.click('.filters > summary');
    await page.check('#moc-f-roast-light');
    await page.check('#moc-f-roast-medium');
    await page.click('.filters__actions button[type=submit]');
    await expect(page).toHaveURL(/filter_roast=light(,|%2C)medium/);
    const n = expectedCount({ roast: 'light' }) + expectedCount({ roast: 'medium' });
    await expect(page.locator(cardSel)).toHaveCount(n);
  });

  test('không có kết quả: thông báo, không lỗi', async ({ page }) => {
    const res = await page.goto('/shop/?filter_roast=dark&filter_origin=khe-sanh');
    expect(res?.status()).toBe(200);
    await expect(page.locator('.woocommerce-no-products-found')).toContainText('No products found');
    await expect(page.locator(cardSel)).toHaveCount(0);
  });

  test('orderby=price tăng dần', async ({ page }) => {
    await page.goto('/shop/?orderby=price');
    const prices = (await page.locator(`${cardSel} .price`).allTextContents()).map((t) => Number((t.match(/\$([\d.]+)/) ?? [])[1]));
    expect(prices[0]).toBeLessThanOrEqual(prices[prices.length - 1]);
  });

  test('tham số rác không gây lỗi PHP', async ({ request }) => {
    for (const q of ['filter_roast[]=x', 'filter_roast[a][b]=1', 'orderby[]=x', 'orderby[x][]=1', 'rating_filter[]=1', 'order[]=x', 'filter_roast=%3Cscript%3E', 'query_type_roast[]=or&filter_roast=light', 'filter_origin=zzz']) {
      const res = await request.get(`/shop/?${q}`);
      expect(res.status(), q).toBeLessThan(400);
      expect(await res.text(), q).not.toMatch(/(Fatal error|Warning:|Notice:|Deprecated:)/);
    }
    execSync('bash qa/scripts/check-php-log.sh moc-roastery', { cwd: ROOT, stdio: 'pipe' });
  });
});

test.describe('T13 lọc AJAX', () => {
  test('lọc không tải lại trang, URL đổi, Back khôi phục, 0 lỗi console', async ({ page }, info) => {
    mainViewports(info.project.name);
    const errors: string[] = [];
    page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
    page.on('pageerror', (e) => errors.push(e.message));
    await page.goto('/shop/');
    await page.evaluate(() => { (window as any).__mocMarker = 1; });
    // CR-01 / LAY-008: on phones a change no longer loads at once – the visitor presses Apply, the panel then
    // closes. Same history entries as on desktop: Apply after every change.
    const mobile = info.project.name === 'mobile-375';
    const change = async (fn: () => Promise<void>) => {
      if (mobile && !(await page.evaluate(() => (document.getElementById('moc-filters') as HTMLDetailsElement).open))) await page.click('.filters > summary');
      await fn();
      if (mobile) await page.click('.filters__actions button[type=submit]');
      await idle(page);
    };
    for (const c of COMBOS) {
      for (const id of await page.locator('#moc-filter-form input[type=checkbox]:checked').evaluateAll((els) => els.map((e) => e.id))) await change(() => page.uncheck(`#${id}`));
      for (const [k, v] of Object.entries(c)) await change(() => page.check(`#moc-f-${k}-${v}`));
      const n = expectedCount(c);
      await expect(page.locator(cardSel)).toHaveCount(n);
      await expect(page.locator('.moc-filter-status')).toHaveText(`${n} product${n === 1 ? '' : 's'}`);
      for (const [k, v] of Object.entries(c)) await expect(page).toHaveURL(new RegExp(`filter_${k}=${v}`));
      expect(await page.evaluate(() => (window as any).__mocMarker)).toBe(1);
    }
    await page.goBack();
    await idle(page);
    await expect(page).toHaveURL(/filter_brew-method=phin$/);
    await expect(page.locator(cardSel)).toHaveCount(expectedCount({ 'brew-method': 'phin' }));
    await expect(page.locator('#moc-f-origin-buon-ma-thuot')).not.toBeChecked();
    expect(await page.evaluate(() => (window as any).__mocMarker)).toBe(1);
    expect(errors).toEqual([]);
  });

  test('script lọc nhỏ, defer', async ({ page, request }) => {
    await page.goto('/shop/');
    const src = await page.locator('script[src*="shop-filter.js"]').getAttribute('src');
    expect(await page.locator('script[src*="shop-filter.js"]').getAttribute('defer')).not.toBeNull();
    const body = await (await request.get(src!)).body();
    expect(body.length).toBeLessThanOrEqual(3072);
  });
});

test.describe('T14 trang sản phẩm', () => {
  test('tab Brew guide, biến thể đổi giá/ảnh/kho, liên quan, JSON-LD', async ({ page }) => {
    await page.goto(PDP);
    await expect(page.locator('.woocommerce-tabs ul.tabs li a')).toHaveText(['Description', 'Brew guide', 'Additional information']);
    await page.click('.woocommerce-tabs ul.tabs li a:has-text("Brew guide")');
    expect(await page.locator('#tab-moc_brew_guide ol li').count()).toBeGreaterThanOrEqual(4);
    const img = page.locator('.woocommerce-product-gallery__image img').first();
    const src0 = await img.getAttribute('src');
    await page.selectOption('select#weight', '500 g'); // CR-01.8: options are selects (selectWoo), no pills
    await page.selectOption('select#grind', 'Whole bean');
    await expect(page.locator('.summary > .price')).toHaveText('$34.00');
    await expect(img).not.toHaveAttribute('src', src0!);
    const src500 = await img.getAttribute('src');
    await page.selectOption('select#weight', '1 kg');
    await expect(page.locator('.woocommerce-variation-availability')).toContainText('Out of stock');
    await expect(page.locator('.single_add_to_cart_button')).toHaveClass(/disabled/);
    await expect(img).not.toHaveAttribute('src', src500!);
    expect(await page.locator('.related.products li.product').count()).toBeGreaterThanOrEqual(1);
    const blocks = await page.locator('script[type="application/ld+json"]').allTextContents();
    const nodes = blocks.flatMap((b) => { const j = JSON.parse(b); return j['@graph'] ?? [j]; });
    const product = nodes.find((n: any) => n['@type'] === 'Product');
    expect(product).toBeTruthy();
    const offer = Array.isArray(product.offers) ? product.offers[0] : product.offers;
    expect(Number(offer.price)).toBeGreaterThan(0);
    expect(offer.priceCurrency).toBe('USD');
    await expect(page.locator('#respond, .comment-form, #tab-reviews')).toHaveCount(0);
  });

  test('dụng cụ không có tab Brew guide', async ({ page }) => {
    await page.goto('/product/ceramic-v60-dripper-size-02/');
    await expect(page.locator('.woocommerce-tabs ul.tabs li a', { hasText: 'Brew guide' })).toHaveCount(0);
  });
});

test.describe('T15 thanh free shipping', () => {
  test('giỏ $30 → "$20.00 away", thêm lên ≥ $50 → mở khóa không tải lại, checkout $0.00', async ({ page }, info) => {
    mainViewports(info.project.name);
    await page.goto('/cart/');
    await expect(page.locator('.moc-fsbar')).toHaveCount(0);
    // $18 (250 g) + $12 (drip bag) = $30
    await page.goto(PDP);
    await page.selectOption('select#weight', '250 g');
    await page.selectOption('select#grind', 'Whole bean');
    await page.waitForSelector('.single_add_to_cart_button:not(.disabled)');
    await Promise.all([page.waitForNavigation(), page.click('.single_add_to_cart_button')]);
    await page.goto('/shop/?filter_roast=light');
    await page.click('a.add_to_cart_button[data-product_sku="moc-drip-da-lat-honey"]');
    await page.waitForSelector('a.added_to_cart');
    await page.goto('/cart/');
    await expect(page.locator('.fsbar--cart p')).toContainText("You're $20.00 away from free shipping");
    const bar = page.locator('.fsbar--cart [role="progressbar"]');
    await expect(bar).toHaveAttribute('aria-valuenow', '30.00');
    await expect(bar).toHaveAttribute('aria-valuemax', '50.00');
    await page.goto('/shop/?filter_cat=gear'); // 9 per page (CR-01.7): the kettle is not on page 1
    await expect(page.locator('.moc-minicart .fsbar--mini p')).toContainText('$20.00 away from free shipping');
    await page.evaluate(() => { (window as any).__mocMarker = 1; });
    await page.click('a.add_to_cart_button[data-product_sku="moc-gear-kettle-600"]');
    await expect(page.locator('.moc-minicart .fsbar--mini p')).toContainText("You've unlocked free shipping");
    expect(await page.evaluate(() => (window as any).__mocMarker)).toBe(1);
    await page.goto('/checkout/');
    await expect(page.locator('.woocommerce-shipping-totals td')).toContainText('$0.00');
  });
});
