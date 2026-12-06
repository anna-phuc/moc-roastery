import { test } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';
import { log, shot, scrollAll, SCR } from './moc-layout-lib';

// Pha D: kiểm bổ sung (khách vãng lai, không đặt đơn).
const BASE = 'http://localhost:8881';
const L = (k: string, d: unknown) => log('D', { k, ...(d as object) });

test('D extras', async ({ browser }) => {
  for (const w of [375, 1280]) {
    const ctx = await browser.newContext({ viewport: { width: w, height: 800 }, reducedMotion: 'reduce', baseURL: BASE });
    const page = await ctx.newPage();
    const d: any = { w };
    // sticky bar PDP khi chưa chọn biến thể
    await page.goto('/product/da-lat-honey-arabica/?nocache=1');
    d.stickyVisible = await page.evaluate(() => { const e = document.querySelector('[data-watch]') as HTMLElement | null; if (!e) return null; const r = e.getBoundingClientRect(); const cs = getComputedStyle(e); return { pos: cs.position, top: Math.round(r.top), h: Math.round(r.height), vh: innerHeight, vis: cs.visibility, tf: cs.transform }; });
    if (w === 375) {
      await page.locator('[data-watch] .btn, [data-watch] button').first().click({ force: true }).catch(() => {});
      await page.waitForTimeout(800); await shot(page, 'pdp-sticky-noselect-375', false);
      d.afterStickyClick = { url: page.url().replace(BASE, ''), errs: await page.locator('.woocommerce-error, [role=alert]').allInnerTexts(), y: await page.evaluate(() => Math.round(scrollY)) };
    }
    // cart: kích thước nút remove, link tên
    await page.goto('/?add-to-cart=125&nocache=1'); await page.goto('/cart/?nocache=1');
    d.remove = await page.evaluate(() => { const a = document.querySelector('a.remove'); if (!a) return null; const r = a.getBoundingClientRect(); const cs = getComputedStyle(a); return { w: Math.round(r.width), h: Math.round(r.height), deco: cs.textDecorationLine, color: cs.color, fs: cs.fontSize }; });
    d.cartRowOverlap = await page.evaluate(() => { const a = document.querySelector('a.remove')!.getBoundingClientRect(); const n = document.querySelector('td.product-name a, .cart_item a:not(.remove)'); if (!n) return null; const b = n.getBoundingClientRect(); return { remove: [Math.round(a.left), Math.round(a.right)], name: [Math.round(b.left), Math.round(b.right)] }; });
    d.minus = await page.evaluate(() => Array.from(document.querySelectorAll('.qty-btn')).map((e) => { const r = e.getBoundingClientRect(); return Math.round(r.width) + 'x' + Math.round(r.height); }));
    d.stickyCartBar = await page.evaluate(() => { const e = document.querySelector('.cart-collaterals ~ [data-watch], [data-watch]') as HTMLElement | null; if (!e) return null; const cs = getComputedStyle(e); const r = e.getBoundingClientRect(); return { pos: cs.position, top: Math.round(r.top), h: Math.round(r.height), vh: innerHeight, deco: getComputedStyle(e.querySelector('a,button')!).textDecorationLine }; });
    // checkout payment box
    await page.goto('/checkout/?nocache=1'); await page.waitForLoadState('networkidle');
    await page.locator('#payment').scrollIntoViewIfNeeded();
    await page.locator('#payment').screenshot({ path: path.join(path.join(__dirname, '..', '..', 'sites', 'moc-roastery', 'qa', 'layout-r4'), `checkout-payment-box-${w}.png`) });
    d.payment = await page.evaluate(() => Array.from(document.querySelectorAll('.wc_payment_method')).map((e) => { const r = e.getBoundingClientRect(); const inp = e.querySelector('input')!; const ir = inp.getBoundingClientRect(); const lab = e.querySelector('label')!.getBoundingClientRect(); const cs = getComputedStyle(inp); return { box: Math.round(r.width) + 'x' + Math.round(r.height), radio: Math.round(ir.left - r.left) + ',' + Math.round(ir.top - r.top) + ' ' + Math.round(ir.width) + 'x' + Math.round(ir.height), op: cs.opacity, app: cs.appearance, pos: cs.position, labelLeft: Math.round(lab.left - r.left), labelH: Math.round(lab.height), overflow: getComputedStyle(e).overflow, checked: (inp as HTMLInputElement).checked }; }));
    // lệch tâm checkbox theo chữ (dùng text node)
    d.checks = await page.evaluate(() => Array.from(document.querySelectorAll('#createaccount, #ship-to-different-address-checkbox, #payment_method_cod, #payment_method_cheque')).map((i) => {
      const inp = i as HTMLInputElement; const lab = (inp.labels && inp.labels[0]) || inp.closest('label'); const ir = inp.getBoundingClientRect();
      const tw = document.createTreeWalker(lab!, NodeFilter.SHOW_TEXT); let n: Node | null; let tr: DOMRect | null = null; while ((n = tw.nextNode())) { if (n.textContent!.trim()) { const rg = document.createRange(); rg.selectNodeContents(n); tr = rg.getBoundingClientRect(); break; } }
      const cs = getComputedStyle(lab!); const ics = getComputedStyle(inp);
      return { id: inp.id, boxTop: Math.round(ir.top + scrollY), boxCenter: Math.round(ir.top + ir.height / 2 + scrollY), textCenter: tr ? Math.round(tr.top + tr.height / 2 + scrollY) : null, delta: tr ? Math.round(((ir.top + ir.height / 2) - (tr.top + tr.height / 2)) * 10) / 10 : null, fs: cs.fontSize, fw: cs.fontWeight, ls: cs.letterSpacing, ff: cs.fontFamily.slice(0, 16), inpOpacity: ics.opacity, inpVis: ics.visibility };
    }));
    // validate khi bấm Place order: đo chiều cao hàng First/Last name, Town/State, ZIP/Phone
    await page.click('#place_order'); await page.waitForTimeout(2500);
    d.rowHeights = await page.evaluate(() => Array.from(document.querySelectorAll('.form-row-first, .form-row-last')).map((e) => { const r = e.getBoundingClientRect(); return (e.id || '') + ' t' + Math.round(r.top + scrollY) + ' h' + Math.round(r.height); }));
    d.errNotice = await page.evaluate(() => { const e = document.querySelector('.woocommerce-NoticeGroup .woocommerce-error'); if (!e) return null; const cs = getComputedStyle(e); const li = e.querySelector('li')!; const lcs = getComputedStyle(li); const r = e.getBoundingClientRect(); return { fs: cs.fontSize, color: cs.color, liColor: lcs.color, liHs: Array.from(e.querySelectorAll('li')).map((x) => Math.round(x.getBoundingClientRect().height)).join(','), h: Math.round(r.height), top: Math.round(r.top) }; });
    d.scrollYAfterErr = await page.evaluate(() => Math.round(scrollY));
    d.focusedAfterErr = await page.evaluate(() => document.activeElement?.id || document.activeElement?.tagName);
    // checkout: đổi quốc gia VN để xem phương thức giao hàng
    await page.selectOption('#billing_country', 'VN'); await page.waitForTimeout(2500);
    d.shipMethodsVN = await page.locator('#shipping_method li').allInnerTexts();
    await shot(page, `checkout-vn-shipping-${w}`, false);
    // trang 404 sản phẩm & search
    L('extras', d);
    await ctx.close();
  }
});
