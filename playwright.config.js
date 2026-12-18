import { defineConfig, devices } from '@playwright/test';

const PORT = process.env.PORT || '9400';
export const BASE = `http://127.0.0.1:${PORT}`;

export default defineConfig({
  testDir: 'tests/e2e',
  timeout: 60_000,
  expect: { timeout: 10_000 },
  fullyParallel: false,
  workers: 1,
  retries: 0,
  reporter: [['list'], ['json', { outputFile: 'test-results/e2e.json' }]],
  use: { baseURL: BASE, trace: 'retain-on-failure', ...devices['Desktop Chrome'], channel: undefined },
  // E2E_EXTERNAL=1 tests an already running site (e.g. the public blueprint, whose auto-login redirect
  // loops for cookieless readiness checks).
  webServer: process.env.E2E_EXTERNAL ? undefined : {
    command: 'node playground/serve.mjs',
    url: `${BASE}/wp-json/`,
    reuseExistingServer: true,
    timeout: 600_000,
    stdout: 'ignore',
    stderr: 'pipe',
  },
});
