import { defineConfig } from '@playwright/test';

/**
 * Pruebas de contrato de la API.
 *
 * No usan navegador: el `request` fixture de Playwright pega directo a la API.
 * Por eso este proyecto NO necesita `npx playwright install`.
 *
 * `API_BASE_URL` apunta al backend que se quiera validar:
 *   - Local (docker-compose): http://localhost/api
 *   - Local (artisan serve):  http://127.0.0.1:8000/api
 *   - QA:                     https://test.onlysfree.com/api
 */
export default defineConfig({
  testDir: './tests',
  timeout: 30_000,
  expect: { timeout: 10_000 },
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI
    ? [['list'], ['html', { open: 'never' }]]
    : [['list']],
  use: {
    extraHTTPHeaders: {
      Accept: 'application/json',
    },
  },
});
