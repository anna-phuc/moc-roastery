import base from './playwright.chrome.config';
import { defineConfig } from '@playwright/test';

// T24 (moc-roastery) – spec luồng mua của Builder, không thay test của QA. Chrome cài sẵn (channel: 'chrome'), chỉ desktop-1280, 1 worker.
// Chạy thử (KHÔNG tạo đơn):  cd qa && SITE=moc-roastery npx playwright test -c playwright.moc-checkout.config.ts
// Đặt đơn thật (mỗi lượt +1 đơn COD, không xóa được): thêm MOC_PLACE_ORDER=1. Ghi số đơn vào BUILD-LOG.
export default defineConfig({
  ...base,
  testMatch: [/moc-roastery-checkout\.spec\.ts$/],
  outputDir: './artifacts/moc-roastery/checkout-results',
  reporter: [['list']],
  workers: 1,
  fullyParallel: false,
  projects: (base.projects ?? []).filter((p) => p.name === 'desktop-1280'),
});
