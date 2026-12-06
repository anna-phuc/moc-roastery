import { chromium } from '@playwright/test';
import path from 'node:path';
const OUT = process.env.OUT;
const browser = await chromium.launch({ channel: 'chrome' });
for (const w of [768, 1024]) {
  const page = await (await browser.newContext({ baseURL: 'http://localhost:8881', viewport: { width: w, height: 900 }, reducedMotion: 'reduce' })).newPage();
  await page.goto('/product/da-lat-honey-arabica/?nocache=1');
  await page.waitForLoadState('networkidle');
  const r = await page.evaluate(() => {
    const btn = document.querySelector('button.qty-btn');
    const b = btn.getBoundingClientRect();
    const out = [];
    for (const a of document.querySelectorAll('a')) {
      const r = a.getBoundingClientRect();
      if (r.width && r.height && r.left < b.right && r.right > b.left && r.top < b.bottom && r.bottom > b.top) out.push({ cls: a.className.slice(0, 40), href: (a.getAttribute('href') || '').slice(0, 50), rect: [Math.round(r.left), Math.round(r.top + scrollY), Math.round(r.right), Math.round(r.bottom + scrollY)], text: (a.textContent || '').trim().slice(0, 30), disp: getComputedStyle(a).display });
    }
    return { btn: [Math.round(b.left), Math.round(b.top + scrollY), Math.round(b.right), Math.round(b.bottom + scrollY)], over: out };
  });
  console.log(w, JSON.stringify(r));
  const el = await page.evaluate(() => { const a = [...document.querySelectorAll('a')].filter((a) => a.textContent.trim().length > 0 && a.getBoundingClientRect().width > 0 && a.getBoundingClientRect().height < 30 && a.getBoundingClientRect().width < 60).map((a) => a.textContent.trim().slice(0, 15) + ' ' + Math.round(a.getBoundingClientRect().width) + 'x' + Math.round(a.getBoundingClientRect().height)); return a.slice(0, 10); });
  console.log(w, 'small links', JSON.stringify(el));
  await page.screenshot({ path: path.join(OUT, `pdp-var-${w}.png`), fullPage: false });
}
await browser.close();
