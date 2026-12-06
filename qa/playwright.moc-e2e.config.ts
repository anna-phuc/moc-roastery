import base from './playwright.chrome.config';
import { defineConfig } from '@playwright/test';

// moc-roastery – QC chức năng E2E tài khoản (1 worker, desktop-1280, Chrome cài sẵn).
export default defineConfig({
  ...base,
  testMatch: [/moc-roastery-e2e\.spec\.ts$/],
  outputDir: './artifacts/moc-roastery/e2e-results',
  reporter: [['list']],
  workers: 1,
  fullyParallel: false,
  projects: (base.projects ?? []).filter((p) => p.name === 'desktop-1280'),
});
