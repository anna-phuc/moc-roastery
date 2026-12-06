import { test, expect, Page } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { wp } from '../helpers/wp';

// Mộc Roastery – T24 luồng mua đầu cuối (Builder). Chỉ desktop-1280, Chrome cài sẵn.
//   Chạy thử, KHÔNG tạo đơn:  cd qa && SITE=moc-roastery npx playwright test -c playwright.moc-checkout.config.ts
//   Đặt đơn COD thật (+1 đơn mỗi lượt, không xóa được – PLAN giới hạn ~5 đơn test): MOC_PLACE_ORDER=1 …
// (a) COD + mã MOC10: giảm đúng 10%, tổng = tính tay, email khách + admin trong runtime/mail (không gửi ra ngoài).
// (b) Phí ship: US $6, quốc tế $15, miễn phí từ $50 – chỉ đọc bảng tổng ở checkout, không đặt đơn.
// (c)/(d) Stripe test / PayPal sandbox: chỉ chạy khi NGƯỜI DÙNG đã tự dán khóa test (gateway hiện ở checkout).

const ROOT = path.join(__dirname, '..', '..');
const MAIL_DIR = path.join(ROOT, 'runtime', 'mail', 'moc-roastery');
const PDP = '/product/da-lat-honey-arabica/';
const PLACE = process.env.MOC_PLACE_ORDER === '1';

const money = (s: string) => Number(s.replace(/[^0-9.\-]/g, ''));

/** Giỏ $30: Da Lat Honey Arabica 250 g ($18) + drip bag Da Lat Honey ($12). */
async function cart30(page: Page) {
  await page.goto(PDP);
  await page.click('label.option:has-text("250 g")');
  await page.selectOption('select#grind', 'Whole bean');
  await page.waitForSelector('.single_add_to_cart_button:not(.disabled)');
  await Promise.all([page.waitForNavigation(), page.click('.single_add_to_cart_button')]);
  await page.goto('/shop/?filter_roast=light');
  await page.click('a.add_to_cart_button[data-product_sku="moc-drip-da-lat-honey"]');
  await page.waitForSelector('a.added_to_cart');
}

/** Chờ WooCommerce cập nhật bảng tổng (AJAX update_order_review) xong. */
async function settled(page: Page) {
  await page.waitForTimeout(300);
  await page.waitForFunction(() => !document.querySelector('.woocommerce-checkout-review-order-table')?.closest('.blockUI, .processing')
    && !document.querySelector('.blockUI.blockOverlay'));
}

async function fillAddress(page: Page, email: string, country: 'US' | 'VN') {
  await page.fill('#billing_email', email);
  await page.fill('#billing_first_name', 'Quinn');
  await page.fill('#billing_last_name', 'Tester');
  await page.selectOption('#billing_country', country);
  await settled(page);
  if (country === 'US') {
    await page.fill('#billing_address_1', '120 Market Street');
    await page.fill('#billing_city', 'San Francisco');
    await page.selectOption('#billing_state', 'CA');
    await page.fill('#billing_postcode', '94105');
  } else {
    await page.fill('#billing_address_1', '8 Nguyen Hue');
    await page.fill('#billing_city', 'Ho Chi Minh City');
    if (await page.locator('select#billing_state').count()) await page.selectOption('#billing_state', { index: 1 });
    if (await page.locator('#billing_postcode').isVisible()) await page.fill('#billing_postcode', '700000');
  }
  await page.locator('#billing_postcode, #billing_city').last().press('Tab');
  await settled(page);
}

const shippingCell = (page: Page) => page.locator('.woocommerce-checkout-review-order-table .woocommerce-shipping-totals td');

/** Giải mã header MIME (=?UTF-8?Q?…?= / =?UTF-8?B?…?=), nối các dòng gập. */
function decodeHeader(raw: string): string {
  return raw.replace(/\?=\s+=\?/g, '?==?').replace(/=\?UTF-8\?([QB])\?([^?]*)\?=/gi, (_m, enc: string, txt: string) => {
    if (enc.toUpperCase() === 'B') return Buffer.from(txt, 'base64').toString('utf8');
    const bytes = txt.replace(/_/g, ' ').replace(/=([0-9A-F]{2})/gi, (_x, h: string) => String.fromCharCode(parseInt(h, 16)));
    return Buffer.from(bytes, 'latin1').toString('utf8');
  });
}

function readMail(file: string) {
  const text = fs.readFileSync(path.join(MAIL_DIR, file), 'utf8');
  const head = text.split(/\r?\n\r?\n/)[0];
  const field = (name: string) => {
    const m = head.match(new RegExp(`^${name}:(.*(?:\\r?\\n[ \\t].*)*)`, 'mi'));
    return m ? decodeHeader(m[1].replace(/\r?\n[ \t]+/g, ' ').trim()) : '';
  };
  return { file, to: field('To'), subject: field('Subject'), body: text };
}

const mailFiles = () => (fs.existsSync(MAIL_DIR) ? fs.readdirSync(MAIL_DIR).filter((f) => f.endsWith('.eml')) : []);

test.describe('T24 luồng mua', () => {
  test('(a) COD + MOC10: giảm 10%, tổng đúng, chỉ COD/Cheque khi chưa có khóa, email đơn', async ({ page }) => {
    await cart30(page);
    await page.goto('/cart/');
    await page.fill('#coupon_code', 'MOC10');
    await page.click('button[name="apply_coupon"]');
    await expect(page.locator('.woocommerce-message', { hasText: 'Coupon code applied successfully' }).first()).toBeVisible();
    await expect(page.locator('.cart_totals .cart-discount.coupon-moc10')).toContainText('$3.00');

    await page.goto('/checkout/');
    await fillAddress(page, 'qa+t24@example.com', 'US');

    const table = page.locator('.woocommerce-checkout-review-order-table');
    const subtotal = money(await table.locator('.cart-subtotal td').innerText());
    const discount = Math.abs(money(await table.locator('.cart-discount.coupon-moc10 td .amount').first().innerText())); // hiển thị "-$3.00"
    const shipping = money(await shippingCell(page).innerText());
    const total = money(await table.locator('.order-total td').innerText());
    expect(subtotal).toBe(30);
    expect(discount).toBeCloseTo(subtotal * 0.1, 2); // $3.00
    expect(shipping).toBe(6); // US flat (dưới $50)
    expect(total).toBeCloseTo(subtotal - discount + shipping, 2); // 30 − 3 + 6 = 33
    expect(subtotal - discount).toBeCloseTo(subtotal * 0.9, 2); // hàng hóa sau giảm = 90%

    // Chưa có khóa test: Stripe/PayPal không hiện, COD được chọn sẵn.
    const methods = await page.locator('ul.wc_payment_methods > li > input[name="payment_method"]').evaluateAll((els) => els.map((e) => (e as HTMLInputElement).value));
    expect(methods[0]).toBe('cod');
    await expect(page.locator('#payment_method_cod')).toBeChecked();
    for (const m of methods) expect(['cod', 'cheque', 'stripe', 'ppcp-gateway', 'ppcp-card-button-gateway']).toContain(m);

    test.skip(!PLACE, 'Chạy thử: không đặt đơn (MOC_PLACE_ORDER=1 để đặt 1 đơn COD thật).');

    const before = new Set(mailFiles());
    await Promise.all([page.waitForURL(/\/order-received\/\d+\//, { timeout: 30_000 }), page.click('#place_order')]);
    const orderId = Number(page.url().match(/order-received\/(\d+)\//)![1]);
    console.log(`[T24] Đơn COD + MOC10: #${orderId}`);
    await expect(page.locator('.woocommerce-order-overview__total')).toContainText('$33.00');
    await expect(page.locator('.woocommerce-order-overview__payment-method')).toContainText('Cash on delivery');

    // Dữ liệu đơn qua WP-CLI (chỉ đọc).
    expect(wp(`wc shop_order get ${orderId} --field=status --user=moc-owner`)).toBe('processing');
    expect(Number(wp(`wc shop_order get ${orderId} --field=discount_total --user=moc-owner`))).toBeCloseTo(3, 2);
    expect(wp(`wc shop_order get ${orderId} --field=coupon_lines --format=json --user=moc-owner`).toLowerCase()).toContain('moc10');

    // Email: chờ mu-plugin ghi .eml (khách "received" + admin "new order").
    let fresh: ReturnType<typeof readMail>[] = [];
    await expect.poll(() => {
      fresh = mailFiles().filter((f) => !before.has(f)).map(readMail).filter((m) => m.subject.includes(`#${orderId}`));
      return fresh.length;
    }, { timeout: 20_000 }).toBeGreaterThanOrEqual(2);
    const customer = fresh.find((m) => m.to.includes('qa+t24@example.com'));
    const admin = fresh.find((m) => !m.to.includes('qa+t24@example.com'));
    expect(customer?.subject).toBe(`Your Mộc Roastery order #${orderId} has been received`);
    expect(admin?.subject).toContain(`new order: #${orderId}`); // "[Mộc Roastery]: You've got a new order: #N"
    for (const m of [customer!, admin!]) {
      expect(m.body).toContain('33.00'); // tổng đơn
      expect(m.body).toContain('3.00'); // dòng giảm giá
    }
    console.log(`[T24] Email: ${fresh.map((m) => `${m.file} → ${m.to} | ${m.subject}`).join(' ; ')}`);
  });

  test('(b) phí ship: US $6, quốc tế $15, miễn phí từ $50 (không đặt đơn)', async ({ page }) => {
    await cart30(page);
    await page.goto('/checkout/');
    await fillAddress(page, 'qa+t24b@example.com', 'US');
    await expect(shippingCell(page)).toContainText('$6.00');

    await fillAddress(page, 'qa+t24b@example.com', 'VN');
    await expect(shippingCell(page)).toContainText('$15.00');

    // +Gooseneck kettle → giỏ ≥ $50: miễn phí, flat rate bị ẩn.
    await page.goto('/shop/');
    await page.click('a.add_to_cart_button[data-product_sku="moc-gear-kettle-600"]');
    await page.waitForSelector('a.added_to_cart');
    await page.goto('/checkout/');
    await settled(page);
    expect(money(await page.locator('.woocommerce-checkout-review-order-table .cart-subtotal td').innerText())).toBeGreaterThanOrEqual(50);
    await expect(shippingCell(page)).toContainText('Free shipping');
    await expect(shippingCell(page)).not.toContainText('$15.00');
    await expect(shippingCell(page)).not.toContainText('$6.00');
  });

  test('(c) Stripe test – thẻ 4242 4242 4242 4242', async ({ page }) => {
    await cart30(page);
    await page.goto('/checkout/');
    await fillAddress(page, 'qa+t24c@example.com', 'US');
    const available = await page.locator('#payment_method_stripe').count();
    test.skip(!available, 'MANUAL: chưa có khóa Stripe test – người dùng tự dán khóa trong WooCommerce → Settings → Payments (RELEASE.md), rồi chạy lại với MOC_PLACE_ORDER=1.');
    test.skip(!PLACE, 'Chạy thử: không đặt đơn (MOC_PLACE_ORDER=1).');
    await page.check('#payment_method_stripe');
    const frame = page.frameLocator('.wc-stripe-upe-element iframe, #wc-stripe-upe-form iframe').first();
    await frame.locator('[name="number"]').fill('4242 4242 4242 4242');
    await frame.locator('[name="expiry"]').fill('12 / 34');
    await frame.locator('[name="cvc"]').fill('123');
    await Promise.all([page.waitForURL(/\/order-received\/\d+\//, { timeout: 60_000 }), page.click('#place_order')]);
    console.log(`[T24] Đơn Stripe test: ${page.url()}`);
  });

  test('(d) PayPal sandbox', async ({ page }) => {
    await cart30(page);
    await page.goto('/checkout/');
    await fillAddress(page, 'qa+t24d@example.com', 'US');
    const available = await page.locator('#payment_method_ppcp-gateway').count();
    test.skip(!available, 'MANUAL: PayPal Payments chưa kết nối sandbox – người dùng tự dán client id/secret sandbox (RELEASE.md).');
    // Thanh toán PayPal cần đăng nhập tài khoản buyer sandbox trong popup của PayPal: người dùng tự làm 1 đơn (RELEASE.md).
    await page.check('#payment_method_ppcp-gateway');
    await expect(page.locator('#ppc-button-ppcp-gateway, .ppc-button-wrapper')).toBeVisible({ timeout: 20_000 });
  });
});
