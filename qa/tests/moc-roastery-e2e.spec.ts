import { test, expect, BrowserContext, Page } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';

// Mộc Roastery – QC chức năng E2E tài khoản (mục 1–4, 7, 8d của QC-E2E.md).
//   cd qa && SITE=moc-roastery npx playwright test -c playwright.moc-e2e.config.ts
// Tạo đúng 1 tài khoản khách qa+e2e-<thời gian>@example.com. Mật khẩu mới sinh ngẫu nhiên, chỉ giữ trong biến.
// Cố ý để lần đăng nhập SAI (tối đa 1) ở cuối cùng, vì Limit Login Attempts có thể khóa IP sau đó.

const ROOT = path.join(__dirname, '..', '..');
const MAIL_DIR = path.join(ROOT, 'runtime', 'mail', 'moc-roastery');
const OUT = path.join(ROOT, 'sites', 'moc-roastery', 'qa', 'layout-r4', 'e2e');
fs.mkdirSync(OUT, { recursive: true });

const EMAIL = process.env.E2E_EMAIL || `qa+e2e-${Date.now()}@example.com`; // E2E_EMAIL: chạy tiếp, không tạo tài khoản thứ hai
const PASSWORD = `Mc!${crypto.randomBytes(9).toString('base64url')}9zQ#`;
const log: string[] = [];
const note = (s: string) => { log.push(s); console.log(`[E2E] ${s}`); };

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
  const field = (n: string) => {
    const m = head.match(new RegExp(`^${n}:(.*(?:\\r?\\n[ \\t].*)*)`, 'mi'));
    return m ? decodeHeader(m[1].replace(/\r?\n[ \t]+/g, ' ').trim()) : '';
  };
  return { file, to: field('To'), from: field('From'), subject: field('Subject'), body: text.slice(head.length) };
}
const mailFiles = () => fs.readdirSync(MAIL_DIR).filter((f) => f.endsWith('.eml'));
async function waitMail(before: Set<string>, subj: RegExp, to: string) {
  let found: ReturnType<typeof readMail> | undefined;
  await expect.poll(() => {
    found = mailFiles().filter((f) => !before.has(f)).map(readMail).find((m) => subj.test(m.subject) && m.to.includes(to));
    return !!found;
  }, { timeout: 20_000 }).toBe(true);
  return found!;
}
const noticeText = (page: Page) => page.locator('.woocommerce-error, .woocommerce-message, .woocommerce-info').allInnerTexts().then((a) => a.join(' | ').replace(/\s+/g, ' ').trim());
const shot = (page: Page, name: string, full = false) => page.screenshot({ path: path.join(OUT, `${name}.png`), fullPage: full });
function linkIn(body: string, re: RegExp) {
  const m = body.match(re);
  return m ? m[0].replace(/&amp;/g, '&').replace(/&#038;/g, '&') : '';
}

test.describe.configure({ mode: 'serial' });

let ctx: BrowserContext;
let page: Page;
let resetLink = '';
let userId = '';

test.beforeAll(async ({ browser }) => {
  ctx = await browser.newContext({ baseURL: 'http://localhost:8881', viewport: { width: 1280, height: 900 } });
  page = await ctx.newPage();
});
test.afterAll(async () => {
  fs.writeFileSync(path.join(OUT, 'e2e-account.json'), JSON.stringify({ email: EMAIL, userId, note: 'Tài khoản thử QC E2E – người dùng tự dọn. Không lưu mật khẩu.' }, null, 2));
  fs.writeFileSync(path.join(OUT, 'e2e-log.txt'), log.join('\n') + '\n');
  await ctx.close();
});

test('1a My account chưa đăng nhập: form Login + Register + nonce', async () => {
  const r = await page.goto('/my-account/');
  expect(r!.status()).toBe(200);
  await expect(page.locator('form.woocommerce-form-login')).toBeVisible();
  await expect(page.locator('form.woocommerce-form-register')).toBeVisible();
  await expect(page.locator('input[name="woocommerce-login-nonce"]')).toHaveCount(1);
  await expect(page.locator('input[name="woocommerce-register-nonce"]')).toHaveCount(1);
  await shot(page, '01-my-account-loggedout', true);
  await page.goto('/my-account/lost-password/');
  await expect(page.locator('input[name="woocommerce-lost-password-nonce"]')).toHaveCount(1);
  note('1a ok: login+register+lost-password có nonce');
});

test('2 Đăng ký tài khoản mới + email account created', async () => {
  test.skip(!!process.env.E2E_EMAIL, 'Tài khoản đã tạo ở lượt trước');
  const before = new Set(mailFiles());
  await page.goto('/my-account/');
  await page.fill('#reg_email', EMAIL);
  await Promise.all([page.waitForURL(/my-account/), page.click('button[name="register"]')]);
  await expect(page.locator('.woocommerce-MyAccount-navigation')).toBeVisible();
  await shot(page, '02-after-register-dashboard');
  const m = await waitMail(before, /account has been created/i, EMAIL);
  note(`2 mail: ${m.file} | To=${m.to} | From=${m.from} | Subject=${m.subject}`);
  expect(m.from).toContain('Mộc Roastery');
  expect(m.body).toContain('<img');
  note(`2 body has set-password link: ${/lost-password|key=/.test(m.body)}; has localhost: ${/localhost:8881/.test(m.body)}; has /Users/: ${/\/Users\//.test(m.body)}`);
  // chưa có mật khẩu do khách đặt → đăng xuất bằng nonce để chạy tiếp luồng quên mật khẩu
  const href = await page.locator('.woocommerce-MyAccount-navigation-link--customer-logout a').getAttribute('href');
  expect(href).toContain('_wpnonce=');
  await Promise.all([page.waitForLoadState(), page.goto(href!)]);
  await expect(page.locator('form.woocommerce-form-login')).toBeVisible();
});

test('3 Quên mật khẩu: reset, link dùng lại bị từ chối, email không tồn tại', async ({ browser }) => {
  const before = new Set(mailFiles());
  await page.goto('/my-account/lost-password/');
  await page.fill('#user_login', EMAIL);
  await page.click('button[type="submit"][value="Reset password"], .woocommerce-ResetPassword button[type="submit"]');
  await expect(page.locator('.woocommerce-message')).toBeVisible();
  note(`3 thông báo sau gửi: ${await noticeText(page)}`);
  await shot(page, '03a-lost-password-sent');
  const m = await waitMail(before, /reset your password/i, EMAIL);
  note(`3 mail reset: ${m.file} | To=${m.to} | Subject=${m.subject} | From=${m.from}`);
  resetLink = linkIn(m.body, /https?:\/\/[^"' <\r\n]*lost-password[^"' <\r\n]*key=[^"' <\r\n]*/);
  expect(resetLink).toContain('key=');
  note(`3 link reset host: ${new URL(resetLink).origin}`);

  // mở link, đặt mật khẩu mới
  await page.goto(resetLink);
  await expect(page.locator('#password_1')).toBeVisible();
  await shot(page, '03b-reset-form');
  await page.fill('#password_1', PASSWORD);
  await page.fill('#password_2', PASSWORD);
  await page.click('.woocommerce-ResetPassword button[type="submit"], button[value="Save"]');
  await expect(page.locator('.woocommerce-message')).toContainText(/password has been reset/i);
  note(`3 sau đặt mật khẩu: ${await noticeText(page)}`);
  await shot(page, '03c-reset-done');

  // link dùng lần 2 (phiên mới, không cookie reset)
  const c2 = await browser.newContext({ baseURL: 'http://localhost:8881' });
  const p2 = await c2.newPage();
  await p2.goto(resetLink);
  const reuseMsg = await noticeText(p2);
  const reuseFormVisible = await p2.locator('#password_1').isVisible().catch(() => false);
  note(`3 link dùng lần 2: form đặt mật khẩu hiện=${reuseFormVisible}; thông báo=${reuseMsg}`);
  await p2.screenshot({ path: path.join(OUT, '03d-reset-link-reuse.png') });
  expect(reuseFormVisible).toBe(false);
  // cũng thử trong phiên cũ (có cookie reset)
  await page.goto(resetLink);
  note(`3 link dùng lần 2 (cùng phiên): form hiện=${await page.locator('#password_1').isVisible().catch(() => false)}; thông báo=${await noticeText(page)}`);
  expect(await page.locator('#password_1').isVisible().catch(() => false)).toBe(false);

  // email không tồn tại
  await page.goto('/my-account/lost-password/');
  await page.fill('#user_login', 'qa+khong-ton-tai-e2e@example.com');
  await page.click('.woocommerce-ResetPassword button[type="submit"]');
  const ghostMsg = await noticeText(page);
  note(`3 email không tồn tại → ${ghostMsg}`);
  await shot(page, '03e-lost-password-unknown');
  await c2.close();
});

test('4 Đăng nhập bằng mật khẩu mới + dashboard + Orders', async () => {
  await page.goto('/my-account/');
  await page.fill('#username', EMAIL);
  await page.fill('#password', PASSWORD);
  await Promise.all([page.waitForLoadState(), page.click('button[name="login"]')]);
  await expect(page.locator('.woocommerce-MyAccount-navigation')).toBeVisible();
  note('4 đăng nhập bằng mật khẩu mới OK');
  await shot(page, '04a-dashboard');
  const dash = (await page.locator('.woocommerce-MyAccount-content').innerText()).replace(/\s+/g, ' ');
  note(`4 dashboard: ${dash.slice(0, 160)}`);
  await page.goto('/my-account/orders/');
  await expect(page.locator('.woocommerce-MyAccount-content')).toContainText(/No order has been made yet|no order/i);
  await shot(page, '04b-orders-empty');
  userId = await page.evaluate(() => (document.body.className.match(/logged-in/) ? 'logged-in' : ''));
  // đơn người khác
  const r = await page.goto('/my-account/view-order/172/');
  const body = (await page.locator('.woocommerce-MyAccount-content, main').first().innerText()).replace(/\s+/g, ' ');
  note(`4 view-order #172 của người khác: HTTP ${r!.status()}; nội dung=${body.slice(0, 160)}; lộ tổng $54.00=${/54\.00/.test(body)}`);
  await shot(page, '04c-view-other-order');
  expect(body).not.toMatch(/54\.00/);
});

test('4 Addresses: validate + lưu billing/shipping', async () => {
  await page.goto('/my-account/edit-address/');
  await shot(page, '04d-addresses');
  await page.goto('/my-account/edit-address/billing/');
  const fields = await page.locator('.woocommerce-address-fields input:visible, .woocommerce-address-fields select:visible').evaluateAll((els) => els.map((e) => (e as HTMLInputElement).id));
  note(`4 billing fields: ${fields.join(',')}`);
  // lỗi: để trống bắt buộc
  await page.fill('#billing_first_name', '');
  await page.fill('#billing_phone', 'abc');
  await page.click('button[name="save_address"]');
  const err = await noticeText(page);
  note(`4 billing rỗng/ĩ phone sai → ${err}`);
  await shot(page, '04e-billing-errors');
  expect(err).toMatch(/required|valid/i);
  // lưu hợp lệ
  await page.fill('#billing_first_name', 'Quinn');
  await page.fill('#billing_last_name', 'E2E');
  await page.selectOption('#billing_country', 'US');
  await page.fill('#billing_address_1', '120 Market Street');
  await page.fill('#billing_city', 'San Francisco');
  await page.selectOption('#billing_state', 'CA');
  await page.fill('#billing_postcode', '94105');
  await page.fill('#billing_phone', '4155550100');
  await page.fill('#billing_email', EMAIL);
  await page.click('button[name="save_address"]');
  await expect(page.locator('.woocommerce-message')).toContainText(/Address changed successfully/i);
  // sai postcode
  await page.goto('/my-account/edit-address/shipping/');
  await page.fill('#shipping_first_name', 'Quinn');
  await page.fill('#shipping_last_name', 'E2E');
  await page.selectOption('#shipping_country', 'US');
  await page.fill('#shipping_address_1', '8 Pine Street');
  await page.fill('#shipping_city', 'Portland');
  await page.selectOption('#shipping_state', 'OR');
  await page.fill('#shipping_postcode', '12');
  await page.click('button[name="save_address"]');
  const e2 = await noticeText(page);
  note(`4 shipping postcode sai → ${e2}`);
  await shot(page, '04f-shipping-bad-zip');
  await page.selectOption('#shipping_state', 'OR'); // sau lỗi validate Woo dựng lại form từ dữ liệu đã lưu → chọn lại bang
  await page.fill('#shipping_postcode', '97205');
  await page.click('button[name="save_address"]');
  await expect(page.locator('.woocommerce-message')).toContainText(/Address changed successfully/i);
  await page.goto('/my-account/edit-address/');
  await shot(page, '04g-addresses-saved');
  const txt = (await page.locator('.woocommerce-MyAccount-content').innerText()).replace(/\s+/g, ' ');
  expect(txt).toContain('San Francisco');
  expect(txt).toContain('Portland');
});

test('4 Account details: đổi tên hiển thị, mật khẩu hiện tại sai', async () => {
  await page.goto('/my-account/edit-account/');
  await expect(page.locator('#account_display_name')).toBeVisible();
  await page.fill('#account_first_name', 'Quinn');
  await page.fill('#account_last_name', 'E2E');
  await page.fill('#account_display_name', 'Quinn E2E');
  await page.click('button[name="save_account_details"]');
  await expect(page.locator('.woocommerce-message')).toContainText(/Account details changed successfully/i);
  await shot(page, '04h-account-saved');
  // thiếu tên
  await page.fill('#account_first_name', '');
  await page.click('button[name="save_account_details"]');
  note(`4 tên trống → ${await noticeText(page)}`);
  await shot(page, '04i-account-empty-name');
  // mật khẩu hiện tại sai
  await page.goto('/my-account/edit-account/');
  await page.fill('#password_current', 'Sai-mat-khau-hien-tai-1!');
  await page.fill('#password_1', `New!${crypto.randomBytes(8).toString('base64url')}7x#`);
  await page.fill('#password_2', await page.inputValue('#password_1'));
  await page.click('button[name="save_account_details"]');
  const e = await noticeText(page);
  note(`4 đổi mật khẩu với mật khẩu hiện tại sai → ${e}`);
  await shot(page, '04j-account-wrong-current-pw');
  expect(e).toMatch(/current password is incorrect/i);
  // mật khẩu mới không khớp
  await page.goto('/my-account/edit-account/');
  await page.fill('#password_current', PASSWORD);
  await page.fill('#password_1', `New!${crypto.randomBytes(8).toString('base64url')}7x#`);
  await page.fill('#password_2', 'khac-hoan-toan');
  await page.click('button[name="save_account_details"]');
  note(`4 mật khẩu mới không khớp → ${await noticeText(page)}`);
});

test('7 Checkout: đã đăng nhập điền sẵn địa chỉ vs khách vãng lai (không đặt đơn)', async ({ browser }) => {
  const add = async (p: Page) => {
    await p.goto('/product/da-lat-honey-arabica/');
    await p.selectOption('select#weight', '250 g');
    await p.selectOption('select#grind', 'Whole bean');
    await p.waitForSelector('.single_add_to_cart_button:not(.disabled)');
    await Promise.all([p.waitForNavigation(), p.click('.single_add_to_cart_button')]);
    await p.goto('/checkout/');
  };
  await add(page);
  const v = {
    first: await page.inputValue('#billing_first_name'), last: await page.inputValue('#billing_last_name'),
    addr: await page.inputValue('#billing_address_1'), city: await page.inputValue('#billing_city'),
    email: await page.inputValue('#billing_email'), ship: await page.locator('#shipping_address_1').inputValue().catch(() => 'n/a'),
  };
  note(`7 đã đăng nhập: ${JSON.stringify(v)}`);
  await shot(page, '07a-checkout-loggedin', true);
  expect(v.first).toBe('Quinn');
  expect(v.addr).toBe('120 Market Street');
  expect(v.email).toBe(EMAIL);
  const g = await browser.newContext({ baseURL: 'http://localhost:8881', viewport: { width: 1280, height: 900 } });
  const gp = await g.newPage();
  await add(gp);
  const gv = { first: await gp.inputValue('#billing_first_name'), email: await gp.inputValue('#billing_email'), addr: await gp.inputValue('#billing_address_1') };
  note(`7 khách vãng lai: ${JSON.stringify(gv)}; có link đăng nhập: ${await gp.locator('.woocommerce-form-login-toggle').count()}`);
  await gp.screenshot({ path: path.join(OUT, '07b-checkout-guest.png'), fullPage: true });
  expect(gv.first).toBe('');
  expect(gv.email).toBe('');
  await g.close();
});

test('4 Logout: có nonce, sau logout không vào lại /my-account/orders/', async () => {
  const href = await (async () => {
    await page.goto('/my-account/');
    return page.locator('.woocommerce-MyAccount-navigation-link--customer-logout a').getAttribute('href');
  })();
  expect(href).toContain('_wpnonce=');
  // không nonce → trang xác nhận, chưa logout
  await page.goto('/my-account/customer-logout/');
  note(`4 logout không nonce → ${(await page.locator('main').innerText()).replace(/\s+/g, ' ').slice(0, 140)}`);
  await page.goto('/my-account/orders/');
  expect(await page.locator('form.woocommerce-form-login').count()).toBe(0); // vẫn đăng nhập
  await Promise.all([page.waitForLoadState(), page.goto(href!)]);
  await shot(page, '04k-after-logout');
  await page.goto('/my-account/orders/');
  await expect(page.locator('form.woocommerce-form-login')).toBeVisible();
  const r = await page.goto('/my-account/view-order/172/');
  expect(r!.status()).toBeLessThan(400);
  await expect(page.locator('form.woocommerce-form-login')).toBeVisible();
  note('4 logout OK: /orders/ và /view-order/172/ hiện form đăng nhập');
});

test('1b (cuối) Đăng nhập SAI đúng 1 lần: thông báo lỗi + có lộ user tồn tại không', async () => {
  test.skip(process.env.E2E_WRONG_LOGIN !== '1', 'Vòng 3: không thử mật khẩu sai (Limit Login Attempts đang đếm 127.0.0.1); đã kiểm ở vòng E2E');
  await page.goto('/my-account/');
  await page.fill('#username', EMAIL);
  await page.fill('#password', 'Sai-mat-khau-E2E-1!');
  await page.click('button[name="login"]');
  const e = await noticeText(page);
  note(`1b đăng nhập sai (email tồn tại) → ${e}`);
  await shot(page, '01b-login-error');
  expect(e.length).toBeGreaterThan(0);
});
