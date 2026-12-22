// @ts-check
const { test, expect } = require('@playwright/test');

async function assertNoHorizontalOverflow(page, label) {
  const metrics = await page.evaluate(() => ({
    scrollWidth: document.documentElement.scrollWidth,
    innerWidth: window.innerWidth,
  }));
  expect(
    metrics.scrollWidth,
    `Horizontal overflow on ${label}: scrollWidth=${metrics.scrollWidth} > innerWidth=${metrics.innerWidth}`
  ).toBeLessThanOrEqual(metrics.innerWidth);
}

test('responsive layout, navigation, and dark mode toggle', async ({ page }, testInfo) => {
  // 1. Dashboard
  await page.goto('/');
  await expect(page.getByRole('heading', { name: 'Dashboard' })).toBeVisible();
  await assertNoHorizontalOverflow(page, 'dashboard');

  // 2. Sidebar vs Mobile offcanvas check
  const sidebar = page.locator('.hd-sidebar');
  if (testInfo.project.name === 'mobile' || testInfo.project.name === 'tablet') {
    await expect(sidebar).toBeHidden();
    const hamburger = page.getByRole('button', { name: /Abrir menu de navegação/i });
    await expect(hamburger).toBeVisible();
    await hamburger.click();
    const offcanvas = page.locator('#mobileSidebar');
    await expect(offcanvas).toBeVisible();
    await offcanvas.getByRole('button', { name: /Fechar menu/i }).click();
    await expect(offcanvas).toBeHidden();
  } else {
    await expect(sidebar).toBeVisible();
  }

  // 3. Dark mode toggle switches data-bs-theme
  const initialTheme = await page.evaluate(() => document.documentElement.getAttribute('data-bs-theme'));
  await page.getByRole('button', { name: /Alternar tema claro ou escuro/i }).click();
  const nextTheme = await page.evaluate(() => document.documentElement.getAttribute('data-bs-theme'));
  expect(nextTheme).not.toBe(initialTheme);

  // 4. Ticket list
  await page.goto('/tickets');
  await expect(page.getByRole('heading', { name: 'Chamados' })).toBeVisible();
  await assertNoHorizontalOverflow(page, 'tickets list');

  // 5. First ticket detail
  const firstTicketLink = page.locator('a[href^="/tickets/"]').filter({ hasNotText: /Novo Chamado/i }).first();
  const href = await firstTicketLink.getAttribute('href');
  expect(href).toMatch(/^\/tickets\/\d+$/);
  await page.goto(/** @type {string} */ (href));
  await expect(page.getByRole('heading', { name: /Descrição inicial/i })).toBeVisible();
  await assertNoHorizontalOverflow(page, 'ticket detail');

  // 6. New ticket form
  await page.goto('/tickets/new');
  await expect(page.getByRole('heading', { name: /Abrir Novo Chamado/i })).toBeVisible();
  await assertNoHorizontalOverflow(page, 'new ticket form');

  // 7. Admin users
  await page.goto('/admin/users');
  await expect(page.getByRole('heading', { name: 'Usuários' })).toBeVisible();
  await assertNoHorizontalOverflow(page, 'admin users');
});

test('login page renders without overflow', async ({ browser }) => {
  const ctx = await browser.newContext({ storageState: { cookies: [], origins: [] } });
  const page = await ctx.newPage();
  await page.goto('/login');
  await expect(page.getByRole('heading', { name: /Acesse sua conta/i })).toBeVisible();
  await assertNoHorizontalOverflow(page, 'login page');
  await ctx.close();
});
