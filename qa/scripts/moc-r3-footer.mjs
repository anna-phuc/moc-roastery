// moc-roastery QC r3: đo link footer + link/nút bị ảnh hưởng bởi rule `.footer li a`. OUT=<thư mục ảnh>
import { chromium } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import path from 'node:path';
const OUT = process.env.OUT;
const browser = await chromium.launch({ channel: 'chrome' });
let bad = 0;
for (const w of [360, 375, 768, 1024, 1280, 1440]) {
  const page = await (await browser.newContext({ baseURL: 'http://localhost:8881', viewport: { width: w, height: 900 }, reducedMotion: 'reduce' })).newPage();
  for (const u of ['/', '/shop/', '/contact/']) {
    await page.goto(u + '?nocache=1');
    await page.waitForLoadState('networkidle');
    const r = await page.evaluate(() => {
      const vis = (e) => { const b = e.getBoundingClientRect(); const cs = getComputedStyle(e); return b.width > 0 && b.height > 0 && cs.visibility !== 'hidden'; };
      const links = [...document.querySelectorAll('footer a, .footer a')].filter(vis).map((a) => { const b = a.getBoundingClientRect(); return { t: a.textContent.trim().slice(0, 22), w: Math.round(b.width * 10) / 10, h: Math.round(b.height * 10) / 10, lines: Math.round(b.height / parseFloat(getComputedStyle(a).lineHeight)) }; });
      const li = [...document.querySelectorAll('footer li, .footer li')].filter(vis).map((e) => Math.round(e.getBoundingClientRect().height));
      return { links, small: links.filter((l) => l.w < 44 || l.h < 44), tall: links.filter((l) => l.h > 60), liH: [...new Set(li)], scrollW: document.documentElement.scrollWidth, vw: document.documentElement.clientWidth };
    });
    const ok = r.small.length === 0 && r.scrollW <= r.vw;
    if (!ok) bad++;
    console.log(w, u, 'links', r.links.length, 'small', JSON.stringify(r.small), 'tall>60', JSON.stringify(r.tall), 'liH', r.liH.join(','), 'scroll', r.scrollW + '/' + r.vw, ok ? 'OK' : 'BAD');
    if (u === '/' && (w === 375 || w === 1280)) {
      const ax = await new AxeBuilder({ page }).analyze();
      console.log(w, 'axe home', ax.violations.map((v) => `${v.id}(${v.impact})`).join(' ') || 'none');
      await page.locator('footer').first().scrollIntoViewIfNeeded();
      await page.screenshot({ path: path.join(OUT, `footer-fix-${w}.png`) });
    }
  }
}
console.log('BAD pages:', bad);
await browser.close();
