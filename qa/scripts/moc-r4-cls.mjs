import { chromium } from '@playwright/test';
const browser = await chromium.launch({ channel: 'chrome' });
for (const w of [375, 1280]) {
  for (let run = 0; run < 3; run++) {
    const ctx = await browser.newContext({ baseURL: 'http://localhost:8881', viewport: { width: w, height: 800 }, reducedMotion: 'reduce' });
    const page = await ctx.newPage();
    await page.addInitScript(() => {
      window.__s = [];
      new PerformanceObserver((l) => { for (const e of l.getEntries()) if (!e.hadRecentInput) window.__s.push({ v: Math.round(e.value * 1000) / 1000, t: Math.round(e.startTime), src: e.sources.map((s) => (s.node ? (s.node.nodeName + '.' + (s.node.className || '').toString().slice(0, 30)) : '?') + ' ' + [s.previousRect.y, s.previousRect.height].map(Math.round).join('/') + '>' + [s.currentRect.y, s.currentRect.height].map(Math.round).join('/')) }); }).observe({ type: 'layout-shift', buffered: true });
    });
    await page.goto('/product/da-lat-honey-arabica/');
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(2500);
    const s = await page.evaluate(() => window.__s);
    console.log(w, run, 'total', Math.round(s.reduce((a, b) => a + b.v, 0) * 1000) / 1000, JSON.stringify(s).slice(0, 700));
    await ctx.close();
  }
}
await browser.close();
