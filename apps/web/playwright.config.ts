// Conferido 2026-12-08: playwright.dev/docs/test-configuration e /docs/docker.
// Roda no container `e2e` do compose; vitrine e painel sobem como serviços (sem webServer aqui).
import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: './e2e',
  fullyParallel: true,
  forbidOnly: !!process.env['CI'],
  retries: process.env['CI'] ? 2 : 0,
  reporter: process.env['CI'] ? 'line' : 'list',
  use: { trace: 'on-first-retry' },
  projects: [
    { name: 'mobile', use: { browserName: 'chromium', viewport: { width: 375, height: 812 } } },
    { name: 'desktop', use: { browserName: 'chromium', viewport: { width: 1280, height: 800 } } },
  ],
});
