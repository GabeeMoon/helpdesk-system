// @ts-check
const { test: setup, expect } = require('@playwright/test');

const authFile = 'tests/e2e/.auth/admin.json';

setup('authenticate as fixture admin', async ({ page }) => {
  await page.goto('/login');
  await expect(page.getByRole('heading', { name: /Acesse sua conta/i })).toBeVisible();

  await page.fill('#inputEmail', 'admin@helpdesk.local');
  await page.fill('#inputPassword', 'Senha@123');
  await page.getByRole('button', { name: /Entrar/i }).click();

  await page.waitForURL('/');
  await expect(page.getByRole('heading', { name: 'Dashboard' })).toBeVisible();

  await page.context().storageState({ path: authFile });
});
