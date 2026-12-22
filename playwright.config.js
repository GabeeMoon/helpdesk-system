// @ts-check
const { defineConfig } = require('@playwright/test');

const baseURL = process.env.E2E_BASE_URL || 'http://localhost:8000';

module.exports = defineConfig({
  testDir: './tests/e2e',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  reporter: [['list']],
  use: {
    baseURL,
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    {
      name: 'setup',
      testMatch: /auth\.setup\.js/,
    },
    {
      name: 'mobile',
      dependencies: ['setup'],
      testIgnore: /auth\.setup\.js/,
      use: {
        browserName: 'chromium',
        viewport: { width: 375, height: 812 },
        storageState: 'tests/e2e/.auth/admin.json',
      },
    },
    {
      name: 'tablet',
      dependencies: ['setup'],
      testIgnore: /auth\.setup\.js/,
      use: {
        browserName: 'chromium',
        viewport: { width: 768, height: 1024 },
        storageState: 'tests/e2e/.auth/admin.json',
      },
    },
    {
      name: 'desktop',
      dependencies: ['setup'],
      testIgnore: /auth\.setup\.js/,
      use: {
        browserName: 'chromium',
        viewport: { width: 1440, height: 900 },
        storageState: 'tests/e2e/.auth/admin.json',
      },
    },
  ],
});
