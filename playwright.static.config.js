import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: 'tests/static',
  timeout: 30_000,
  workers: 2,
  reporter: [['list'], ['json', { outputFile: 'test-results/static.json' }]],
  use: { ...devices['Desktop Chrome'], baseURL: 'http://127.0.0.1:9500' },
  webServer: { command: 'node scripts/serve-static.mjs static-export 9500', url: 'http://127.0.0.1:9500/', reuseExistingServer: true },
});
