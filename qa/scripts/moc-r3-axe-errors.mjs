// moc-roastery QC r3: axe ở trạng thái lỗi (không gửi mật khẩu sai). OUT=<thư mục ảnh>
import { chromium } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import path from 'node:path';
const OUT = process.env.OUT;
const browser = await chromium.launch({ channel: 'chrome' });
const run = async (page, label) => {
  const r = await new AxeBuilder({ page }).analyze();
  const v = r.violations.map((x) => `${x.id}(${x.impact},${x.nodes.length})`);
  console.log(label, v.length ? v.join(' ') : 'none');
};
for (const w of [375, 1280]) {
  const ctx = await browser.newContext({ baseURL: 'http://localhost:8881', viewport: { width: w, height: 900 }, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  // 1. My account gửi trống (Woo chặn ở server, không phải mật khẩu sai)
  await page.goto('/my-account/?nocache=1');
  await page.click('button[name=login]');
  await page.waitForLoadState('networkidle');
  console.log(w, 'login-empty notice:', (await page.locator('.woocommerce-error').first().innerText().catch(() => '')).replace(/\s+/g, ' '));
  await run(page, `${w} login-empty`);
  await page.screenshot({ path: path.join(OUT, `axe-login-empty-${w}.png`), fullPage: true });
  // 2. hết hàng
  await page.goto('/?add-to-cart=126&nocache=1');
  await page.waitForLoadState('networkidle');
  await run(page, `${w} oos-error`);
  // 3. giỏ coupon sai
  await page.goto('/?add-to-cart=125&nocache=1');
  await page.goto('/cart/?nocache=1');
  await page.fill('input[name=coupon_code]', 'NOPE999');
  await page.click('button[name=apply_coupon]');
  await page.waitForLoadState('networkidle');
  await run(page, `${w} cart-bad-coupon`);
  await page.screenshot({ path: path.join(OUT, `axe-cart-coupon-${w}.png`), fullPage: false });
  // 4. checkout: submit trống
  await page.goto('/checkout/?nocache=1');
  await page.waitForLoadState('networkidle');
  await page.locator('a.showcoupon').click();
  await page.fill('form.checkout_coupon input[name=coupon_code]', 'NOPE999');
  await page.click('form.checkout_coupon button');
  await page.waitForTimeout(2000);
  await run(page, `${w} checkout-bad-coupon`);
  await page.locator('#place_order').click();
  await page.waitForSelector('.woocommerce-NoticeGroup-checkout', { timeout: 15000 });
  await page.waitForTimeout(800);
  await run(page, `${w} checkout-validation-errors`);
  await page.screenshot({ path: path.join(OUT, `axe-checkout-errors-${w}.png`), fullPage: false });
  const sw = await page.evaluate(() => [document.documentElement.scrollWidth, document.documentElement.clientWidth]);
  console.log(w, 'checkout errors scrollW/vw', sw.join('/'));
  await ctx.close();
}
await browser.close();
