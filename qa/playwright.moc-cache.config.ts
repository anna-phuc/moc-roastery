import base from './playwright.chrome.config';
import { defineConfig } from '@playwright/test';

// T25 (moc-roastery) – spec cache của Builder, không thay test của QA. Chrome cài sẵn (channel: 'chrome'), chỉ desktop-1280, 1 worker.
// Chạy: cd qa && SITE=moc-roastery npx playwright test -c playwright.moc-cache.config.ts
export default defineConfig({
  ...base,
  testMatch: [/moc-roastery-cache\.spec\.ts$/],
  outputDir: './artifacts/moc-roastery/cache-results',
  reporter: [['list']],
  workers: 1,
  fullyParallel: false,
  projects: (base.projects ?? []).filter((p) => p.name === 'desktop-1280'),
});
