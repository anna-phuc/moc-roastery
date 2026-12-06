import { Page } from '@playwright/test';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';

export const ROOT = path.join(__dirname, '..', '..');
export const OUT = path.join(ROOT, 'sites', 'moc-roastery', 'qa', 'layout-r4');
// Thư mục tạm ngoài repo cho log/credential thử (không ghi đường dẫn máy cụ thể vào repo).
export const SCR = process.env.QA_SCRATCH || path.join(os.tmpdir(), 'wpp-qa');
export const VPS = [360, 375, 768, 1024, 1280, 1440];

export function log(name: string, data: unknown) {
  fs.mkdirSync(SCR, { recursive: true });
  fs.appendFileSync(path.join(SCR, 'r4-' + name + '.jsonl'), JSON.stringify(data) + '\n');
}

export async function shot(page: Page, name: string, full = true) {
  fs.mkdirSync(OUT, { recursive: true });
  await page.screenshot({ path: path.join(OUT, name + '.png'), fullPage: full });
}

export async function scrollAll(page: Page) {
  await page.evaluate(async () => {
    const h = document.documentElement.scrollHeight;
    for (let y = 0; y < h; y += 500) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 40)); }
    window.scrollTo(0, 0);
  });
  await page.waitForLoadState('networkidle').catch(() => {});
}

/** Đo chung trong trang. */
export async function audit(page: Page) {
  return page.evaluate(() => {
    const vw = document.documentElement.clientWidth;
    const sel = (el: Element): string => {
      let s = el.tagName.toLowerCase();
      if ((el as HTMLElement).id) s += '#' + (el as HTMLElement).id;
      const c = (el.getAttribute('class') || '').trim().split(/\s+/).filter(Boolean).slice(0, 3).join('.');
      if (c) s += '.' + c;
      return s;
    };
    const vis = (el: Element) => {
      const r = el.getBoundingClientRect(); const cs = getComputedStyle(el);
      return r.width > 0 && r.height > 0 && cs.visibility !== 'hidden' && cs.display !== 'none' && cs.opacity !== '0';
    };
    const inScroller = (el: Element) => {
      let p = el.parentElement;
      while (p && p !== document.body) {
        const cs = getComputedStyle(p);
        if (/(auto|scroll|hidden|clip)/.test(cs.overflowX) && p.getBoundingClientRect().width <= vw + 1) return true;
        p = p.parentElement;
      }
      return false;
    };
    const res: any = { vw, scrollW: document.documentElement.scrollWidth, bodyScrollW: document.body.scrollWidth };
    const all = Array.from(document.body.querySelectorAll('*')).filter(vis);
    res.overflowEls = all.filter((e) => {
      const r = e.getBoundingClientRect(); const cs = getComputedStyle(e);
      if (cs.position === 'fixed') return false;
      return (r.right > vw + 1 || r.left < -1) && !inScroller(e);
    }).slice(0, 8).map((e) => sel(e) + ' L' + Math.round(e.getBoundingClientRect().left) + ' R' + Math.round(e.getBoundingClientRect().right));
    // vùng chạm
    const tsel = 'a,button,input:not([type=hidden]),select,textarea,summary,[role=button],.select2-selection';
    res.smallTargets = Array.from(document.querySelectorAll(tsel)).filter((e) => {
      if (!vis(e)) return false;
      const cs = getComputedStyle(e);
      if (e.tagName === 'A' && cs.display === 'inline') return false;
      if (e.tagName === 'INPUT' && /(checkbox|radio)/.test((e as HTMLInputElement).type)) {
        // chấp nhận nếu nhãn bao quanh đủ lớn
        const lab = (e as HTMLInputElement).labels?.[0]; if (lab) { const lr = lab.getBoundingClientRect(); if (lr.height >= 44) return false; }
      }
      const r = e.getBoundingClientRect();
      return Math.min(r.height) < 44 || r.width < 44;
    }).slice(0, 14).map((e) => { const r = e.getBoundingClientRect(); return sel(e) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height) + ' "' + (e.textContent || (e as HTMLInputElement).value || e.getAttribute('aria-label') || '').trim().slice(0, 20) + '"'; });
    // chữ < 16
    const small: Record<string, number> = {};
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    let n: Node | null;
    while ((n = walker.nextNode())) {
      const t = (n.textContent || '').trim(); if (!t) continue;
      const el = n.parentElement!; if (!vis(el) || ['SCRIPT', 'STYLE', 'NOSCRIPT'].includes(el.tagName)) continue;
      const fs = parseFloat(getComputedStyle(el).fontSize);
      if (fs < 15.99) { const k = sel(el) + ' ' + fs + 'px'; small[k] = (small[k] || 0) + 1; }
    }
    res.smallFont = Object.entries(small).slice(0, 10).map(([k, v]) => k + ' x' + v);
    // ảnh
    res.badImgs = Array.from(document.images).filter((i) => {
      const r = i.getBoundingClientRect(); if (r.width < 2 || !vis(i)) return false;
      if (i.complete && i.naturalWidth === 0) return true;
      if (!i.naturalWidth) return false;
      const of = getComputedStyle(i).objectFit;
      if (of !== 'fill') return false;
      const a = r.width / r.height, b = i.naturalWidth / i.naturalHeight; return Math.abs(a - b) / b > 0.04;
    }).slice(0, 6).map((i) => sel(i) + ' ' + Math.round(i.getBoundingClientRect().width) + 'x' + Math.round(i.getBoundingClientRect().height) + ' nat ' + i.naturalWidth + 'x' + i.naturalHeight);
    // chữ bị cắt
    res.clipped = all.filter((e) => {
      const cs = getComputedStyle(e);
      return /(hidden|clip)/.test(cs.overflowX) && cs.textOverflow !== 'ellipsis' && e.scrollWidth > e.clientWidth + 2 && e.clientWidth > 0 && (e.textContent || '').trim().length > 0 && !['IMG','SVG','svg'].includes(e.tagName);
    }).slice(0, 6).map((e) => sel(e) + ' sw' + e.scrollWidth + ' cw' + e.clientWidth);
    // chồng nhau giữa các điều khiển
    const ctr = Array.from(document.querySelectorAll('a,button,input:not([type=hidden]):not([type=checkbox]):not([type=radio]),select,textarea')).filter(vis).filter((e) => getComputedStyle(e).position !== 'fixed');
    const over: string[] = [];
    for (let i = 0; i < ctr.length && over.length < 6; i++) for (let j = i + 1; j < ctr.length; j++) {
      const a = ctr[i], b = ctr[j]; if (a.contains(b) || b.contains(a)) continue;
      const ra = a.getBoundingClientRect(), rb = b.getBoundingClientRect();
      const ox = Math.min(ra.right, rb.right) - Math.max(ra.left, rb.left), oy = Math.min(ra.bottom, rb.bottom) - Math.max(ra.top, rb.top);
      if (ox > 4 && oy > 4) { over.push(sel(a) + ' x ' + sel(b) + ' ' + Math.round(ox) + 'x' + Math.round(oy)); if (over.length >= 6) break; }
    }
    res.overlaps = over;
    // không có h1 / nhiều h1
    res.h1 = document.querySelectorAll('h1').length;
    res.title = document.title;
    res.docH = document.documentElement.scrollHeight;
    return res;
  });
}

export async function axeRun(page: Page) {
  const { default: AxeBuilder } = await import('@axe-core/playwright');
  const r = await new AxeBuilder({ page }).analyze();
  return r.violations.filter((v) => v.impact === 'critical' || v.impact === 'serious' || v.impact === 'moderate').map((v) => ({ id: v.id, impact: v.impact, n: v.nodes.length, ex: v.nodes.slice(0, 2).map((n) => n.target.join(' ') + ' | ' + (n.failureSummary || '').split('\n')[1]) }));
}
