import { defineConfig } from '@playwright/test';

// QC layout moc-roastery (vòng 1). Chạy: cd qa && npx playwright test -c playwright.moc-layout.config.ts [-g tên]
export default defineConfig({
  testDir: './tests',
  testMatch: [/moc-roastery-layout(-b|-c|-d|-e|-f|-g)?\.spec\.ts$/],
  outputDir: './artifacts/moc-roastery/layout-results',
  reporter: [['list']],
  workers: 1,
  fullyParallel: false,
  timeout: 300000,
  use: { baseURL: 'http://localhost:8881', channel: 'chrome', reducedMotion: 'reduce', actionTimeout: 5000, ignoreHTTPSErrors: true },
});
