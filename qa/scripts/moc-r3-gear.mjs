import { chromium } from '@playwright/test';
import path from 'node:path';
const OUT = process.env.OUT;
const browser = await chromium.launch({ channel: 'chrome' });
for (const w of [360, 375, 768, 1024, 1280, 1440]) {
  const page = await (await browser.newContext({ baseURL: 'http://localhost:8881', viewport: { width: w, height: 900 }, reducedMotion: 'reduce' })).newPage();
  await page.goto('/?nocache=1');
  await page.waitForLoadState('networkidle');
  const r = await page.evaluate(() => [...document.querySelectorAll('a')].filter((a) => /^\s*Gear\s*$/.test(a.textContent)).map((a) => { const r = a.getBoundingClientRect(); const cs = getComputedStyle(a); return { w: Math.round(r.width * 10) / 10, h: Math.round(r.height * 10) / 10, top: Math.round(r.top + scrollY), disp: cs.display, parent: a.parentElement.className.slice(0, 40), grand: a.parentElement.parentElement.className.slice(0, 40), pad: cs.padding, fs: cs.fontSize }; }));
  console.log(w, JSON.stringify(r));
  if (w === 360) {
    const el = await page.locator('footer a', { hasText: /^\s*Gear\s*$/ }).first();
    await el.scrollIntoViewIfNeeded();
    await page.screenshot({ path: path.join(OUT, 'home-gear-360.png') });
  }
}
await browser.close();
