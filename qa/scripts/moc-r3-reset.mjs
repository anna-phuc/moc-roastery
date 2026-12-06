// moc-roastery QC r3: đặt mật khẩu mạnh tự sinh cho tài khoản khách thử bằng luồng "quên mật khẩu" (không đăng nhập sai).
// Dùng: CRED_OUT=<file ngoài repo> node scripts/moc-r3-reset.mjs <email>
// Mật khẩu chỉ ghi vào CRED_OUT (scratchpad), không in ra.
import { chromium } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const MAIL = path.join(here, '..', '..', 'runtime', 'mail', 'moc-roastery');
const email = process.argv[2];
const out = process.env.CRED_OUT;
if (!email || !out) { console.error('thiếu email hoặc CRED_OUT'); process.exit(2); }
const pw = `Mc!${crypto.randomBytes(9).toString('base64url')}9zQ#`;
const before = new Set(fs.readdirSync(MAIL));
const browser = await chromium.launch({ channel: 'chrome' });
const ctx = await browser.newContext({ baseURL: 'http://localhost:8881' });
const page = await ctx.newPage();
await page.goto('/my-account/lost-password/');
await page.fill('#user_login', email);
await page.click('.woocommerce-ResetPassword button[type="submit"]');
await page.waitForLoadState('networkidle');
const msg = (await page.locator('.woocommerce-message, .woocommerce-error').allInnerTexts()).join(' | ').replace(/\s+/g, ' ');
console.log('URL sau gửi:', page.url().replace('http://localhost:8881', ''));
console.log('Thông báo (email có thật):', msg);
let file = '';
for (let i = 0; i < 20 && !file; i++) {
  await new Promise((r) => setTimeout(r, 500));
  file = fs.readdirSync(MAIL).filter((f) => !before.has(f)).find((f) => { const t = fs.readFileSync(path.join(MAIL, f), 'utf8'); return /reset your password/i.test(t.replace(/=\r?\n/g, '')) && t.includes(email.replace('+', '+')); }) || '';
}
if (!file) { console.error('không thấy email reset mới'); process.exit(1); }
let body = fs.readFileSync(path.join(MAIL, file), 'utf8').replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (_m, h) => String.fromCharCode(parseInt(h, 16)));
const m = body.match(/https?:\/\/[^"' <\r\n]*lost-password[^"' <\r\n]*key=[^"' <\r\n]*/);
if (!m) { console.error('không thấy link'); process.exit(1); }
const link = m[0].replace(/&amp;/g, '&').replace(/&#038;/g, '&');
console.log('email mới:', file);
await page.goto(link);
await page.fill('#password_1', pw);
await page.fill('#password_2', pw);
await page.click('.woocommerce-ResetPassword button[type="submit"], button[value="Save"]');
await page.waitForLoadState('networkidle');
console.log('Kết quả đặt mật khẩu:', (await page.locator('.woocommerce-message, .woocommerce-error').allInnerTexts()).join(' | ').replace(/\s+/g, ' '));
fs.writeFileSync(out, JSON.stringify({ email, pw }));
await browser.close();
